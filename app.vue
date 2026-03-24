<template>
  <div>
    <NuxtLayout>
      <NuxtPage />
    </NuxtLayout>
  </div>
</template>

<script setup>
import { computed, onMounted } from 'vue'
import { applyTheme } from '~/utils/themes'

const { withApi, withBase, appBase } = useAppPath()
const appSettings = useState('app_settings', () => ({
  company_name: 'Flux System',
  company_logo: null
}))

const faviconHref = computed(() => {
  if (!appSettings.value.company_logo) {
    return withBase('/favicon.ico')
  }

  return withBase(`/uploads/logo/${appSettings.value.company_logo}`)
})

useHead(() => ({
  title: appSettings.value.company_name || 'Flux System',
  link: [
    { rel: 'icon', type: 'image/x-icon', href: faviconHref.value },
    { rel: 'shortcut icon', type: 'image/x-icon', href: faviconHref.value },
    { rel: 'apple-touch-icon', href: faviconHref.value }
  ]
}))

onMounted(() => {
  patchSubfolderRequests()

  const storedTheme = localStorage.getItem('theme_color')
  if (storedTheme) applyTheme(storedTheme)
  else applyTheme('ocean')

  if (!appSettings.value.company_name || appSettings.value.company_name === 'Flux System' || !appSettings.value.company_logo) {
    loadAppSettings()
  }
})

const loadAppSettings = async () => {
  try {
    const res = await fetch(withApi('/settings.php'))
    if (!res.ok) return

    const settings = await res.json()
    if (settings.company_name) {
      appSettings.value.company_name = settings.company_name
    }
    appSettings.value.company_logo = settings.company_logo || null
  } catch (error) {
    console.warn('Failed to load app settings for favicon', error)
  }
}

const patchSubfolderRequests = () => {
  if (typeof window === 'undefined' || !appBase) return

  const prefixPath = (input) => {
    if (typeof input !== 'string') return input
    if (/^https?:\/\//i.test(input)) return input
    if (input.startsWith('/api-php') || input.startsWith('/uploads') || input.startsWith('/Foto ')) {
      return withBase(input)
    }
    return input
  }

  if (!window.__fluxFetchPatched) {
    const nativeFetch = window.fetch.bind(window)
    window.fetch = (input, init) => {
      if (typeof input === 'string') {
        return nativeFetch(prefixPath(input), init)
      }

      if (input instanceof Request) {
        return nativeFetch(new Request(prefixPath(input.url), input), init)
      }

      return nativeFetch(input, init)
    }
    window.__fluxFetchPatched = true
  }

  if (!window.__fluxOpenPatched) {
    const nativeOpen = window.open.bind(window)
    window.open = (url, target, features) => nativeOpen(prefixPath(url), target, features)
    window.__fluxOpenPatched = true
  }
}
</script>

<style>
/* Global Styles */
body {
  @apply bg-slate-50 dark:bg-slate-900;
}
</style>
