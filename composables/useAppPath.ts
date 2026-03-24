export const useAppPath = () => {
  const config = useRuntimeConfig()

  const normalizeBase = (value?: string | null) => {
    if (!value || value === '/') return ''
    return `/${value.replace(/^\/+|\/+$/g, '')}`
  }

  const appBase = normalizeBase(config.app.baseURL)

  const withBase = (path = '') => {
    if (!path) return appBase || '/'
    if (/^https?:\/\//i.test(path)) return path
    if (!path.startsWith('/')) path = `/${path}`
    return `${appBase}${path}` || path
  }

  const withApi = (path = '') => {
    if (!path) return withBase('/api-php')
    return withBase(`/api-php${path.startsWith('/') ? path : `/${path}`}`)
  }

  return {
    appBase,
    withBase,
    withApi
  }
}
