<?php

namespace App\Http\Controllers;

use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\ChatUsageLog;
use App\Services\ChatAssistantService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Chat Controller
 *
 * Endpoints for the in-app AI assistant. All operations are scoped to the
 * authenticated user's organization (org_id from LoadOrgSettings middleware)
 * and to the authenticated user. The controller owns all persistence; the
 * ChatAssistantService owns the model call.
 */
class ChatController extends Controller
{
    public function __construct(private ChatAssistantService $assistant) {}

    /**
     * List the authenticated user's conversations (most recent first).
     */
    public function index(Request $request): JsonResponse
    {
        $orgId = $request->attributes->get('org_id');

        $conversations = ChatConversation::query()
            ->where('org_id', $orgId)
            ->where('user_id', $request->user()->id)
            ->orderByDesc('updated_at')
            ->limit(50)
            ->get(['id', 'title', 'created_at', 'updated_at']);

        return response()->json($conversations);
    }

    /**
     * Return a single conversation with its messages.
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $conversation = $this->findConversation($request, $id);

        return response()->json([
            'id' => $conversation->id,
            'title' => $conversation->title,
            'messages' => $conversation->messages()
                ->get(['id', 'role', 'content', 'created_at']),
        ]);
    }

    /**
     * Send a message. Creates a new conversation when conversation_id is omitted.
     */
    public function send(Request $request): JsonResponse
    {
        if (! $this->assistant->isConfigured()) {
            return response()->json(['error' => 'Assistant is not configured.'], 503);
        }

        $orgId = $request->attributes->get('org_id');
        $userId = $request->user()->id;

        // Optional plan gate (disabled by default — see config/anthropic.php).
        if ($denied = $this->planGate($orgId)) {
            return $denied;
        }

        // Monthly per-plan usage quota.
        if ($denied = $this->quotaGate($orgId)) {
            return $denied;
        }

        $data = $request->validate([
            'message' => ['required', 'string', 'max:4000'],
            'conversation_id' => ['nullable', 'integer'],
        ]);

        // Resolve or create the conversation (ownership enforced).
        if (! empty($data['conversation_id'])) {
            $conversation = $this->findConversation($request, (int) $data['conversation_id']);
        } else {
            $conversation = ChatConversation::create([
                'org_id' => $orgId,
                'user_id' => $userId,
                'title' => Str::limit(trim($data['message']), 60),
            ]);
        }

        // Persist the user message.
        ChatMessage::create([
            'conversation_id' => $conversation->id,
            'role' => 'user',
            'content' => $data['message'],
        ]);

        // Build the replay history (text turns only — sufficient for continuity).
        $history = $this->buildHistory($conversation);

        try {
            $result = $this->assistant->respond($orgId, $history);
        } catch (\Throwable $e) {
            report($e);

            return response()->json(['error' => 'The assistant could not respond. Please try again.'], 502);
        }

        // Persist the assistant reply.
        $assistantMessage = ChatMessage::create([
            'conversation_id' => $conversation->id,
            'role' => 'assistant',
            'content' => $result['text'],
            'blocks' => $result['blocks'],
            'input_tokens' => $result['input_tokens'],
            'output_tokens' => $result['output_tokens'],
        ]);

        // Log token usage for per-org cost reporting (independent of the
        // conversation, which the user may later delete).
        ChatUsageLog::create([
            'org_id' => $orgId,
            'user_id' => $userId,
            'conversation_id' => $conversation->id,
            'model' => $result['model'] ?? config('anthropic.model'),
            'input_tokens' => $result['input_tokens'] ?? 0,
            'output_tokens' => $result['output_tokens'] ?? 0,
        ]);

        // Touch the conversation so it sorts to the top.
        $conversation->touch();

        return response()->json([
            'conversation_id' => $conversation->id,
            'message' => [
                'id' => $assistantMessage->id,
                'role' => 'assistant',
                'content' => $assistantMessage->content,
                'created_at' => $assistantMessage->created_at,
            ],
        ]);
    }

    /**
     * Streaming send: same as send(), but returns a Server-Sent Events stream so
     * the client sees live tool-progress status and the answer typed out.
     *
     * SSE frames emitted: `start` (conversation_id), `status` (progress line),
     * `delta` (answer text chunk), `done` (message id), `error` (message).
     */
    public function stream(Request $request): StreamedResponse|JsonResponse
    {
        if (! $this->assistant->isConfigured()) {
            return response()->json(['error' => 'Assistant is not configured.'], 503);
        }

        $orgId = $request->attributes->get('org_id');
        $userId = $request->user()->id;

        if ($denied = $this->planGate($orgId)) {
            return $denied;
        }

        if ($denied = $this->quotaGate($orgId)) {
            return $denied;
        }

        $data = $request->validate([
            'message' => ['required', 'string', 'max:4000'],
            'conversation_id' => ['nullable', 'integer'],
        ]);

        // Resolve/create + persist the user message BEFORE streaming starts, so
        // ownership/validation errors return as normal JSON responses.
        if (! empty($data['conversation_id'])) {
            $conversation = $this->findConversation($request, (int) $data['conversation_id']);
        } else {
            $conversation = ChatConversation::create([
                'org_id' => $orgId,
                'user_id' => $userId,
                'title' => Str::limit(trim($data['message']), 60),
            ]);
        }

        ChatMessage::create([
            'conversation_id' => $conversation->id,
            'role' => 'user',
            'content' => $data['message'],
        ]);

        $history = $this->buildHistory($conversation);

        return response()->stream(function () use ($orgId, $userId, $conversation, $history) {
            $emit = function (string $event, array $data): void {
                echo 'event: '.$event."\n";
                echo 'data: '.json_encode($data)."\n\n";
                if (function_exists('ob_flush')) {
                    @ob_flush();
                }
                flush();
            };

            $emit('start', ['conversation_id' => $conversation->id]);

            try {
                $result = $this->assistant->respondStreaming(
                    $orgId,
                    $history,
                    fn (string $status) => $emit('status', ['text' => $status]),
                    fn (string $delta) => $emit('delta', ['text' => $delta]),
                );

                $assistantMessage = ChatMessage::create([
                    'conversation_id' => $conversation->id,
                    'role' => 'assistant',
                    'content' => $result['text'],
                    'input_tokens' => $result['input_tokens'],
                    'output_tokens' => $result['output_tokens'],
                ]);

                ChatUsageLog::create([
                    'org_id' => $orgId,
                    'user_id' => $userId,
                    'conversation_id' => $conversation->id,
                    'model' => $result['model'] ?? config('anthropic.model'),
                    'input_tokens' => $result['input_tokens'],
                    'output_tokens' => $result['output_tokens'],
                ]);

                $conversation->touch();

                $emit('done', ['message_id' => $assistantMessage->id]);
            } catch (\Throwable $e) {
                report($e);
                $emit('error', ['message' => 'The assistant could not respond. Please try again.']);
            }
        }, 200, [
            'Content-Type' => 'text/event-stream',
            'Cache-Control' => 'no-cache',
            'X-Accel-Buffering' => 'no',
            'Connection' => 'keep-alive',
        ]);
    }

    /**
     * Delete a conversation (and its messages, via cascade).
     */
    public function destroy(Request $request, int $id): JsonResponse
    {
        $conversation = $this->findConversation($request, $id);
        $conversation->delete();

        return response()->json(['deleted' => true]);
    }

    /**
     * This month's assistant usage vs the org's plan quota (for display).
     */
    public function usage(Request $request): JsonResponse
    {
        return response()->json($this->usageSnapshot($request->attributes->get('org_id')));
    }

    /**
     * Optional plan gate. Returns a 403 JsonResponse if a required plan is
     * configured and the org's plan ranks below it; null otherwise (the
     * default, since `required_plan` is empty out of the box).
     */
    private function planGate(int $orgId): ?JsonResponse
    {
        $required = trim((string) config('anthropic.required_plan', ''));
        if ($required === '') {
            return null;
        }

        $ranks = (array) config('anthropic.plan_ranks', []);
        $orgPlan = (string) (DB::table('orgs')->where('id', $orgId)->value('plan') ?? 'basic');

        $orgRank = $ranks[$orgPlan] ?? 0;
        $requiredRank = $ranks[$required] ?? PHP_INT_MAX;

        if ($orgRank < $requiredRank) {
            return response()->json([
                'error' => 'The assistant is available on the '.ucfirst($required).' plan. Upgrade to enable it.',
            ], 403);
        }

        return null;
    }

    /**
     * Enforce the monthly per-plan usage quota. Returns a 429 JsonResponse when
     * the org has hit its cap, null otherwise (including "unlimited" plans).
     */
    private function quotaGate(int $orgId): ?JsonResponse
    {
        $usage = $this->usageSnapshot($orgId);
        if (! $usage['unlimited'] && $usage['used'] >= $usage['limit']) {
            return response()->json([
                'error' => 'You\'ve reached your monthly assistant limit ('.$usage['limit']
                    .' messages). It resets on '.$usage['resets_at'].'. Upgrade your plan for more.',
            ], 429);
        }

        return null;
    }

    /**
     * Compute this month's assistant usage vs the org's plan quota.
     *
     * @return array{used:int, limit:int, remaining:int, unlimited:bool, plan:string, resets_at:string}
     */
    private function usageSnapshot(int $orgId): array
    {
        $plan = (string) (DB::table('orgs')->where('id', $orgId)->value('plan') ?? 'basic');
        $limit = (int) (config('anthropic.quotas.'.$plan) ?? 0);

        $used = ChatUsageLog::where('org_id', $orgId)
            ->where('created_at', '>=', now()->startOfMonth())
            ->count();

        $unlimited = $limit <= 0;

        return [
            'plan' => $plan,
            'used' => $used,
            'limit' => $limit,
            'remaining' => $unlimited ? null : max(0, $limit - $used),
            'unlimited' => $unlimited,
            'resets_at' => now()->startOfMonth()->addMonth()->toDateString(),
        ];
    }

    /**
     * Fetch a conversation, enforcing org + user ownership (404 otherwise).
     */
    private function findConversation(Request $request, int $id): ChatConversation
    {
        $conversation = ChatConversation::query()
            ->where('id', $id)
            ->where('org_id', $request->attributes->get('org_id'))
            ->where('user_id', $request->user()->id)
            ->first();

        if (! $conversation) {
            throw ValidationException::withMessages([
                'conversation_id' => 'Conversation not found.',
            ])->status(404);
        }

        return $conversation;
    }

    /**
     * Build the Messages-API history array from stored messages, capped to the
     * configured history limit (most recent N turns).
     *
     * @return array<int, array{role: string, content: string}>
     */
    private function buildHistory(ChatConversation $conversation): array
    {
        $limit = (int) config('anthropic.history_limit', 20);

        return $conversation->messages()
            ->whereIn('role', ['user', 'assistant'])
            ->orderByDesc('id')
            ->limit($limit)
            ->get(['role', 'content'])
            ->reverse()
            ->values()
            ->map(fn ($m) => ['role' => $m->role, 'content' => (string) $m->content])
            ->all();
    }
}
