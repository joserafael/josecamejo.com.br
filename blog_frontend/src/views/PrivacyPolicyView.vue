<template>
  <div class="article-shell">
    <RouterLink to="/" class="back-link">
      <AppIcon name="arrow-left" /> {{ t('home') }}
    </RouterLink>

    <article class="post-article">
      <span class="section-kicker">{{ t('pp_updated') }} · 2026</span>
      <h1>{{ t('privacy_policy') }}</h1>

      <div class="post-body">
        <h2>{{ t('pp_intro_title') }}</h2>
        <p>{{ t('pp_intro_text') }}</p>

        <h2>{{ t('pp_collect_title') }}</h2>
        <ul>
          <li>{{ t('pp_collect_1') }}</li>
          <li>{{ t('pp_collect_2') }}</li>
          <li>{{ t('pp_collect_3') }}</li>
        </ul>

        <h2>{{ t('pp_use_title') }}</h2>
        <ul>
          <li>{{ t('pp_use_1') }}</li>
          <li>{{ t('pp_use_2') }}</li>
          <li>{{ t('pp_use_3') }}</li>
        </ul>

        <h2>{{ t('pp_cookies_title') }}</h2>
        <p>{{ t('pp_cookies_text') }}</p>

        <div
          style="
            padding: 16px 20px;
            border-radius: 12px;
            background: var(--bg);
            border: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            margin: 18px 0 24px;
          "
        >
          <span style="font-size: 0.92rem">
            {{ t('cookie_status_label') }}
            <strong style="font-family: var(--font-mono); margin-left: 6px">{{ statusLabel }}</strong>
          </span>
          <button type="button" class="btn btn-secondary btn-sm" @click="reopenBanner">
            <AppIcon name="cookie-bite" /> {{ t('cookie_change_btn') }}
          </button>
        </div>

        <h2>{{ t('pp_rights_title') }}</h2>
        <p>{{ t('pp_rights_text') }}</p>

        <div style="margin-top: 24px">
          <RouterLink :to="{ path: '/', hash: '#contact' }" class="btn btn-primary btn-sm">
            <AppIcon name="envelope" /> {{ t('contact_me') }}
          </RouterLink>
        </div>
      </div>
    </article>
  </div>
</template>

<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { i18nState, t } from '../i18n/messages';
import { updateSeoMeta } from '../utils/seo';
import AppIcon from '../components/AppIcon.vue';

const consent = ref(localStorage.getItem('blog_cookie_consent') || '');

const statusLabel = computed(() => {
  if (consent.value === 'accepted') return t('cookie_status_accepted');
  if (consent.value === 'rejected') return t('cookie_status_rejected');
  return t('cookie_status_unset');
});

function reopenBanner() {
  consent.value = '';
  window.dispatchEvent(new Event('open-cookie-banner'));
}

function onConsentChange(e) {
  consent.value = e.detail || localStorage.getItem('blog_cookie_consent') || '';
}

function syncSeo() {
  updateSeoMeta({
    title: `${t('privacy_policy')} — José Rafael Camejo`,
    description: t('pp_intro_text'),
    type: 'website',
    locale: i18nState.locale,
  });
}

onMounted(() => {
  syncSeo();
  window.addEventListener('cookie-consent-changed', onConsentChange);
});
watch(() => i18nState.locale, syncSeo);
onUnmounted(() => window.removeEventListener('cookie-consent-changed', onConsentChange));
</script>
