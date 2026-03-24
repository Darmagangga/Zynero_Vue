<template>
  <div class="space-y-6 animate-fade-in">
    <!-- Header -->
    <div class="flex items-center justify-between">
      <div>
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white">Master Termin</h1>
        <p class="text-slate-500 text-sm mt-1">Kelola data termin pembayaran (Payment Terms) untuk transaksi jual & beli.</p>
      </div>
      <button
        @click="openModal()"
        class="bg-primary-600 hover:bg-primary-500 text-white px-4 py-2 rounded-lg font-bold flex items-center gap-2 shadow-lg shadow-primary-500/30 transition-all"
      >
        <Plus class="w-5 h-5" /> Tambah Termin
      </button>
    </div>

    <!-- Filter Bar -->
    <div class="bg-white dark:bg-dark-800 rounded-xl border border-slate-200 dark:border-dark-700 px-4 py-3 flex items-center gap-4">
      <div class="relative flex-1 max-w-xs">
        <Search class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400" />
        <input v-model="search" type="text" placeholder="Cari kode atau nama..." class="w-full pl-9 pr-3 py-2 text-sm rounded-lg border border-slate-200 dark:border-dark-700 bg-transparent focus:outline-none focus:ring-2 focus:ring-primary-500 dark:text-white placeholder-slate-400">
      </div>
      <span class="text-sm text-slate-400">{{ filtered.length }} data</span>
    </div>

    <!-- Table -->
    <div class="bg-white dark:bg-dark-800 rounded-xl shadow-sm border border-slate-200 dark:border-dark-700 overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
          <thead>
            <tr class="bg-slate-50 dark:bg-dark-900 border-b border-slate-200 dark:border-dark-700 text-xs uppercase text-slate-500 font-semibold">
              <th class="px-4 py-3">Kode</th>
              <th class="px-4 py-3">Nama</th>
              <th class="px-4 py-3 text-right">Diskon 1</th>
              <th class="px-4 py-3 text-right">Hari Dis. 1</th>
              <th class="px-4 py-3 text-right">Diskon 2</th>
              <th class="px-4 py-3 text-right">Hari Dis. 2</th>
              <th class="px-4 py-3 text-right">Denda</th>
              <th class="px-4 py-3 text-right">JT (Hari)</th>
              <th class="px-4 py-3">Periode</th>
              <th class="px-4 py-3 text-center">Aktif</th>
              <th class="px-4 py-3 text-center">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100 dark:divide-dark-700">
            <!-- Loading skeleton -->
            <tr v-if="loading" v-for="i in 5" :key="i" class="animate-pulse">
              <td class="px-4 py-3"><div class="h-4 bg-slate-200 dark:bg-dark-700 rounded w-12"></div></td>
              <td class="px-4 py-3"><div class="h-4 bg-slate-200 dark:bg-dark-700 rounded w-36"></div></td>
              <td class="px-4 py-3"><div class="h-4 bg-slate-200 dark:bg-dark-700 rounded w-12 ml-auto"></div></td>
              <td class="px-4 py-3"><div class="h-4 bg-slate-200 dark:bg-dark-700 rounded w-8 ml-auto"></div></td>
              <td class="px-4 py-3"><div class="h-4 bg-slate-200 dark:bg-dark-700 rounded w-12 ml-auto"></div></td>
              <td class="px-4 py-3"><div class="h-4 bg-slate-200 dark:bg-dark-700 rounded w-8 ml-auto"></div></td>
              <td class="px-4 py-3"><div class="h-4 bg-slate-200 dark:bg-dark-700 rounded w-12 ml-auto"></div></td>
              <td class="px-4 py-3"><div class="h-4 bg-slate-200 dark:bg-dark-700 rounded w-8 ml-auto"></div></td>
              <td class="px-4 py-3"><div class="h-4 bg-slate-200 dark:bg-dark-700 rounded w-16"></div></td>
              <td class="px-4 py-3"></td>
              <td class="px-4 py-3"></td>
            </tr>

            <!-- Data rows -->
            <tr v-else v-for="item in filtered" :key="item.id" class="hover:bg-slate-50 dark:hover:bg-dark-700/50 transition-colors">
              <td class="px-4 py-3 font-bold text-primary-600 dark:text-primary-400 font-mono">
                {{ item.kode }}
              </td>
              <td class="px-4 py-3 font-medium text-slate-900 dark:text-white">
                {{ item.nama }}
              </td>
              <td class="px-4 py-3 text-right text-slate-600 dark:text-slate-400 font-mono text-sm">
                {{ fmt(item.diskon1) }}
              </td>
              <td class="px-4 py-3 text-right text-slate-600 dark:text-slate-400 text-sm">
                {{ item.hari_diskon1 }}
              </td>
              <td class="px-4 py-3 text-right text-slate-600 dark:text-slate-400 font-mono text-sm">
                {{ fmt(item.diskon2) }}
              </td>
              <td class="px-4 py-3 text-right text-slate-600 dark:text-slate-400 text-sm">
                {{ item.hari_diskon2 }}
              </td>
              <td class="px-4 py-3 text-right text-slate-600 dark:text-slate-400 font-mono text-sm">
                {{ fmt(item.denda) }}
              </td>
              <td class="px-4 py-3 text-right text-slate-600 dark:text-slate-400 text-sm">
                {{ item.jatuh_tempo }}
              </td>
              <td class="px-4 py-3 text-sm text-slate-500 dark:text-slate-400">
                {{ item.periode_denda || 'Bulan' }}
              </td>
              <td class="px-4 py-3 text-center">
                <span v-if="item.is_active == 1" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-400">
                  <CheckCircle class="w-3 h-3" /> Aktif
                </span>
                <span v-else class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-semibold bg-slate-100 dark:bg-slate-700 text-slate-500">
                  <XCircle class="w-3 h-3" /> Nonaktif
                </span>
              </td>
              <td class="px-4 py-3 text-center">
                <div class="flex items-center justify-center gap-1">
                  <button @click="openModal(item)" class="p-2 text-blue-500 hover:bg-blue-50 dark:hover:bg-blue-900/20 rounded-lg transition-colors" title="Edit">
                    <Edit2 class="w-4 h-4" />
                  </button>
                  <button @click="deleteItem(item.id)" class="p-2 text-red-500 hover:bg-red-50 dark:hover:bg-red-900/20 rounded-lg transition-colors" title="Hapus">
                    <Trash2 class="w-4 h-4" />
                  </button>
                </div>
              </td>
            </tr>

            <!-- Empty state -->
            <tr v-if="!loading && filtered.length === 0">
              <td colspan="11" class="px-6 py-12 text-center text-slate-400">
                <div class="flex flex-col items-center gap-3">
                  <FileX class="w-10 h-10 text-slate-300" />
                  <p>Belum ada data termin{{ search ? ' yang cocok dengan pencarian' : '' }}.</p>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- MODAL FORM -->
    <div v-if="showModal" class="fixed inset-0 z-50 flex justify-center items-center p-4">
      <!-- Backdrop -->
      <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" @click="closeModal"></div>

      <!-- Modal Content -->
      <div class="bg-white dark:bg-dark-800 rounded-xl shadow-2xl w-full max-w-2xl z-10 animate-slide-up relative">
        <!-- Header -->
        <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100 dark:border-dark-700 bg-[#1e88e5] rounded-t-xl">
          <h3 class="font-bold text-lg text-white">Termin</h3>
          <button type="button" @click="closeModal" class="text-white/80 hover:text-white transition-colors">
            <X class="w-5 h-5"/>
          </button>
        </div>

        <!-- Toolbar -->
        <div class="px-6 py-3 border-b border-slate-100 dark:border-dark-700 bg-slate-50 dark:bg-dark-900 flex items-center gap-2">
          <button @click="submitForm" :disabled="submitting" class="bg-white dark:bg-dark-800 border border-slate-200 dark:border-dark-600 hover:bg-slate-50 dark:hover:bg-dark-700 text-slate-700 dark:text-slate-300 px-4 py-1.5 rounded text-sm font-semibold flex items-center gap-2 shadow-sm transition-colors disabled:opacity-50">
            <span v-if="submitting" class="w-4 h-4 border-2 border-primary-500 border-t-transparent rounded-full animate-spin"></span>
            <CheckCircle v-else class="w-4 h-4 text-primary-500"/>
            Simpan
          </button>
        </div>

        <!-- Body -->
        <form @submit.prevent="submitForm" class="p-6 space-y-5">

          <!-- Row 1: Kode + Aktif -->
          <div class="grid grid-cols-[100px_1fr_auto] items-center gap-4">
            <label class="text-sm font-medium text-slate-700 dark:text-slate-300 text-right"><span class="text-red-500">*</span> Kode</label>
            <input v-model="form.kode" type="text" required class="px-3 py-1.5 rounded border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white uppercase font-mono w-48">
            <label class="flex items-center gap-2 text-sm font-medium text-slate-700 dark:text-slate-300 cursor-pointer">
              <input type="checkbox" v-model="form.is_active" :true-value="1" :false-value="0" class="w-4 h-4 rounded text-primary-600">
              Aktif
            </label>
          </div>

          <!-- Row 2: Nama -->
          <div class="grid grid-cols-[100px_1fr] items-center gap-4">
            <label class="text-sm font-medium text-slate-700 dark:text-slate-300 text-right"><span class="text-red-500">*</span> Nama</label>
            <input v-model="form.nama" type="text" required class="w-full px-3 py-1.5 rounded border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white">
          </div>

          <!-- Row 3: Diskon 1 + Hari Diskon 1 -->
          <div class="grid grid-cols-[100px_1fr_120px_1fr] items-center gap-4">
            <label class="text-sm font-medium text-slate-700 dark:text-slate-300 text-right"><span class="text-red-500">*</span> Diskon 1</label>
            <input v-model.number="form.diskon1" type="number" step="0.01" min="0" class="w-full px-3 py-1.5 rounded border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white text-right">
            <label class="text-sm font-medium text-slate-700 dark:text-slate-300 text-right"><span class="text-red-500">*</span> Hari Diskon 1</label>
            <input v-model.number="form.hari_diskon1" type="number" min="0" class="w-full px-3 py-1.5 rounded border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white text-right">
          </div>

          <!-- Row 4: Diskon 2 + Hari Diskon 2 -->
          <div class="grid grid-cols-[100px_1fr_120px_1fr] items-center gap-4">
            <label class="text-sm font-medium text-slate-700 dark:text-slate-300 text-right"><span class="text-red-500">*</span> Diskon 2</label>
            <input v-model.number="form.diskon2" type="number" step="0.01" min="0" class="w-full px-3 py-1.5 rounded border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white text-right">
            <label class="text-sm font-medium text-slate-700 dark:text-slate-300 text-right"><span class="text-red-500">*</span> Hari Diskon 2</label>
            <input v-model.number="form.hari_diskon2" type="number" min="0" class="w-full px-3 py-1.5 rounded border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white text-right">
          </div>

          <!-- Row 5: Denda + Jatuh Tempo -->
          <div class="grid grid-cols-[100px_1fr_120px_1fr] items-center gap-4">
            <label class="text-sm font-medium text-slate-700 dark:text-slate-300 text-right"><span class="text-red-500">*</span> Denda</label>
            <input v-model.number="form.denda" type="number" step="0.01" min="0" class="w-full px-3 py-1.5 rounded border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white text-right">
            <label class="text-sm font-medium text-slate-700 dark:text-slate-300 text-right"><span class="text-red-500">*</span> Jatuh Tempo (Hari)</label>
            <input v-model.number="form.jatuh_tempo" type="number" min="0" class="w-full px-3 py-1.5 rounded border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white text-right">
          </div>

          <!-- Row 6: Periode Denda -->
          <div class="grid grid-cols-[100px_1fr] items-center gap-4">
            <label class="text-sm font-medium text-slate-700 dark:text-slate-300 text-right">Periode Denda</label>
            <select v-model="form.periode_denda" class="w-40 px-3 py-1.5 rounded border border-slate-300 dark:border-dark-600 bg-white dark:bg-dark-900 focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white">
              <option value="Hari">Hari</option>
              <option value="Minggu">Minggu</option>
              <option value="Bulan">Bulan</option>
              <option value="Tahun">Tahun</option>
            </select>
          </div>

          <!-- Row 7: Catatan -->
          <div class="grid grid-cols-[100px_1fr] items-start gap-4">
            <label class="text-sm font-medium text-slate-700 dark:text-slate-300 text-right mt-2">Catatan</label>
            <textarea v-model="form.catatan" rows="3" class="w-full px-3 py-1.5 rounded border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white resize-none"></textarea>
          </div>

        </form>
      </div>
    </div>

  </div>
</template>

<script setup>
const { withApi } = useAppPath()
import { ref, computed, onMounted } from 'vue'
import { Plus, Edit2, Trash2, X, Search, CheckCircle, XCircle, FileX } from 'lucide-vue-next'
import Swal from 'sweetalert2'

const termins = ref([])
const loading = ref(false)
const submitting = ref(false)
const showModal = ref(false)
const isEdit = ref(false)
const search = ref('')

const defaultForm = () => ({
  id: null,
  kode: '',
  nama: '',
  diskon1: 0,
  hari_diskon1: 0,
  diskon2: 0,
  hari_diskon2: 0,
  denda: 0,
  jatuh_tempo: 0,
  periode_denda: 'Bulan',
  catatan: '',
  is_active: 1,
})

const form = ref(defaultForm())

// Determine API Base
const isLocal = typeof window !== 'undefined' && window.location.hostname === 'localhost'
const port = typeof window !== 'undefined' ? window.location.port : ''
const apiBase = (isLocal && port === '3000') ? 'http://localhost/Zynero_Vue/api-php' : withApi('')

// Filtered list
const filtered = computed(() => {
  if (!search.value) return termins.value
  const q = search.value.toLowerCase()
  return termins.value.filter(t =>
    t.kode.toLowerCase().includes(q) || t.nama.toLowerCase().includes(q)
  )
})

const fetchData = async () => {
  loading.value = true
  try {
    const res = await fetch(`${apiBase}/termin.php`)
    if (res.ok) termins.value = await res.json()
  } catch (e) {
    console.error(e)
  } finally {
    loading.value = false
  }
}

const openModal = (item = null) => {
  isEdit.value = !!item
  if (item) {
    form.value = {
      ...item,
      diskon1: parseFloat(item.diskon1) || 0,
      diskon2: parseFloat(item.diskon2) || 0,
      denda: parseFloat(item.denda) || 0,
    }
  } else {
    form.value = defaultForm()
  }
  showModal.value = true
}

const closeModal = () => {
  showModal.value = false
}

const submitForm = async () => {
  if (!form.value.kode || !form.value.nama) {
    Swal.fire('Perhatian', 'Kode dan Nama wajib diisi!', 'warning')
    return
  }
  submitting.value = true
  const action = isEdit.value ? 'update' : 'create'

  try {
    const res = await fetch(`${apiBase}/termin.php?action=${action}`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(form.value)
    })

    const data = await res.json()
    if (!res.ok) throw new Error(data.error || 'Operasi gagal')

    Swal.fire({ icon: 'success', title: 'Berhasil', text: data.message, timer: 1500, showConfirmButton: false })
    closeModal()
    fetchData()
  } catch (e) {
    Swal.fire('Error', e.message, 'error')
  } finally {
    submitting.value = false
  }
}

const deleteItem = (id) => {
  Swal.fire({
    title: 'Hapus Termin?',
    text: 'Data yang dihapus tidak dapat dikembalikan!',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#ef4444',
    cancelButtonText: 'Batal',
    confirmButtonText: 'Ya, hapus!'
  }).then(async (result) => {
    if (result.isConfirmed) {
      try {
        const res = await fetch(`${apiBase}/termin.php?id=${id}`, { method: 'DELETE' })
        const data = await res.json()
        if (!res.ok) throw new Error(data.error)
        Swal.fire('Terhapus!', 'Data termin telah dihapus.', 'success')
        fetchData()
      } catch (e) {
        Swal.fire('Gagal Hapus', e.message, 'error')
      }
    }
  })
}

const fmt = (val) => new Intl.NumberFormat('id-ID', { minimumFractionDigits: 2 }).format(val ?? 0)

onMounted(() => {
  fetchData()
})
</script>
