import { beforeEach, describe, expect, it, vi } from 'vitest';
import { flushPromises, mount } from '@vue/test-utils';
import ContactForm from '../src/components/ContactForm.vue';
import { api } from '../src/services/api';

vi.mock('../src/services/api', () => ({
  api: {
    getCaptcha: vi.fn(),
    sendMessage: vi.fn(),
  },
}));

describe('ContactForm', () => {
  beforeEach(() => {
    localStorage.clear();
    vi.clearAllMocks();
    api.getCaptcha.mockResolvedValue({
      question: '4 + 5 = ?',
      token: 'signed.token',
      expires_in: 900,
    });
  });

  it('submits valid message with math sum and activates 30-minute cooldown', async () => {
    api.sendMessage.mockResolvedValue({
      message: 'Message sent successfully.',
      cooldown_seconds: 1800,
    });

    const wrapper = mount(ContactForm);
    await flushPromises();

    expect(wrapper.text()).toContain('4 + 5 = ?');

    await wrapper.find('#contact-name').setValue('Maria');
    await wrapper.find('#contact-email').setValue('maria@example.com');
    await wrapper.find('#contact-subject').setValue('Project');
    await wrapper.find('#contact-message').setValue('Hello from Vitest!');
    await wrapper.find('#contact-captcha').setValue('9');

    await wrapper.find('form').trigger('submit.prevent');
    await flushPromises();

    expect(api.sendMessage).toHaveBeenCalledWith(
      expect.objectContaining({
        name: 'Maria',
        email: 'maria@example.com',
        captcha_token: 'signed.token',
        captcha_answer: 9,
      })
    );

    expect(wrapper.find('.alert-success').exists()).toBe(true);
    expect(wrapper.find('.alert-info').exists()).toBe(true);
    expect(wrapper.find('button[type="submit"]').attributes('disabled')).toBeDefined();
    expect(Number(localStorage.getItem('blog_contact_cooldown_until'))).toBeGreaterThan(Date.now());
  });

  it('locks form with countdown when API responds 429', async () => {
    const err = new Error('Too many requests');
    err.status = 429;
    err.data = { retry_after_seconds: 1200 };
    api.sendMessage.mockRejectedValue(err);

    const wrapper = mount(ContactForm);
    await flushPromises();

    await wrapper.find('#contact-name').setValue('Maria');
    await wrapper.find('#contact-email').setValue('maria@example.com');
    await wrapper.find('#contact-subject').setValue('Again');
    await wrapper.find('#contact-message').setValue('Second try');
    await wrapper.find('#contact-captcha').setValue('9');

    await wrapper.find('form').trigger('submit.prevent');
    await flushPromises();

    expect(wrapper.find('.alert-info').exists()).toBe(true);
    expect(wrapper.find('button[type="submit"]').attributes('disabled')).toBeDefined();
  });
});
