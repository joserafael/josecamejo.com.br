const API_BASE = import.meta.env.VITE_API_BASE_URL || '/api/v1';

function getToken() {
  return localStorage.getItem('blog_admin_token') || '';
}

function buildQuery(params = {}) {
  const query = new URLSearchParams();
  Object.entries(params).forEach(([key, value]) => {
    if (value !== undefined && value !== null && value !== '') {
      query.set(key, String(value));
    }
  });
  const qs = query.toString();
  return qs ? `?${qs}` : '';
}

async function request(path, options = {}) {
  const isFormData = options.body instanceof FormData;
  const headers = {
    Accept: 'application/json',
    ...(!isFormData && options.body ? { 'Content-Type': 'application/json' } : {}),
    ...(options.auth ? { Authorization: `Bearer ${getToken()}` } : {}),
    ...(options.headers || {}),
  };

  const response = await fetch(`${API_BASE}${path}`, {
    ...options,
    headers,
  });

  const data = await response.json().catch(() => ({}));

  if (!response.ok) {
    const error = new Error(data.message || data.error || 'Request failed');
    error.status = response.status;
    error.errors = data.messages || data.errors || {};
    error.data = data;
    throw error;
  }

  return data;
}

export const api = {
  // Public
  getCaptcha() {
    return request('/captcha');
  },
  sendMessage(payload) {
    return request('/messages', { method: 'POST', body: JSON.stringify(payload) });
  },
  getPosts(params = {}) {
    return request(`/posts${buildQuery(params)}`);
  },
  getPost(slug) {
    return request(`/posts/${encodeURIComponent(slug)}`);
  },
  sharePost(slug) {
    return request(`/posts/${encodeURIComponent(slug)}/share`, {
      method: 'POST',
    });
  },
  getPostComments(slug) {
    return request(`/posts/${encodeURIComponent(slug)}/comments`);
  },
  submitComment(slug, payload) {
    return request(`/posts/${encodeURIComponent(slug)}/comments`, {
      method: 'POST',
      body: JSON.stringify(payload),
    });
  },
  getCategories(language) {
    return request(`/categories${buildQuery({ language })}`);
  },
  getTags(language) {
    return request(`/tags${buildQuery({ language })}`);
  },
  trackVisit(payload) {
    return request('/analytics/visit', {
      method: 'POST',
      body: JSON.stringify(payload),
    }).catch(() => null);
  },

  // Auth
  login(payload) {
    return request('/auth/login', { method: 'POST', body: JSON.stringify(payload) });
  },
  me() {
    return request('/auth/me', { auth: true });
  },
  updateProfile(payload) {
    return request('/auth/profile', { method: 'PUT', body: JSON.stringify(payload), auth: true });
  },
  updatePassword(payload) {
    return request('/auth/password', { method: 'PUT', body: JSON.stringify(payload), auth: true });
  },
  logout() {
    return request('/auth/logout', { method: 'POST', auth: true });
  },

  // Admin: Posts
  adminListPosts(params = {}) {
    return request(`/admin/posts${buildQuery(params)}`, { auth: true });
  },
  adminGetPost(id) {
    return request(`/admin/posts/${id}`, { auth: true });
  },
  adminCreatePost(payload) {
    return request('/admin/posts', { method: 'POST', body: JSON.stringify(payload), auth: true });
  },
  adminUpdatePost(id, payload) {
    return request(`/admin/posts/${id}`, { method: 'PATCH', body: JSON.stringify(payload), auth: true });
  },
  adminDeletePost(id) {
    return request(`/admin/posts/${id}`, { method: 'DELETE', auth: true });
  },

  // Admin: Categories & Subcategories
  adminListCategories(params = {}) {
    return request(`/admin/categories${buildQuery(params)}`, { auth: true });
  },
  adminCreateCategory(payload) {
    return request('/admin/categories', { method: 'POST', body: JSON.stringify(payload), auth: true });
  },
  adminUpdateCategory(id, payload) {
    return request(`/admin/categories/${id}`, { method: 'PATCH', body: JSON.stringify(payload), auth: true });
  },
  adminDeleteCategory(id) {
    return request(`/admin/categories/${id}`, { method: 'DELETE', auth: true });
  },
  adminListSubcategories(params = {}) {
    return request(`/admin/subcategories${buildQuery(params)}`, { auth: true });
  },
  adminCreateSubcategory(payload) {
    return request('/admin/subcategories', { method: 'POST', body: JSON.stringify(payload), auth: true });
  },
  adminUpdateSubcategory(id, payload) {
    return request(`/admin/subcategories/${id}`, { method: 'PATCH', body: JSON.stringify(payload), auth: true });
  },
  adminDeleteSubcategory(id) {
    return request(`/admin/subcategories/${id}`, { method: 'DELETE', auth: true });
  },

  // Admin: Tags
  adminListTags(params = {}) {
    return request(`/admin/tags${buildQuery(params)}`, { auth: true });
  },
  adminCreateTag(payload) {
    return request('/admin/tags', { method: 'POST', body: JSON.stringify(payload), auth: true });
  },
  adminUpdateTag(id, payload) {
    return request(`/admin/tags/${id}`, { method: 'PATCH', body: JSON.stringify(payload), auth: true });
  },
  adminDeleteTag(id) {
    return request(`/admin/tags/${id}`, { method: 'DELETE', auth: true });
  },

  // Admin: Media
  adminListImages(params = {}) {
    return request(`/admin/images${buildQuery(params)}`, { auth: true });
  },
  adminUploadImage(formData) {
    return request('/admin/images', { method: 'POST', body: formData, auth: true });
  },
  adminDeleteImage(id) {
    return request(`/admin/images/${id}`, { method: 'DELETE', auth: true });
  },
  adminListVideos(params = {}) {
    return request(`/admin/videos${buildQuery(params)}`, { auth: true });
  },
  adminUploadVideo(formData) {
    return request('/admin/videos', { method: 'POST', body: formData, auth: true });
  },
  adminDeleteVideo(id) {
    return request(`/admin/videos/${id}`, { method: 'DELETE', auth: true });
  },

  // Admin: Comments
  adminListComments(params = {}) {
    return request(`/admin/comments${buildQuery(params)}`, { auth: true });
  },
  adminApproveComment(id) {
    return request(`/admin/comments/${id}/approve`, { method: 'PATCH', auth: true });
  },
  adminRejectComment(id) {
    return request(`/admin/comments/${id}/reject`, { method: 'PATCH', auth: true });
  },
  adminDeleteComment(id) {
    return request(`/admin/comments/${id}`, { method: 'DELETE', auth: true });
  },

  // Admin: Messages
  adminListMessages(params = {}) {
    return request(`/admin/messages${buildQuery(params)}`, { auth: true });
  },
  adminGetMessage(id) {
    return request(`/admin/messages/${id}`, { auth: true });
  },
  adminReplyMessage(id, payload) {
    return request(`/admin/messages/${id}/reply`, { method: 'POST', body: JSON.stringify(payload), auth: true });
  },
  adminDeleteMessage(id) {
    return request(`/admin/messages/${id}`, { method: 'DELETE', auth: true });
  },

  // Admin: Analytics
  adminGetAnalytics(params = {}) {
    return request(`/admin/analytics${buildQuery(params)}`, { auth: true });
  },

  // Admin: NFS-e Nacional (Indaiatuba/SP - IBGE 3520509)
  adminListNfse(params = {}) {
    return request(`/admin/nfse${buildQuery(params)}`, { auth: true });
  },
  adminGetNfse(id) {
    return request(`/admin/nfse/${id}`, { auth: true });
  },
  adminCreateNfse(payload) {
    return request('/admin/nfse', { method: 'POST', body: JSON.stringify(payload), auth: true });
  },
  adminResendNfse(id) {
    return request(`/admin/nfse/${id}/reenviar`, { method: 'POST', auth: true });
  },
  adminCancelNfse(id, payload) {
    return request(`/admin/nfse/${id}/cancelar`, { method: 'POST', body: JSON.stringify(payload), auth: true });
  },
  adminGetNfseParametros(cTribNac, params = {}) {
    return request(`/admin/nfse/parametros/${encodeURIComponent(cTribNac)}${buildQuery(params)}`, { auth: true });
  },

  // Admin: NFS-e Clientes (Tomadores)
  adminListNfseClientes(params = {}) {
    return request(`/admin/nfse/clientes${buildQuery(params)}`, { auth: true });
  },
  adminGetNfseCliente(id) {
    return request(`/admin/nfse/clientes/${id}`, { auth: true });
  },
  adminCreateNfseCliente(payload) {
    return request('/admin/nfse/clientes', { method: 'POST', body: JSON.stringify(payload), auth: true });
  },
  adminUpdateNfseCliente(id, payload) {
    return request(`/admin/nfse/clientes/${id}`, { method: 'PATCH', body: JSON.stringify(payload), auth: true });
  },
  adminDeleteNfseCliente(id) {
    return request(`/admin/nfse/clientes/${id}`, { method: 'DELETE', auth: true });
  },
};
