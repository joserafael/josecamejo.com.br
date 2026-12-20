<template>
  <div>
    <div class="admin-page-head">
      <div>
        <h1>Posts</h1>
        <p>Crie, edite, publique ou arquive artigos do blog.</p>
      </div>
      <button class="btn btn-primary" @click="openCreate">
        <i class="fas fa-plus"></i> Novo Post
      </button>
    </div>

    <div class="admin-panel">
      <div class="admin-panel-header">
        <div style="display: flex; gap: 10px; flex-wrap: wrap; flex: 1">
          <input
            v-model="filters.search"
            type="search"
            placeholder="Buscar título..."
            style="padding: 8px 12px; border-radius: 8px; border: 1px solid var(--border-strong); background: var(--bg); color: var(--text); min-width: 220px"
            @input="loadPosts"
          />
          <select
            v-model="filters.status"
            style="padding: 8px 12px; border-radius: 8px; border: 1px solid var(--border-strong); background: var(--bg); color: var(--text)"
            @change="loadPosts"
          >
            <option value="">Todos os status</option>
            <option value="published">Publicado</option>
            <option value="draft">Rascunho</option>
            <option value="archived">Arquivado</option>
          </select>
        </div>
      </div>

      <div class="admin-table-wrap">
        <table class="admin-table">
          <thead>
            <tr>
              <th>Título</th>
              <th>Categoria</th>
              <th>Idioma</th>
              <th>Status</th>
              <th>Views</th>
              <th>Shares</th>
              <th>Ações</th>
            </tr>
          </thead>
          <tbody>
            <tr v-if="!posts.length">
              <td colspan="7" style="text-align: center; color: var(--text-muted)">
                Nenhum post encontrado.
              </td>
            </tr>
            <tr v-for="post in posts" :key="post.id">
              <td>
                <strong>{{ post.title }}</strong><br />
                <span style="font-family: var(--font-mono); font-size: 0.74rem; color: var(--text-faint)">
                  /{{ post.slug }}
                </span>
              </td>
              <td>{{ post.category?.name || '—' }}</td>
              <td style="font-family: var(--font-mono); text-transform: uppercase">{{ post.language }}</td>
              <td>
                <span class="status-pill" :class="`status-${post.status}`">
                  {{ post.status }}
                </span>
              </td>
              <td style="font-family: var(--font-mono)">{{ post.views_count }}</td>
              <td style="font-family: var(--font-mono)">{{ post.shares_count ?? 0 }}</td>
              <td>
                <div class="action-group">
                  <button class="btn btn-secondary btn-sm" @click="openEdit(post.id)">Editar</button>
                  <button class="btn btn-danger btn-sm" @click="removePost(post.id)">Excluir</button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Modal Create / Edit Post -->
    <div v-if="modalOpen" class="modal-backdrop" @click.self="modalOpen = false">
      <div class="modal-card">
        <div class="modal-head">
          <h2>{{ editingId ? 'Editar Post' : 'Novo Post' }}</h2>
          <button type="button" class="theme-toggle" @click="modalOpen = false">
            <i class="fas fa-times"></i>
          </button>
        </div>

        <div v-if="formError" class="alert alert-error">
          <i class="fas fa-exclamation-circle"></i>
          <span>{{ formError }}</span>
        </div>

        <form class="form-grid" @submit.prevent="savePost">
          <div class="form-group">
            <label>Título *</label>
            <input v-model="form.title" type="text" required />
          </div>

          <div class="form-row">
            <div class="form-group">
              <label>Slug (opcional — gerado automaticamente)</label>
              <input v-model="form.slug" type="text" placeholder="meu-artigo" />
            </div>

            <div class="form-group">
              <label>Idioma</label>
              <select v-model="form.language">
                <option value="pt">Português (pt)</option>
                <option value="en">English (en)</option>
                <option value="es">Español (es)</option>
              </select>
            </div>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label>Categoria *</label>
              <select v-model="form.blog_category_id" required>
                <option value="">Selecione...</option>
                <option v-for="c in categories" :key="c.id" :value="Number(c.id)">
                  {{ c.name }}
                </option>
              </select>
            </div>

            <div class="form-group">
              <label>Subcategoria</label>
              <select v-model="form.blog_subcategory_id">
                <option value="">Nenhuma</option>
                <option v-for="s in filteredSubcategories" :key="s.id" :value="Number(s.id)">
                  {{ s.name }}
                </option>
              </select>
            </div>
          </div>

          <div class="form-row">
            <div class="form-group">
              <label>Status</label>
              <select v-model="form.status">
                <option value="draft">Rascunho</option>
                <option value="published">Publicado</option>
                <option value="archived">Arquivado</option>
              </select>
            </div>

            <div class="form-group">
              <label>Imagem de Capa (URL ou caminho /uploads/...)</label>
              <input v-model="form.featured_image" type="text" placeholder="/uploads/images/..." />
            </div>
          </div>

          <div class="form-group">
            <label>Resumo (Excerpt)</label>
            <textarea v-model="form.excerpt" rows="2"></textarea>
          </div>

          <div class="form-group">
            <label>Conteúdo (Markdown) *</label>
            <MarkdownEditor v-model="form.content" :required="true" :rows="12" />
          </div>

          <div class="form-group">
            <label>Tags</label>
            <div class="checkbox-grid">
              <label v-for="tag in tags" :key="tag.id" class="checkbox-chip">
                <input
                  type="checkbox"
                  :value="Number(tag.id)"
                  v-model="form.tag_ids"
                />
                <span>#{{ tag.name }}</span>
              </label>
            </div>
          </div>

          <div class="checkbox-grid">
            <label class="checkbox-chip">
              <input v-model="form.is_featured" type="checkbox" />
              <span>Post em destaque</span>
            </label>
            <label class="checkbox-chip">
              <input v-model="form.allow_comments" type="checkbox" />
              <span>Permitir comentários</span>
            </label>
          </div>

          <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 8px">
            <button type="button" class="btn btn-secondary" @click="modalOpen = false">
              Cancelar
            </button>
            <button type="submit" class="btn btn-primary" :disabled="saving">
              {{ saving ? 'Salvando...' : 'Salvar Post' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, onMounted, reactive, ref } from 'vue';
import { api } from '../../services/api';
import MarkdownEditor from '../../components/MarkdownEditor.vue';

const posts = ref([]);
const categories = ref([]);
const subcategories = ref([]);
const tags = ref([]);

const filters = reactive({ search: '', status: '' });
const modalOpen = ref(false);
const editingId = ref(null);
const saving = ref(false);
const formError = ref('');

const form = reactive({
  title: '',
  slug: '',
  language: 'pt',
  status: 'draft',
  blog_category_id: '',
  blog_subcategory_id: '',
  featured_image: '',
  excerpt: '',
  content: '',
  is_featured: false,
  allow_comments: true,
  tag_ids: [],
});

const filteredSubcategories = computed(() =>
  subcategories.value.filter(
    (s) => !form.blog_category_id || Number(s.blog_category_id) === Number(form.blog_category_id)
  )
);

function resetForm() {
  editingId.value = null;
  formError.value = '';
  Object.assign(form, {
    title: '',
    slug: '',
    language: 'pt',
    status: 'draft',
    blog_category_id: categories.value[0] ? Number(categories.value[0].id) : '',
    blog_subcategory_id: '',
    featured_image: '',
    excerpt: '',
    content: '',
    is_featured: false,
    allow_comments: true,
    tag_ids: [],
  });
}

function openCreate() {
  resetForm();
  modalOpen.value = true;
}

async function openEdit(id) {
  resetForm();
  const res = await api.adminGetPost(id);
  const p = res.data;
  editingId.value = Number(p.id);
  Object.assign(form, {
    title: p.title || '',
    slug: p.slug || '',
    language: p.language || 'pt',
    status: p.status || 'draft',
    blog_category_id: p.blog_category_id ? Number(p.blog_category_id) : '',
    blog_subcategory_id: p.blog_subcategory_id ? Number(p.blog_subcategory_id) : '',
    featured_image: p.featured_image || '',
    excerpt: p.excerpt || '',
    content: p.content || '',
    is_featured: Number(p.is_featured) === 1,
    allow_comments: Number(p.allow_comments) === 1,
    tag_ids: (p.tags || []).map((t) => Number(t.id)),
  });
  modalOpen.value = true;
}

async function savePost() {
  saving.value = true;
  formError.value = '';
  try {
    const payload = {
      title: form.title,
      slug: form.slug || undefined,
      language: form.language,
      status: form.status,
      blog_category_id: Number(form.blog_category_id),
      blog_subcategory_id: form.blog_subcategory_id ? Number(form.blog_subcategory_id) : null,
      featured_image: form.featured_image || null,
      excerpt: form.excerpt || null,
      content: form.content,
      is_featured: form.is_featured ? 1 : 0,
      allow_comments: form.allow_comments ? 1 : 0,
      tag_ids: form.tag_ids,
    };

    if (editingId.value) {
      await api.adminUpdatePost(editingId.value, payload);
    } else {
      await api.adminCreatePost(payload);
    }

    modalOpen.value = false;
    await loadPosts();
  } catch (err) {
    formError.value = Object.values(err.errors || {}).join(' ') || err.message;
  } finally {
    saving.value = false;
  }
}

async function removePost(id) {
  if (!window.confirm('Tem certeza que deseja excluir este post?')) return;
  await api.adminDeletePost(id);
  await loadPosts();
}

async function loadPosts() {
  const res = await api.adminListPosts({
    per_page: 50,
    search: filters.search,
    status: filters.status,
  });
  posts.value = res.data || [];
}

onMounted(async () => {
  await Promise.all([
    loadPosts(),
    api.adminListCategories().then((r) => (categories.value = r.data || [])),
    api.adminListSubcategories().then((r) => (subcategories.value = r.data || [])),
    api.adminListTags().then((r) => (tags.value = r.data || [])),
  ]);
});
</script>
