<template>
  <footer class="footer">
    <div class="container footer-inner">
      <span>&copy; {{ currentYear }} José Rafael Camejo. {{ t('all_rights_reserved') }}</span>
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
        <i class="fab fa-github"></i>
        <span>joserafael/josecamejo.com.br</span>
      </a>
    </div>
  </footer>
</template>

<script setup>
import { t } from '../i18n/messages';

const currentYear = new Date().getFullYear();
</script>
