<template>
  <div>
    <div class="admin-page-head">
      <div>
        <h1>Moderação de Comentários</h1>
        <p>
          Aprove ou rejeite comentários. Autores com 2 comentários aprovados passam a ter publicação
          automática.
        </p>
      </div>
    </div>

    <div class="admin-tabs">
      <button
        v-for="opt in statusOptions"
        :key="opt.value"
        type="button"
        class="admin-tab"
        :class="{ active: statusFilter === opt.value }"
        @click="setFilter(opt.value)"
      >
        {{ opt.label }}
      </button>
    </div>

    <div class="admin-panel">
      <div class="admin-table-wrap">
        <table class="admin-table">
          <thead>
            <tr>
              <th>Autor</th>
              <th>Post</th>
              <th>Comentário</th>
              <th>Status</th>
              <th>Ações</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="!comments.length">
              <td colspan="5" style="text-align: center; color: var(--text-muted)">
                Nenhum comentário encontrado.
              </td>
            </tr>
            <tr v-for="c in comments" :key="c.id">
              <td>
                <strong>{{ c.author_name }}</strong><br />
                <span style="font-family: var(--font-mono); font-size: 0.74rem; color: var(--text-faint)">
                  {{ c.author_email }}
                </span>
              </td>
              <td>
                <RouterLink
                  :to="`/blog/${c.post_slug}`"
                  style="font-weight: 600; text-decoration: none"
                >
                  {{ c.post_title }}
                </RouterLink>
              </td>
              <td style="max-width: 340px; white-space: pre-line">{{ c.content }}</td>
              <td>
                <span class="status-pill" :class="`status-${c.status}`">
                  {{ c.status }}
                </span>
              </td>
              <td>
                <div class="action-group">
                  <button
                    v-if="c.status !== 'approved'"
                    class="btn btn-accent btn-sm"
                    @click="approve(c.id)"
                  >
                    Aprovar
                  </button>
                  <button
                    v-if="c.status !== 'rejected'"
                    class="btn btn-secondary btn-sm"
                    @click="reject(c.id)"
                  >
                    Rejeitar
                  </button>
                  <button class="btn btn-danger btn-sm" @click="remove(c.id)">Excluir</button>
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
import { onMounted, ref } from 'vue';
import { api } from '../../services/api';

const statusOptions = [
  { value: '', label: 'Todos' },
  { value: 'pending', label: 'Pendentes' },
  { value: 'approved', label: 'Aprovados' },
  { value: 'rejected', label: 'Rejeitados' },
];

const statusFilter = ref('');
const comments = ref([]);

function setFilter(val) {
  statusFilter.value = val;
  loadComments();
}

async function loadComments() {
  const res = await api.adminListComments({ status: statusFilter.value, per_page: 50 });
  comments.value = res.data || [];
}

async function approve(id) {
  await api.adminApproveComment(id);
  await loadComments();
}

async function reject(id) {
  await api.adminRejectComment(id);
  await loadComments();
}

async function remove(id) {
  if (!window.confirm('Excluir comentário?')) return;
  await api.adminDeleteComment(id);
  await loadComments();
}

onMounted(loadComments);
</script>
