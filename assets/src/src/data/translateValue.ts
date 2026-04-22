/**
 * Translate a user-selectable value (e.g. "Forest Green", "Crimson",
 * "Left Swing") to the current frontend language. The source of truth is
 * the same value-translations.json that PHP uses for the email body,
 * copied into the React src so Vite can bundle it.
 *
 * Save English to state (formData keeps authority; the server/email
 * translator works on English keys); only render translated labels.
 */
import map from './value-translations.json'

type TranslationMap = Record<string, Record<string, string>>

const TRANSLATIONS = map as unknown as TranslationMap

export function getCurrentLangKey(): string {
    if (typeof document === 'undefined') return ''
    const raw = (document.documentElement.lang || '').toLowerCase()
    if (!raw) return ''
    // fr-CA, fr-FR, fr → "fr"; en-US, en-CA → "en"
    return raw.slice(0, 2)
}

export function translateValue(value: string): string {
    if (!value) return value
    const lang = getCurrentLangKey()
    if (!lang) return value
    const bucket = TRANSLATIONS[lang]
    if (!bucket) return value
    return bucket[value] ?? value
}
