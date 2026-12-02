<template>
  <div class="article-shell" style="text-align: center; padding: 80px 20px">
    <span class="section-kicker">404</span>
    <h1 style="margin: 12px 0 16px">Page Not Found</h1>
    <p style="color: var(--text-muted); margin-bottom: 28px">
      {{ t('no_posts_found') }}
    </p>
    <div style="display: flex; gap: 12px; justify-content: center; flex-wrap: wrap">
      <RouterLink to="/" class="btn btn-primary">{{ t('home') }}</RouterLink>
      <RouterLink to="/blog" class="btn btn-secondary">{{ t('blog') }}</RouterLink>
    </div>
  </div>
</template>

<script setup>
import { onMounted } from 'vue';
import { i18nState, t } from '../i18n/messages';
import { updateSeoMeta } from '../utils/seo';

onMounted(() => {
  updateSeoMeta({
    title: '404 — José Rafael Camejo',
    description: t('no_posts_found'),
    robots: 'noindex, nofollow',
    locale: i18nState.locale,
  });
});
</script>
