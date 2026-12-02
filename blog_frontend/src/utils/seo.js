const SITE_NAME = 'José Rafael Camejo';
const DEFAULT_IMAGE = '/images/profile.jpg';
const DEFAULT_DESCRIPTION =
  'Full Stack Developer passionate about technology, AI, Agent Skills, and scalable web applications.';

const OG_LOCALE_MAP = {
  pt: 'pt_BR',
  en: 'en_US',
  es: 'es_ES',
};

function toAbsoluteUrl(pathOrUrl) {
  if (!pathOrUrl) return `${window.location.origin}${DEFAULT_IMAGE}`;
  if (/^https?:\/\//i.test(pathOrUrl)) return pathOrUrl;
  const normalized = pathOrUrl.startsWith('/') ? pathOrUrl : `/${pathOrUrl}`;
  return `${window.location.origin}${normalized}`;
}

export function normalizeCanonicalUrl(rawUrl) {
  try {
    const parsed = new URL(rawUrl || window.location.href, window.location.origin);
    parsed.search = '';
    parsed.hash = '';
    return parsed.toString();
  } catch {
    return `${window.location.origin}${window.location.pathname}`;
  }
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

function removeMeta(attr, key) {
  document.head.querySelectorAll(`meta[${attr}="${key}"]`).forEach((el) => el.remove());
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

function setJsonLd(data) {
  const existing = document.head.querySelector('script[type="application/ld+json"][data-seo-managed="true"]');
  if (!data) {
    existing?.remove();
    return;
  }
  let el = existing;
  if (!el) {
    el = document.createElement('script');
    el.setAttribute('type', 'application/ld+json');
    el.setAttribute('data-seo-managed', 'true');
    document.head.appendChild(el);
  }
  el.textContent = JSON.stringify(data);
}

function toIsoDate(dateStr) {
  if (!dateStr) return '';
  const normalized = String(dateStr).includes('T') ? String(dateStr) : String(dateStr).replace(' ', 'T') + 'Z';
  const d = new Date(normalized);
  return Number.isNaN(d.getTime()) ? '' : d.toISOString();
}

export function buildWebsiteJsonLd({ description = DEFAULT_DESCRIPTION, locale = 'en' } = {}) {
  const origin = window.location.origin;
  return {
    '@context': 'https://schema.org',
    '@graph': [
      {
        '@type': 'WebSite',
        '@id': `${origin}/#website`,
        name: SITE_NAME,
        url: `${origin}/`,
        description,
        inLanguage: locale,
      },
      {
        '@type': 'Person',
        '@id': `${origin}/#person`,
        name: SITE_NAME,
        url: `${origin}/`,
        image: toAbsoluteUrl(DEFAULT_IMAGE),
        jobTitle: 'Full Stack Developer',
        sameAs: ['https://github.com/joserafael', 'https://x.com/joserafael'],
      },
    ],
  };
}

export function buildBlogListJsonLd({ title, description, locale = 'en' } = {}) {
  const origin = window.location.origin;
  return {
    '@context': 'https://schema.org',
    '@graph': [
      {
        '@type': 'Blog',
        name: title || `${SITE_NAME} — Blog`,
        description: description || DEFAULT_DESCRIPTION,
        url: `${origin}/blog`,
        inLanguage: locale,
        author: {
          '@type': 'Person',
          name: SITE_NAME,
          url: `${origin}/`,
        },
      },
      {
        '@type': 'BreadcrumbList',
        itemListElement: [
          { '@type': 'ListItem', position: 1, name: 'Home', item: `${origin}/` },
          { '@type': 'ListItem', position: 2, name: 'Blog', item: `${origin}/blog` },
        ],
      },
    ],
  };
}

export function buildBlogPostJsonLd(post) {
  if (!post) return null;
  const origin = window.location.origin;
  const url = `${origin}/blog/${encodeURIComponent(post.slug)}`;
  const title = post.meta_title || post.title;
  const description = post.meta_description || post.excerpt || post.title;
  const image = toAbsoluteUrl(post.featured_image || DEFAULT_IMAGE);
  const datePublished = toIsoDate(post.published_at || post.created_at);
  const dateModified = toIsoDate(post.updated_at || post.published_at || post.created_at);
  const authorName = post.author?.name || SITE_NAME;
  const tags = Array.isArray(post.tags) ? post.tags.map((t) => t.name).filter(Boolean) : [];

  const blogPosting = {
    '@type': 'BlogPosting',
    headline: title,
    description,
    image: [image],
    url,
    inLanguage: post.language || 'en',
    mainEntityOfPage: { '@type': 'WebPage', '@id': url },
    author: { '@type': 'Person', name: authorName, url: `${origin}/` },
    publisher: {
      '@type': 'Person',
      name: SITE_NAME,
      url: `${origin}/`,
      image: toAbsoluteUrl(DEFAULT_IMAGE),
    },
  };

  if (datePublished) blogPosting.datePublished = datePublished;
  if (dateModified) blogPosting.dateModified = dateModified;
  if (post.category?.name) blogPosting.articleSection = post.category.name;
  if (tags.length) blogPosting.keywords = tags.join(', ');

  return {
    '@context': 'https://schema.org',
    '@graph': [
      blogPosting,
      {
        '@type': 'BreadcrumbList',
        itemListElement: [
          { '@type': 'ListItem', position: 1, name: 'Home', item: `${origin}/` },
          { '@type': 'ListItem', position: 2, name: 'Blog', item: `${origin}/blog` },
          { '@type': 'ListItem', position: 3, name: title, item: url },
        ],
      },
    ],
  };
}

export function updateSeoMeta({
  title = `${SITE_NAME} — Full Stack Developer & Blog`,
  description = DEFAULT_DESCRIPTION,
  image = DEFAULT_IMAGE,
  type = 'website',
  url,
  robots = 'index, follow',
  locale,
  publishedTime,
  modifiedTime,
  author,
  section,
  tags = [],
  jsonLd = null,
} = {}) {
  const canonicalUrl = normalizeCanonicalUrl(url);
  const absoluteImage = toAbsoluteUrl(image);

  document.title = title;
  if (locale && typeof document !== 'undefined') {
    document.documentElement.lang = locale;
  }

  setCanonical(canonicalUrl);
  setMeta('name', 'description', description);
  setMeta('name', 'robots', robots);

  setMeta('property', 'og:type', type);
  setMeta('property', 'og:site_name', SITE_NAME);
  setMeta('property', 'og:title', title);
  setMeta('property', 'og:description', description);
  setMeta('property', 'og:url', canonicalUrl);
  setMeta('property', 'og:image', absoluteImage);
  setMeta('property', 'og:image:alt', title);

  if (locale && OG_LOCALE_MAP[locale]) {
    setMeta('property', 'og:locale', OG_LOCALE_MAP[locale]);
  }

  // Clear previous article-specific tags before setting current ones
  removeMeta('property', 'article:published_time');
  removeMeta('property', 'article:modified_time');
  removeMeta('property', 'article:author');
  removeMeta('property', 'article:section');
  removeMeta('property', 'article:tag');

  if (type === 'article') {
    const isoPub = toIsoDate(publishedTime);
    const isoMod = toIsoDate(modifiedTime);
    if (isoPub) setMeta('property', 'article:published_time', isoPub);
    if (isoMod) setMeta('property', 'article:modified_time', isoMod);
    if (author) setMeta('property', 'article:author', author);
    if (section) setMeta('property', 'article:section', section);
    if (Array.isArray(tags)) {
      for (const tag of tags) {
        if (!tag) continue;
        const el = document.createElement('meta');
        el.setAttribute('property', 'article:tag');
        el.setAttribute('content', tag);
        document.head.appendChild(el);
      }
    }
  }

  setMeta('name', 'twitter:card', 'summary_large_image');
  setMeta('name', 'twitter:site', '@joserafael');
  setMeta('name', 'twitter:creator', '@joserafael');
  setMeta('name', 'twitter:title', title);
  setMeta('name', 'twitter:description', description);
  setMeta('name', 'twitter:image', absoluteImage);

  setJsonLd(jsonLd);
}
