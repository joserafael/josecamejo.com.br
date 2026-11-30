import { beforeEach, describe, expect, it, vi } from 'vitest';
import { flushPromises, mount } from '@vue/test-utils';
import CommentForm from '../src/components/CommentForm.vue';
import { api } from '../src/services/api';

vi.mock('../src/services/api', () => ({
  api: {
    getCaptcha: vi.fn(),
    submitComment: vi.fn(),
  },
}));

describe('CommentForm', () => {
  beforeEach(() => {
    vi.clearAllMocks();
    api.getCaptcha.mockResolvedValue({
      question: '3 + 6 = ?',
      token: 'comment.token',
      expires_in: 900,
    });
  });

  it('shows pending moderation notice when auto_approved is false', async () => {
    api.submitComment.mockResolvedValue({
      auto_approved: false,
      data: { id: 1, status: 'pending' },
    });

    const wrapper = mount(CommentForm, {
      props: { postSlug: 'welcome-to-my-blog' },
    });
    await flushPromises();

    await wrapper.find('#comment-name').setValue('Reader');
    await wrapper.find('#comment-email').setValue('reader@example.com');
    await wrapper.find('#comment-content').setValue('First comment!');
    await wrapper.find('#comment-captcha').setValue('9');

    await wrapper.find('form').trigger('submit.prevent');
    await flushPromises();

    expect(api.submitComment).toHaveBeenCalledWith(
      'welcome-to-my-blog',
      expect.objectContaining({
        author_name: 'Reader',
        author_email: 'reader@example.com',
        captcha_token: 'comment.token',
        captcha_answer: 9,
      })
    );
    expect(wrapper.find('.alert-info').exists()).toBe(true);
    expect(wrapper.emitted('submitted')).toBeTruthy();
  });

  it('shows success notice when comment is auto-approved', async () => {
    api.submitComment.mockResolvedValue({
      auto_approved: true,
      data: { id: 3, status: 'approved' },
    });

    const wrapper = mount(CommentForm, {
      props: { postSlug: 'welcome-to-my-blog' },
    });
    await flushPromises();

    await wrapper.find('#comment-name').setValue('Reader');
    await wrapper.find('#comment-email').setValue('reader@example.com');
    await wrapper.find('#comment-content').setValue('Third comment!');
    await wrapper.find('#comment-captcha').setValue('9');

    await wrapper.find('form').trigger('submit.prevent');
    await flushPromises();

    expect(wrapper.find('.alert-success').exists()).toBe(true);
  });
});
