<template>
  <footer class="footer">
    <div class="container footer-inner">
      <span>&copy; {{ currentYear }} José Rafael Camejo. {{ t('all_rights_reserved') }}</span>
      <div style="display: inline-flex; align-items: center; gap: 18px; flex-wrap: wrap">
        <RouterLink
          to="/privacy-policy"
          style="font-size: 0.84rem; text-decoration: none; color: var(--text-muted)"
        >
          {{ t('privacy_policy') }}
        </RouterLink>
        <a
          href="https://github.com/joserafael/josecamejo.com.br"
          target="_blank"
          rel="noopener noreferrer"
          style="
            display: inline-flex;
            align-items: center;
            gap: 7px;
            font-family: var(--font-mono);
            font-size: 0.8rem;
            text-decoration: none;
            color: var(--text-muted);
          "
        >
          <AppIcon name="github" />
          <span>joserafael/josecamejo.com.br</span>
        </a>
      </div>
    </div>
  </footer>
</template>

<script setup>
import { t } from '../i18n/messages';
import AppIcon from './AppIcon.vue';

const currentYear = new Date().getFullYear();
</script>
