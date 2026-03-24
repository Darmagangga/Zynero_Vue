<template>
  <div class="max-w-4xl mx-auto space-y-6 animate-fade-in">
    <div class="flex items-center justify-between">
      <div>
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white">System Settings</h1>
        <p class="text-slate-500 text-sm mt-1">Configure company details and system rules.</p>
      </div>
      <button 
        @click="saveSettings" 
        :disabled="loading"
        class="px-6 py-2.5 bg-primary-600 text-white font-bold rounded-lg shadow hover:bg-primary-500 disabled:opacity-50 transition-all flex items-center gap-2"
      >
        <Save class="w-4 h-4" /> Save Changes
      </button>
    </div>

    <!-- TABS -->
    <div class="flex border-b border-slate-200 dark:border-dark-700 space-x-6">
      <button 
        v-for="tab in ['General', 'Login Background', 'System Rules']" 
        :key="tab"
        @click="activeTab = tab"
        class="pb-3 text-sm font-medium transition-colors border-b-2"
        :class="activeTab === tab ? 'border-primary-600 text-primary-600 dark:text-primary-400' : 'border-transparent text-slate-500 hover:text-slate-700'"
      >
        {{ tab }}
      </button>
    </div>

    <!-- CONTENT -->
    <div v-if="settings" class="bg-white dark:bg-dark-800 rounded-xl border border-slate-200 dark:border-dark-700 shadow-sm p-6 space-y-6">
      
      <!-- GENERAL SETTINGS -->
      <div v-if="activeTab === 'General'" class="grid grid-cols-1 md:grid-cols-2 gap-8">
        <div class="space-y-6">
          <!-- Logo Upload Section -->
          <div>
            <label class="block text-sm font-semibold text-slate-700 dark:text-slate-200 mb-2">Company Logo</label>
            <div class="flex items-center gap-6">
              <div class="relative w-32 h-32 rounded-xl border-2 border-dashed border-slate-300 dark:border-dark-600 flex items-center justify-center overflow-hidden bg-slate-50 dark:bg-dark-900 group transition-all hover:border-primary-500">
                <img 
                  v-if="settings.company_logo" 
                  :src="withBase(`/uploads/logo/${settings.company_logo}`)" 
                  class="w-full h-full object-contain p-2"
                />
                <div v-else class="text-slate-400 flex flex-col items-center">
                  <UploadCloud class="w-8 h-8 mb-1" />
                  <span class="text-[10px] font-bold uppercase">No Logo</span>
                </div>
                
                <!-- Overlay for uploading -->
                <div 
                  @click="$refs.logoInput.click()"
                  class="absolute inset-0 bg-black/40 flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity cursor-pointer"
                >
                  <Upload class="w-6 h-6 text-white" />
                </div>
              </div>
              
              <div class="flex-1 space-y-2">
                <button 
                  @click="$refs.logoInput.click()"
                  class="px-4 py-2 text-xs font-bold bg-white dark:bg-dark-700 border border-slate-200 dark:border-dark-600 rounded-lg hover:border-primary-500 hover:text-primary-600 transition-all flex items-center gap-2"
                >
                  <Upload class="w-4 h-4" /> {{ settings.company_logo ? 'Change Logo' : 'Upload Logo' }}
                </button>
                <p class="text-[11px] text-slate-400">Recommended: Square format, PNG/JPG/WebP. Max 2MB.</p>
                <input 
                  type="file" 
                  ref="logoInput" 
                  class="hidden" 
                  accept="image/*"
                  @change="handleLogoUpload"
                />
              </div>
            </div>
          </div>

          <div>
            <label class="block text-sm font-semibold text-slate-700 dark:text-slate-200 mb-1">Company Name</label>
            <input v-model="settings.company_name" type="text" class="w-full px-4 py-2 rounded-lg border border-slate-300 dark:border-dark-600 bg-white dark:bg-dark-900 focus:ring-2 focus:ring-primary-500/20 outline-none">
          </div>
          <div>
            <label class="block text-sm font-semibold text-slate-700 dark:text-slate-200 mb-1">Address</label>
            <textarea v-model="settings.company_address" rows="2" class="w-full px-4 py-2 rounded-lg border border-slate-300 dark:border-dark-600 bg-white dark:bg-dark-900 focus:ring-2 focus:ring-primary-500/20 outline-none"></textarea>
          </div>
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div>
                <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Desa (Village)</label>
                <input v-model="settings.village" type="text" placeholder="e.g. BABAHAN" class="w-full px-4 py-2 rounded-lg border border-slate-300 dark:border-dark-600 bg-white dark:bg-dark-900 focus:ring-2 focus:ring-primary-500/20 outline-none text-sm">
              </div>
              <div>
                <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Kecamatan (District)</label>
                <input v-model="settings.district" type="text" placeholder="e.g. PENEBEL" class="w-full px-4 py-2 rounded-lg border border-slate-300 dark:border-dark-600 bg-white dark:bg-dark-900 focus:ring-2 focus:ring-primary-500/20 outline-none text-sm">
              </div>
          </div>
          <div>
            <label class="block text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">Kabupaten (Regency)</label>
            <input v-model="settings.regency" type="text" placeholder="e.g. TABANAN" class="w-full px-4 py-2 rounded-lg border border-slate-300 dark:border-dark-600 bg-white dark:bg-dark-900 focus:ring-2 focus:ring-primary-500/20 outline-none text-sm">
          </div>
        </div>
        <div class="space-y-4">
          <div>
            <label class="block text-sm font-semibold text-slate-700 dark:text-slate-200 mb-1">Phone</label>
            <input v-model="settings.company_phone" type="text" class="w-full px-4 py-2 rounded-lg border border-slate-300 dark:border-dark-600 bg-white dark:bg-dark-900 focus:ring-2 focus:ring-primary-500/20 outline-none">
          </div>
          <div>
            <label class="block text-sm font-semibold text-slate-700 dark:text-slate-200 mb-1">Email</label>
            <input v-model="settings.company_email" type="email" class="w-full px-4 py-2 rounded-lg border border-slate-300 dark:border-dark-600 bg-white dark:bg-dark-900 focus:ring-2 focus:ring-primary-500/20 outline-none">
          </div>
          
          <!-- Theme Picker -->
          <div>
            <label class="block text-sm font-semibold text-slate-700 dark:text-slate-200 mb-2">Theme Color</label>
            <div class="flex flex-wrap gap-3">
              <button 
                v-for="(theme, key) in themes" 
                :key="key"
                @click="selectTheme(key)"
                class="w-8 h-8 rounded-full border-2 transition-transform hover:scale-110 focus:outline-none"
                :class="settings.primary_color === key ? 'border-slate-600 dark:border-white scale-110 ring-2 ring-offset-2 ring-primary-500' : 'border-transparent'"
                :style="{ backgroundColor: `rgb(${theme.colors[500]})` }"
                :title="theme.name"
              />
            </div>
            <p class="text-xs text-slate-500 mt-2">Select a primary color for the system.</p>
          </div>
        </div>
      </div>

      <div v-if="activeTab === 'Login Background'" class="space-y-6">
        <div class="rounded-xl border border-slate-200 dark:border-dark-700 p-5">
          <div class="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
            <div>
              <h3 class="text-sm font-bold text-slate-900 dark:text-white">Login Background Photos</h3>
              <p class="text-xs text-slate-500 mt-1">Upload/hapus foto untuk slideshow halaman login.</p>
            </div>
            <button
              @click="$refs.loginBgInput.click()"
              class="inline-flex items-center gap-2 rounded-lg border border-slate-200 px-4 py-2 text-xs font-bold hover:border-primary-500 hover:text-primary-600 dark:border-dark-600"
            >
              <ImagePlus class="h-4 w-4" /> Upload Photo
            </button>
          </div>

          <input
            ref="loginBgInput"
            type="file"
            accept="image/*"
            class="hidden"
            @change="handleLoginPhotoUpload"
          />

          <div class="mt-5">
            <label class="mb-1 block text-xs font-bold uppercase tracking-wider text-slate-500">Slideshow Speed (seconds)</label>
            <input
              v-model.number="loginIntervalSeconds"
              type="number"
              min="3"
              class="w-44 rounded-lg border border-slate-300 px-3 py-2 text-sm dark:border-dark-600 dark:bg-dark-900"
            />
          </div>

          <div class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
            <div
              v-for="(item, idx) in loginBackgroundPreviewList"
              :key="`${item.photo}-${idx}`"
              class="group relative overflow-hidden rounded-lg border border-slate-200 dark:border-dark-700"
            >
              <img :src="getLoginImageUrl(item.photo)" class="h-28 w-full object-cover" />
              <button
                v-if="item.removable"
                type="button"
                @click="removeLoginPhoto(item.photo)"
                class="absolute right-2 top-2 rounded-md bg-black/60 p-1.5 text-white opacity-0 transition-opacity group-hover:opacity-100"
                title="Delete photo"
              >
                <Trash2 class="h-4 w-4" />
              </button>
            </div>
            <div
              v-if="!loginBackgroundPreviewList.length"
              class="col-span-full rounded-lg border border-dashed border-slate-300 p-6 text-center text-sm text-slate-400 dark:border-dark-600"
            >
              Belum ada foto background login.
            </div>
          </div>
        </div>
      </div>

      <!-- SYSTEM RULES -->
      <div v-if="activeTab === 'System Rules'" class="space-y-6">
        
        <!-- Enable Approval -->
        <div class="flex items-center justify-between p-4 bg-slate-50 dark:bg-dark-900 rounded-lg border border-slate-200 dark:border-dark-700">
          <div>
            <h3 class="text-sm font-bold text-slate-900 dark:text-white">Enable Approval Workflow</h3>
            <p class="text-xs text-slate-500 mt-1">If enabled, transactions must be approved by Manager/Admin before posting.</p>
          </div>
          <button 
            @click="settings.enable_approval = !settings.enable_approval"
            class="relative inline-flex h-6 w-11 items-center rounded-full transition-colors focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2"
            :class="settings.enable_approval ? 'bg-primary-600' : 'bg-slate-200 dark:bg-dark-600'"
          >
            <span 
              class="inline-block h-4 w-4 transform rounded-full bg-white transition-transform"
              :class="settings.enable_approval ? 'translate-x-6' : 'translate-x-1'"
            />
          </button>
        </div>

        <!-- Allow Edit Posted -->
        <div class="flex items-center justify-between p-4 bg-slate-50 dark:bg-dark-900 rounded-lg border border-slate-200 dark:border-dark-700">
          <div>
            <h3 class="text-sm font-bold text-slate-900 dark:text-white">Allow Edit Posted Transactions</h3>
            <p class="text-xs text-slate-500 mt-1">If enabled, users can edit transactions even after they are posted (Warning: Not recommended for strict audit).</p>
          </div>
          <button 
            @click="settings.allow_edit_posted = !settings.allow_edit_posted"
            class="relative inline-flex h-6 w-11 items-center rounded-full transition-colors focus:outline-none focus:ring-2 focus:ring-primary-500 focus:ring-offset-2"
            :class="settings.allow_edit_posted ? 'bg-primary-600' : 'bg-slate-200 dark:bg-dark-600'"
          >
            <span 
              class="inline-block h-4 w-4 transform rounded-full bg-white transition-transform"
              :class="settings.allow_edit_posted ? 'translate-x-6' : 'translate-x-1'"
            />
          </button>
        </div>

        <!-- HPP Calculation Type -->
        <div class="p-5 bg-slate-50 dark:bg-dark-900 rounded-lg border border-slate-200 dark:border-dark-700">
          <label class="block text-sm font-bold text-slate-900 dark:text-white mb-2">Metode Perhitungan HPP (Harga Pokok Penjualan)</label>
          <p class="text-xs text-slate-500 mb-4">Pilih metode standar yang akan digunakan sistem saat mencatat HPP pada transaksi penjualan.</p>
          <select v-model="settings.hpp_type" class="w-full md:w-1/2 px-4 py-2.5 rounded-lg border border-slate-300 dark:border-dark-600 bg-white dark:bg-dark-800 focus:ring-2 focus:ring-primary-500/20 outline-none cursor-pointer">
              <option value="AVERAGE">AVERAGE (Rata-rata Bergerak)</option>
              <option value="FIFO">FIFO (First In, First Out)</option>
          </select>
        </div>

      </div>

    </div>
  </div>
</template>

<script setup>
const { withApi } = useAppPath()
import { ref, onMounted, computed } from 'vue'
const { withBase } = useAppPath()
import { Save, Upload, UploadCloud, Trash2, ImagePlus } from 'lucide-vue-next'
import Swal from 'sweetalert2'
import { themes, applyTheme } from '~/utils/themes'

const activeTab = ref('General')
const loading = ref(false)
const settings = ref({
  company_name: '',
  company_address: '',
  village: '',
  district: '',
  regency: '',
  company_phone: '',
  company_email: '',
  enable_approval: false,
  allow_edit_posted: false,
  hpp_type: 'AVERAGE',
  primary_color: 'ocean', // default
  login_background_images: [],
  login_background_interval: 13000
})
const loginIntervalSeconds = computed({
  get: () => Math.max(3, Math.round((Number(settings.value?.login_background_interval) || 13000) / 1000)),
  set: (val) => {
    const sec = Math.max(3, Number(val) || 13)
    settings.value.login_background_interval = sec * 1000
  }
})
const defaultLoginBackgrounds = [
  '/Foto 1 (2).png',
  '/Foto 2 (1).png',
  '/Foto 3 (1).png',
  '/Foto 4 (1).jpeg'
]
const loginBackgroundPreviewList = computed(() => {
  const configured = Array.isArray(settings.value?.login_background_images) ? settings.value.login_background_images : []
  if (configured.length) {
    return configured.map(photo => ({ photo, removable: true }))
  }
  return defaultLoginBackgrounds.map(photo => ({ photo, removable: false }))
})

// Tentukan Base URL PHP
const isLocal = typeof window !== 'undefined' && window.location.hostname === 'localhost'
const port = typeof window !== 'undefined' ? window.location.port : ''
// Jika dev server (3000), tembak ke Laragon (Apache)
// Jika production/Apache (80), relative path
const apiBase = (isLocal && port === '3000') 
  ? 'http://localhost/Zynero_Vue/api-php' 
  : withApi('')

onMounted(async () => {
  await fetchSettings()
})

const fetchSettings = async () => {
  loading.value = true
  try {
    const res = await fetch(`${apiBase}/settings.php`)
    if (!res.ok) throw new Error('Failed to fetch settings')
    const data = await res.json()
    if (data) {
      settings.value = data
      // Ensure specific defaults
      if (!settings.value.primary_color) settings.value.primary_color = 'ocean'
      if (!settings.value.hpp_type) settings.value.hpp_type = 'AVERAGE'
      if (!Array.isArray(settings.value.login_background_images)) settings.value.login_background_images = []
      settings.value.login_background_interval = Math.max(3000, Number(settings.value.login_background_interval) || 13000)
    }
  } catch (e) {
    console.error('Settings fetch error:', e)
    // Jangan alert, cukup log saja agar tidak mengganggu jika error minor
  } finally {
    loading.value = false
  }
}

const selectTheme = (key) => {
    settings.value.primary_color = key
    applyTheme(key) // Preview immediately
}

const appSettings = useState('app_settings')

const getLoginImageUrl = (photo) => {
  if (!photo) return ''
  if (/^https?:\/\//i.test(photo)) return photo
  if (photo.startsWith('/')) return withBase(photo)
  return withBase(`/uploads/login/${photo}`)
}

const handleLogoUpload = async (event) => {
  const file = event.target.files[0]
  if (!file) return

  // Basic client validation
  if (file.size > 2 * 1024 * 1024) {
    Swal.fire('Too Large', 'Maximum file size is 2MB', 'warning')
    return
  }

  const formData = new FormData()
  formData.append('logo', file)

  try {
    loading.value = true
    const res = await fetch(`${apiBase}/upload_logo.php`, {
      method: 'POST',
      body: formData
    })
    const data = await res.json()
    if (data.success) {
      settings.value.company_logo = data.filename
      Swal.fire({ icon: 'success', title: 'Logo Uploaded', text: 'Logo changed successfully. Click Save Changes to commit.', timer: 1500, showConfirmButton: false })
    } else {
      throw new Error(data.error || 'Upload failed')
    }
  } catch (err) {
    console.error(err)
    Swal.fire('Error', err.message || 'Failed to upload logo', 'error')
  } finally {
    loading.value = false
    // Clear input
    event.target.value = ''
  }
}

const handleLoginPhotoUpload = async (event) => {
  const file = event.target.files?.[0]
  if (!file) return
  if (file.size > 5 * 1024 * 1024) {
    Swal.fire('Too Large', 'Maximum file size is 5MB', 'warning')
    event.target.value = ''
    return
  }

  const formData = new FormData()
  formData.append('photo', file)

  try {
    loading.value = true
    const res = await fetch(`${apiBase}/upload_login_photo.php`, {
      method: 'POST',
      body: formData
    })
    const data = await res.json()
    if (!res.ok || !data.success) throw new Error(data.error || 'Upload failed')

    if (!Array.isArray(settings.value.login_background_images)) {
      settings.value.login_background_images = []
    }
    settings.value.login_background_images.push(data.filename)

    Swal.fire({ icon: 'success', title: 'Uploaded', text: 'Foto login berhasil ditambahkan. Klik Save Changes untuk menyimpan.', timer: 1500, showConfirmButton: false })
  } catch (err) {
    Swal.fire('Error', err.message || 'Failed to upload login photo', 'error')
  } finally {
    loading.value = false
    event.target.value = ''
  }
}

const removeLoginPhoto = async (photo) => {
  const result = await Swal.fire({
    icon: 'warning',
    title: 'Hapus foto ini?',
    showCancelButton: true,
    confirmButtonText: 'Hapus',
    cancelButtonText: 'Batal',
    confirmButtonColor: '#ef4444'
  })
  if (!result.isConfirmed) return

  try {
    loading.value = true
    await fetch(`${apiBase}/delete_login_photo.php`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ filename: photo })
    })
    settings.value.login_background_images = (settings.value.login_background_images || []).filter(item => item !== photo)
    Swal.fire({ icon: 'success', title: 'Deleted', text: 'Foto login dihapus. Klik Save Changes untuk commit.', timer: 1400, showConfirmButton: false })
  } catch (e) {
    Swal.fire('Error', e.message || 'Gagal menghapus foto', 'error')
  } finally {
    loading.value = false
  }
}

const saveSettings = async () => {
  if (!settings.value) return
  loading.value = true
  
  try {
    const res = await fetch(`${apiBase}/settings.php`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(settings.value)
    })
    
    if (!res.ok) throw new Error('Failed to save')
    
    // Update Global State immediately
    if (appSettings.value) {
        appSettings.value.company_name = settings.value.company_name
        appSettings.value.company_logo = settings.value.company_logo
    }

    Swal.fire({ icon: 'success', title: 'Saved', text: 'Settings updated successfully', timer: 1500, showConfirmButton: false })
    
  } catch (e) {
    console.error(e)
    Swal.fire('Error', 'Failed to save settings', 'error')
  } finally {
    loading.value = false
  }
}
</script>
