<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Anthropic (Claude) API
    |--------------------------------------------------------------------------
    |
    | Credentials and defaults for the in-app chatbot assistant. The API key
    | is read from the environment — never commit it. The model defaults to
    | Claude Opus 4.8; cheaper models (claude-sonnet-4-6, claude-haiku-4-5)
    | can be swapped in via ANTHROPIC_MODEL once usage patterns are known.
    |
    */

    'api_key' => env('ANTHROPIC_API_KEY', ''),

    // The "complex" model — used for analytical/multi-step questions (reports,
    // trends, comparisons) and as the fallback when routing is off.
    'model' => env('ANTHROPIC_MODEL', 'claude-opus-4-8'),

    /*
    |--------------------------------------------------------------------------
    | Model routing (cost control)
    |--------------------------------------------------------------------------
    | Most assistant questions are simple lookups a cheaper/faster model handles
    | well; only analytical questions need the top model. When routing is on, a
    | message is sent to `model_simple` unless it matches one of the complex
    | signal words below, in which case it goes to `model` (above). This is a
    | zero-cost heuristic (no extra classifier call). Set routing_enabled=false
    | to always use `model`.
    */
    'routing_enabled' => (bool) env('ANTHROPIC_ROUTING_ENABLED', true),

    'model_simple' => env('ANTHROPIC_MODEL_SIMPLE', 'claude-haiku-4-5'),

    'complex_signals' => [
        'report', 'analyz', 'summary', 'summarize', 'trend', 'compare',
        'comparison', 'forecast', 'predict', 'recommend', 'insight', 'breakdown',
        'strategy', 'performance', 'why', 'explain', 'overview', 'how is',
        'how am i', 'how are we', "how's",
    ],

    // Hard ceiling on tokens generated per assistant turn.
    'max_tokens' => (int) env('ANTHROPIC_MAX_TOKENS', 4096),

    // Safety cap on tool-use round trips per user message.
    'max_tool_iterations' => (int) env('ANTHROPIC_MAX_TOOL_ITERATIONS', 8),

    // How many prior messages of a conversation to replay as context.
    'history_limit' => (int) env('ANTHROPIC_HISTORY_LIMIT', 20),

    // Optional plan gate. Empty = assistant available to every authenticated
    // user (recommended — it helps trial users learn the app and convert).
    // Set to a plan slug (e.g. "growth") to restrict the assistant to that tier
    // or higher.
    'required_plan' => env('ANTHROPIC_REQUIRED_PLAN', ''),

    // Rate limiting on the send endpoint is applied inline on its route as
    // `throttle:20,1` (20 requests/minute per user) — see routes/api.php.

    // Plan ranking used for the optional plan gate above.
    'plan_ranks' => [
        'basic' => 1,
        'growth' => 2,
    ],

    /*
    |--------------------------------------------------------------------------
    | Monthly usage quota per plan (assistant messages per calendar month)
    |--------------------------------------------------------------------------
    | Caps cost and turns the assistant into a plan differentiator. A plan not
    | listed here, or a value of 0, means unlimited. Tune the numbers freely.
    */
    'quotas' => [
        'basic' => (int) env('ANTHROPIC_QUOTA_BASIC', 100),
        'growth' => (int) env('ANTHROPIC_QUOTA_GROWTH', 1000),
    ],

];
