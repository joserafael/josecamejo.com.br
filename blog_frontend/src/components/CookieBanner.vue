<template>
  <div v-if="visible" class="cookie-banner" role="dialog" aria-live="polite" aria-label="Cookie consent">
    <div class="cookie-banner-inner">
      <div class="cookie-banner-text">
        <AppIcon name="cookie-bite" class="cookie-icon" />
        <p>
          {{ t('cookie_banner_text') }}
          <RouterLink to="/privacy-policy" class="cookie-link">
            {{ t('privacy_policy') }}
          </RouterLink>.
        </p>
      </div>
      <div class="cookie-banner-actions">
        <button type="button" class="btn btn-secondary btn-sm" @click="choose('rejected')">
          {{ t('cookie_reject') }}
        </button>
        <button type="button" class="btn btn-primary btn-sm" @click="choose('accepted')">
          {{ t('cookie_accept') }}
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { onMounted, onUnmounted, ref } from 'vue';
import { t } from '../i18n/messages';
import AppIcon from './AppIcon.vue';

const STORAGE_KEY = 'blog_cookie_consent';
const visible = ref(false);

function syncVisibility() {
  const saved = localStorage.getItem(STORAGE_KEY);
  visible.value = saved !== 'accepted' && saved !== 'rejected';
}

function choose(value) {
  localStorage.setItem(STORAGE_KEY, value);
  visible.value = false;
  window.dispatchEvent(new CustomEvent('cookie-consent-changed', { detail: value }));
}

function handleReopen() {
  localStorage.removeItem(STORAGE_KEY);
  visible.value = true;
}

onMounted(() => {
  syncVisibility();
  window.addEventListener('open-cookie-banner', handleReopen);
});

onUnmounted(() => {
  window.removeEventListener('open-cookie-banner', handleReopen);
});
</script>
