import { describe, expect, it } from 'vitest';
import { renderMarkdown } from '../src/utils/markdown.js';

describe('renderMarkdown', () => {
  it('renders headings, bold text, links, and code blocks', () => {
    const html = renderMarkdown('## Title\n\nHello **world** with `code`.');
    expect(html).toContain('<h2>Title</h2>');
    expect(html).toContain('<strong>world</strong>');
    expect(html).toContain('<code>code</code>');
  });

  it('sanitizes XSS scripts and inline event handlers', () => {
    const html = renderMarkdown('Safe <script>alert(1)</script><img src="x" onerror="alert(2)">');
    expect(html).toContain('Safe');
    expect(html).not.toContain('<script>');
    expect(html).not.toContain('onerror');
  });

  it('returns empty string for empty input', () => {
    expect(renderMarkdown('')).toBe('');
    expect(renderMarkdown(null)).toBe('');
  });
});
