<template>
  <template v-if="isAdminRoute">
    <RouterView />
  </template>
  <template v-else>
    <SiteHeader />
    <main>
      <RouterView />
    </main>
    <SiteFooter />
    <CookieBanner />
  </template>
</template>

<script setup>
import { computed } from 'vue';
import { useRoute } from 'vue-router';
import SiteHeader from './components/SiteHeader.vue';
import SiteFooter from './components/SiteFooter.vue';
import CookieBanner from './components/CookieBanner.vue';

const route = useRoute();
const isAdminRoute = computed(() => route.path.startsWith('/admin'));
</script>
