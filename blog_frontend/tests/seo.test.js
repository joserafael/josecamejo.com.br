import { beforeEach, describe, expect, it } from 'vitest';
import {
  buildBlogPostJsonLd,
  buildWebsiteJsonLd,
  normalizeCanonicalUrl,
  updateSeoMeta,
} from '../src/utils/seo.js';

describe('updateSeoMeta', () => {
  beforeEach(() => {
    document.head.innerHTML = '';
    document.title = '';
    document.documentElement.lang = 'en';
  });

  it('sets document title, clean canonical link, robots, Open Graph, and Twitter/X Card meta tags', () => {
    updateSeoMeta({
      title: 'My Post — José Rafael Camejo',
      description: 'Post summary for social networks',
      image: '/uploads/images/cover.png',
      type: 'article',
      url: 'https://josecamejo.com.br/blog/my-post?utm_source=twitter#comments',
      locale: 'pt',
      publishedTime: '2026-11-30 10:00:00',
      modifiedTime: '2026-12-01 12:00:00',
      author: 'José Rafael Camejo',
      section: 'Engineering',
      tags: ['Vue', 'SEO'],
      jsonLd: buildBlogPostJsonLd({
        slug: 'my-post',
        title: 'My Post',
        excerpt: 'Post summary for social networks',
        featured_image: '/uploads/images/cover.png',
        language: 'pt',
        published_at: '2026-11-30 10:00:00',
        updated_at: '2026-12-01 12:00:00',
        author: { name: 'José Rafael Camejo' },
        category: { name: 'Engineering' },
        tags: [{ name: 'Vue' }, { name: 'SEO' }],
      }),
    });

    expect(document.title).toBe('My Post — José Rafael Camejo');
    expect(document.documentElement.lang).toBe('pt');
    expect(document.head.querySelector('link[rel="canonical"]')?.getAttribute('href')).toBe(
      'https://josecamejo.com.br/blog/my-post'
    );
    expect(document.head.querySelector('meta[name="robots"]')?.getAttribute('content')).toBe('index, follow');
    expect(document.head.querySelector('meta[property="og:type"]')?.getAttribute('content')).toBe('article');
    expect(document.head.querySelector('meta[property="og:locale"]')?.getAttribute('content')).toBe('pt_BR');
    expect(document.head.querySelector('meta[property="article:section"]')?.getAttribute('content')).toBe(
      'Engineering'
    );
    expect(document.head.querySelectorAll('meta[property="article:tag"]').length).toBe(2);
    expect(document.head.querySelector('meta[name="twitter:card"]')?.getAttribute('content')).toBe(
      'summary_large_image'
    );

    const ldScript = document.head.querySelector('script[type="application/ld+json"]');
    expect(ldScript).not.toBeNull();
    const parsed = JSON.parse(ldScript.textContent);
    expect(parsed['@graph'][0]['@type']).toBe('BlogPosting');
    expect(parsed['@graph'][1]['@type']).toBe('BreadcrumbList');
  });

  it('clears stale article meta tags and supports noindex on non-article routes', () => {
    updateSeoMeta({
      type: 'article',
      section: 'Tech',
      tags: ['PHP'],
      jsonLd: buildWebsiteJsonLd({ locale: 'es' }),
    });

    updateSeoMeta({
      title: '404 — José Rafael Camejo',
      type: 'website',
      robots: 'noindex, nofollow',
    });

    expect(document.head.querySelector('meta[name="robots"]')?.getAttribute('content')).toBe(
      'noindex, nofollow'
    );
    expect(document.head.querySelector('meta[property="article:section"]')).toBeNull();
    expect(document.head.querySelectorAll('meta[property="article:tag"]').length).toBe(0);
    expect(document.head.querySelector('script[type="application/ld+json"]')).toBeNull();
  });

  it('strips tracking query strings and hashes from canonical URLs', () => {
    expect(normalizeCanonicalUrl('https://josecamejo.com.br/blog?utm_source=google&fbclid=123#top')).toBe(
      'https://josecamejo.com.br/blog'
    );
  });
});
