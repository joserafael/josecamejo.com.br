<template>
  <div class="admin-login-page">
    <div class="admin-login-card">
      <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px">
        <RouterLink to="/" class="brand">
          <span class="brand-mark">JC</span>
          <span>Blog Admin</span>
        </RouterLink>

        <button type="button" class="theme-toggle" @click="toggleTheme">
          <i :class="themeState.theme === 'dark' ? 'fas fa-sun' : 'fas fa-moon'"></i>
        </button>
      </div>

      <h1 style="font-size: 1.5rem; font-weight: 800; letter-spacing: -0.02em; margin-bottom: 6px">
        Entrar no Painel
      </h1>
      <p style="color: var(--text-muted); font-size: 0.92rem; margin-bottom: 24px">
        Acesse para gerenciar posts, comentários, mídia e mensagens.
      </p>

      <div v-if="error" class="alert alert-error">
        <i class="fas fa-exclamation-circle"></i>
        <span>{{ error }}</span>
      </div>

      <form class="form-grid" @submit.prevent="handleLogin">
        <div class="form-group">
          <label for="admin-email">E-mail</label>
          <input
            id="admin-email"
            v-model="email"
            type="email"
            required
            placeholder="admin@blog.local"
          />
        </div>

        <div class="form-group">
          <label for="admin-password">Senha</label>
          <input
            id="admin-password"
            v-model="password"
            type="password"
            required
            placeholder="••••••••"
          />
        </div>

        <button type="submit" class="btn btn-primary" :disabled="loading" style="width: 100%">
          <i class="fas fa-sign-in-alt"></i>
          <span>{{ loading ? 'Entrando...' : 'Entrar' }}</span>
        </button>
      </form>

      <div style="margin-top: 20px; text-align: center">
        <RouterLink to="/" style="font-size: 0.86rem; color: var(--text-muted); text-decoration: none">
          <i class="fas fa-arrow-left"></i> Voltar para o site
        </RouterLink>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import { loginAdmin } from '../../composables/auth';
import { themeState, toggleTheme } from '../../composables/theme';

const router = useRouter();
const email = ref('');
const password = ref('');
const loading = ref(false);
const error = ref('');

async function handleLogin() {
  loading.value = true;
  error.value = '';
  try {
    await loginAdmin(email.value, password.value);
    router.push('/admin');
  } catch (err) {
    error.value = err.message || 'Credenciais inválidas.';
  } finally {
    loading.value = false;
  }
}
</script>
