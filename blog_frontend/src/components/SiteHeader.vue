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

        <a
          :href="rssUrl"
          target="_blank"
          rel="noopener noreferrer"
          class="theme-toggle"
          :title="`RSS (${i18nState.locale.toUpperCase()})`"
          :aria-label="`RSS Feed (${i18nState.locale.toUpperCase()})`"
          style="text-decoration: none"
        >
          <AppIcon name="rss" />
        </a>

        <button
          type="button"
          class="theme-toggle"
          :aria-label="themeState.theme === 'dark' ? 'Switch to light mode' : 'Switch to dark mode'"
          @click="toggleTheme"
        >
          <AppIcon :name="themeState.theme === 'dark' ? 'sun' : 'moon'" />
        </button>

        <button
          type="button"
          class="mobile-menu-toggle"
          aria-label="Toggle mobile menu"
          @click="menuOpen = !menuOpen"
        >
          <AppIcon :name="menuOpen ? 'times' : 'bars'" />
        </button>
      </div>
    </nav>
  </header>
</template>

<script setup>
import { computed, ref } from 'vue';
import { i18nState, setLocale, t } from '../i18n/messages';
import { themeState, toggleTheme } from '../composables/theme';
import AppIcon from './AppIcon.vue';

const menuOpen = ref(false);
const rssUrl = computed(() => {
  const lang = ['pt', 'en', 'es'].includes(i18nState.locale) ? i18nState.locale : 'en';
  return `/rss/${lang}.xml`;
});
</script>
