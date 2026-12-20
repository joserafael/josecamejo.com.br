<template>
  <div>
    <div class="admin-page-head">
      <div>
        <h1>Visão Geral</h1>
        <p>Resumo rápido do seu blog, comentários pendentes e mensagens de contato.</p>
      </div>
    </div>

    <div class="kpi-grid">
      <div class="kpi-card">
        <div class="kpi-top">
          <span>Posts</span>
          <i class="fas fa-file-alt"></i>
        </div>
        <div class="kpi-value">{{ stats.posts }}</div>
        <span class="kpi-sub">Total cadastrados</span>
      </div>

      <div class="kpi-card">
        <div class="kpi-top">
          <span>Comentários Pendentes</span>
          <i class="fas fa-clock"></i>
        </div>
        <div class="kpi-value">{{ stats.pendingComments }}</div>
        <span class="kpi-sub">Aguardando aprovação</span>
      </div>

      <div class="kpi-card">
        <div class="kpi-top">
          <span>Mensagens Não Lidas</span>
          <i class="fas fa-envelope"></i>
        </div>
        <div class="kpi-value">{{ stats.unreadMessages }}</div>
        <span class="kpi-sub">Formulário de contato</span>
      </div>

      <div class="kpi-card">
        <div class="kpi-top">
          <span>Categorias & Tags</span>
          <i class="fas fa-tags"></i>
        </div>
        <div class="kpi-value">{{ stats.categories }} / {{ stats.tags }}</div>
        <span class="kpi-sub">Taxonomia ativa</span>
      </div>
    </div>

    <AnalyticsPanel title="Estatísticas de Visitas" />

    <div class="admin-panel">
      <div class="admin-panel-header">
        <h2>Últimos Posts</h2>
        <RouterLink to="/admin/posts" class="btn btn-secondary btn-sm">Gerenciar Posts</RouterLink>
      </div>
      <div class="admin-table-wrap">
        <table class="admin-table">
          <thead>
            <tr>
              <th>Título</th>
              <th>Categoria</th>
              <th>Status</th>
              <th>Views</th>
              <th>Shares</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="!recentPosts.length">
              <td colspan="5" style="color: var(--text-muted); text-align: center">
                Nenhum post encontrado.
              </td>
            </tr>
            <tr v-for="post in recentPosts" :key="post.id">
              <td><strong>{{ post.title }}</strong></td>
              <td>{{ post.category?.name || '—' }}</td>
              <td>
                <span class="status-pill" :class="`status-${post.status}`">
                  {{ post.status }}
                </span>
              </td>
              <td style="font-family: var(--font-mono)">{{ post.views_count }}</td>
              <td style="font-family: var(--font-mono)">{{ post.shares_count ?? 0 }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <div class="admin-panel">
      <div class="admin-panel-header">
        <h2>Comentários Pendentes de Aprovação</h2>
        <RouterLink to="/admin/comments" class="btn btn-secondary btn-sm">Moderar Todos</RouterLink>
      </div>
      <div class="admin-table-wrap">
        <table class="admin-table">
          <thead>
            <tr>
              <th>Autor</th>
              <th>Post</th>
              <th>Comentário</th>
              <th>Ação</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="!pendingComments.length">
              <td colspan="4" style="color: var(--text-muted); text-align: center">
                Nenhum comentário pendente.
              </td>
            </tr>
            <tr v-for="c in pendingComments" :key="c.id">
              <td>
                <strong>{{ c.author_name }}</strong><br />
                <span style="font-size: 0.76rem; color: var(--text-faint)">{{ c.author_email }}</span>
              </td>
              <td>{{ c.post_title }}</td>
              <td style="max-width: 340px">{{ c.content }}</td>
              <td>
                <div class="action-group">
                  <button class="btn btn-accent btn-sm" @click="quickApprove(c.id)">Aprovar</button>
                  <button class="btn btn-danger btn-sm" @click="quickReject(c.id)">Rejeitar</button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue';
import { api } from '../../services/api';
import AnalyticsPanel from '../../components/admin/AnalyticsPanel.vue';

const stats = reactive({
  posts: 0,
  pendingComments: 0,
  unreadMessages: 0,
  categories: 0,
  tags: 0,
});

const recentPosts = ref([]);
const pendingComments = ref([]);

async function loadOverview() {
  const [postsRes, commentsRes, messagesRes, catsRes, tagsRes] = await Promise.all([
    api.adminListPosts({ per_page: 5 }).catch(() => ({ data: [], meta: { total: 0 } })),
    api.adminListComments({ status: 'pending', per_page: 5 }).catch(() => ({ data: [], meta: { total: 0 } })),
    api.adminListMessages({ is_read: 0, per_page: 1 }).catch(() => ({ meta: { total: 0 } })),
    api.adminListCategories().catch(() => ({ data: [] })),
    api.adminListTags().catch(() => ({ data: [] })),
  ]);

  recentPosts.value = postsRes.data || [];
  pendingComments.value = commentsRes.data || [];
  stats.posts = postsRes.meta?.total ?? recentPosts.value.length;
  stats.pendingComments = commentsRes.meta?.total ?? pendingComments.value.length;
  stats.unreadMessages = messagesRes.meta?.total ?? 0;
  stats.categories = (catsRes.data || []).length;
  stats.tags = (tagsRes.data || []).length;
}

async function quickApprove(id) {
  await api.adminApproveComment(id);
  await loadOverview();
}

async function quickReject(id) {
  await api.adminRejectComment(id);
  await loadOverview();
}

onMounted(loadOverview);
</script>
