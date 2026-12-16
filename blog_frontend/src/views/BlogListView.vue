<template>
  <div>
    <section class="page-header">
      <div class="container">
        <span class="section-kicker">Editorial</span>
        <h1>{{ t('blog') }}</h1>
        <p>{{ t('passionate_about_technology') }}</p>
      </div>
    </section>

    <section class="blog-content">
      <div class="container">
        <div class="blog-filters">
          <input
            v-model="filters.search"
            type="search"
            :placeholder="t('search_posts')"
            @input="debouncedLoad"
          />

          <select v-model="filters.category" @change="loadPosts(1)">
            <option value="">{{ t('all_categories') }}</option>
            <option v-for="cat in categories" :key="cat.id" :value="cat.slug">
              {{ cat.name }}
            </option>
          </select>

          <select v-model="filters.tag" @change="loadPosts(1)">
            <option value="">{{ t('all_tags') }}</option>
            <option v-for="tag in tags" :key="tag.id" :value="tag.slug">
              {{ tag.name }}
            </option>
          </select>
        </div>

        <p v-if="loading" style="text-align: center; color: var(--text-muted); padding: 48px 0">
          {{ t('loading') }}
        </p>

        <p v-else-if="!posts.length" style="text-align: center; color: var(--text-muted); padding: 48px 0">
          {{ t('no_posts_found') }}
        </p>

        <div v-else class="posts-grid">
          <article v-for="post in posts" :key="post.id" class="post-card">
            <img
              v-if="post.featured_image"
              :src="post.featured_image"
              :alt="post.title"
              loading="lazy"
              decoding="async"
              class="post-card-image"
            />
            <div class="post-card-body">
              <div class="post-meta">
                <span v-if="post.category" class="post-badge">{{ post.category.name }}</span>
                <span>{{ formatDate(post.published_at || post.created_at) }}</span>
                <span><AppIcon name="eye" /> {{ post.views_count }}</span>
              </div>

              <h3>
                <RouterLink :to="`/blog/${post.slug}`">{{ post.title }}</RouterLink>
              </h3>

              <div
                v-if="post.excerpt"
                class="post-excerpt"
                v-html="renderMarkdown(post.excerpt)"
              ></div>

              <div v-if="post.tags && post.tags.length" class="post-tags">
                <span v-for="tag in post.tags" :key="tag.id" class="tag-pill">
                  #{{ tag.name }}
                </span>
              </div>

              <RouterLink
                :to="`/blog/${post.slug}`"
                class="read-more-link"
                :aria-label="`${t('read_more')}: ${post.title}`"
              >
                {{ t('read_more') }} <AppIcon name="arrow-right" />
              </RouterLink>
            </div>
          </article>
        </div>

        <div v-if="meta.last_page > 1" class="pagination">
          <button
            class="btn btn-secondary"
            :disabled="meta.current_page <= 1"
            @click="loadPosts(meta.current_page - 1)"
          >
            {{ t('previous') }}
          </button>
          <span>{{ meta.current_page }} / {{ meta.last_page }}</span>
          <button
            class="btn btn-secondary"
            :disabled="meta.current_page >= meta.last_page"
            @click="loadPosts(meta.current_page + 1)"
          >
            {{ t('next') }}
          </button>
        </div>
      </div>
    </section>
  </div>
</template>

<script setup>
import { onMounted, reactive, ref, watch } from 'vue';
import { api } from '../services/api';
import { i18nState, t } from '../i18n/messages';
import { buildBlogListJsonLd, updateSeoMeta } from '../utils/seo';
import { renderMarkdown } from '../utils/markdown';
import AppIcon from '../components/AppIcon.vue';

const posts = ref([]);
const categories = ref([]);
const tags = ref([]);
const loading = ref(true);
const meta = reactive({ current_page: 1, last_page: 1, total: 0 });
const filters = reactive({ search: '', category: '', tag: '' });

let timer = null;
function debouncedLoad() {
  clearTimeout(timer);
  timer = setTimeout(() => loadPosts(1), 300);
}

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

async function loadPosts(page = 1) {
  loading.value = true;
  try {
    const res = await api.getPosts({
      page,
      per_page: 9,
      language: i18nState.locale,
      search: filters.search,
      category: filters.category,
      tag: filters.tag,
    });
    posts.value = res.data || [];
    Object.assign(meta, res.meta || { current_page: 1, last_page: 1, total: 0 });
  } finally {
    loading.value = false;
  }
}

async function loadForCurrentLocale() {
  const title = `${t('blog')} — José Rafael Camejo`;
  const description = t('passionate_about_technology');
  updateSeoMeta({
    title,
    description,
    image: '/images/profile.jpg',
    type: 'website',
    locale: i18nState.locale,
    jsonLd: buildBlogListJsonLd({ title, description, locale: i18nState.locale }),
  });
  filters.category = '';
  filters.tag = '';
  await Promise.all([
    loadPosts(1),
    api.getCategories(i18nState.locale).then((r) => (categories.value = r.data || [])).catch(() => {}),
    api.getTags(i18nState.locale).then((r) => (tags.value = r.data || [])).catch(() => {}),
  ]);
}

onMounted(loadForCurrentLocale);
watch(() => i18nState.locale, loadForCurrentLocale);
</script>
