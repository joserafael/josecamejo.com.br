import { beforeEach, describe, expect, it, vi } from 'vitest';

describe('i18n browser language detection and fallback', () => {
  beforeEach(() => {
    localStorage.clear();
    vi.resetModules();
  });

  async function loadI18nWithNavigatorLanguages(languages) {
    Object.defineProperty(window.navigator, 'languages', {
      value: languages,
      configurable: true,
    });
    Object.defineProperty(window.navigator, 'language', {
      value: languages[0] || '',
      configurable: true,
    });
    return import('../src/i18n/messages.js');
  }

  it('detects Portuguese (pt-BR -> pt)', async () => {
    const { i18nState, t } = await loadI18nWithNavigatorLanguages(['pt-BR', 'en-US']);
    expect(i18nState.locale).toBe('pt');
    expect(document.documentElement.lang).toBe('pt');
    expect(t('contact_me')).toBe('Entre em Contato');
  });

  it('detects Spanish (es-ES -> es)', async () => {
    const { i18nState, t } = await loadI18nWithNavigatorLanguages(['es-ES']);
    expect(i18nState.locale).toBe('es');
    expect(t('contact_me')).toBe('Contáctame');
  });

  it('falls back to English for unsupported browser languages', async () => {
    const { i18nState, t } = await loadI18nWithNavigatorLanguages(['fr-FR', 'de-DE']);
    expect(i18nState.locale).toBe('en');
    expect(t('contact_me')).toBe('Contact Me');
  });

  it('persists manual locale selection via setLocale', async () => {
    const { i18nState, setLocale } = await loadI18nWithNavigatorLanguages(['en-US']);
    setLocale('es');
    expect(i18nState.locale).toBe('es');
    expect(localStorage.getItem('blog_locale')).toBe('es');
    expect(document.documentElement.lang).toBe('es');
  });
});
