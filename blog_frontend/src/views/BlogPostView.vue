<template>
  <div class="article-shell">
    <RouterLink to="/blog" class="back-link">
      <AppIcon name="arrow-left" /> {{ t('back_to_blog') }}
    </RouterLink>

    <p v-if="loading" class="empty-state-copy">
      {{ t('loading') }}
    </p>

    <p v-else-if="!post" class="empty-state-copy">
      {{ t('no_posts_found') }}
    </p>

    <template v-else>
      <article class="post-article">
        <div class="post-meta">
          <span v-if="post.category" class="post-badge">{{ post.category.name }}</span>
          <span v-if="post.subcategory" class="tag-pill">{{ post.subcategory.name }}</span>
          <span v-if="post.author"><AppIcon name="user" /> {{ post.author.name }}</span>
          <span>{{ formatDate(post.published_at || post.created_at) }}</span>
          <span><AppIcon name="eye" /> {{ post.views_count }} {{ t('views') }}</span>
        </div>

        <h1>{{ post.title }}</h1>

        <div class="post-header-actions">
          <div v-if="post.tags && post.tags.length" class="post-tags">
            <span v-for="tag in post.tags" :key="tag.id" class="tag-pill">
              #{{ tag.name }}
            </span>
          </div>
          <SharePostButton
            :post="post"
            @shared="handlePostShared"
          />
        </div>

        <img
          v-if="post.featured_image"
          :src="post.featured_image"
          :alt="post.title"
          decoding="async"
          class="post-cover"
        />

        <div class="post-body" v-html="renderedContent"></div>

        <div class="post-footer-share">
          <SharePostButton
            :post="post"
            @shared="handlePostShared"
          />
        </div>
      </article>

      <section class="comments-card">
        <h2>
          <AppIcon name="comments" />
          {{ t('comments') }} ({{ countComments(comments) }})
        </h2>

        <p v-if="!comments.length" class="comments-empty">
          {{ t('no_comments') }}
        </p>

        <div v-else>
          <CommentItem
            v-for="comment in comments"
            :key="comment.id"
            :comment="comment"
            @reply="replyTo = $event"
          />
        </div>

        <CommentForm
          v-if="Number(post.allow_comments) === 1"
          :post-slug="post.slug"
          :reply-to="replyTo"
          @cancel-reply="replyTo = null"
          @submitted="handleCommentSubmitted"
        />

        <p v-else class="comments-closed">
          {{ t('comments_disabled') }}
        </p>
      </section>
    </template>
  </div>
</template>

<script setup>
import { computed, onMounted, ref, watch } from 'vue';
import { useRoute } from 'vue-router';
import { api } from '../services/api';
import { i18nState, t } from '../i18n/messages';
import { renderMarkdown } from '../utils/markdown';
import { buildBlogPostJsonLd, updateSeoMeta } from '../utils/seo';
import CommentItem from '../components/CommentItem.vue';
import CommentForm from '../components/CommentForm.vue';
import AppIcon from '../components/AppIcon.vue';
import SharePostButton from '../components/SharePostButton.vue';

const route = useRoute();
const post = ref(null);
const renderedContent = computed(() => renderMarkdown(post.value?.content || ''));
const comments = ref([]);
const loading = ref(true);
const replyTo = ref(null);

function formatDate(dateStr) {
  if (!dateStr) return '';
  const d = new Date(dateStr.replace(' ', 'T') + 'Z');
  if (Number.isNaN(d.getTime())) return dateStr;
  return d.toLocaleDateString(i18nState.locale, {
    year: 'numeric',
    month: 'long',
    day: 'numeric',
  });
}

function countComments(list) {
  return list.reduce((acc, item) => acc + 1 + countComments(item.replies || []), 0);
}

async function loadPost(slug) {
  loading.value = true;
  replyTo.value = null;
  try {
    const res = await api.getPost(slug);
    post.value = res.data;
    comments.value = res.data?.comments || [];
    if (post.value) {
      updateSeoMeta({
        title: `${post.value.meta_title || post.value.title} — José Rafael Camejo`,
        description: post.value.meta_description || post.value.excerpt || post.value.title,
        image: post.value.featured_image || '/images/profile.jpg',
        type: 'article',
        locale: post.value.language || i18nState.locale,
        publishedTime: post.value.published_at || post.value.created_at,
        modifiedTime: post.value.updated_at || post.value.published_at || post.value.created_at,
        author: post.value.author?.name || 'José Rafael Camejo',
        section: post.value.category?.name || '',
        tags: Array.isArray(post.value.tags) ? post.value.tags.map((item) => item.name) : [],
        jsonLd: buildBlogPostJsonLd(post.value),
      });
    } else {
      updateSeoMeta({
        title: '404 — José Rafael Camejo',
        description: t('no_posts_found'),
        robots: 'noindex, nofollow',
        locale: i18nState.locale,
      });
    }
  } catch {
    post.value = null;
    comments.value = [];
    updateSeoMeta({
      title: '404 — José Rafael Camejo',
      description: t('no_posts_found'),
      robots: 'noindex, nofollow',
      locale: i18nState.locale,
    });
  } finally {
    loading.value = false;
  }
}

async function handleCommentSubmitted(res) {
  if (res.auto_approved && post.value) {
    const updated = await api.getPostComments(post.value.slug);
    comments.value = updated.data || [];
  }
}

function handlePostShared(count) {
  if (post.value) {
    post.value.shares_count = count;
  }
}

onMounted(() => loadPost(route.params.slug));
watch(() => route.params.slug, (slug) => slug && loadPost(slug));
</script>
