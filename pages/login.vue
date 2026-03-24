<template>
  <div class="relative min-h-screen overflow-hidden bg-[#18311b]">
    <TransitionGroup name="login-bg" tag="div" class="absolute inset-0">
      <img
        v-for="(photo, index) in [loginPhoto]"
        :key="`${photo}-${index}`"
        :src="photo"
        alt="Login Background"
        class="absolute inset-0 h-full w-full object-cover will-change-opacity"
      />
    </TransitionGroup>
    <div class="absolute inset-0 bg-[#1c351d]/55"></div>
    <div class="absolute inset-0 bg-[radial-gradient(circle_at_center,rgba(120,164,93,0.18),transparent_58%)]"></div>

    <div class="relative z-10 flex min-h-screen flex-col px-6 py-8 sm:px-10 lg:px-14">
      <div class="flex flex-1 items-center justify-center">
        <div class="w-full max-w-[26rem] rounded-[26px] bg-white px-7 py-8 shadow-[0_28px_90px_rgba(0,0,0,0.28)] sm:px-8">
          <div class="mb-7 text-center">
            <div v-if="appSettings.company_logo" class="mx-auto mb-4 h-16 w-16 overflow-hidden rounded-sm">
              <img
                :src="withBase(`/uploads/logo/${appSettings.company_logo}`)"
                alt="Company Logo"
                class="h-full w-full object-contain"
              />
            </div>
            <div v-else class="login-brand login-brand-card">
              <span>{{ brandLineOne }}</span>
              <span>{{ brandLineTwo }}</span>
            </div>
            <h1 class="text-[2rem] font-extrabold leading-tight text-[#3f6421]">
              Welcome to<br />
              {{ appSettings.company_name }}
            </h1>
          </div>

          <form @submit.prevent="handleLogin" class="space-y-4">
            <div class="relative">
              <User class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-[#234017]" />
              <input
                v-model="form.username"
                type="text"
                required
                placeholder="Username"
                class="h-11 w-full border border-[#8da27d] bg-transparent pl-10 pr-4 text-sm text-[#2d391f] outline-none transition focus:border-[#4b6b2f] focus:ring-2 focus:ring-[#4b6b2f]/15"
              />
            </div>

            <div class="relative">
              <Lock class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-[#234017]" />
              <input
                v-model="form.password"
                :type="showPassword ? 'text' : 'password'"
                required
                placeholder="Password"
                class="h-11 w-full border border-[#8da27d] bg-transparent pl-10 pr-10 text-sm text-[#2d391f] outline-none transition focus:border-[#4b6b2f] focus:ring-2 focus:ring-[#4b6b2f]/15"
              />
              <button
                type="button"
                @click="showPassword = !showPassword"
                class="absolute right-3 top-1/2 -translate-y-1/2 text-[#7d8d72] transition hover:text-[#3f6421]"
              >
                <Eye v-if="!showPassword" class="h-4 w-4" />
                <EyeOff v-else class="h-4 w-4" />
              </button>
            </div>

            <div class="flex items-center justify-between gap-4 pt-1 text-[11px] text-[#7c8771]">
              <label class="flex items-center gap-2">
                <input
                  type="checkbox"
                  class="h-3.5 w-3.5 rounded-[2px] border-[#8da27d] text-[#4b6b2f] focus:ring-[#4b6b2f]"
                />
                <span>Remember Me</span>
              </label>
              <a href="#" class="transition hover:text-[#3f6421]">Forgot Password?</a>
            </div>

            <div class="pt-4 text-center">
              <button
                type="submit"
                :disabled="loading"
                class="inline-flex min-w-32 items-center justify-center bg-[#3d5f1c] px-8 py-2.5 text-sm font-semibold text-white transition hover:bg-[#304d14] disabled:cursor-not-allowed disabled:opacity-60"
              >
                <span v-if="loading" class="h-4 w-4 animate-spin rounded-full border-2 border-white border-t-transparent"></span>
                <span v-else>Log in</span>
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, ref, reactive, onMounted, onBeforeUnmount } from 'vue'
import { Eye, EyeOff, User, Lock } from 'lucide-vue-next'
import Swal from 'sweetalert2'
const { withApi, withBase } = useAppPath()

definePageMeta({
  layout: false
})

const router = useRouter()
const defaultLoginPhotos = [
  withBase('/Foto 1 (2).png'),
  withBase('/Foto 2 (1).png'),
  withBase('/Foto 3 (1).png'),
  withBase('/Foto 4 (1).jpeg')
]
const currentPhotoIndex = ref(0)
const slideIntervalMs = ref(13000)
const loginPhotos = computed(() => {
  const saved = appSettings.value.login_background_images
  if (!Array.isArray(saved) || !saved.length) return defaultLoginPhotos
  return saved.map((item) => {
    if (/^https?:\/\//i.test(item)) return item
    if (item.startsWith('/')) return withBase(item)
    return withBase(`/uploads/login/${item}`)
  })
})
const loginPhoto = computed(() => loginPhotos.value[currentPhotoIndex.value] || defaultLoginPhotos[0])
const form = reactive({
  username: '',
  password: ''
})
const showPassword = ref(false)
const loading = ref(false)
let photoInterval
const appSettings = ref({
  company_name: 'Flux System',
  company_logo: null,
  login_background_images: [],
  login_background_interval: 13000
})

const brandWords = computed(() => {
  const words = (appSettings.value.company_name || 'Flux System').trim().split(/\s+/).filter(Boolean)
  return words.length ? words : ['Flux', 'System']
})

const brandLineOne = computed(() => brandWords.value.slice(0, 1).join(' '))
const brandLineTwo = computed(() => brandWords.value.slice(1).join(' ') || brandWords.value[0])

onMounted(async () => {
  try {
    const isLocal = window.location.hostname === 'localhost'
    const port = window.location.port
    const apiBase = (isLocal && port === '3000') ? 'http://localhost/Zynero_Vue/api-php' : withApi('')

    const res = await fetch(`${apiBase}/settings.php`)
    if (res.ok) {
      const settings = await res.json()
      appSettings.value.company_name = settings.company_name || appSettings.value.company_name
      appSettings.value.company_logo = settings.company_logo || null
      appSettings.value.login_background_images = Array.isArray(settings.login_background_images) ? settings.login_background_images : []
      appSettings.value.login_background_interval = Math.max(3000, Number(settings.login_background_interval) || 13000)
      slideIntervalMs.value = appSettings.value.login_background_interval
    }
  } catch (e) {
    console.warn('Failed to load settings on login page', e)
  } finally {
    startPhotoRotation()
  }
})

onBeforeUnmount(() => {
  if (photoInterval) {
    window.clearInterval(photoInterval)
  }
})

const startPhotoRotation = () => {
  if (photoInterval) {
    window.clearInterval(photoInterval)
  }
  const interval = Math.max(3000, Number(slideIntervalMs.value) || 13000)
  photoInterval = window.setInterval(() => {
    const total = loginPhotos.value.length || 1
    currentPhotoIndex.value = (currentPhotoIndex.value + 1) % total
  }, interval)
}

const handleLogin = async () => {
  loading.value = true

  try {
    const isLocal = window.location.hostname === 'localhost'
    const port = window.location.port
    const apiBase = (isLocal && port === '3000') ? 'http://localhost/Zynero_Vue/api-php' : withApi('')

    const res = await fetch(`${apiBase}/login.php`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(form)
    })

    const data = await res.json()

    if (!res.ok) {
      throw new Error(data.error || 'Login failed')
    }

    sessionStorage.setItem('auth_token', data.token)
    sessionStorage.setItem('user_info', JSON.stringify(data.user))
    if (data.permissions) {
      sessionStorage.setItem('permissions', JSON.stringify(data.permissions))
    } else {
      sessionStorage.removeItem('permissions')
    }

    // Clear any old persistent auth so closing tab requires login again
    localStorage.removeItem('auth_token')
    localStorage.removeItem('user_info')
    if (data.permissions) {
      localStorage.removeItem('permissions')
    } else {
      localStorage.removeItem('permissions')
    }

    const Toast = Swal.mixin({
      toast: true,
      position: 'top-end',
      showConfirmButton: false,
      timer: 3000,
      timerProgressBar: true
    })

    Toast.fire({
      icon: 'success',
      title: `Welcome back, ${data.user.full_name}!`
    })

    const role = (data.user.role || '').toLowerCase()
    const perms = data.permissions || []
    const username = (data.user.username || '').toLowerCase()

    if (role === 'admin' || username === 'admin') {
      router.push('/')
    } else if (Array.isArray(perms) && perms.includes('menu_dashboard')) {
      router.push('/')
    } else if (Array.isArray(perms) && perms.includes('menu_pos')) {
      router.push('/pos')
    } else {
      router.push('/')
    }
  } catch (error) {
    Swal.fire({
      icon: 'error',
      title: 'Login Failed',
      text: error.message,
      confirmButtonColor: '#ef4444'
    })
  } finally {
    loading.value = false
  }
}
</script>

<style scoped>
.login-brand {
  display: inline-flex;
  flex-direction: column;
  gap: 0.1rem;
  color: #fff;
  font-size: 2rem;
  font-weight: 900;
  line-height: 0.95;
  letter-spacing: -0.04em;
  text-transform: uppercase;
  text-shadow: 0 10px 28px rgba(0, 0, 0, 0.28);
}

.login-brand-card {
  margin-bottom: 1rem;
  color: #3f6421;
  text-shadow: none;
}

input::placeholder {
  color: #9aa391;
  font-style: italic;
}

.login-bg-enter-active,
.login-bg-leave-active {
  transition: opacity 1.4s ease-in-out;
}

.login-bg-enter-from,
.login-bg-leave-to {
  opacity: 0;
}

.login-bg-enter-to,
.login-bg-leave-from {
  opacity: 1;
}
</style>
