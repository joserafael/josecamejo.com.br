<template>
  <div>
    <!-- Hero -->
    <section id="home" class="hero">
      <div class="container hero-grid">
        <div>
          <span class="eyebrow">
            <span class="status-dot"></span>
            {{ t('full_stack_developer') }} · AI &amp; Agent Skills
          </span>
          <h1>José Rafael Camejo</h1>
          <p class="hero-subtitle">{{ t('passionate_about_technology') }}</p>
          <div class="hero-actions">
            <RouterLink to="/blog" class="btn btn-primary">
              <AppIcon name="book-open" />
              {{ t('blog') }}
            </RouterLink>
            <a href="#contact" class="btn btn-secondary">
              <AppIcon name="envelope" />
              {{ t('contact_me') }}
            </a>
          </div>
        </div>

        <div class="hero-portrait-wrap">
          <div class="hero-portrait-frame">
            <picture>
              <source
                type="image/webp"
                srcset="/images/profile-420.webp 420w, /images/profile-560.webp 560w"
                sizes="(max-width: 860px) 210px, 280px"
              />
              <img
                src="/images/profile.jpg"
                alt="José Rafael Camejo"
                width="280"
                height="280"
                fetchpriority="high"
                decoding="async"
                class="hero-portrait"
              />
            </picture>
          </div>
        </div>
      </div>
    </section>

    <!-- About -->
    <section id="about" class="section">
      <div class="container">
        <div class="section-header">
          <span class="section-kicker">01 / {{ t('about') }}</span>
          <h2 class="section-title">{{ t('about_me') }}</h2>
        </div>

        <div class="about-grid">
          <div class="about-text">
            <h3>{{ t('welcome') }}! {{ t('full_stack_developer') }}</h3>
            <p>{{ t('about_description') }}</p>
          </div>

          <div class="code-card" aria-label="Developer profile snippet">
            <div class="code-card-bar">
              <span class="code-dot red"></span>
              <span class="code-dot yellow"></span>
              <span class="code-dot green"></span>
              <span class="code-card-title">profile.json</span>
            </div>
            <pre><code><span class="tok-punc">{</span>
  <span class="tok-key">"name"</span><span class="tok-punc">:</span> <span class="tok-str">"José Rafael Camejo"</span><span class="tok-punc">,</span>
  <span class="tok-key">"role"</span><span class="tok-punc">:</span> <span class="tok-str">"Full Stack &amp; AI Engineer"</span><span class="tok-punc">,</span>
  <span class="tok-key">"backend"</span><span class="tok-punc">:</span> <span class="tok-punc">[</span><span class="tok-str">"PHP"</span><span class="tok-punc">,</span> <span class="tok-str">"Ruby"</span><span class="tok-punc">,</span> <span class="tok-str">"Python"</span><span class="tok-punc">],</span>
  <span class="tok-key">"frontend"</span><span class="tok-punc">:</span> <span class="tok-punc">[</span><span class="tok-str">"Vue.js"</span><span class="tok-punc">,</span> <span class="tok-str">"React"</span><span class="tok-punc">],</span>
  <span class="tok-key">"ai"</span><span class="tok-punc">:</span> <span class="tok-punc">[</span><span class="tok-str">"LLMs"</span><span class="tok-punc">,</span> <span class="tok-str">"Agent Skills"</span><span class="tok-punc">,</span> <span class="tok-str">"MCP"</span><span class="tok-punc">],</span>
  <span class="tok-key">"infra"</span><span class="tok-punc">:</span> <span class="tok-punc">[</span><span class="tok-str">"Docker"</span><span class="tok-punc">,</span> <span class="tok-str">"MySQL"</span><span class="tok-punc">,</span> <span class="tok-str">"Redis"</span><span class="tok-punc">,</span> <span class="tok-str">"CI/CD"</span><span class="tok-punc">]</span>
<span class="tok-punc">}</span></code></pre>
          </div>
        </div>
      </div>
    </section>

    <!-- Skills -->
    <section id="skills" class="section section-muted">
      <div class="container">
        <div class="section-header">
          <span class="section-kicker">02 / Stack &amp; Skills</span>
          <h2 class="section-title">{{ t('skills') }}</h2>
        </div>

        <div class="skills-grid">
          <div v-for="skill in skills" :key="skill.name" class="skill-card">
            <div class="skill-icon-box">
              <AppIcon :name="skill.icon" />
            </div>
            <h3>{{ skill.name }}</h3>
            <p>{{ t(skill.descKey) }}</p>
          </div>
        </div>
      </div>
    </section>

    <!-- AI, Skills & Automation Showcase -->
    <section id="ai" class="section">
      <div class="container">
        <div class="section-header">
          <span class="section-kicker">03 / {{ t('ai_section_kicker') }}</span>
          <h2 class="section-title">{{ t('ai_section_title') }}</h2>
          <p class="section-subtitle">{{ t('ai_section_subtitle') }}</p>
        </div>

        <div class="skills-grid">
          <div v-for="item in aiHighlights" :key="item.titleKey" class="skill-card">
            <div class="skill-icon-box">
              <AppIcon :name="item.icon" />
            </div>
            <h3>{{ t(item.titleKey) }}</h3>
            <p>{{ t(item.descKey) }}</p>
            <div class="post-tags" style="margin-top: 14px; margin-bottom: 0">
              <span v-for="badge in item.badges" :key="badge" class="tag-pill">
                {{ badge }}
              </span>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Latest Posts -->
    <section v-if="latestPosts.length" class="section section-muted">
      <div class="container">
        <div class="section-header-row">
          <div>
            <span class="section-kicker">04 / {{ t('blog') }}</span>
            <h2 class="section-title">{{ t('latest_posts') }}</h2>
          </div>
          <RouterLink to="/blog" class="btn btn-secondary">
            {{ t('view_all_posts') }} <AppIcon name="arrow-right" />
          </RouterLink>
        </div>

        <div class="posts-grid">
          <article v-for="post in latestPosts" :key="post.id" class="post-card">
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
              </div>
              <h3>
                <RouterLink :to="`/blog/${post.slug}`">{{ post.title }}</RouterLink>
              </h3>
              <div
                v-if="post.excerpt"
                class="post-excerpt"
                v-html="renderedExcerpts[post.id] || ''"
              ></div>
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
      </div>
    </section>

    <!-- Contact -->
    <section id="contact" class="section">
      <div class="container">
        <div class="section-header">
          <span class="section-kicker">05 / {{ t('contact') }}</span>
          <h2 class="section-title">{{ t('get_in_touch') }}</h2>
          <p class="section-subtitle">{{ t('contact_description') }}</p>
        </div>

        <div class="contact-grid">
          <ContactForm />

          <div class="card-surface">
            <h3 style="font-size: 1.1rem; font-weight: 700">{{ t('other_contact_methods') }}</h3>
            <div class="social-list">
              <a
                v-for="item in socials"
                :key="item.label"
                :href="item.url"
                class="social-item"
                target="_blank"
                rel="noopener noreferrer"
              >
                <span class="social-item-left">
                  <AppIcon :name="item.icon" />
                  <span>{{ item.label }}</span>
                </span>
                <AppIcon name="arrow-up-right-from-square" class="social-ext-icon" />
              </a>
            </div>
          </div>
        </div>
      </div>
    </section>
  </div>
</template>

<script setup>
import { onMounted, ref, watch } from 'vue';
import { api } from '../services/api';
import { i18nState, t } from '../i18n/messages';
import { buildWebsiteJsonLd, updateSeoMeta } from '../utils/seo';
import ContactForm from '../components/ContactForm.vue';
import AppIcon from '../components/AppIcon.vue';

const skills = [
  { name: 'IA & LLMs (Gemini, OpenAI, Claude)', descKey: 'skill_ai_description', icon: 'brain' },
  { name: 'Agent Skills & MCP', descKey: 'skill_agent_skills_description', icon: 'wand-magic-sparkles' },
  { name: 'PHP (CodeIgniter, CakePHP, Laravel)', descKey: 'skill_php_description', icon: 'php' },
  { name: 'Ruby & Ruby on Rails', descKey: 'skill_ruby_description', icon: 'gem' },
  { name: 'Python (Django, Flask)', descKey: 'skill_python_description', icon: 'python' },
  { name: 'JavaScript (Vue.js, React, Node.js)', descKey: 'skill_javascript_description', icon: 'vuejs' },
  { name: 'APIs REST & Redis', descKey: 'skill_architecture_description', icon: 'diagram-project' },
  { name: 'MySQL & PostgreSQL', descKey: 'skill_database_description', icon: 'database' },
  { name: 'Docker & Containers', descKey: 'skill_docker_description', icon: 'docker' },
  { name: 'CI/CD & Cloud', descKey: 'skill_cicd_description', icon: 'cloud' },
  { name: 'Git & GitHub', descKey: 'skill_git_description', icon: 'git-alt' },
];

const aiHighlights = [
  {
    icon: 'wand-magic-sparkles',
    titleKey: 'ai_card_skills_title',
    descKey: 'ai_card_skills_desc',
    badges: ['SKILL.md', 'Rules', 'Workflows'],
  },
  {
    icon: 'plug',
    titleKey: 'ai_card_mcp_title',
    descKey: 'ai_card_mcp_desc',
    badges: ['MCP', 'APIs', 'Postman', 'SQL'],
  },
  {
    icon: 'robot',
    titleKey: 'ai_card_workflow_title',
    descKey: 'ai_card_workflow_desc',
    badges: ['Code Review', 'Tests', 'Docs'],
  },
];

const socials = [
  { label: 'GitHub', url: 'https://github.com/joserafael', icon: 'github' },
  { label: 'LinkedIn', url: 'https://www.linkedin.com/in/jose-rafael-camejo/', icon: 'linkedin' },
  { label: 'Bluesky', url: 'https://bsky.app/profile/josecamejo.com.br', icon: 'bluesky' },
  { label: 'X (Twitter)', url: 'https://www.x.com/joserafael', icon: 'twitter' },
];

const latestPosts = ref([]);
const renderedExcerpts = ref({});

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

async function loadLatestPosts() {
  try {
    const res = await api.getPosts({ per_page: 3, language: i18nState.locale });
    const posts = res.data || [];
    latestPosts.value = posts;
    if (posts.some((post) => post.excerpt)) {
      const { renderMarkdown } = await import('../utils/markdown');
      const map = {};
      for (const post of posts) {
        if (post.excerpt) {
          map[post.id] = renderMarkdown(post.excerpt);
        }
      }
      renderedExcerpts.value = map;
    } else {
      renderedExcerpts.value = {};
    }
  } catch {
    latestPosts.value = [];
    renderedExcerpts.value = {};
  }
}

function syncSeo() {
  const description = t('passionate_about_technology');
  updateSeoMeta({
    title: `José Rafael Camejo — ${t('full_stack_developer')}`,
    description,
    image: '/images/profile.jpg',
    type: 'website',
    locale: i18nState.locale,
    jsonLd: buildWebsiteJsonLd({ description, locale: i18nState.locale }),
  });
}

onMounted(() => {
  syncSeo();
  loadLatestPosts();
});
watch(() => i18nState.locale, () => {
  syncSeo();
  loadLatestPosts();
});
</script>
