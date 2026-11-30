<template>
  <footer class="footer">
    <div class="container footer-inner">
      <span>&copy; {{ currentYear }} José Rafael Camejo. {{ t('all_rights_reserved') }}</span>
      <span style="font-family: var(--font-mono); font-size: 0.78rem">
        Vue 3 · CodeIgniter 4
      </span>
    </div>
  </footer>
</template>

<script setup>
import { t } from '../i18n/messages';

const currentYear = new Date().getFullYear();
</script>
