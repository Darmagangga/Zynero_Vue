// https://nuxt.com/docs/api/configuration/nuxt-config
import { resolve } from 'node:path'

const isDev = process.env.NODE_ENV === 'development'

export default defineNuxtConfig({
  compatibilityDate: '2024-11-01',
  ssr: false, // Penting agar bisa jalan di hosting PHP tanpa Node.js
  experimental: {
    appManifest: false
  },
  alias: {
    '#app-manifest': resolve(process.cwd(), 'app-manifest.mjs')
  },
  vite: {
    resolve: {
      alias: {
        '#app-manifest': resolve(process.cwd(), 'app-manifest.mjs')
      }
    }
  },
  devServer: {
    host: 'localhost',
    port: 3000
  },
  nitro: {
    serveStatic: true,
  },
  devtools: { enabled: true },

  modules: [
    '@nuxtjs/tailwindcss'
  ],

  app: {
    baseURL: isDev ? '/' : '/flux/',
    head: {
      title: 'Zynero - Premium Business Solution',
      meta: [
        { name: 'viewport', content: 'width=device-width, initial-scale=1' },
      ],
      link: [
        { rel: 'stylesheet', href: 'https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap' }
      ]
    }
  }
})
