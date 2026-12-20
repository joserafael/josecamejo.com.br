import { describe, it, expect, vi, beforeEach, afterEach } from 'vitest';
import { mount, flushPromises } from '@vue/test-utils';
import SharePostButton from '../src/components/SharePostButton.vue';
import { api } from '../src/services/api';
import { setLocale } from '../src/i18n/messages';

vi.mock('../src/services/api', () => ({
  api: {
    sharePost: vi.fn(),
  },
}));

describe('SharePostButton', () => {
  const samplePost = {
    id: 1,
    title: 'Arquitectura REST en CodeIgniter 4',
    slug: 'arquitectura-rest-ci4',
    shares_count: 4,
  };

  let writeTextMock;

  beforeEach(() => {
    vi.clearAllMocks();
    vi.useFakeTimers();
    setLocale('es');
    writeTextMock = vi.fn().mockResolvedValue(undefined);
    Object.defineProperty(navigator, 'clipboard', {
      value: { writeText: writeTextMock },
      configurable: true,
    });
    api.sharePost.mockResolvedValue({
      data: { post_id: 1, slug: samplePost.slug, shares_count: 5 },
    });
  });

  afterEach(() => {
    vi.useRealTimers();
  });

  it('copies post title and full link to clipboard, tracks share click, and updates counter', async () => {
    const wrapper = mount(SharePostButton, {
      props: { post: samplePost, showCount: true },
    });

    expect(wrapper.text()).toContain('Compartir');
    expect(wrapper.text()).toContain('4');
    expect(wrapper.find('button').attributes('data-tooltip')).toBe('Copiar título y link');

    await wrapper.find('button').trigger('click');
    await flushPromises();

    const expectedUrl = `${window.location.origin}/blog/${samplePost.slug}`;
    expect(writeTextMock).toHaveBeenCalledWith(`${samplePost.title}\n${expectedUrl}`);
    expect(api.sharePost).toHaveBeenCalledWith(samplePost.slug);
    expect(wrapper.text()).toContain('¡Título y enlace copiados!');
    expect(wrapper.emitted('shared')?.at(-1)).toEqual([5]);

    vi.advanceTimersByTime(2300);
    await flushPromises();

    expect(wrapper.text()).toContain('Compartir');
    expect(wrapper.text()).toContain('5');
  });

  it('still copies to clipboard if share tracking request fails', async () => {
    api.sharePost.mockRejectedValueOnce(new Error('Network error'));

    const wrapper = mount(SharePostButton, {
      props: { post: samplePost, showCount: true },
    });

    await wrapper.find('button').trigger('click');
    await flushPromises();

    expect(writeTextMock).toHaveBeenCalledTimes(1);
    expect(wrapper.text()).toContain('¡Título y enlace copiados!');
  });

  it('hides share counter by default while still exposing hover tooltip', () => {
    const wrapper = mount(SharePostButton, {
      props: { post: samplePost },
    });

    expect(wrapper.find('.share-post-count').exists()).toBe(false);
    expect(wrapper.find('button').attributes('data-tooltip')).toBe('Copiar título y link');
  });
});
