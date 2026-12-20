<template>
  <footer class="footer">
    <div class="container footer-inner">
      <span>&copy; {{ currentYear }} José Rafael Camejo. {{ t('all_rights_reserved') }}</span>
      <div class="footer-links">
        <RouterLink to="/privacy-policy" class="footer-link">
          {{ t('privacy_policy') }}
        </RouterLink>
        <a
          href="https://github.com/joserafael/josecamejo.com.br"
          target="_blank"
          rel="noopener noreferrer"
          class="footer-link mono-text stack-row"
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
