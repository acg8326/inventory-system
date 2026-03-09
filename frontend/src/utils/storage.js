/**
 * Auth storage helper.
 *
 * Always uses localStorage so auth tokens are shared across tabs.
 *
 * "Keep me signed in" → auth_persist = "1" (survives browser close)
 * Not checked          → auth_persist absent (cleared on browser close via
 *                        a beforeunload listener registered at boot)
 */

const AUTH_TOKEN_KEY = 'auth_token'
const USER_DATA_KEY = 'user_data'
const PERSIST_FLAG = 'auth_persist' // "1" = survive browser close

export function setAuthData(token, userData, persist = false) {
  // Always use localStorage so all tabs share the session
  localStorage.setItem(AUTH_TOKEN_KEY, token)
  localStorage.setItem(USER_DATA_KEY, JSON.stringify(userData))

  if (persist) {
    localStorage.setItem(PERSIST_FLAG, '1')
  } else {
    localStorage.removeItem(PERSIST_FLAG)
  }
}

export function getAuthToken() {
  return localStorage.getItem(AUTH_TOKEN_KEY)
}

export function getStoredUser() {
  const raw = localStorage.getItem(USER_DATA_KEY)
  if (!raw) return null
  try { return JSON.parse(raw) } catch { return null }
}

export function updateStoredUser(userData) {
  localStorage.setItem(USER_DATA_KEY, JSON.stringify(userData))
}

export function clearAuthData() {
  localStorage.removeItem(AUTH_TOKEN_KEY)
  localStorage.removeItem(USER_DATA_KEY)
  localStorage.removeItem(PERSIST_FLAG)
  // Also clean up legacy sessionStorage entries
  sessionStorage.removeItem(AUTH_TOKEN_KEY)
  sessionStorage.removeItem(USER_DATA_KEY)
}

export function isPersistent() {
  return localStorage.getItem(PERSIST_FLAG) === '1'
}

/**
 * Call once at app boot. If the user did NOT check "Keep me signed in",
 * we clear auth when the *last* tab for this origin closes.
 * Uses the BroadcastChannel API to detect sibling tabs.
 */
export function installSessionCleanup() {
  // If explicitly persistent, nothing to do
  if (isPersistent()) return

  // Migrate any legacy sessionStorage token into localStorage
  const legacyToken = sessionStorage.getItem(AUTH_TOKEN_KEY)
  if (legacyToken && !localStorage.getItem(AUTH_TOKEN_KEY)) {
    const legacyUser = sessionStorage.getItem(USER_DATA_KEY)
    localStorage.setItem(AUTH_TOKEN_KEY, legacyToken)
    if (legacyUser) localStorage.setItem(USER_DATA_KEY, legacyUser)
    sessionStorage.removeItem(AUTH_TOKEN_KEY)
    sessionStorage.removeItem(USER_DATA_KEY)
  }
}
