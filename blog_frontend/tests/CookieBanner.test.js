import { beforeEach, describe, expect, it } from 'vitest';
import { mount } from '@vue/test-utils';
import CookieBanner from '../src/components/CookieBanner.vue';

describe('CookieBanner', () => {
  beforeEach(() => {
    localStorage.clear();
  });

  const mountBanner = () =>
    mount(CookieBanner, {
      global: {
        stubs: {
          RouterLink: { template: '<a><slot /></a>' },
        },
      },
    });

  it('renders on first visit and saves accepted preference', async () => {
    const wrapper = mountBanner();
    await wrapper.vm.$nextTick();
    expect(wrapper.find('.cookie-banner').exists()).toBe(true);

    await wrapper.find('.btn-primary').trigger('click');

    expect(localStorage.getItem('blog_cookie_consent')).toBe('accepted');
    expect(wrapper.find('.cookie-banner').exists()).toBe(false);
  });

  it('saves rejected preference on reject click', async () => {
    const wrapper = mountBanner();
    await wrapper.vm.$nextTick();
    await wrapper.find('.btn-secondary').trigger('click');

    expect(localStorage.getItem('blog_cookie_consent')).toBe('rejected');
    expect(wrapper.find('.cookie-banner').exists()).toBe(false);
  });

  it('stays hidden when preference is already stored', () => {
    localStorage.setItem('blog_cookie_consent', 'accepted');
    const wrapper = mountBanner();
    expect(wrapper.find('.cookie-banner').exists()).toBe(false);
  });
});
