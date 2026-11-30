const SITE_NAME = 'José Rafael Camejo';
const DEFAULT_IMAGE = '/images/profile.jpg';

function toAbsoluteUrl(pathOrUrl) {
  if (!pathOrUrl) return `${window.location.origin}${DEFAULT_IMAGE}`;
  if (/^https?:\/\//i.test(pathOrUrl)) return pathOrUrl;
  const normalized = pathOrUrl.startsWith('/') ? pathOrUrl : `/${pathOrUrl}`;
  return `${window.location.origin}${normalized}`;
}

function setMeta(attr, key, content) {
  let el = document.head.querySelector(`meta[${attr}="${key}"]`);
  if (!el) {
    el = document.createElement('meta');
    el.setAttribute(attr, key);
    document.head.appendChild(el);
  }
  el.setAttribute('content', content);
}

function setCanonical(url) {
  let el = document.head.querySelector('link[rel="canonical"]');
  if (!el) {
    el = document.createElement('link');
    el.setAttribute('rel', 'canonical');
    document.head.appendChild(el);
  }
  el.setAttribute('href', url);
}

export function updateSeoMeta({
  title = `${SITE_NAME} — Full Stack Developer & Blog`,
  description = 'Full Stack Developer passionate about technology, AI, Agent Skills, and scalable web applications.',
  image = DEFAULT_IMAGE,
  type = 'website',
  url = window.location.href,
} = {}) {
  const absoluteImage = toAbsoluteUrl(image);

  document.title = title;
  setCanonical(url);

  setMeta('name', 'description', description);
  setMeta('property', 'og:type', type);
  setMeta('property', 'og:site_name', SITE_NAME);
  setMeta('property', 'og:title', title);
  setMeta('property', 'og:description', description);
  setMeta('property', 'og:url', url);
  setMeta('property', 'og:image', absoluteImage);
  setMeta('property', 'og:image:alt', title);

  setMeta('name', 'twitter:card', 'summary_large_image');
  setMeta('name', 'twitter:site', '@joserafael');
  setMeta('name', 'twitter:creator', '@joserafael');
  setMeta('name', 'twitter:title', title);
  setMeta('name', 'twitter:description', description);
  setMeta('name', 'twitter:image', absoluteImage);
}
