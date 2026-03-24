export default defineNuxtRouteMiddleware((to, from) => {
  // Jalankan hanya di Client-Side karena auth disimpan per tab via sessionStorage
  if (process.client) {
    const token = sessionStorage.getItem('auth_token')
    
    // 1. Jika User mencoba ke Login page saat sudah login -> Redirect ke Dashboard
    if (to.path === '/login' && token) {
      return navigateTo('/')
    }

    // 2. Jika User mencoba ke halaman lain (proteksi) tanpa token -> Redirect ke Login
    // Kecuali halaman Login itu sendiri
    if (to.path !== '/login' && !token) {
      return navigateTo('/login')
    }
  }
})
