type TranslationKey = keyof typeof import('../../../lang/en.json')

export const t = (key: TranslationKey) => Nova.config('translations')[key] ?? key
