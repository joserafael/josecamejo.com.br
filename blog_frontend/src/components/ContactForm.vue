<template>
  <div class="card-surface">
    <div v-if="successMessage" class="alert alert-success">
      <AppIcon name="check-circle" />
      <span>{{ successMessage }}</span>
    </div>

    <div v-if="remainingSeconds > 0" class="alert alert-info">
      <AppIcon name="hourglass-half" />
      <span>
        {{ t('contact_cooldown_notice') }}
        <strong style="font-family: var(--font-mono)">{{ formattedCountdown }}</strong>
        {{ t('contact_cooldown_suffix') }}
      </span>
    </div>

    <div v-if="generalError" class="alert alert-error">
      <AppIcon name="exclamation-circle" />
      <span>{{ generalError }}</span>
    </div>

    <form class="form-grid" @submit.prevent="handleSubmit">
      <div class="form-row">
        <div class="form-group">
          <label for="contact-name">{{ t('name') }} *</label>
          <input id="contact-name" v-model="form.name" type="text" required :disabled="isLocked" />
          <span v-if="errors.name" class="error-message">{{ errors.name }}</span>
        </div>

        <div class="form-group">
          <label for="contact-email">{{ t('email') }} *</label>
          <input id="contact-email" v-model="form.email" type="email" required :disabled="isLocked" />
          <span v-if="errors.email" class="error-message">{{ errors.email }}</span>
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label for="contact-phone">{{ t('phone') }}</label>
          <input id="contact-phone" v-model="form.phone" type="tel" :disabled="isLocked" />
          <span v-if="errors.phone" class="error-message">{{ errors.phone }}</span>
        </div>

        <div class="form-group">
          <label for="contact-company">{{ t('company') }}</label>
          <input id="contact-company" v-model="form.company" type="text" :disabled="isLocked" />
          <span v-if="errors.company" class="error-message">{{ errors.company }}</span>
        </div>
      </div>

      <div class="form-group">
        <label for="contact-subject">{{ t('subject') }} *</label>
        <input id="contact-subject" v-model="form.subject" type="text" required :disabled="isLocked" />
        <span v-if="errors.subject" class="error-message">{{ errors.subject }}</span>
      </div>

      <div class="form-group">
        <label for="contact-message">{{ t('message') }} *</label>
        <textarea id="contact-message" v-model="form.message" rows="5" required :disabled="isLocked"></textarea>
        <span v-if="errors.message" class="error-message">{{ errors.message }}</span>
      </div>

      <MathCaptchaField
        ref="captchaRef"
        v-model="form.captcha_answer"
        input-id="contact-captcha"
        :error="errors.captcha_answer"
        @update:token="form.captcha_token = $event"
      />

      <div>
        <button type="submit" class="btn btn-primary" :disabled="submitting || isLocked">
          <AppIcon name="paper-plane" />
          <span v-if="isLocked">{{ formattedCountdown }}</span>
          <span v-else>{{ submitting ? t('sending') : t('send_message') }}</span>
        </button>
      </div>
    </form>
  </div>
</template>

<script setup>
import { computed, onMounted, onUnmounted, reactive, ref } from 'vue';
import { api } from '../services/api';
import { t } from '../i18n/messages';
import MathCaptchaField from './MathCaptchaField.vue';
import AppIcon from './AppIcon.vue';

const COOLDOWN_STORAGE_KEY = 'blog_contact_cooldown_until';
const DEFAULT_COOLDOWN_SECONDS = 1800; // 30 minutes

const captchaRef = ref(null);
const submitting = ref(false);
const successMessage = ref('');
const generalError = ref('');
const errors = ref({});
const remainingSeconds = ref(0);
let countdownTimer = null;

const isLocked = computed(() => remainingSeconds.value > 0);

const formattedCountdown = computed(() => {
  const mins = Math.floor(remainingSeconds.value / 60);
  const secs = remainingSeconds.value % 60;
  return `${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
});

const form = reactive({
  name: '',
  email: '',
  phone: '',
  company: '',
  subject: '',
  message: '',
  captcha_token: '',
  captcha_answer: '',
});

function syncCountdown() {
  const unlockUntil = Number(localStorage.getItem(COOLDOWN_STORAGE_KEY) || 0);
  const diff = Math.ceil((unlockUntil - Date.now()) / 1000);
  if (diff > 0) {
    remainingSeconds.value = diff;
  } else {
    remainingSeconds.value = 0;
    localStorage.removeItem(COOLDOWN_STORAGE_KEY);
    if (countdownTimer) {
      clearInterval(countdownTimer);
      countdownTimer = null;
    }
  }
}

function startCooldown(seconds = DEFAULT_COOLDOWN_SECONDS) {
  const unlockUntil = Date.now() + seconds * 1000;
  localStorage.setItem(COOLDOWN_STORAGE_KEY, String(unlockUntil));
  syncCountdown();
  if (!countdownTimer) {
    countdownTimer = setInterval(syncCountdown, 1000);
  }
}

async function handleSubmit() {
  if (isLocked.value) return;

  submitting.value = true;
  successMessage.value = '';
  generalError.value = '';
  errors.value = {};

  try {
    const res = await api.sendMessage({
      name: form.name,
      email: form.email,
      phone: form.phone || null,
      company: form.company || null,
      subject: form.subject,
      message: form.message,
      captcha_token: form.captcha_token,
      captcha_answer: Number(form.captcha_answer),
    });

    successMessage.value = t('message_sent_success');
    form.name = '';
    form.email = '';
    form.phone = '';
    form.company = '';
    form.subject = '';
    form.message = '';
    captchaRef.value?.refresh();
    startCooldown(res.cooldown_seconds || DEFAULT_COOLDOWN_SECONDS);
  } catch (err) {
    if (err.status === 429) {
      const retrySecs = Number(err.data?.retry_after_seconds || DEFAULT_COOLDOWN_SECONDS);
      startCooldown(retrySecs);
      captchaRef.value?.refresh();
    } else if (err.errors && Object.keys(err.errors).length > 0) {
      errors.value = err.errors;
      if (err.errors.captcha_answer) {
        errors.value.captcha_answer = t('captcha_error');
        captchaRef.value?.refresh();
      }
    } else {
      generalError.value = t('message_send_error');
    }
  } finally {
    submitting.value = false;
  }
}

onMounted(() => {
  syncCountdown();
  if (remainingSeconds.value > 0) {
    countdownTimer = setInterval(syncCountdown, 1000);
  }
});

onUnmounted(() => {
  if (countdownTimer) {
    clearInterval(countdownTimer);
  }
});
</script>
