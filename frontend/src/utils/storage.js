/**
 * Auth storage helper.
 *
 * "Keep me signed in" → localStorage  (persists after browser close)
 * Not checked          → sessionStorage (cleared when browser closes)
 *
 * A small flag `auth_persist` in localStorage tracks which mode was used
 * so we always know where to find the token on page reload.
 */

const AUTH_TOKEN_KEY = 'auth_token'
const USER_DATA_KEY = 'user_data'
const PERSIST_FLAG = 'auth_persist' // "1" = localStorage, absent = sessionStorage

function getStorage() {
  return localStorage.getItem(PERSIST_FLAG) === '1' ? localStorage : sessionStorage
}

export function setAuthData(token, userData, persist = false) {
  // Clear both storages first to avoid stale data
  clearAuthData()

  if (persist) {
    localStorage.setItem(PERSIST_FLAG, '1')
    localStorage.setItem(AUTH_TOKEN_KEY, token)
    localStorage.setItem(USER_DATA_KEY, JSON.stringify(userData))
  } else {
    localStorage.removeItem(PERSIST_FLAG)
    sessionStorage.setItem(AUTH_TOKEN_KEY, token)
    sessionStorage.setItem(USER_DATA_KEY, JSON.stringify(userData))
  }
}

export function getAuthToken() {
  return getStorage().getItem(AUTH_TOKEN_KEY)
}

export function getStoredUser() {
  const raw = getStorage().getItem(USER_DATA_KEY)
  if (!raw) return null
  try { return JSON.parse(raw) } catch { return null }
}

export function updateStoredUser(userData) {
  getStorage().setItem(USER_DATA_KEY, JSON.stringify(userData))
}

export function clearAuthData() {
  localStorage.removeItem(AUTH_TOKEN_KEY)
  localStorage.removeItem(USER_DATA_KEY)
  localStorage.removeItem(PERSIST_FLAG)
  sessionStorage.removeItem(AUTH_TOKEN_KEY)
  sessionStorage.removeItem(USER_DATA_KEY)
}

export function isPersistent() {
  return localStorage.getItem(PERSIST_FLAG) === '1'
}
