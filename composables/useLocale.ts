import id from '~/locales/id'
import en from '~/locales/en'

type Locale = 'id' | 'en'

const messages = { id, en } as const

const getMessage = (source: Record<string, any>, key: string) => {
  return key.split('.').reduce<any>((value, segment) => value?.[segment], source)
}

const interpolate = (template: string, params: Record<string, string | number> = {}) => {
  return template.replace(/\{(\w+)\}/g, (_, token) => String(params[token] ?? ''))
}

export const useLocale = () => {
  const locale = useState<Locale>('app-locale', () => 'id')
  const initialized = useState('app-locale-init', () => false)

  const applyLocaleToDocument = (value: Locale) => {
    if (!import.meta.client) return
    document.documentElement.lang = value
    localStorage.setItem('app-locale', value)
  }

  if (import.meta.client && !initialized.value) {
    const stored = localStorage.getItem('app-locale')
    if (stored === 'id' || stored === 'en') {
      locale.value = stored
    }
    applyLocaleToDocument(locale.value)
    initialized.value = true
  }

  const setLocale = (value: Locale) => {
    locale.value = value
    applyLocaleToDocument(value)
  }

  const t = (key: string, params: Record<string, string | number> = {}) => {
    const activeMessages = messages[locale.value] ?? messages.id
    const fallback = getMessage(messages.id, key)
    const message = getMessage(activeMessages, key) ?? fallback ?? key
    return typeof message === 'string' ? interpolate(message, params) : key
  }

  return {
    locale,
    setLocale,
    t,
    localeOptions: [
      { code: 'id' as Locale, label: 'ID' },
      { code: 'en' as Locale, label: 'EN' }
    ]
  }
}
