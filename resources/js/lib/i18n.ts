type TranslationParams = Record<string, string | number>;

interface I18nPayload {
    locale: string;
    translations: Record<string, string>;
}

declare global {
    interface Window {
        __UPTIMEBOT__?: I18nPayload;
    }
}

const payload: I18nPayload = window.__UPTIMEBOT__ ?? {
    locale: 'en',
    translations: {},
};

export const locale = payload.locale;

export const intlLocale = locale === 'tr' ? 'tr-TR' : 'en-US';

/**
 * Translate a Turkish source string into the active locale.
 *
 * English translations live in lang/en.json. When a key is missing the
 * Turkish source string is returned unchanged, which keeps Turkish working
 * without a separate dictionary.
 */
export function t(text: string, params?: TranslationParams): string {
    let translated = payload.translations[text] ?? text;

    if (params) {
        for (const [key, value] of Object.entries(params)) {
            translated = translated.split(`:${key}`).join(String(value));
        }
    }

    return translated;
}
