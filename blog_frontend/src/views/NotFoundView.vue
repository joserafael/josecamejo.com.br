<template>
  <div class="article-shell not-found-shell">
    <span class="section-kicker">404</span>
    <h1>Page Not Found</h1>
    <p>
      {{ t('no_posts_found') }}
    </p>
    <div class="not-found-actions">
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
