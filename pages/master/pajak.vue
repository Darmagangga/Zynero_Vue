<template>
  <div class="space-y-6 animate-fade-in">
    <!-- Header -->
    <div class="flex items-center justify-between">
      <div>
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white">Master Pajak</h1>
        <p class="text-slate-500 text-sm mt-1">Kelola data kode pajak dan tarif untuk transaksi jual & beli.</p>
      </div>
      <button
        @click="openModal()"
        class="bg-primary-600 hover:bg-primary-500 text-white px-4 py-2 rounded-lg font-bold flex items-center gap-2 shadow-lg shadow-primary-500/30 transition-all"
      >
        <Plus class="w-5 h-5" /> Tambah Pajak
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
              <th class="px-4 py-3 text-right">Nilai (%)</th>
              <th class="px-4 py-3">Akun Pajak Beli</th>
              <th class="px-4 py-3">Akun Pajak Jual</th>
              <th class="px-4 py-3 text-center">Aktif</th>
              <th class="px-4 py-3 text-center">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100 dark:divide-dark-700">
            <!-- Loading skeleton -->
            <tr v-if="loading" v-for="i in 4" :key="i" class="animate-pulse">
              <td class="px-4 py-3"><div class="h-4 bg-slate-200 dark:bg-dark-700 rounded w-12"></div></td>
              <td class="px-4 py-3"><div class="h-4 bg-slate-200 dark:bg-dark-700 rounded w-28"></div></td>
              <td class="px-4 py-3"><div class="h-4 bg-slate-200 dark:bg-dark-700 rounded w-12 ml-auto"></div></td>
              <td class="px-4 py-3"><div class="h-4 bg-slate-200 dark:bg-dark-700 rounded w-40"></div></td>
              <td class="px-4 py-3"><div class="h-4 bg-slate-200 dark:bg-dark-700 rounded w-40"></div></td>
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
              <td class="px-4 py-3 text-right font-mono text-slate-700 dark:text-slate-300">
                {{ Number(item.nilai).toFixed(2) }}%
              </td>
              <td class="px-4 py-3 text-sm text-slate-500 dark:text-slate-400">
                {{ item.akun_beli_label || '-' }}
              </td>
              <td class="px-4 py-3 text-sm text-slate-500 dark:text-slate-400">
                {{ item.akun_jual_label || '-' }}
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
              <td colspan="7" class="px-6 py-12 text-center text-slate-400">
                <div class="flex flex-col items-center gap-3">
                  <FileX class="w-10 h-10 text-slate-300" />
                  <p>Belum ada data pajak{{ search ? ' yang cocok dengan pencarian' : '' }}.</p>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- ================= MODAL FORM ================= -->
    <div v-if="showModal" class="fixed inset-0 z-50 flex justify-center items-center p-4">
      <!-- Backdrop -->
      <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" @click="closeModal"></div>

      <!-- Modal Panel -->
      <div class="bg-white dark:bg-dark-800 rounded-xl shadow-2xl w-full max-w-2xl z-10 relative">

        <!-- Header -->
        <div class="flex items-center justify-between px-6 py-4 bg-[#1e88e5] rounded-t-xl">
          <h3 class="font-bold text-lg text-white">Pajak</h3>
          <button @click="closeModal" class="text-white/80 hover:text-white transition-colors">
            <X class="w-5 h-5" />
          </button>
        </div>

        <!-- Toolbar -->
        <div class="px-6 py-3 border-b border-slate-100 dark:border-dark-700 bg-slate-50 dark:bg-dark-900 flex items-center gap-2">
          <button @click="submitForm" :disabled="submitting" class="bg-white dark:bg-dark-800 border border-slate-200 dark:border-dark-600 hover:bg-slate-50 dark:hover:bg-dark-700 text-slate-700 dark:text-slate-300 px-4 py-1.5 rounded text-sm font-semibold flex items-center gap-2 shadow-sm transition-colors disabled:opacity-50">
            <span v-if="submitting" class="w-4 h-4 border-2 border-primary-500 border-t-transparent rounded-full animate-spin"></span>
            <CheckCircle v-else class="w-4 h-4 text-primary-500" />
            Simpan
          </button>
        </div>

        <!-- Form Body -->
        <form @submit.prevent="submitForm" class="p-6 space-y-5">

          <!-- Kode + Aktif -->
          <div class="grid grid-cols-[110px_1fr_auto] items-center gap-4">
            <label class="text-sm font-medium text-slate-700 dark:text-slate-300 text-right">
              <span class="text-red-500">*</span> Kode
            </label>
            <input
              v-model="form.kode"
              type="text"
              required
              placeholder="Mis. PPN11"
              class="w-48 px-3 py-1.5 rounded border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white uppercase font-mono"
            >
            <label class="flex items-center gap-2 text-sm font-medium text-slate-700 dark:text-slate-300 cursor-pointer">
              <input type="checkbox" v-model="form.is_active" :true-value="1" :false-value="0" class="w-4 h-4 rounded text-primary-600">
              Aktif
            </label>
          </div>

          <!-- Nama -->
          <div class="grid grid-cols-[110px_1fr] items-center gap-4">
            <label class="text-sm font-medium text-slate-700 dark:text-slate-300 text-right">
              <span class="text-red-500">*</span> Nama
            </label>
            <input
              v-model="form.nama"
              type="text"
              required
              placeholder="Mis. PPN 11%"
              class="w-full px-3 py-1.5 rounded border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white"
            >
          </div>

          <!-- Nilai -->
          <div class="grid grid-cols-[110px_1fr] items-center gap-4">
            <label class="text-sm font-medium text-slate-700 dark:text-slate-300 text-right">
              <span class="text-red-500">*</span> Nilai (%)
            </label>
            <input
              v-model.number="form.nilai"
              type="number"
              step="0.0001"
              min="0"
              required
              class="w-40 px-3 py-1.5 rounded border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white text-right"
            >
          </div>

          <!-- Akun Pajak Beli + Jual -->
          <div class="grid grid-cols-[110px_1fr_110px_1fr] items-center gap-4">
            <label class="text-sm font-medium text-slate-700 dark:text-slate-300 text-right">
              <span class="text-red-500">*</span> Akun Pajak Beli
            </label>
            <SearchableSelect
              v-model="form.akun_beli_id"
              :options="coas"
              valueKey="coa_id"
              :searchKeys="['coa_code', 'coa_name']"
              :formatFn="(opt) => opt ? opt.coa_code + ' - ' + opt.coa_name : ''"
              placeholder="Pilih COA..."
              class="w-full text-sm"
            />

            <label class="text-sm font-medium text-slate-700 dark:text-slate-300 text-right">
              <span class="text-red-500">*</span> Akun Pajak Jual
            </label>
            <SearchableSelect
              v-model="form.akun_jual_id"
              :options="coas"
              valueKey="coa_id"
              :searchKeys="['coa_code', 'coa_name']"
              :formatFn="(opt) => opt ? opt.coa_code + ' - ' + opt.coa_name : ''"
              placeholder="Pilih COA..."
              class="w-full text-sm"
            />
          </div>

          <!-- Catatan -->
          <div class="grid grid-cols-[110px_1fr] items-start gap-4">
            <label class="text-sm font-medium text-slate-700 dark:text-slate-300 text-right mt-2">Catatan</label>
            <textarea
              v-model="form.catatan"
              rows="3"
              class="w-full px-3 py-1.5 rounded border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white resize-none"
            ></textarea>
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

const pajaks = ref([])
const coas = ref([])
const loading = ref(false)
const submitting = ref(false)
const showModal = ref(false)
const isEdit = ref(false)
const search = ref('')

const defaultForm = () => ({
  id: null,
  kode: '',
  nama: '',
  nilai: 0,
  akun_beli_id: null,
  akun_jual_id: null,
  catatan: '',
  is_active: 1,
})

const form = ref(defaultForm())

// API base
const isLocal = typeof window !== 'undefined' && window.location.hostname === 'localhost'
const port = typeof window !== 'undefined' ? window.location.port : ''
const apiBase = (isLocal && port === '3000') ? 'http://localhost/Zynero_Vue/api-php' : withApi('')

// Filtered list
const filtered = computed(() => {
  if (!search.value) return pajaks.value
  const q = search.value.toLowerCase()
  return pajaks.value.filter(p =>
    p.kode.toLowerCase().includes(q) || p.nama.toLowerCase().includes(q)
  )
})

const fetchData = async () => {
  loading.value = true
  try {
    const [pajakRes, coaRes] = await Promise.all([
      fetch(`${apiBase}/pajak.php`),
      fetch(`${apiBase}/category_product.php?action=coa`)
    ])
    if (pajakRes.ok) pajaks.value = await pajakRes.json()
    if (coaRes.ok) {
      // COA from category_product returns {id, code, name}
      // But we also want from coa_accounts which has coa_id, coa_code, coa_name
      const raw = await coaRes.json()
      // Normalize to match SearchableSelect keys used in template
      coas.value = raw.map(c => ({
        coa_id: c.id,
        coa_code: c.code,
        coa_name: c.name
      }))
    }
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
      nilai: parseFloat(item.nilai) || 0,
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
    const res = await fetch(`${apiBase}/pajak.php?action=${action}`, {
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
    title: 'Hapus Pajak?',
    text: 'Data yang dihapus tidak dapat dikembalikan!',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#ef4444',
    cancelButtonText: 'Batal',
    confirmButtonText: 'Ya, hapus!'
  }).then(async (result) => {
    if (result.isConfirmed) {
      try {
        const res = await fetch(`${apiBase}/pajak.php?id=${id}`, { method: 'DELETE' })
        const data = await res.json()
        if (!res.ok) throw new Error(data.error)
        Swal.fire('Terhapus!', 'Data pajak telah dihapus.', 'success')
        fetchData()
      } catch (e) {
        Swal.fire('Gagal Hapus', e.message, 'error')
      }
    }
  })
}

onMounted(() => {
  fetchData()
})
</script>
