<template>
  <div>
    <div class="admin-page-head">
      <div>
        <h1>Tags</h1>
        <p>Etiquetas para classificar assuntos e facilitar buscas no blog.</p>
      </div>
    </div>

    <div class="card-surface" style="margin-bottom: 24px">
      <h3 style="margin-bottom: 14px; font-size: 1rem">
        {{ editingId ? 'Editar Tag' : 'Nova Tag' }}
      </h3>
      <form class="form-grid" @submit.prevent="saveTag">
        <div class="form-row">
          <div class="form-group">
            <label>Nome *</label>
            <input v-model="form.name" type="text" required />
          </div>
          <div class="form-group">
            <label>Idioma</label>
            <select v-model="form.language">
              <option value="pt">Português</option>
              <option value="en">English</option>
              <option value="es">Español</option>
            </select>
          </div>
        </div>

        <div class="form-row">
          <div class="form-group">
            <label>Cor (#hex)</label>
            <div style="display: flex; gap: 10px; align-items: center">
              <input v-model="form.color" type="color" style="width: 52px; height: 42px; padding: 4px" />
              <input v-model="form.color" type="text" pattern="^#[0-9A-Fa-f]{6}$" />
            </div>
          </div>
          <div class="form-group">
            <label>Descrição</label>
            <input v-model="form.description" type="text" />
          </div>
        </div>

        <div style="display: flex; gap: 10px">
          <button type="submit" class="btn btn-primary btn-sm">
            {{ editingId ? 'Atualizar' : 'Criar Tag' }}
          </button>
          <button v-if="editingId" type="button" class="btn btn-secondary btn-sm" @click="resetForm">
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
              <th>Tag</th>
              <th>Slug</th>
              <th>Idioma</th>
              <th>Ações</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="tag in tags" :key="tag.id">
              <td>
                <span
                  style="display: inline-flex; align-items: center; gap: 8px; font-weight: 600"
                >
                  <span
                    :style="{
                      width: '12px',
                      height: '12px',
                      borderRadius: '50%',
                      background: tag.color || 'var(--accent)',
                      display: 'inline-block',
                    }"
                  ></span>
                  #{{ tag.name }}
                </span>
              </td>
              <td style="font-family: var(--font-mono); font-size: 0.8rem">{{ tag.slug }}</td>
              <td style="font-family: var(--font-mono)">{{ tag.language }}</td>
              <td>
                <div class="action-group">
                  <button class="btn btn-secondary btn-sm" @click="editTag(tag)">Editar</button>
                  <button class="btn btn-danger btn-sm" @click="deleteTag(tag.id)">Excluir</button>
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

const tags = ref([]);
const editingId = ref(null);
const form = reactive({ name: '', language: 'pt', color: '#0d9488', description: '' });

function resetForm() {
  editingId.value = null;
  Object.assign(form, { name: '', language: 'pt', color: '#0d9488', description: '' });
}

function editTag(tag) {
  editingId.value = Number(tag.id);
  Object.assign(form, {
    name: tag.name,
    language: tag.language,
    color: tag.color || '#0d9488',
    description: tag.description || '',
  });
}

async function saveTag() {
  if (editingId.value) {
    await api.adminUpdateTag(editingId.value, { ...form });
  } else {
    await api.adminCreateTag({ ...form });
  }
  resetForm();
  await loadTags();
}

async function deleteTag(id) {
  if (!window.confirm('Excluir tag?')) return;
  await api.adminDeleteTag(id);
  await loadTags();
}

async function loadTags() {
  const res = await api.adminListTags();
  tags.value = res.data || [];
}

onMounted(loadTags);
</script>
