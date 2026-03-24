export const useApi = () => {
  const { withApi } = useAppPath()

  const getApiBase = () => {
    if (typeof window === 'undefined') return withApi('')

    const port = window.location.port

    // If running in Nuxt dev server (port 3000)
    if (port === '3000') {
        return 'http://localhost/Zynero_Vue/api-php'
    }

    return withApi('')
  }

  const apiBase = getApiBase()

  const fetchApi = async (endpoint, options = {}) => {
      const url = endpoint.startsWith('/') ? `${apiBase}${endpoint}` : `${apiBase}/${endpoint}`
      const response = await $fetch(url, options)
      
      // Defensively parse strings into JSON if server returned text/html or text/plain
      if (typeof response === 'string') {
          try {
              return JSON.parse(response)
          } catch (e) {
              return response // If it's not JSON, return as is
          }
      }
      return response
  }

  return { apiBase, fetchApi }
}
