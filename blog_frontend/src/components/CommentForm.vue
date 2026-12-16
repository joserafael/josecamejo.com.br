<template>
  <div class="comment-form-wrap">
    <h3>{{ t('leave_comment') }}</h3>

    <div v-if="replyTo" class="replying-banner">
      <span>{{ t('replying_to') }} <strong>{{ replyTo.author_name }}</strong></span>
      <button type="button" @click="$emit('cancel-reply')">{{ t('cancel_reply') }}</button>
    </div>

    <div v-if="noticeMessage" class="alert" :class="noticeType">
      <AppIcon :name="noticeType === 'alert-success' ? 'check-circle' : 'info-circle'" />
      <span>{{ noticeMessage }}</span>
    </div>

    <div v-if="generalError" class="alert alert-error">
      <AppIcon name="exclamation-circle" />
      <span>{{ generalError }}</span>
    </div>

    <form class="form-grid" @submit.prevent="handleSubmit">
      <div class="form-row">
        <div class="form-group">
          <label for="comment-name">{{ t('name') }} *</label>
          <input id="comment-name" v-model="form.author_name" type="text" required />
          <span v-if="errors.author_name" class="error-message">{{ errors.author_name }}</span>
        </div>

        <div class="form-group">
          <label for="comment-email">{{ t('email') }} *</label>
          <input id="comment-email" v-model="form.author_email" type="email" required />
          <span v-if="errors.author_email" class="error-message">{{ errors.author_email }}</span>
        </div>
      </div>

      <div class="form-group">
        <label for="comment-website">{{ t('website') }}</label>
        <input
          id="comment-website"
          v-model="form.author_website"
          type="url"
          placeholder="https://"
        />
        <span v-if="errors.author_website" class="error-message">{{ errors.author_website }}</span>
      </div>

      <div class="form-group">
        <label for="comment-content">{{ t('comments') }} *</label>
        <textarea
          id="comment-content"
          v-model="form.content"
          rows="4"
          required
          :placeholder="t('comment_placeholder')"
        ></textarea>
        <span v-if="errors.content" class="error-message">{{ errors.content }}</span>
      </div>

      <MathCaptchaField
        ref="captchaRef"
        v-model="form.captcha_answer"
        input-id="comment-captcha"
        :error="errors.captcha_answer"
        @update:token="form.captcha_token = $event"
      />

      <div>
        <button type="submit" class="btn btn-primary" :disabled="submitting">
          <AppIcon name="comment-dots" />
          <span>{{ submitting ? t('sending') : t('submit_comment') }}</span>
        </button>
      </div>
    </form>
  </div>
</template>

<script setup>
import { reactive, ref } from 'vue';
import { api } from '../services/api';
import { t } from '../i18n/messages';
import MathCaptchaField from './MathCaptchaField.vue';
import AppIcon from './AppIcon.vue';

const props = defineProps({
  postSlug: {
    type: String,
    required: true,
  },
  replyTo: {
    type: Object,
    default: null,
  },
});

const emit = defineEmits(['submitted', 'cancel-reply']);

const captchaRef = ref(null);
const submitting = ref(false);
const noticeMessage = ref('');
const noticeType = ref('alert-info');
const generalError = ref('');
const errors = ref({});

const form = reactive({
  author_name: '',
  author_email: '',
  author_website: '',
  content: '',
  captcha_token: '',
  captcha_answer: '',
});

async function handleSubmit() {
  submitting.value = true;
  noticeMessage.value = '';
  generalError.value = '';
  errors.value = {};

  try {
    const res = await api.submitComment(props.postSlug, {
      author_name: form.author_name,
      author_email: form.author_email,
      author_website: form.author_website || null,
      content: form.content,
      parent_id: props.replyTo ? Number(props.replyTo.id) : null,
      captcha_token: form.captcha_token,
      captcha_answer: Number(form.captcha_answer),
    });

    if (res.auto_approved) {
      noticeType.value = 'alert-success';
      noticeMessage.value = t('comment_approved_notice');
    } else {
      noticeType.value = 'alert-info';
      noticeMessage.value = t('comment_pending_notice');
    }

    form.content = '';
    captchaRef.value?.refresh();
    emit('cancel-reply');
    emit('submitted', res);
  } catch (err) {
    if (err.errors && Object.keys(err.errors).length > 0) {
      errors.value = err.errors;
      if (err.errors.captcha_answer) {
        errors.value.captcha_answer = t('captcha_error');
        captchaRef.value?.refresh();
      }
    } else {
      generalError.value = err.message || t('message_send_error');
    }
  } finally {
    submitting.value = false;
  }
}
</script>
