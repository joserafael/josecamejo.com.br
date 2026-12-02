<template>
  <div>
    <div class="admin-page-head">
      <div>
        <h1>Estatísticas</h1>
        <p>Acompanhe visitas por país, cidade, navegador, sistema operacional e origem de tráfego.</p>
      </div>
    </div>

    <AnalyticsPanel title="Análise de Tráfego" :show-top-pages="true" />
  </div>
</template>

<script setup>
import AnalyticsPanel from '../../components/admin/AnalyticsPanel.vue';
</script>
