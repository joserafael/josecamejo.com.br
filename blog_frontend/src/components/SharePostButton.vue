<template>
  <button
    type="button"
    class="share-post-btn"
    :class="[`share-post-btn-${size}`, { copied }]"
    :aria-label="copied ? t('share_copied') : `${t('share_post_aria')}: ${post.title}`"
    :data-tooltip="copied ? '' : t('share_tooltip')"
    @click="handleShare"
  >
    <AppIcon :name="copied ? 'check-circle' : 'share'" />
    <span class="share-post-label">{{ copied ? t('share_copied') : t('share') }}</span>
    <span v-if="showCount && !copied" class="share-post-count">{{ displayCount }}</span>
  </button>
</template>

<script setup>
import { onBeforeUnmount, ref, watch } from 'vue';
import { api } from '../services/api';
import { t } from '../i18n/messages';
import AppIcon from './AppIcon.vue';

const props = defineProps({
  post: {
    type: Object,
    required: true,
  },
  size: {
    type: String,
    default: 'md',
  },
  showCount: {
    type: Boolean,
    default: false,
  },
});

const emit = defineEmits(['shared']);

const copied = ref(false);
const displayCount = ref(Number(props.post?.shares_count ?? 0));
let resetTimer = null;

watch(
  () => props.post?.shares_count,
  (val) => {
    displayCount.value = Number(val ?? 0);
  }
);

function buildPostUrl(slug) {
  const origin = typeof window !== 'undefined' ? window.location.origin : '';
  return `${origin}/blog/${encodeURIComponent(slug)}`;
}

async function copyToClipboard(text) {
  if (typeof navigator !== 'undefined' && navigator.clipboard?.writeText) {
    try {
      await navigator.clipboard.writeText(text);
      return true;
    } catch {
      // Fall through to legacy textarea copy
    }
  }

  if (typeof document === 'undefined') return false;

  const textarea = document.createElement('textarea');
  textarea.value = text;
  textarea.setAttribute('readonly', '');
  textarea.style.position = 'fixed';
  textarea.style.opacity = '0';
  textarea.style.pointerEvents = 'none';
  document.body.appendChild(textarea);
  textarea.select();

  let success = false;
  try {
    success = document.execCommand('copy');
  } catch {
    success = false;
  } finally {
    document.body.removeChild(textarea);
  }

  return success;
}

async function handleShare() {
  if (!props.post?.slug) return;

  const url = buildPostUrl(props.post.slug);
  const title = props.post.title || '';
  const shareText = title ? `${title}\n${url}` : url;

  await copyToClipboard(shareText);

  copied.value = true;
  clearTimeout(resetTimer);
  resetTimer = setTimeout(() => {
    copied.value = false;
  }, 2200);

  const optimistic = displayCount.value + 1;
  displayCount.value = optimistic;
  emit('shared', optimistic);

  try {
    const res = await api.sharePost(props.post.slug);
    if (res?.data && typeof res.data.shares_count === 'number') {
      displayCount.value = res.data.shares_count;
      emit('shared', res.data.shares_count);
    }
  } catch {
    // Keep clipboard copy UX uninterrupted if tracking fails
  }
}

onBeforeUnmount(() => {
  clearTimeout(resetTimer);
});
</script>
