<template>
  <div>
    <div class="admin-page-head">
      <div>
        <h1>Mensagens de Contato</h1>
        <p>Leia mensagens recebidas pelo formulário e responda diretamente por e-mail.</p>
      </div>
    </div>

    <div class="inbox-grid">
      <!-- List -->
      <div class="admin-panel">
        <div class="admin-panel-header">
          <h2>Caixa de Entrada ({{ messages.length }})</h2>
        </div>

        <p v-if="!messages.length" style="padding: 24px; text-align: center; color: var(--text-muted)">
          Nenhuma mensagem recebida.
        </p>

        <div
          v-for="msg in messages"
          :key="msg.id"
          class="inbox-item"
          :class="{ active: selected && Number(selected.id) === Number(msg.id) }"
          @click="selectMessage(msg.id)"
        >
          <div style="display: flex; justify-content: space-between; gap: 8px; margin-bottom: 4px">
            <strong style="font-size: 0.92rem">
              <span v-if="!Number(msg.is_read)" class="unread-dot"></span>
              {{ msg.name }}
            </strong>
            <span
              v-if="Number(msg.is_replied)"
              class="status-pill status-approved"
              style="font-size: 0.68rem"
            >
              Respondida
            </span>
          </div>
          <div style="font-size: 0.86rem; font-weight: 600; margin-bottom: 2px">{{ msg.subject }}</div>
          <div style="font-family: var(--font-mono); font-size: 0.72rem; color: var(--text-faint)">
            {{ msg.email }}
          </div>
        </div>
      </div>

      <!-- Detail + Reply -->
      <div class="card-surface">
        <p v-if="!selected" style="color: var(--text-muted); text-align: center; padding: 40px 0">
          Selecione uma mensagem à esquerda para visualizar e responder.
        </p>

        <template v-else>
          <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; margin-bottom: 18px">
            <div>
              <h2 style="font-size: 1.25rem; font-weight: 700">{{ selected.subject }}</h2>
              <p style="font-family: var(--font-mono); font-size: 0.78rem; color: var(--text-faint); margin-top: 4px">
                {{ selected.name }} &lt;{{ selected.email }}&gt;
                <span v-if="selected.company"> · {{ selected.company }}</span>
                <span v-if="selected.phone"> · {{ selected.phone }}</span>
              </p>
            </div>
            <button class="btn btn-danger btn-sm" @click="deleteMessage(selected.id)">Excluir</button>
          </div>

          <div
            style="
              padding: 18px;
              background: var(--bg);
              border: 1px solid var(--border);
              border-radius: 12px;
              white-space: pre-line;
              margin-bottom: 24px;
            "
          >
            {{ selected.message }}
          </div>

          <div v-if="selected.admin_reply" class="alert alert-success" style="flex-direction: column">
            <strong>Resposta enviada ({{ selected.replied_at }}):</strong>
            <span style="white-space: pre-line">{{ selected.admin_reply }}</span>
          </div>

          <div v-if="replySuccess" class="alert alert-success">
            <i class="fas fa-check-circle"></i>
            <span>{{ replySuccess }}</span>
          </div>

          <form class="form-grid" @submit.prevent="sendReply">
            <div class="form-group">
              <label>Responder mensagem</label>
              <textarea
                v-model="replyText"
                rows="4"
                required
                placeholder="Escreva sua resposta..."
              ></textarea>
            </div>

            <label class="checkbox-chip" style="width: fit-content">
              <input v-model="sendEmail" type="checkbox" />
              <span>Enviar resposta por e-mail (SMTP / MailHog)</span>
            </label>

            <div>
              <button type="submit" class="btn btn-primary btn-sm" :disabled="sending">
                <i class="fas fa-paper-plane"></i>
                <span>{{ sending ? 'Enviando...' : 'Enviar Resposta' }}</span>
              </button>
            </div>
          </form>
        </template>
      </div>
    </div>
  </div>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import { api } from '../../services/api';

const messages = ref([]);
const selected = ref(null);
const replyText = ref('');
const sendEmail = ref(true);
const sending = ref(false);
const replySuccess = ref('');

async function loadMessages() {
  const res = await api.adminListMessages({ per_page: 50 });
  messages.value = res.data || [];
}

async function selectMessage(id) {
  replySuccess.value = '';
  const res = await api.adminGetMessage(id);
  selected.value = res.data;
  replyText.value = '';
  await loadMessages();
}

async function sendReply() {
  if (!selected.value) return;
  sending.value = true;
  replySuccess.value = '';
  try {
    const res = await api.adminReplyMessage(selected.value.id, {
      admin_reply: replyText.value,
      send_email: sendEmail.value ? 1 : 0,
    });
    selected.value = res.data;
    replyText.value = '';
    replySuccess.value = res.email_sent
      ? 'Resposta salva e enviada por e-mail!'
      : 'Resposta salva no banco de dados.';
    await loadMessages();
  } finally {
    sending.value = false;
  }
}

async function deleteMessage(id) {
  if (!window.confirm('Excluir mensagem?')) return;
  await api.adminDeleteMessage(id);
  selected.value = null;
  await loadMessages();
}

onMounted(loadMessages);
</script>
