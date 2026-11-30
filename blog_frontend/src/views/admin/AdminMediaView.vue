<template>
  <div>
    <div class="admin-page-head">
      <div>
        <h1>Mídia</h1>
        <p>Envie imagens e vídeos para usar como capa ou anexos nos seus posts.</p>
      </div>
    </div>

    <div class="admin-tabs">
      <button
        type="button"
        class="admin-tab"
        :class="{ active: tab === 'images' }"
        @click="tab = 'images'"
      >
        Imagens ({{ images.length }})
      </button>
      <button
        type="button"
        class="admin-tab"
        :class="{ active: tab === 'videos' }"
        @click="tab = 'videos'"
      >
        Vídeos ({{ videos.length }})
      </button>
    </div>

    <div class="card-surface" style="margin-bottom: 24px">
      <div v-if="uploadMessage" class="alert alert-success">
        <i class="fas fa-check-circle"></i>
        <span>{{ uploadMessage }}</span>
      </div>
      <div v-if="uploadError" class="alert alert-error">
        <i class="fas fa-exclamation-circle"></i>
        <span>{{ uploadError }}</span>
      </div>

      <form class="form-grid" @submit.prevent="handleUpload">
        <div class="form-row">
          <div class="form-group">
            <label>{{ tab === 'images' ? 'Arquivo de Imagem *' : 'Arquivo de Vídeo *' }}</label>
            <input
              ref="fileInput"
              type="file"
              :accept="tab === 'images' ? 'image/*' : 'video/*'"
              required
              @change="selectedFile = $event.target.files?.[0] || null"
            />
          </div>
          <div class="form-group">
            <label>Título (opcional)</label>
            <input v-model="title" type="text" placeholder="Nome amigável" />
          </div>
        </div>
        <div>
          <button type="submit" class="btn btn-primary btn-sm" :disabled="uploading || !selectedFile">
            <i class="fas fa-cloud-upload-alt"></i>
            <span>{{ uploading ? 'Enviando...' : 'Fazer Upload' }}</span>
          </button>
        </div>
      </form>
    </div>

    <!-- Images Grid -->
    <div v-if="tab === 'images'" class="admin-panel">
      <p v-if="!images.length" style="padding: 32px; text-align: center; color: var(--text-muted)">
        Nenhuma imagem enviada ainda.
      </p>
      <div v-else class="media-grid">
        <div v-for="img in images" :key="img.id" class="media-card">
          <img :src="`/${img.path}`" :alt="img.alt_text || img.title" class="media-thumb" />
          <div class="media-body">
            <span class="media-title">{{ img.title }}</span>
            <span class="media-meta">
              {{ img.width || '?' }}×{{ img.height || '?' }} · {{ formatBytes(img.file_size) }}
            </span>
            <div class="action-group">
              <button class="btn btn-secondary btn-sm" @click="copyPath(`/${img.path}`)">
                Copiar URL
              </button>
              <button class="btn btn-danger btn-sm" @click="deleteImage(img.id)">Excluir</button>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Videos Grid -->
    <div v-else class="admin-panel">
      <p v-if="!videos.length" style="padding: 32px; text-align: center; color: var(--text-muted)">
        Nenhum vídeo enviado ainda.
      </p>
      <div v-else class="media-grid">
        <div v-for="vid in videos" :key="vid.id" class="media-card">
          <video :src="`/${vid.path}`" class="media-thumb" controls muted></video>
          <div class="media-body">
            <span class="media-title">{{ vid.title }}</span>
            <span class="media-meta">{{ formatBytes(vid.file_size) }}</span>
            <div class="action-group">
              <button class="btn btn-secondary btn-sm" @click="copyPath(`/${vid.path}`)">
                Copiar URL
              </button>
              <button class="btn btn-danger btn-sm" @click="deleteVideo(vid.id)">Excluir</button>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import { api } from '../../services/api';

const tab = ref('images');
const images = ref([]);
const videos = ref([]);
const selectedFile = ref(null);
const fileInput = ref(null);
const title = ref('');
const uploading = ref(false);
const uploadMessage = ref('');
const uploadError = ref('');

function formatBytes(bytes) {
  const n = Number(bytes || 0);
  if (n < 1024) return `${n} B`;
  if (n < 1024 * 1024) return `${(n / 1024).toFixed(1)} KB`;
  return `${(n / (1024 * 1024)).toFixed(1)} MB`;
}

async function copyPath(path) {
  await navigator.clipboard?.writeText(path);
  uploadMessage.value = `Caminho copiado: ${path}`;
}

async function handleUpload() {
  if (!selectedFile.value) return;
  uploading.value = true;
  uploadMessage.value = '';
  uploadError.value = '';
  try {
    const fd = new FormData();
    fd.append('file', selectedFile.value);
    if (title.value) fd.append('title', title.value);

    if (tab.value === 'images') {
      await api.adminUploadImage(fd);
    } else {
      await api.adminUploadVideo(fd);
    }

    title.value = '';
    selectedFile.value = null;
    if (fileInput.value) fileInput.value.value = '';
    uploadMessage.value = 'Arquivo enviado com sucesso!';
    await loadMedia();
  } catch (err) {
    uploadError.value = Object.values(err.errors || {}).join(' ') || err.message;
  } finally {
    uploading.value = false;
  }
}

async function deleteImage(id) {
  if (!window.confirm('Excluir imagem?')) return;
  await api.adminDeleteImage(id);
  await loadMedia();
}

async function deleteVideo(id) {
  if (!window.confirm('Excluir vídeo?')) return;
  await api.adminDeleteVideo(id);
  await loadMedia();
}

async function loadMedia() {
  const [imgRes, vidRes] = await Promise.all([
    api.adminListImages({ per_page: 50 }),
    api.adminListVideos({ per_page: 50 }),
  ]);
  images.value = imgRes.data || [];
  videos.value = vidRes.data || [];
}

onMounted(loadMedia);
</script>
