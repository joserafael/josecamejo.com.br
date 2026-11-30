import { reactive } from 'vue';
import { api } from '../services/api';

const TOKEN_KEY = 'blog_admin_token';
const USER_KEY = 'blog_admin_user';

export const authState = reactive({
  token: localStorage.getItem(TOKEN_KEY) || '',
  user: (() => {
    try {
      return JSON.parse(localStorage.getItem(USER_KEY) || 'null');
    } catch {
      return null;
    }
  })(),
});

export function isAuthenticated() {
  return Boolean(authState.token);
}

export function setSession(token, user) {
  authState.token = token;
  authState.user = user;
  localStorage.setItem(TOKEN_KEY, token);
  localStorage.setItem(USER_KEY, JSON.stringify(user));
}

export function updateStoredUser(user) {
  authState.user = user;
  localStorage.setItem(USER_KEY, JSON.stringify(user));
}

export function clearSession() {
  authState.token = '';
  authState.user = null;
  localStorage.removeItem(TOKEN_KEY);
  localStorage.removeItem(USER_KEY);
}

export async function loginAdmin(email, password) {
  const res = await api.login({ email, password, device_name: 'admin-dashboard' });
  if (!res.user?.is_admin) {
    throw new Error('Acesso restrito a administradores.');
  }
  setSession(res.token, res.user);
  return res.user;
}

export async function logoutAdmin() {
  try {
    if (authState.token) {
      await api.logout();
    }
  } catch {
    // ignore network errors on logout
  } finally {
    clearSession();
  }
}
