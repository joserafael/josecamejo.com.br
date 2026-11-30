<template>
  <div>
    <div class="admin-page-head">
      <div>
        <h1>Categorias & Subcategorias</h1>
        <p>Organize a estrutura editorial do blog por idioma e ordem.</p>
      </div>
    </div>

    <div class="admin-tabs">
      <button
        type="button"
        class="admin-tab"
        :class="{ active: tab === 'categories' }"
        @click="tab = 'categories'"
      >
        Categorias ({{ categories.length }})
      </button>
      <button
        type="button"
        class="admin-tab"
        :class="{ active: tab === 'subcategories' }"
        @click="tab = 'subcategories'"
      >
        Subcategorias ({{ subcategories.length }})
      </button>
    </div>

    <!-- Categories Tab -->
    <template v-if="tab === 'categories'">
      <div class="card-surface" style="margin-bottom: 24px">
        <h3 style="margin-bottom: 14px; font-size: 1rem">
          {{ editingCatId ? 'Editar Categoria' : 'Nova Categoria' }}
        </h3>
        <form class="form-grid" @submit.prevent="saveCategory">
          <div class="form-row">
            <div class="form-group">
              <label>Nome *</label>
              <input v-model="catForm.name" type="text" required />
            </div>
            <div class="form-group">
              <label>Idioma</label>
              <select v-model="catForm.language">
                <option value="pt">Português</option>
                <option value="en">English</option>
                <option value="es">Español</option>
              </select>
            </div>
          </div>
          <div class="form-group">
            <label>Descrição</label>
            <input v-model="catForm.description" type="text" />
          </div>
          <div style="display: flex; gap: 10px">
            <button type="submit" class="btn btn-primary btn-sm">
              {{ editingCatId ? 'Atualizar' : 'Criar Categoria' }}
            </button>
            <button v-if="editingCatId" type="button" class="btn btn-secondary btn-sm" @click="resetCatForm">
              Cancelar
            </button>
          </div>
        </form>
      </div>

      <div class="admin-panel">
        <div class="admin-table-wrap">
          <table class="admin-table">
            <thead>
              <tr>
                <th>Nome</th>
                <th>Slug</th>
                <th>Idioma</th>
                <th>Status</th>
                <th>Ações</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="c in categories" :key="c.id">
                <td><strong>{{ c.name }}</strong></td>
                <td style="font-family: var(--font-mono); font-size: 0.8rem">{{ c.slug }}</td>
                <td style="font-family: var(--font-mono)">{{ c.language }}</td>
                <td>
                  <span class="status-pill" :class="Number(c.is_active) ? 'status-approved' : 'status-archived'">
                    {{ Number(c.is_active) ? 'Ativa' : 'Inativa' }}
                  </span>
                </td>
                <td>
                  <div class="action-group">
                    <button class="btn btn-secondary btn-sm" @click="editCategory(c)">Editar</button>
                    <button class="btn btn-danger btn-sm" @click="deleteCategory(c.id)">Excluir</button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </template>

    <!-- Subcategories Tab -->
    <template v-else>
      <div class="card-surface" style="margin-bottom: 24px">
        <h3 style="margin-bottom: 14px; font-size: 1rem">
          {{ editingSubId ? 'Editar Subcategoria' : 'Nova Subcategoria' }}
        </h3>
        <form class="form-grid" @submit.prevent="saveSubcategory">
          <div class="form-row">
            <div class="form-group">
              <label>Categoria Pai *</label>
              <select v-model="subForm.blog_category_id" required>
                <option value="">Selecione...</option>
                <option v-for="c in categories" :key="c.id" :value="Number(c.id)">
                  {{ c.name }}
                </option>
              </select>
            </div>
            <div class="form-group">
              <label>Nome *</label>
              <input v-model="subForm.name" type="text" required />
            </div>
          </div>
          <div class="form-row">
            <div class="form-group">
              <label>Idioma</label>
              <select v-model="subForm.language">
                <option value="pt">Português</option>
                <option value="en">English</option>
                <option value="es">Español</option>
              </select>
            </div>
            <div class="form-group">
              <label>Descrição</label>
              <input v-model="subForm.description" type="text" />
            </div>
          </div>
          <div style="display: flex; gap: 10px">
            <button type="submit" class="btn btn-primary btn-sm">
              {{ editingSubId ? 'Atualizar' : 'Criar Subcategoria' }}
            </button>
            <button v-if="editingSubId" type="button" class="btn btn-secondary btn-sm" @click="resetSubForm">
              Cancelar
            </button>
          </div>
        </form>
      </div>

      <div class="admin-panel">
        <div class="admin-table-wrap">
          <table class="admin-table">
            <thead>
              <tr>
                <th>Nome</th>
                <th>Categoria Pai</th>
                <th>Idioma</th>
                <th>Ações</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="s in subcategories" :key="s.id">
                <td><strong>{{ s.name }}</strong></td>
                <td>{{ categoryName(s.blog_category_id) }}</td>
                <td style="font-family: var(--font-mono)">{{ s.language }}</td>
                <td>
                  <div class="action-group">
                    <button class="btn btn-secondary btn-sm" @click="editSubcategory(s)">Editar</button>
                    <button class="btn btn-danger btn-sm" @click="deleteSubcategory(s.id)">Excluir</button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </template>
  </div>
</template>

<script setup>
import { onMounted, reactive, ref } from 'vue';
import { api } from '../../services/api';

const tab = ref('categories');
const categories = ref([]);
const subcategories = ref([]);

const editingCatId = ref(null);
const catForm = reactive({ name: '', language: 'pt', description: '' });

const editingSubId = ref(null);
const subForm = reactive({ blog_category_id: '', name: '', language: 'pt', description: '' });

function categoryName(id) {
  return categories.value.find((c) => Number(c.id) === Number(id))?.name || `#${id}`;
}

function resetCatForm() {
  editingCatId.value = null;
  Object.assign(catForm, { name: '', language: 'pt', description: '' });
}

function editCategory(c) {
  editingCatId.value = Number(c.id);
  Object.assign(catForm, { name: c.name, language: c.language, description: c.description || '' });
}

async function saveCategory() {
  if (editingCatId.value) {
    await api.adminUpdateCategory(editingCatId.value, { ...catForm });
  } else {
    await api.adminCreateCategory({ ...catForm });
  }
  resetCatForm();
  await loadAll();
}

async function deleteCategory(id) {
  if (!window.confirm('Excluir categoria?')) return;
  try {
    await api.adminDeleteCategory(id);
    await loadAll();
  } catch (err) {
    window.alert(err.message);
  }
}

function resetSubForm() {
  editingSubId.value = null;
  Object.assign(subForm, {
    blog_category_id: categories.value[0] ? Number(categories.value[0].id) : '',
    name: '',
    language: 'pt',
    description: '',
  });
}

function editSubcategory(s) {
  editingSubId.value = Number(s.id);
  Object.assign(subForm, {
    blog_category_id: Number(s.blog_category_id),
    name: s.name,
    language: s.language,
    description: s.description || '',
  });
}

async function saveSubcategory() {
  const payload = { ...subForm, blog_category_id: Number(subForm.blog_category_id) };
  if (editingSubId.value) {
    await api.adminUpdateSubcategory(editingSubId.value, payload);
  } else {
    await api.adminCreateSubcategory(payload);
  }
  resetSubForm();
  await loadAll();
}

async function deleteSubcategory(id) {
  if (!window.confirm('Excluir subcategoria?')) return;
  await api.adminDeleteSubcategory(id);
  await loadAll();
}

async function loadAll() {
  const [catsRes, subsRes] = await Promise.all([
    api.adminListCategories(),
    api.adminListSubcategories(),
  ]);
  categories.value = catsRes.data || [];
  subcategories.value = subsRes.data || [];
  if (!subForm.blog_category_id && categories.value[0]) {
    subForm.blog_category_id = Number(categories.value[0].id);
  }
}

onMounted(loadAll);
</script>
