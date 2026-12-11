import { createRouter, createWebHistory } from 'vue-router';
import { isAuthenticated } from '../composables/auth';
import { api } from '../services/api';
import HomeView from '../views/HomeView.vue';
import BlogListView from '../views/BlogListView.vue';
import BlogPostView from '../views/BlogPostView.vue';
import PrivacyPolicyView from '../views/PrivacyPolicyView.vue';
import NotFoundView from '../views/NotFoundView.vue';
import { updateSeoMeta } from '../utils/seo';
import AdminLoginView from '../views/admin/AdminLoginView.vue';
import AdminLayout from '../views/admin/AdminLayout.vue';
import AdminDashboardView from '../views/admin/AdminDashboardView.vue';
import AdminAnalyticsView from '../views/admin/AdminAnalyticsView.vue';
import AdminPostsView from '../views/admin/AdminPostsView.vue';
import AdminCategoriesView from '../views/admin/AdminCategoriesView.vue';
import AdminTagsView from '../views/admin/AdminTagsView.vue';
import AdminMediaView from '../views/admin/AdminMediaView.vue';
import AdminCommentsView from '../views/admin/AdminCommentsView.vue';
import AdminMessagesView from '../views/admin/AdminMessagesView.vue';
import AdminAccountView from '../views/admin/AdminAccountView.vue';
import AdminNfseView from '../views/admin/AdminNfseView.vue';

const router = createRouter({
  history: createWebHistory(),
  routes: [
    { path: '/', name: 'home', component: HomeView },
    { path: '/blog', name: 'blog', component: BlogListView },
    { path: '/blog/:slug', name: 'post', component: BlogPostView },
    { path: '/privacy-policy', name: 'privacy-policy', component: PrivacyPolicyView },
    { path: '/admin/login', name: 'admin-login', component: AdminLoginView },
    {
      path: '/admin',
      component: AdminLayout,
      meta: { requiresAuth: true },
      children: [
        { path: '', name: 'admin-dashboard', component: AdminDashboardView, meta: { title: 'Visão Geral' } },
        { path: 'analytics', name: 'admin-analytics', component: AdminAnalyticsView, meta: { title: 'Estatísticas' } },
        { path: 'posts', name: 'admin-posts', component: AdminPostsView, meta: { title: 'Posts' } },
        { path: 'categories', name: 'admin-categories', component: AdminCategoriesView, meta: { title: 'Categorias' } },
        { path: 'tags', name: 'admin-tags', component: AdminTagsView, meta: { title: 'Tags' } },
        { path: 'media', name: 'admin-media', component: AdminMediaView, meta: { title: 'Mídia' } },
        { path: 'comments', name: 'admin-comments', component: AdminCommentsView, meta: { title: 'Comentários' } },
        { path: 'messages', name: 'admin-messages', component: AdminMessagesView, meta: { title: 'Mensagens' } },
        { path: 'nfse', name: 'admin-nfse', component: AdminNfseView, meta: { title: 'NFS-e (Indaiatuba)' } },
        { path: 'account', name: 'admin-account', component: AdminAccountView, meta: { title: 'Minha Conta' } },
      ],
    },
    { path: '/:pathMatch(.*)*', name: 'not-found', component: NotFoundView },
  ],
  scrollBehavior(to) {
    if (to.hash) {
      return { el: to.hash, behavior: 'smooth' };
    }
    return { top: 0 };
  },
});

router.beforeEach((to) => {
  if (to.meta.requiresAuth && !isAuthenticated()) {
    return { name: 'admin-login' };
  }
  if (to.name === 'admin-login' && isAuthenticated()) {
    return { name: 'admin-dashboard' };
  }
  return true;
});

let initialReferrerSent = false;

router.afterEach((to) => {
  if (to.path.startsWith('/admin')) {
    const pageTitle = to.meta?.title ? `${to.meta.title} — Admin` : 'Admin — José Rafael Camejo';
    updateSeoMeta({
      title: pageTitle,
      robots: 'noindex, nofollow',
    });
    return;
  }

  if (!to.path.startsWith('/admin')) {
    if (typeof window.gtag === 'function') {
      window.gtag('config', 'G-XM7C02S2GB', {
        page_path: to.fullPath,
      });
    }

    const referrer = !initialReferrerSent && typeof document !== 'undefined' ? document.referrer : '';
    initialReferrerSent = true;

    const utmSource = typeof to.query?.utm_source === 'string' ? to.query.utm_source : '';
    const postSlug = to.name === 'post' && typeof to.params?.slug === 'string' ? to.params.slug : '';

    api.trackVisit({
      path: to.path,
      post_slug: postSlug || undefined,
      referrer: referrer || undefined,
      utm_source: utmSource || undefined,
    });
  }
});

export default router;
