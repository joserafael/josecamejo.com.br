<template>
  <section class="analytics-section">
    <div class="admin-panel">
      <div class="admin-panel-header analytics-toolbar">
        <div>
          <h2>{{ title }}</h2>
          <p v-if="analytics.range.from" class="analytics-range-label">
            Período: {{ analytics.range.from }} até {{ analytics.range.to }}
          </p>
        </div>

        <div class="analytics-controls">
          <div class="analytics-mode-tabs" role="tablist" aria-label="Tipo de filtro">
            <button
              type="button"
              class="analytics-tab"
              :class="{ active: filterMode === 'days' }"
              @click="setMode('days')"
            >
              Por Dias
            </button>
            <button
              type="button"
              class="analytics-tab"
              :class="{ active: filterMode === 'month' }"
              @click="setMode('month')"
            >
              Por Mês
            </button>
            <button
              type="button"
              class="analytics-tab"
              :class="{ active: filterMode === 'months' }"
              @click="setMode('months')"
            >
              Mensal
            </button>
          </div>

          <div v-if="filterMode === 'days'" class="analytics-filter-group">
            <button
              v-for="preset in dayPresets"
              :key="preset"
              type="button"
              class="analytics-chip"
              :class="{ active: !useCustomRange && selectedDays === preset }"
              @click="selectDaysPreset(preset)"
            >
              {{ preset === 1 ? 'Hoje' : `${preset}d` }}
            </button>
            <div class="analytics-date-inputs">
              <input
                v-model="customFrom"
                type="date"
                class="analytics-input"
                aria-label="Data inicial"
                @change="applyCustomRange"
              />
              <span class="analytics-date-sep">—</span>
              <input
                v-model="customTo"
                type="date"
                class="analytics-input"
                aria-label="Data final"
                @change="applyCustomRange"
              />
            </div>
          </div>

          <div v-else-if="filterMode === 'month'" class="analytics-filter-group">
            <input
              v-model="selectedMonth"
              type="month"
              class="analytics-input"
              aria-label="Selecionar mês"
              @change="loadAnalytics"
            />
          </div>

          <div v-else class="analytics-filter-group">
            <button
              v-for="m in [6, 12]"
              :key="m"
              type="button"
              class="analytics-chip"
              :class="{ active: selectedMonthsCount === m }"
              @click="selectMonthsCount(m)"
            >
              Últimos {{ m }} meses
            </button>
          </div>
        </div>
      </div>

      <div class="analytics-body">
        <div v-if="error" class="analytics-empty text-danger">
          {{ error }}
        </div>

        <template v-else>
          <!-- Summary KPIs -->
          <div class="analytics-kpi-row">
            <div class="analytics-kpi-mini">
              <span class="analytics-kpi-label">Total de Visitas</span>
              <strong class="analytics-kpi-num">{{ analytics.summary.total_visits }}</strong>
            </div>
            <div class="analytics-kpi-mini">
              <span class="analytics-kpi-label">Visitantes Únicos</span>
              <strong class="analytics-kpi-num">{{ analytics.summary.unique_visitors }}</strong>
            </div>
            <div class="analytics-kpi-mini">
              <span class="analytics-kpi-label">Compartilhamentos</span>
              <strong class="analytics-kpi-num">{{ analytics.summary.total_shares ?? 0 }}</strong>
            </div>
            <div class="analytics-kpi-mini">
              <span class="analytics-kpi-label">Principal País</span>
              <strong class="analytics-kpi-num analytics-kpi-text">
                {{ analytics.summary.top_country || '—' }}
              </strong>
            </div>
            <div class="analytics-kpi-mini">
              <span class="analytics-kpi-label">Principal Origem</span>
              <strong class="analytics-kpi-num analytics-kpi-text">
                {{ analytics.summary.top_source || '—' }}
              </strong>
            </div>
          </div>

          <!-- Timeline Bar Chart -->
          <div class="analytics-chart-card">
            <div class="analytics-chart-head">
              <h3>{{ chartTitle }}</h3>
              <span v-if="loading" class="analytics-loading">Atualizando...</span>
            </div>

            <div v-if="!analytics.timeline.length" class="analytics-empty">
              Sem dados no período selecionado.
            </div>
            <div v-else class="analytics-chart">
              <div
                v-for="point in analytics.timeline"
                :key="point.label"
                class="analytics-bar-col"
                :title="`${point.label}: ${point.visits} visitas (${point.unique_visitors} únicos)`"
              >
                <div class="analytics-bar-track">
                  <div
                    class="analytics-bar-fill"
                    :style="{ height: barHeight(point.visits) }"
                  ></div>
                </div>
                <span class="analytics-bar-label">{{ shortLabel(point.label) }}</span>
              </div>
            </div>
          </div>

          <!-- Breakdown Grids -->
          <div class="analytics-breakdown-grid">
            <!-- Countries -->
            <div class="analytics-card">
              <div class="analytics-card-head">
                <h3><i class="fas fa-globe-americas"></i> Visitas por País</h3>
              </div>
              <div v-if="!analytics.countries.length" class="analytics-empty">
                Sem visitas registradas neste período.
              </div>
              <ul v-else class="analytics-list">
                <li v-for="item in analytics.countries" :key="item.name" class="analytics-list-item">
                  <div class="analytics-item-top">
                    <span class="analytics-item-name">
                      <span v-if="item.code" class="analytics-code-badge">{{ item.code }}</span>
                      {{ item.name }}
                    </span>
                    <span class="analytics-item-val">
                      {{ item.visits }} <small>({{ item.percentage }}%)</small>
                    </span>
                  </div>
                  <div class="analytics-progress">
                    <div class="analytics-progress-fill" :style="{ width: `${item.percentage}%` }"></div>
                  </div>
                </li>
              </ul>
            </div>

            <!-- Cities -->
            <div class="analytics-card">
              <div class="analytics-card-head">
                <h3><i class="fas fa-map-marker-alt"></i> Visitas por Cidade</h3>
              </div>
              <div v-if="!analytics.cities.length" class="analytics-empty">
                Sem visitas registradas neste período.
              </div>
              <ul v-else class="analytics-list">
                <li
                  v-for="item in analytics.cities"
                  :key="`${item.name}-${item.country}`"
                  class="analytics-list-item"
                >
                  <div class="analytics-item-top">
                    <span class="analytics-item-name">
                      {{ item.name }}
                      <small v-if="item.country && item.country !== item.name" class="analytics-sub-meta">
                        · {{ item.country }}
                      </small>
                    </span>
                    <span class="analytics-item-val">
                      {{ item.visits }} <small>({{ item.percentage }}%)</small>
                    </span>
                  </div>
                  <div class="analytics-progress">
                    <div class="analytics-progress-fill" :style="{ width: `${item.percentage}%` }"></div>
                  </div>
                </li>
              </ul>
            </div>

            <!-- Browsers -->
            <div class="analytics-card">
              <div class="analytics-card-head">
                <h3><i class="fas fa-window-maximize"></i> Navegadores</h3>
              </div>
              <div v-if="!analytics.browsers.length" class="analytics-empty">
                Sem visitas registradas neste período.
              </div>
              <ul v-else class="analytics-list">
                <li v-for="item in analytics.browsers" :key="item.name" class="analytics-list-item">
                  <div class="analytics-item-top">
                    <span class="analytics-item-name">
                      <i :class="browserIcon(item.name)" class="analytics-row-icon"></i>
                      {{ item.name }}
                    </span>
                    <span class="analytics-item-val">
                      {{ item.visits }} <small>({{ item.percentage }}%)</small>
                    </span>
                  </div>
                  <div class="analytics-progress">
                    <div class="analytics-progress-fill" :style="{ width: `${item.percentage}%` }"></div>
                  </div>
                </li>
              </ul>
            </div>

            <!-- Operating Systems -->
            <div class="analytics-card">
              <div class="analytics-card-head">
                <h3><i class="fas fa-desktop"></i> Sistemas Operacionais</h3>
              </div>
              <div v-if="!analytics.operating_systems.length" class="analytics-empty">
                Sem visitas registradas neste período.
              </div>
              <ul v-else class="analytics-list">
                <li v-for="item in analytics.operating_systems" :key="item.name" class="analytics-list-item">
                  <div class="analytics-item-top">
                    <span class="analytics-item-name">
                      <i :class="osIcon(item.name)" class="analytics-row-icon"></i>
                      {{ item.name }}
                    </span>
                    <span class="analytics-item-val">
                      {{ item.visits }} <small>({{ item.percentage }}%)</small>
                    </span>
                  </div>
                  <div class="analytics-progress">
                    <div class="analytics-progress-fill" :style="{ width: `${item.percentage}%` }"></div>
                  </div>
                </li>
              </ul>
            </div>

            <!-- Sources -->
            <div class="analytics-card analytics-card-wide">
              <div class="analytics-card-head">
                <h3><i class="fas fa-share-alt"></i> Origem da Visita</h3>
              </div>
              <div v-if="!analytics.sources.length" class="analytics-empty">
                Sem visitas registradas neste período.
              </div>
              <ul v-else class="analytics-list">
                <li v-for="item in analytics.sources" :key="item.name" class="analytics-list-item">
                  <div class="analytics-item-top">
                    <span class="analytics-item-name">{{ item.name }}</span>
                    <span class="analytics-item-val">
                      {{ item.visits }} <small>({{ item.percentage }}%)</small>
                    </span>
                  </div>
                  <div class="analytics-progress">
                    <div class="analytics-progress-fill" :style="{ width: `${item.percentage}%` }"></div>
                  </div>
                </li>
              </ul>
            </div>

            <!-- Top Shared Posts -->
            <div class="analytics-card analytics-card-wide">
              <div class="analytics-card-head">
                <h3><i class="fas fa-share-alt"></i> Posts Mais Compartilhados</h3>
              </div>
              <div v-if="!analytics.top_shared_posts.length" class="analytics-empty">
                Sem compartilhamentos registrados neste período.
              </div>
              <ul v-else class="analytics-list">
                <li
                  v-for="item in analytics.top_shared_posts"
                  :key="item.post_id"
                  class="analytics-list-item"
                >
                  <div class="analytics-item-top">
                    <span class="analytics-item-name">
                      {{ item.title }}
                      <small class="analytics-sub-meta"> · {{ item.path }}</small>
                    </span>
                    <span class="analytics-item-val">
                      {{ item.shares }} <small>({{ item.percentage }}%)</small>
                    </span>
                  </div>
                  <div class="analytics-progress">
                    <div class="analytics-progress-fill" :style="{ width: `${item.percentage}%` }"></div>
                  </div>
                </li>
              </ul>
            </div>

            <!-- Top Pages (optional) -->
            <div v-if="showTopPages" class="analytics-card analytics-card-wide">
              <div class="analytics-card-head">
                <h3><i class="fas fa-file-alt"></i> Páginas Mais Visitadas</h3>
              </div>
              <div v-if="!analytics.top_pages.length" class="analytics-empty">
                Sem visitas registradas neste período.
              </div>
              <div v-else class="admin-table-wrap">
                <table class="admin-table">
                  <thead>
                    <tr>
                      <th>Página</th>
                      <th>Visitas</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr v-for="page in analytics.top_pages" :key="page.path">
                      <td>
                        <strong>{{ page.title || page.path }}</strong>
                        <div v-if="page.title" class="analytics-sub-meta">{{ page.path }}</div>
                      </td>
                      <td style="font-family: var(--font-mono)">{{ page.visits }}</td>
                    </tr>
                  </tbody>
                </table>
              </div>
            </div>
          </div>
        </template>
      </div>
    </div>
  </section>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { api } from '../../services/api';

const props = defineProps({
  title: {
    type: String,
    default: 'Estatísticas de Visitas',
  },
  showTopPages: {
    type: Boolean,
    default: false,
  },
});

const dayPresets = [1, 7, 14, 30, 90];
const now = new Date();
const defaultMonth = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}`;

const filterMode = ref('days');
const selectedDays = ref(30);
const useCustomRange = ref(false);
const customFrom = ref('');
const customTo = ref('');
const selectedMonth = ref(defaultMonth);
const selectedMonthsCount = ref(12);

const loading = ref(false);
const error = ref('');

const analytics = reactive({
  range: { mode: 'days', from: '', to: '', group_by: 'day' },
  summary: {
    total_visits: 0,
    unique_visitors: 0,
    total_shares: 0,
    top_country: null,
    top_source: null,
    top_shared_post: null,
  },
  timeline: [],
  countries: [],
  cities: [],
  browsers: [],
  operating_systems: [],
  sources: [],
  top_pages: [],
  top_shared_posts: [],
});

const chartTitle = computed(() => {
  if (analytics.range.group_by === 'month') return 'Visitas por Mês';
  if (analytics.range.group_by === 'hour') return 'Visitas por Hora';
  return 'Visitas por Dia';
});

const maxVisits = computed(() => {
  const max = Math.max(...analytics.timeline.map((p) => p.visits), 0);
  return max > 0 ? max : 1;
});

function barHeight(visits) {
  if (!visits) return '2px';
  const pct = Math.max(6, Math.round((visits / maxVisits.value) * 100));
  return `${pct}%`;
}

function shortLabel(label) {
  if (!label) return '';
  if (analytics.range.group_by === 'hour') {
    return `${label.slice(0, 2)}h`;
  }
  if (analytics.range.group_by === 'month') {
    const [year, month] = label.split('-');
    return `${month}/${year.slice(2)}`;
  }
  const parts = label.split('-');
  return parts.length === 3 ? `${parts[2]}/${parts[1]}` : label;
}

function browserIcon(name) {
  const map = {
    Chrome: 'fab fa-chrome',
    Firefox: 'fab fa-firefox-browser',
    Safari: 'fab fa-safari',
    Edge: 'fab fa-edge',
    Opera: 'fab fa-opera',
  };
  return map[name] || 'fas fa-globe';
}

function osIcon(name) {
  const map = {
    Windows: 'fab fa-windows',
    macOS: 'fab fa-apple',
    iOS: 'fab fa-apple',
    Android: 'fab fa-android',
    Linux: 'fab fa-linux',
  };
  return map[name] || 'fas fa-laptop';
}

function buildParams() {
  if (filterMode.value === 'month') {
    return { mode: 'month', month: selectedMonth.value };
  }
  if (filterMode.value === 'months') {
    return { mode: 'months', months: selectedMonthsCount.value };
  }
  if (useCustomRange.value && customFrom.value && customTo.value) {
    return { mode: 'days', from: customFrom.value, to: customTo.value };
  }
  return { mode: 'days', days: selectedDays.value };
}

async function loadAnalytics() {
  loading.value = true;
  error.value = '';
  try {
    const res = await api.adminGetAnalytics(buildParams());
    const data = res.data || {};
    analytics.range = data.range || { mode: filterMode.value, from: '', to: '', group_by: 'day' };
    analytics.summary = {
      total_visits: 0,
      unique_visitors: 0,
      total_shares: 0,
      top_country: null,
      top_source: null,
      top_shared_post: null,
      ...(data.summary || {}),
    };
    analytics.timeline = data.timeline || [];
    analytics.countries = data.countries || [];
    analytics.cities = data.cities || [];
    analytics.browsers = data.browsers || [];
    analytics.operating_systems = data.operating_systems || [];
    analytics.sources = data.sources || [];
    analytics.top_pages = data.top_pages || [];
    analytics.top_shared_posts = data.top_shared_posts || [];
  } catch (err) {
    error.value = err.message || 'Não foi possível carregar as estatísticas.';
  } finally {
    loading.value = false;
  }
}

function setMode(mode) {
  filterMode.value = mode;
  loadAnalytics();
}

function selectDaysPreset(days) {
  useCustomRange.value = false;
  customFrom.value = '';
  customTo.value = '';
  selectedDays.value = days;
  loadAnalytics();
}

function applyCustomRange() {
  if (customFrom.value && customTo.value && customFrom.value <= customTo.value) {
    useCustomRange.value = true;
    loadAnalytics();
  }
}

function selectMonthsCount(months) {
  selectedMonthsCount.value = months;
  loadAnalytics();
}

onMounted(loadAnalytics);
</script>
