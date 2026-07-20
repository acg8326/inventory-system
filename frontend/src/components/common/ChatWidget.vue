<template>
  <div class="chat-widget">
    <!-- Floating toggle button -->
    <button
      class="chat-fab"
      :class="{ 'is-open': isOpen }"
      type="button"
      :aria-label="isOpen ? 'Close assistant' : 'Open assistant'"
      @click="togglePanel"
    >
      <span class="chat-fab-icon">
        <i :class="isOpen ? 'bi bi-x-lg' : 'bi bi-stars'"></i>
      </span>
    </button>

    <!-- Chat panel -->
    <transition name="chat-pop">
      <div v-if="isOpen" class="chat-panel" role="dialog" aria-label="GoSevia assistant">
        <!-- Header -->
        <div class="chat-header">
          <div class="chat-id">
            <div class="chat-avatar"><i class="bi bi-stars"></i></div>
            <div class="chat-id-text">
              <span class="chat-title">GoSevia Assistant</span>
              <span class="chat-subtitle"><span class="chat-dot"></span> Online</span>
            </div>
          </div>
          <div class="chat-actions">
            <button
              class="chat-header-btn"
              type="button"
              :title="view === 'history' ? 'Back to chat' : 'Chat history'"
              @click="toggleHistory"
            >
              <i :class="view === 'history' ? 'bi bi-chat-left-text' : 'bi bi-clock-history'"></i>
            </button>
            <button
              class="chat-header-btn"
              type="button"
              title="New chat"
              @click="resetConversation"
            >
              <i class="bi bi-pencil-square"></i>
            </button>
          </div>
        </div>

        <!-- History view -->
        <div v-if="view === 'history'" class="chat-body">
          <div v-if="loadingHistory" class="text-center text-muted py-4">
            <span class="spinner-border spinner-border-sm"></span>
          </div>
          <div v-else-if="!conversations.length" class="chat-empty">
            <div class="chat-empty-badge"><i class="bi bi-clock-history"></i></div>
            <p class="text-muted small mb-0">No past conversations yet.</p>
          </div>
          <ul v-else class="chat-history-list">
            <li
              v-for="c in conversations"
              :key="c.id"
              class="chat-history-item"
              @click="openConversation(c.id)"
            >
              <div class="chat-history-text">
                <i class="bi bi-chat-left-dots me-2"></i>
                <span>{{ c.title || 'Conversation' }}</span>
              </div>
              <button
                class="chat-history-del"
                type="button"
                title="Delete"
                @click.stop="removeConversation(c.id)"
              >
                <i class="bi bi-trash"></i>
              </button>
            </li>
          </ul>
        </div>

        <!-- Chat view -->
        <template v-else>
          <div ref="scrollArea" class="chat-body">
            <div v-if="!messages.length" class="chat-empty">
              <div class="chat-empty-badge"><i class="bi bi-stars"></i></div>
              <p class="mb-1 chat-empty-title">How can I help?</p>
              <p class="text-muted small mb-3">Ask about your invoices, clients, inventory, revenue, or how to use GoSevia.</p>
              <div class="chat-suggestions">
                <button
                  v-for="s in suggestions"
                  :key="s"
                  class="chat-suggestion"
                  type="button"
                  @click="sendSuggestion(s)"
                >
                  <i class="bi bi-arrow-right-short"></i>
                  <span>{{ s }}</span>
                </button>
              </div>
              <p v-if="usage && !usage.unlimited" class="chat-usage">
                {{ usage.used }} of {{ usage.limit }} messages used this month
              </p>
            </div>

            <div
              v-for="(m, i) in messages"
              :key="i"
              class="chat-msg"
              :class="m.role === 'user' ? 'chat-msg-user' : 'chat-msg-assistant'"
            >
              <div class="chat-bubble">
                <template v-if="m.content">{{ m.content }}</template>
                <template v-else>
                  <span v-if="statusText" class="chat-status">{{ statusText }}</span>
                  <span v-else class="chat-typing"><span></span><span></span><span></span></span>
                </template>
              </div>
            </div>

            <div v-if="error" class="chat-error">
              <i class="bi bi-exclamation-circle me-1"></i>{{ error }}
            </div>
          </div>

          <form class="chat-input" @submit.prevent="send">
            <textarea
              ref="inputEl"
              v-model="draft"
              class="chat-textarea"
              rows="1"
              placeholder="Ask a question…"
              :disabled="loading"
              @keydown.enter.exact.prevent="send"
            ></textarea>
            <button
              class="chat-send-btn"
              type="submit"
              :disabled="loading || !draft.trim()"
              aria-label="Send"
            >
              <i class="bi bi-arrow-up"></i>
            </button>
          </form>
        </template>
      </div>
    </transition>
  </div>
</template>

<script setup>
import { ref, reactive, nextTick } from 'vue'
import apiService from '../../services/api.js'

const isOpen = ref(false)
const view = ref('chat') // 'chat' | 'history'
const messages = ref([])
const draft = ref('')
const loading = ref(false)
const statusText = ref('')
const error = ref('')
const conversationId = ref(null)

const conversations = ref([])
const loadingHistory = ref(false)
const usage = ref(null)

const scrollArea = ref(null)
const inputEl = ref(null)

const suggestions = [
  'How is my business doing?',
  'Which invoices are overdue?',
  'How do I create an invoice?'
]

function togglePanel() {
  isOpen.value = !isOpen.value
  if (isOpen.value) {
    loadUsage()
    if (view.value === 'chat') nextTick(() => inputEl.value?.focus())
  }
}

async function loadUsage() {
  try {
    usage.value = await apiService.getChatUsage()
  } catch {
    usage.value = null
  }
}

async function toggleHistory() {
  if (view.value === 'history') {
    view.value = 'chat'
    return
  }
  view.value = 'history'
  loadingHistory.value = true
  try {
    conversations.value = await apiService.getChatConversations()
  } catch {
    conversations.value = []
  } finally {
    loadingHistory.value = false
  }
}

function resetConversation() {
  messages.value = []
  conversationId.value = null
  error.value = ''
  draft.value = ''
  view.value = 'chat'
  nextTick(() => inputEl.value?.focus())
}

async function openConversation(id) {
  view.value = 'chat'
  error.value = ''
  loading.value = true
  try {
    const data = await apiService.getChatConversation(id)
    conversationId.value = data.id
    messages.value = (data.messages || []).map(m => ({ role: m.role, content: m.content }))
  } catch {
    error.value = 'Could not load that conversation.'
  } finally {
    loading.value = false
    await scrollToBottom()
  }
}

async function removeConversation(id) {
  try {
    await apiService.deleteChatConversation(id)
    conversations.value = conversations.value.filter(c => c.id !== id)
    if (conversationId.value === id) resetConversation()
  } catch {
    /* ignore */
  }
}

function sendSuggestion(text) {
  draft.value = text
  send()
}

async function scrollToBottom() {
  await nextTick()
  if (scrollArea.value) {
    scrollArea.value.scrollTop = scrollArea.value.scrollHeight
  }
}

async function send() {
  const text = draft.value.trim()
  if (!text || loading.value) return

  error.value = ''
  statusText.value = ''
  messages.value.push({ role: 'user', content: text })
  // Placeholder assistant bubble that fills in as deltas stream in.
  const assistant = reactive({ role: 'assistant', content: '' })
  messages.value.push(assistant)
  draft.value = ''
  loading.value = true
  await scrollToBottom()

  try {
    await apiService.streamChatMessage(text, conversationId.value, {
      onStart: (d) => { if (d.conversation_id) conversationId.value = d.conversation_id },
      onStatus: (d) => { statusText.value = d.text || '' },
      onDelta: (d) => { assistant.content += d.text || ''; statusText.value = ''; scrollToBottom() },
      onError: (d) => { error.value = d.message || 'The assistant could not respond.' }
    })
  } catch (e) {
    if (e.status === 429) {
      error.value = 'You\'re sending messages too quickly. Please wait a moment and try again.'
    } else {
      error.value = e.message || 'Sorry, I could not respond just now. Please try again.'
    }
  } finally {
    loading.value = false
    statusText.value = ''
    // Drop the empty placeholder if nothing came back (an error occurred).
    if (!assistant.content) {
      const idx = messages.value.indexOf(assistant)
      if (idx !== -1) messages.value.splice(idx, 1)
    }
    loadUsage()
    await scrollToBottom()
    inputEl.value?.focus()
  }
}
</script>

<style scoped>
/* Brand tokens (with fallbacks) */
.chat-widget {
  --c-coral: #ff6b5f;
  --c-coral-strong: #ff4d3e;
  --c-dark: #0f172a;
  --c-border: #e9edf3;
  --c-grad: linear-gradient(135deg, #ff7d6e 0%, #ff4d3e 100%);

  position: fixed;
  bottom: 1.5rem;
  right: 1.5rem;
  z-index: 1080;
  font-family: inherit;
}

/* ── Floating action button ───────────────────────────────── */
.chat-fab {
  position: relative;
  width: 3.75rem;
  height: 3.75rem;
  border: none;
  border-radius: 50%;
  background: var(--c-grad);
  color: #fff;
  cursor: pointer;
  display: flex;
  align-items: center;
  justify-content: center;
  margin-left: auto;
  box-shadow: 0 10px 24px rgba(255, 77, 62, 0.38), 0 4px 8px rgba(15, 23, 42, 0.12);
  animation: chat-float 3.2s ease-in-out infinite;
  transition: transform 0.25s cubic-bezier(0.34, 1.56, 0.64, 1), box-shadow 0.25s ease, background 0.3s ease;
}
/* Pulsing attention ring (only while closed) */
.chat-fab::after {
  content: '';
  position: absolute;
  inset: 0;
  border-radius: 50%;
  background: var(--c-coral);
  z-index: -1;
  animation: chat-pulse-ring 2.4s ease-out infinite;
}
.chat-fab.is-open {
  background: var(--c-dark);
  animation: none;
  box-shadow: 0 8px 20px rgba(15, 23, 42, 0.3);
}
.chat-fab.is-open::after { animation: none; }
.chat-fab:hover {
  transform: scale(1.08) translateY(-2px);
  box-shadow: 0 14px 30px rgba(255, 77, 62, 0.45);
  animation-play-state: paused;
}
.chat-fab:active { transform: scale(0.96); }

.chat-fab-icon {
  display: flex;
  font-size: 1.5rem;
  transition: transform 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
}
.chat-fab:hover .chat-fab-icon { transform: rotate(8deg) scale(1.05); }
.chat-fab.is-open .chat-fab-icon { transform: rotate(90deg); font-size: 1.25rem; }

@keyframes chat-float {
  0%, 100% { transform: translateY(0); }
  50% { transform: translateY(-5px); }
}
@keyframes chat-pulse-ring {
  0% { transform: scale(0.95); opacity: 0.55; }
  70% { opacity: 0; }
  100% { transform: scale(1.7); opacity: 0; }
}

/* ── Panel ────────────────────────────────────────────────── */
.chat-panel {
  position: absolute;
  bottom: 4.75rem;
  right: 0;
  width: min(390px, calc(100vw - 2rem));
  height: min(600px, calc(100vh - 7.5rem));
  background: #fff;
  border-radius: 20px;
  box-shadow: 0 24px 60px rgba(15, 23, 42, 0.22), 0 4px 12px rgba(15, 23, 42, 0.08);
  display: flex;
  flex-direction: column;
  overflow: hidden;
  border: 1px solid rgba(255, 255, 255, 0.6);
}

/* Header */
.chat-header {
  position: relative;
  background: var(--c-grad);
  color: #fff;
  padding: 0.9rem 1rem;
  display: flex;
  align-items: center;
  justify-content: space-between;
}
.chat-id { display: flex; align-items: center; gap: 0.65rem; }
.chat-avatar {
  width: 2.25rem;
  height: 2.25rem;
  border-radius: 50%;
  background: rgba(255, 255, 255, 0.22);
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.05rem;
  backdrop-filter: blur(4px);
}
.chat-id-text { display: flex; flex-direction: column; line-height: 1.2; }
.chat-title { font-weight: 700; font-size: 0.95rem; }
.chat-subtitle {
  font-size: 0.72rem;
  opacity: 0.9;
  display: flex;
  align-items: center;
  gap: 0.3rem;
}
.chat-dot {
  width: 7px;
  height: 7px;
  border-radius: 50%;
  background: #6ee7b7;
  box-shadow: 0 0 0 0 rgba(110, 231, 183, 0.7);
  animation: chat-dot-pulse 2s infinite;
}
@keyframes chat-dot-pulse {
  0% { box-shadow: 0 0 0 0 rgba(110, 231, 183, 0.6); }
  70% { box-shadow: 0 0 0 6px rgba(110, 231, 183, 0); }
  100% { box-shadow: 0 0 0 0 rgba(110, 231, 183, 0); }
}
.chat-actions { display: flex; align-items: center; gap: 0.25rem; }
.chat-header-btn {
  width: 2rem;
  height: 2rem;
  border: none;
  border-radius: 50%;
  background: transparent;
  color: rgba(255, 255, 255, 0.9);
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  transition: background 0.15s ease, transform 0.15s ease;
}
.chat-header-btn:hover { background: rgba(255, 255, 255, 0.2); transform: translateY(-1px); }

/* Body */
.chat-body {
  flex: 1;
  overflow-y: auto;
  padding: 1rem;
  background: linear-gradient(180deg, #fbfcfe 0%, #f4f6fa 100%);
}
.chat-body::-webkit-scrollbar { width: 6px; }
.chat-body::-webkit-scrollbar-thumb { background: #d7dde6; border-radius: 999px; }
.chat-body::-webkit-scrollbar-track { background: transparent; }

/* Empty state */
.chat-empty { text-align: center; padding: 1.75rem 0.5rem; }
.chat-empty-badge {
  width: 3.25rem;
  height: 3.25rem;
  margin: 0 auto 0.75rem;
  border-radius: 50%;
  background: var(--c-grad);
  color: #fff;
  display: flex;
  align-items: center;
  justify-content: center;
  font-size: 1.4rem;
  box-shadow: 0 8px 18px rgba(255, 77, 62, 0.32);
}
.chat-empty-title { font-weight: 700; color: var(--c-dark); }
.chat-usage { margin-top: 0.9rem; font-size: 0.72rem; color: #94a3b8; }
.chat-suggestions { display: flex; flex-direction: column; gap: 0.5rem; margin-top: 0.25rem; }
.chat-suggestion {
  display: flex;
  align-items: center;
  gap: 0.35rem;
  text-align: left;
  background: #fff;
  border: 1px solid var(--c-border);
  border-radius: 12px;
  padding: 0.55rem 0.8rem;
  font-size: 0.85rem;
  color: #334155;
  cursor: pointer;
  transition: border-color 0.15s ease, transform 0.15s ease, box-shadow 0.15s ease;
}
.chat-suggestion i { color: var(--c-coral-strong); font-size: 1.1rem; }
.chat-suggestion:hover {
  border-color: var(--c-coral);
  transform: translateY(-1px);
  box-shadow: 0 6px 16px rgba(255, 77, 62, 0.14);
}

/* History list */
.chat-history-list { list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; gap: 0.25rem; }
.chat-history-item {
  display: flex;
  align-items: center;
  justify-content: space-between;
  padding: 0.6rem 0.75rem;
  border-radius: 12px;
  cursor: pointer;
  transition: background 0.15s ease;
}
.chat-history-item:hover { background: #fff; box-shadow: 0 2px 8px rgba(15, 23, 42, 0.06); }
.chat-history-text { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-size: 0.88rem; color: #334155; }
.chat-history-text i { color: var(--c-coral-strong); }
.chat-history-del {
  border: none;
  background: transparent;
  color: #c2cad6;
  padding: 0.15rem 0.4rem;
  border-radius: 8px;
  cursor: pointer;
  transition: color 0.15s ease, background 0.15s ease;
}
.chat-history-del:hover { color: var(--c-coral-strong); background: rgba(255, 77, 62, 0.08); }

/* Messages */
.chat-msg { display: flex; margin-bottom: 0.55rem; animation: chat-msg-in 0.28s ease both; }
.chat-msg-user { justify-content: flex-end; }
.chat-msg-assistant { justify-content: flex-start; }
@keyframes chat-msg-in {
  from { opacity: 0; transform: translateY(8px); }
  to { opacity: 1; transform: translateY(0); }
}
.chat-bubble {
  max-width: 82%;
  padding: 0.6rem 0.85rem;
  border-radius: 16px;
  font-size: 0.9rem;
  line-height: 1.5;
  white-space: pre-wrap;
  word-wrap: break-word;
}
.chat-msg-user .chat-bubble {
  background: var(--c-grad);
  color: #fff;
  border-bottom-right-radius: 5px;
  box-shadow: 0 4px 12px rgba(255, 77, 62, 0.22);
}
.chat-msg-assistant .chat-bubble {
  background: #fff;
  color: #1e293b;
  border: 1px solid var(--c-border);
  border-bottom-left-radius: 5px;
  box-shadow: 0 2px 8px rgba(15, 23, 42, 0.05);
}

/* Live status + typing */
.chat-status { font-size: 0.85rem; color: #64748b; font-style: italic; }
.chat-typing { display: inline-flex; gap: 5px; align-items: center; padding: 0.1rem 0; }
.chat-typing span {
  width: 7px;
  height: 7px;
  border-radius: 50%;
  background: var(--c-coral);
  animation: chat-blink 1.2s infinite both;
}
.chat-typing span:nth-child(2) { animation-delay: 0.2s; }
.chat-typing span:nth-child(3) { animation-delay: 0.4s; }
@keyframes chat-blink {
  0%, 80%, 100% { opacity: 0.25; transform: translateY(0); }
  40% { opacity: 1; transform: translateY(-2px); }
}

.chat-error {
  font-size: 0.82rem;
  color: var(--c-coral-strong);
  background: rgba(255, 77, 62, 0.08);
  border-radius: 10px;
  padding: 0.5rem 0.7rem;
  margin-top: 0.25rem;
}

/* Input */
.chat-input {
  display: flex;
  align-items: flex-end;
  gap: 0.5rem;
  padding: 0.75rem;
  border-top: 1px solid var(--c-border);
  background: #fff;
}
.chat-textarea {
  flex: 1;
  resize: none;
  border: 1px solid var(--c-border);
  border-radius: 14px;
  padding: 0.6rem 0.85rem;
  font-size: 0.9rem;
  line-height: 1.4;
  max-height: 96px;
  outline: none;
  transition: border-color 0.15s ease, box-shadow 0.15s ease;
}
.chat-textarea:focus {
  border-color: var(--c-coral);
  box-shadow: 0 0 0 3px rgba(255, 107, 95, 0.15);
}
.chat-send-btn {
  flex: 0 0 auto;
  width: 2.5rem;
  height: 2.5rem;
  border: none;
  border-radius: 50%;
  background: var(--c-grad);
  color: #fff;
  font-size: 1.1rem;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  transition: transform 0.15s ease, box-shadow 0.15s ease, opacity 0.15s ease;
  box-shadow: 0 4px 12px rgba(255, 77, 62, 0.3);
}
.chat-send-btn:hover:not(:disabled) { transform: scale(1.08); }
.chat-send-btn:disabled { opacity: 0.4; cursor: default; box-shadow: none; }

/* Panel open/close — spring */
.chat-pop-enter-active { transition: opacity 0.25s ease, transform 0.32s cubic-bezier(0.34, 1.56, 0.64, 1); transform-origin: bottom right; }
.chat-pop-leave-active { transition: opacity 0.18s ease, transform 0.18s ease; transform-origin: bottom right; }
.chat-pop-enter-from, .chat-pop-leave-to { opacity: 0; transform: scale(0.85) translateY(16px); }

@media (max-width: 576px) {
  .chat-widget { bottom: 1rem; right: 1rem; }
  .chat-panel { width: calc(100vw - 2rem); height: calc(100vh - 6.5rem); }
}

@media (prefers-reduced-motion: reduce) {
  .chat-fab, .chat-fab::after, .chat-dot, .chat-msg { animation: none; }
}
</style>
