<template>
  <div class="space-y-6 animate-fade-in">
    <!-- Header -->
    <div class="flex items-center justify-between">
      <div>
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white">Master Satuan</h1>
        <p class="text-slate-500 text-sm mt-1">Kelola data Base UOM (Unit of Measurement) untuk perhitungan persediaan.</p>
      </div>
      <button 
        @click="openModal()" 
        class="bg-primary-600 hover:bg-primary-500 text-white px-4 py-2 rounded-lg font-bold flex items-center gap-2 shadow-lg shadow-primary-500/30 transition-all"
      >
        <Plus class="w-5 h-5" /> Tambah Satuan
      </button>
    </div>

    <!-- Table -->
    <div class="bg-white dark:bg-dark-800 rounded-xl shadow-sm border border-slate-200 dark:border-dark-700 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 dark:bg-dark-900 border-b border-slate-200 dark:border-dark-700 text-xs uppercase text-slate-500 font-semibold">
                        <th class="px-6 py-4">Kode</th>
                        <th class="px-6 py-4">Nama</th>
                        <th class="px-6 py-4">Nilai Keterangan</th>
                        <th class="px-6 py-4">Keterangan</th>
                        <th class="px-6 py-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-dark-700">
                    <tr v-if="loading" v-for="i in 3" :key="i" class="animate-pulse">
                        <td class="px-6 py-4"><div class="h-4 bg-slate-200 dark:bg-dark-700 rounded w-20"></div></td>
                        <td class="px-6 py-4"><div class="h-4 bg-slate-200 dark:bg-dark-700 rounded w-32"></div></td>
                        <td class="px-6 py-4"><div class="h-4 bg-slate-200 dark:bg-dark-700 rounded w-12"></div></td>
                        <td class="px-6 py-4"><div class="h-4 bg-slate-200 dark:bg-dark-700 rounded w-48"></div></td>
                        <td class="px-6 py-4"></td>
                    </tr>
                    <tr v-else v-for="item in satuans" :key="item.sid" class="hover:bg-slate-50 dark:hover:bg-dark-700/50 transition-colors">
                        <td class="px-6 py-4 font-bold text-primary-600 dark:text-primary-400">
                            {{ item.skode }}
                        </td>
                        <td class="px-6 py-4 font-medium text-slate-900 dark:text-white">
                            {{ item.snama }}
                        </td>
                        <td class="px-6 py-4 text-slate-600 dark:text-slate-400 font-mono">
                            {{ formatNumber(item.snilai) }}
                        </td>
                        <td class="px-6 py-4 text-sm text-slate-500 dark:text-slate-400">
                             {{ item.keterangan || '-' }}
                        </td>
                        <td class="px-6 py-4 text-center">
                            <div class="flex items-center justify-center gap-2">
                                <button @click="openModal(item)" class="p-2 text-blue-500 hover:bg-blue-50 dark:hover:bg-blue-900/20 rounded-lg transition-colors" title="Edit">
                                    <Edit2 class="w-4 h-4" />
                                </button>
                                <button @click="deleteItem(item.sid)" class="p-2 text-red-500 hover:bg-red-50 dark:hover:bg-red-900/20 rounded-lg transition-colors" title="Hapus">
                                    <Trash2 class="w-4 h-4" />
                                </button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
            
            <div v-if="!loading && satuans.length === 0" class="p-10 text-center text-slate-500">
                Belum ada data satuan. Silakan tambah data baru.
            </div>
        </div>
    </div>

    <!-- MODAL FORM -->
    <div v-if="showModal" class="fixed inset-0 z-50 flex justify-center items-center">
        <!-- Backdrop -->
        <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" @click="closeModal"></div>
        
        <!-- Modal Content -->
        <div class="bg-white dark:bg-dark-800 rounded-xl shadow-2xl w-full max-w-md z-10 animate-slide-up relative">
            <div class="px-6 py-4 border-b border-slate-100 dark:border-dark-700 flex justify-between items-center bg-slate-50 dark:bg-dark-900 rounded-t-xl">
                <h3 class="font-bold text-lg text-slate-800 dark:text-white">{{ isEdit ? 'Edit Satuan' : 'Buat Satuan' }}</h3>
                <button type="button" @click="closeModal" class="text-slate-400 hover:text-red-500 transition-colors"><X class="w-5 h-5"/></button>
            </div>
            
            <form @submit.prevent="submitForm" class="p-6 space-y-4">
               
               <div>
                    <label class="block text-sm font-semibold text-slate-700 dark:text-slate-200 mb-1">
                        <span class="text-red-500">*</span> Kode Satuan
                    </label>
                    <input v-model="form.skode" type="text" required class="w-full px-4 py-2 rounded-lg border border-slate-300 dark:border-dark-600 bg-white dark:bg-dark-900 focus:ring-2 focus:ring-primary-500/20 outline-none uppercase" placeholder="Mis. BOX, PCS, VIAL">
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 dark:text-slate-200 mb-1">
                        <span class="text-red-500">*</span> Nama Satuan
                    </label>
                    <input v-model="form.snama" type="text" required class="w-full px-4 py-2 rounded-lg border border-slate-300 dark:border-dark-600 bg-white dark:bg-dark-900 focus:ring-2 focus:ring-primary-500/20 outline-none" placeholder="Mis. Karton, Pieces">
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 dark:text-slate-200 mb-1">Nilai / Konversi Dasar</label>
                    <input v-model.number="form.snilai" type="number" step="0.01" min="0" class="w-full px-4 py-2 rounded-lg border border-slate-300 dark:border-dark-600 bg-white dark:bg-dark-900 focus:ring-2 focus:ring-primary-500/20 outline-none">
                    <p class="text-xs text-slate-400 mt-1">Biarkan 1.00 jika ini adalah satuan terkecil/dasar.</p>
                </div>
                
                <div>
                    <label class="block text-sm font-semibold text-slate-700 dark:text-slate-200 mb-1">Keterangan / Catatan</label>
                    <textarea v-model="form.keterangan" rows="2" class="w-full px-4 py-2 rounded-lg border border-slate-300 dark:border-dark-600 bg-white dark:bg-dark-900 focus:ring-2 focus:ring-primary-500/20 outline-none"></textarea>
                </div>

                <div class="flex justify-end gap-3 mt-6 pt-4 border-t border-slate-100 dark:border-dark-700">
                    <button type="button" @click="closeModal" class="px-4 py-2 text-slate-600 hover:bg-slate-100 rounded-lg">Batal</button>
                    <button type="submit" :disabled="submitting" class="px-6 py-2 bg-primary-600 text-white font-bold rounded-lg hover:bg-primary-500 disabled:opacity-50 flex items-center gap-2">
                        <span v-if="submitting" class="w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
                        <Check class="w-4 h-4" v-else />
                        Simpan
                    </button>
                </div>

            </form>
        </div>
    </div>

  </div>
</template>

<script setup>
const { withApi } = useAppPath()
import { ref, onMounted } from 'vue'
import { Plus, Edit2, Trash2, X, Check } from 'lucide-vue-next'
import Swal from 'sweetalert2'

const satuans = ref([])
const loading = ref(false)
const submitting = ref(false)
const showModal = ref(false)
const isEdit = ref(false)

const form = ref({
    sid: null,
    skode: '',
    snama: '',
    snilai: 1,
    keterangan: ''
})

// Determine API Base
const isLocal = typeof window !== 'undefined' && window.location.hostname === 'localhost'
const port = typeof window !== 'undefined' ? window.location.port : ''
const apiBase = (isLocal && port === '3000') ? 'http://localhost/Zynero_Vue/api-php' : withApi('')

const fetchData = async () => {
    loading.value = true
    try {
        const res = await fetch(`${apiBase}/satuan.php`)
        if (res.ok) satuans.value = await res.json()
    } catch (e) {
        console.error(e)
    } finally {
        loading.value = false
    }
}

const openModal = (item = null) => {
    isEdit.value = !!item
    if (item) {
        form.value = { ...item, snilai: parseFloat(item.snilai) || 1 }
    } else {
        form.value = { sid: null, skode: '', snama: '', snilai: 1, keterangan: '' }
    }
    showModal.value = true
}

const closeModal = () => {
    showModal.value = false
}

const submitForm = async () => {
    submitting.value = true
    const action = isEdit.value ? 'update' : 'create'
    
    try {
        const res = await fetch(`${apiBase}/satuan.php?action=${action}`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(form.value)
        })
        
        const data = await res.json()
        if (!res.ok) throw new Error(data.error || 'Operation failed')
        
        Swal.fire({
            icon: 'success',
            title: 'Berhasil',
            text: data.message,
            timer: 1500,
            showConfirmButton: false
        })
        
        closeModal()
        fetchData() // Refresh list
    } catch (e) {
        Swal.fire('Error', e.message, 'error')
    } finally {
        submitting.value = false
    }
}

const deleteItem = (id) => {
    Swal.fire({
        title: 'Hapus Satuan?',
        text: "Data yang dihapus tidak dapat dikembalikan!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        confirmButtonText: 'Ya, hapus!'
    }).then(async (result) => {
        if (result.isConfirmed) {
            try {
                const res = await fetch(`${apiBase}/satuan.php?id=${id}`, { method: 'DELETE' })
                if (res.ok) {
                   Swal.fire('Terhapus!', 'Data satuan telah dihapus.', 'success')
                   fetchData()
                } else {
                   const data = await res.json()
                   throw new Error(data.error)
                }
            } catch (e) {
                Swal.fire('Gagal Hapus', e.message, 'error')
            }
        }
    })
}

// Helper untuk format angka dengan koma
const formatNumber = (val) => new Intl.NumberFormat('id-ID', { minimumFractionDigits: 2 }).format(val)

onMounted(() => {
    fetchData()
})
</script>
