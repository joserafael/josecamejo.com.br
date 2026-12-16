<template>
  <div class="admin-shell">
    <aside class="admin-sidebar" :class="{ open: sidebarOpen }">
      <div>
        <div class="admin-sidebar-brand">
          <RouterLink to="/admin" class="brand">
            <span class="brand-mark">JC</span>
            <span>Blog Admin</span>
          </RouterLink>
          <button
            v-if="sidebarOpen"
            type="button"
            class="theme-toggle"
            @click="sidebarOpen = false"
          >
            <i class="fas fa-times"></i>
          </button>
        </div>

        <nav class="admin-nav" @click="sidebarOpen = false">
          <RouterLink to="/admin" class="admin-nav-link">
            <span class="admin-nav-link-left">
              <i class="fas fa-chart-line"></i>
              <span>Visão Geral</span>
            </span>
          </RouterLink>

          <RouterLink to="/admin/analytics" class="admin-nav-link">
            <span class="admin-nav-link-left">
              <i class="fas fa-chart-bar"></i>
              <span>Estatísticas</span>
            </span>
          </RouterLink>

          <RouterLink to="/admin/posts" class="admin-nav-link">
            <span class="admin-nav-link-left">
              <i class="fas fa-file-alt"></i>
              <span>Posts</span>
            </span>
          </RouterLink>

          <RouterLink to="/admin/categories" class="admin-nav-link">
            <span class="admin-nav-link-left">
              <i class="fas fa-folder-open"></i>
              <span>Categorias</span>
            </span>
          </RouterLink>

          <RouterLink to="/admin/tags" class="admin-nav-link">
            <span class="admin-nav-link-left">
              <i class="fas fa-tags"></i>
              <span>Tags</span>
            </span>
          </RouterLink>

          <RouterLink to="/admin/media" class="admin-nav-link">
            <span class="admin-nav-link-left">
              <i class="fas fa-photo-video"></i>
              <span>Mídia</span>
            </span>
          </RouterLink>

          <RouterLink to="/admin/comments" class="admin-nav-link">
            <span class="admin-nav-link-left">
              <i class="fas fa-comments"></i>
              <span>Comentários</span>
            </span>
          </RouterLink>

          <RouterLink to="/admin/messages" class="admin-nav-link">
            <span class="admin-nav-link-left">
              <i class="fas fa-inbox"></i>
              <span>Mensagens</span>
            </span>
          </RouterLink>

          <RouterLink to="/admin/nfse" class="admin-nav-link">
            <span class="admin-nav-link-left">
              <i class="fas fa-file-invoice-dollar"></i>
              <span>{{ t('nfse_nav') }}</span>
            </span>
          </RouterLink>

          <RouterLink to="/admin/account" class="admin-nav-link">
            <span class="admin-nav-link-left">
              <i class="fas fa-user-shield"></i>
              <span>Minha Conta</span>
            </span>
          </RouterLink>
        </nav>
      </div>

      <div class="admin-sidebar-footer">
        <div v-if="authState.user" class="admin-user-box">
          <span class="admin-user-name">{{ authState.user.name }}</span>
          <span class="admin-user-email">{{ authState.user.email }}</span>
        </div>

        <div style="display: flex; gap: 8px">
          <RouterLink to="/" class="btn btn-secondary btn-sm" style="flex: 1">
            <i class="fas fa-external-link-alt"></i> Site
          </RouterLink>
          <button type="button" class="btn btn-danger btn-sm" @click="handleLogout">
            <i class="fas fa-sign-out-alt"></i> Sair
          </button>
        </div>
      </div>
    </aside>

    <div class="admin-main">
      <header class="admin-topbar">
        <div style="display: flex; align-items: center; gap: 12px">
          <button
            type="button"
            class="mobile-menu-toggle"
            style="display: inline-flex"
            aria-label="Menu"
            @click="sidebarOpen = !sidebarOpen"
          >
            <i class="fas fa-bars"></i>
          </button>
          <span style="font-family: var(--font-mono); font-size: 0.8rem; color: var(--text-faint)">
            {{ route.meta.title || 'Dashboard' }}
          </span>
        </div>

        <div style="display: flex; align-items: center; gap: 10px">
          <div class="lang-switch" role="group" aria-label="Language">
            <button
              v-for="lang in ['pt', 'en', 'es']"
              :key="lang"
              type="button"
              class="lang-btn"
              :class="{ active: i18nState.locale === lang }"
              @click="setLocale(lang)"
            >
              {{ lang.toUpperCase() }}
            </button>
          </div>
          <RouterLink to="/admin/posts" class="btn btn-primary btn-sm">
            <i class="fas fa-plus"></i> Novo Post
          </RouterLink>
          <button type="button" class="theme-toggle" @click="toggleTheme">
            <i :class="themeState.theme === 'dark' ? 'fas fa-sun' : 'fas fa-moon'"></i>
          </button>
        </div>
      </header>

      <main class="admin-content">
        <RouterView />
      </main>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue';
import { useRoute, useRouter } from 'vue-router';
import { authState, logoutAdmin } from '../../composables/auth';
import { themeState, toggleTheme } from '../../composables/theme';
import { i18nState, setLocale, t } from '../../i18n/messages';

const route = useRoute();
const router = useRouter();
const sidebarOpen = ref(false);

async function handleLogout() {
  await logoutAdmin();
  router.push('/admin/login');
}
</script>
