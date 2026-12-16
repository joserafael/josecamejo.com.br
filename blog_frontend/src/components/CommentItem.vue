<template>
  <div class="comment-item">
    <div class="comment-header">
      <div>
        <a
          v-if="comment.author_website"
          :href="comment.author_website"
          target="_blank"
          rel="noopener noreferrer"
          class="comment-author"
        >
          {{ comment.author_name }}
        </a>
        <span v-else class="comment-author">{{ comment.author_name }}</span>
      </div>
      <span class="comment-date">{{ formatDate(comment.created_at) }}</span>
    </div>

    <p class="comment-content">{{ comment.content }}</p>

    <button type="button" class="reply-btn" @click="$emit('reply', comment)">
      <AppIcon name="reply" /> {{ t('reply') }}
    </button>

    <div v-if="comment.replies && comment.replies.length" class="comment-replies">
      <CommentItem
        v-for="child in comment.replies"
        :key="child.id"
        :comment="child"
        @reply="$emit('reply', $event)"
      />
    </div>
  </div>
</template>

<script setup>
import { i18nState, t } from '../i18n/messages';
import AppIcon from './AppIcon.vue';

defineOptions({ name: 'CommentItem' });

defineProps({
  comment: {
    type: Object,
    required: true,
  },
});

defineEmits(['reply']);

function formatDate(dateStr) {
  if (!dateStr) return '';
  const d = new Date(dateStr.replace(' ', 'T') + 'Z');
  if (Number.isNaN(d.getTime())) return dateStr;
  return d.toLocaleDateString(i18nState.locale, {
    year: 'numeric',
    month: 'short',
    day: 'numeric',
  });
}
</script>
