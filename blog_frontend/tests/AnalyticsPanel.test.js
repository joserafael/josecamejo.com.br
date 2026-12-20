import { describe, it, expect, vi, beforeEach } from 'vitest';
import { mount, flushPromises } from '@vue/test-utils';
import AnalyticsPanel from '../src/components/admin/AnalyticsPanel.vue';
import { api } from '../src/services/api';

vi.mock('../src/services/api', () => ({
  api: {
    adminGetAnalytics: vi.fn(),
  },
}));

const mockResponse = {
  data: {
    range: { mode: 'days', from: '2026-11-26', to: '2026-12-02', group_by: 'day' },
    summary: {
      total_visits: 15,
      unique_visitors: 10,
      total_shares: 7,
      top_country: 'Brazil',
      top_source: 'Google',
      top_shared_post: 'Welcome',
    },
    timeline: [
      { label: '2026-12-01', visits: 5, unique_visitors: 4 },
      { label: '2026-12-02', visits: 10, unique_visitors: 6 },
    ],
    countries: [{ name: 'Brazil', code: 'BR', visits: 12, percentage: 80 }],
    cities: [{ name: 'São Paulo', country: 'Brazil', visits: 9, percentage: 60 }],
    browsers: [{ name: 'Chrome', visits: 11, percentage: 73.3 }],
    operating_systems: [{ name: 'macOS', visits: 8, percentage: 53.3 }],
    sources: [{ name: 'Google', visits: 10, percentage: 66.7 }],
    top_pages: [{ path: '/blog/welcome', title: 'Welcome', visits: 10 }],
    top_shared_posts: [
      {
        post_id: 1,
        title: 'Welcome Post Shared',
        slug: 'welcome',
        path: '/blog/welcome',
        shares: 7,
        all_time_shares: 12,
        percentage: 100,
      },
    ],
  },
};

describe('AnalyticsPanel', () => {
  beforeEach(() => {
    vi.clearAllMocks();
    api.adminGetAnalytics.mockResolvedValue(mockResponse);
  });

  it('renders country, city, browser, os, and source breakdowns', async () => {
    const wrapper = mount(AnalyticsPanel, {
      props: { title: 'Estatísticas de Visitas', showTopPages: true },
    });
    await flushPromises();

    expect(api.adminGetAnalytics).toHaveBeenCalledWith({ mode: 'days', days: 30 });
    expect(wrapper.text()).toContain('Brazil');
    expect(wrapper.text()).toContain('São Paulo');
    expect(wrapper.text()).toContain('Chrome');
    expect(wrapper.text()).toContain('macOS');
    expect(wrapper.text()).toContain('Google');
    expect(wrapper.text()).toContain('Welcome');
    expect(wrapper.text()).toContain('Compartilhamentos');
    expect(wrapper.text()).toContain('Posts Mais Compartilhados');
    expect(wrapper.text()).toContain('Welcome Post Shared');
  });

  it('switches between days and month filters', async () => {
    const wrapper = mount(AnalyticsPanel);
    await flushPromises();

    const day7Btn = wrapper.findAll('button').find((b) => b.text() === '7d');
    await day7Btn.trigger('click');
    await flushPromises();
    expect(api.adminGetAnalytics).toHaveBeenLastCalledWith({ mode: 'days', days: 7 });

    const monthTab = wrapper.findAll('button').find((b) => b.text() === 'Por Mês');
    await monthTab.trigger('click');
    await flushPromises();
    expect(api.adminGetAnalytics).toHaveBeenLastCalledWith(
      expect.objectContaining({ mode: 'month' })
    );
  });

  it('filters by today (Hoje) and renders hourly timeline', async () => {
    api.adminGetAnalytics.mockResolvedValueOnce(mockResponse).mockResolvedValueOnce({
      data: {
        ...mockResponse.data,
        range: { mode: 'days', from: '2026-12-10', to: '2026-12-10', group_by: 'hour' },
        timeline: [
          { label: '09:00', visits: 3, unique_visitors: 2 },
          { label: '10:00', visits: 7, unique_visitors: 5 },
        ],
      },
    });

    const wrapper = mount(AnalyticsPanel);
    await flushPromises();

    const todayBtn = wrapper.findAll('button').find((b) => b.text() === 'Hoje');
    expect(todayBtn).toBeTruthy();
    await todayBtn.trigger('click');
    await flushPromises();

    expect(api.adminGetAnalytics).toHaveBeenLastCalledWith({ mode: 'days', days: 1 });
    expect(wrapper.text()).toContain('Visitas por Hora');
    expect(wrapper.text()).toContain('09h');
    expect(wrapper.text()).toContain('10h');
  });
});
