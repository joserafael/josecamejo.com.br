import { beforeEach, describe, expect, it } from 'vitest';
import { updateSeoMeta } from '../src/utils/seo.js';

describe('updateSeoMeta', () => {
  beforeEach(() => {
    document.head.innerHTML = '';
    document.title = '';
  });

  it('sets document title, canonical link, Open Graph, and Twitter/X Card meta tags', () => {
    updateSeoMeta({
      title: 'My Post — José Rafael Camejo',
      description: 'Post summary for social networks',
      image: '/uploads/images/cover.png',
      type: 'article',
      url: 'https://josecamejo.com.br/blog/my-post',
    });

    expect(document.title).toBe('My Post — José Rafael Camejo');
    expect(document.head.querySelector('link[rel="canonical"]')?.getAttribute('href')).toBe(
      'https://josecamejo.com.br/blog/my-post'
    );
    expect(document.head.querySelector('meta[property="og:type"]')?.getAttribute('content')).toBe('article');
    expect(document.head.querySelector('meta[property="og:title"]')?.getAttribute('content')).toBe(
      'My Post — José Rafael Camejo'
    );
    expect(document.head.querySelector('meta[property="og:image"]')?.getAttribute('content')).toMatch(
      /^https?:\/\/.*\/uploads\/images\/cover\.png$/
    );
    expect(document.head.querySelector('meta[name="twitter:card"]')?.getAttribute('content')).toBe(
      'summary_large_image'
    );
    expect(document.head.querySelector('meta[name="twitter:image"]')?.getAttribute('content')).toMatch(
      /^https?:\/\/.*\/uploads\/images\/cover\.png$/
    );
  });
});
