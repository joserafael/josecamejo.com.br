<template>
  <div class="form-group">
    <label :for="inputId">{{ t('solve_math') }} *</label>
    <div class="captcha-row">
      <span class="captcha-badge">
        {{ loading ? '...' : question }}
      </span>
      <input
        :id="inputId"
        class="captcha-input"
        type="number"
        :value="modelValue"
        required
        :placeholder="t('your_answer')"
        @input="$emit('update:modelValue', $event.target.value)"
      />
      <button
        type="button"
        class="captcha-refresh"
        :title="t('solve_math')"
        @click="refresh"
      >
        <AppIcon name="sync-alt" />
      </button>
    </div>
    <span v-if="error" class="error-message">{{ error }}</span>
  </div>
</template>

<script setup>
import { onMounted, ref } from 'vue';
import { api } from '../services/api';
import { t } from '../i18n/messages';
import AppIcon from './AppIcon.vue';

defineProps({
  modelValue: {
    type: [String, Number],
    default: '',
  },
  error: {
    type: String,
    default: '',
  },
  inputId: {
    type: String,
    default: 'captcha_answer',
  },
});

const emit = defineEmits(['update:modelValue', 'update:token']);

const question = ref('');
const loading = ref(false);

async function refresh() {
  loading.value = true;
  try {
    const res = await api.getCaptcha();
    question.value = res.question;
    emit('update:token', res.token);
    emit('update:modelValue', '');
  } catch {
    question.value = 'Error';
    emit('update:token', '');
  } finally {
    loading.value = false;
  }
}

defineExpose({ refresh });

onMounted(refresh);
</script>
