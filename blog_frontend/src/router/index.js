import { createRouter, createWebHistory } from 'vue-router';
import { isAuthenticated } from '../composables/auth';
import { api } from '../services/api';
import HomeView from '../views/HomeView.vue';
import { updateSeoMeta } from '../utils/seo';

let adminAssetsLoaded = false;
function loadAdminAssets() {
  if (adminAssetsLoaded) return;
  adminAssetsLoaded = true;
  import('../assets/admin.css');
  if (typeof document !== 'undefined' && !document.getElementById('admin-fontawesome-css')) {
    const link = document.createElement('link');
    link.id = 'admin-fontawesome-css';
    link.rel = 'stylesheet';
    link.href = 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css';
    link.crossOrigin = 'anonymous';
    link.referrerPolicy = 'no-referrer';
    document.head.appendChild(link);
  }
}

const router = createRouter({
  history: createWebHistory(),
  routes: [
    { path: '/', name: 'home', component: HomeView },
    { path: '/blog', name: 'blog', component: () => import('../views/BlogListView.vue') },
    { path: '/blog/:slug', name: 'post', component: () => import('../views/BlogPostView.vue') },
    { path: '/privacy-policy', name: 'privacy-policy', component: () => import('../views/PrivacyPolicyView.vue') },
    { path: '/admin/login', name: 'admin-login', component: () => import('../views/admin/AdminLoginView.vue') },
    {
      path: '/admin',
      component: () => import('../views/admin/AdminLayout.vue'),
      meta: { requiresAuth: true },
      children: [
        { path: '', name: 'admin-dashboard', component: () => import('../views/admin/AdminDashboardView.vue'), meta: { title: 'Visão Geral' } },
        { path: 'analytics', name: 'admin-analytics', component: () => import('../views/admin/AdminAnalyticsView.vue'), meta: { title: 'Estatísticas' } },
        { path: 'posts', name: 'admin-posts', component: () => import('../views/admin/AdminPostsView.vue'), meta: { title: 'Posts' } },
        { path: 'categories', name: 'admin-categories', component: () => import('../views/admin/AdminCategoriesView.vue'), meta: { title: 'Categorias' } },
        { path: 'tags', name: 'admin-tags', component: () => import('../views/admin/AdminTagsView.vue'), meta: { title: 'Tags' } },
        { path: 'media', name: 'admin-media', component: () => import('../views/admin/AdminMediaView.vue'), meta: { title: 'Mídia' } },
        { path: 'comments', name: 'admin-comments', component: () => import('../views/admin/AdminCommentsView.vue'), meta: { title: 'Comentários' } },
        { path: 'messages', name: 'admin-messages', component: () => import('../views/admin/AdminMessagesView.vue'), meta: { title: 'Mensagens' } },
        { path: 'nfse', name: 'admin-nfse', component: () => import('../views/admin/AdminNfseView.vue'), meta: { title: 'NFS-e (Indaiatuba)' } },
        { path: 'account', name: 'admin-account', component: () => import('../views/admin/AdminAccountView.vue'), meta: { title: 'Minha Conta' } },
      ],
    },
    { path: '/:pathMatch(.*)*', name: 'not-found', component: () => import('../views/NotFoundView.vue') },
  ],
  scrollBehavior(to) {
    if (to.hash) {
      return { el: to.hash, behavior: 'smooth' };
    }
    return { top: 0 };
  },
});

router.beforeEach((to) => {
  if (to.path.startsWith('/admin')) {
    loadAdminAssets();
  }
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
