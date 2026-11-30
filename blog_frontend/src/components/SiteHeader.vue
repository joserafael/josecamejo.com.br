<template>
  <header class="header">
    <nav class="nav container">
      <RouterLink to="/" class="brand">
        <span class="brand-mark">JC</span>
        <span>José Camejo</span>
      </RouterLink>

      <ul class="nav-links" :class="{ active: menuOpen }" @click="menuOpen = false">
        <li><RouterLink :to="{ path: '/', hash: '#home' }">{{ t('home') }}</RouterLink></li>
        <li><RouterLink :to="{ path: '/', hash: '#about' }">{{ t('about') }}</RouterLink></li>
        <li><RouterLink :to="{ path: '/', hash: '#skills' }">{{ t('skills') }}</RouterLink></li>
        <li><RouterLink :to="{ path: '/', hash: '#ai' }">IA</RouterLink></li>
        <li><RouterLink :to="{ path: '/', hash: '#contact' }">{{ t('contact') }}</RouterLink></li>
        <li><RouterLink to="/blog">{{ t('blog') }}</RouterLink></li>
      </ul>

      <div class="nav-controls">
        <div class="lang-switcher" role="group" aria-label="Language">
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

        <button
          type="button"
          class="theme-toggle"
          :aria-label="themeState.theme === 'dark' ? 'Switch to light mode' : 'Switch to dark mode'"
          @click="toggleTheme"
        >
          <i :class="themeState.theme === 'dark' ? 'fas fa-sun' : 'fas fa-moon'"></i>
        </button>

        <button
          type="button"
          class="mobile-menu-toggle"
          aria-label="Toggle mobile menu"
          @click="menuOpen = !menuOpen"
        >
          <i :class="menuOpen ? 'fas fa-times' : 'fas fa-bars'"></i>
        </button>
      </div>
    </nav>
  </header>
</template>

<script setup>
import { ref } from 'vue';
import { i18nState, setLocale, t } from '../i18n/messages';
import { themeState, toggleTheme } from '../composables/theme';

const menuOpen = ref(false);
</script>
