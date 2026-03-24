<template>
  <div class="space-y-6 animate-fade-in max-w-7xl mx-auto">
    <!-- Header -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-200 dark:border-dark-700 pb-4">
      <div>
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white flex items-center gap-3">
            <Users class="w-8 h-8 text-primary-600" />
            Master Kontak
        </h1>
        <p class="text-slate-500 text-sm mt-1">Kelola data Customer, Supplier, Karyawan, dan relasi lainnya.</p>
      </div>
      <NuxtLink 
        to="/master/kontak-form" 
        class="bg-primary-600 hover:bg-primary-500 text-white px-4 py-2.5 rounded-lg font-bold flex items-center gap-2 shadow-lg shadow-primary-500/30 transition-all hover:-translate-y-0.5"
      >
        <Plus class="w-5 h-5" /> Tambah Kontak
      </NuxtLink>
    </div>

    <!-- Table -->
    <div class="bg-white dark:bg-dark-800 rounded-xl shadow-sm border border-slate-200 dark:border-dark-700 overflow-hidden">
        <div class="p-4 border-b border-slate-100 dark:border-dark-700 flex gap-4 bg-slate-50/50 dark:bg-dark-800/50">
           <div class="relative max-w-sm flex-1">
             <input v-model="search" type="text" placeholder="Cari nama atau kode kontak..." class="w-full pl-10 pr-4 py-2 rounded-lg border border-slate-300 dark:border-dark-600 bg-white dark:bg-dark-900 focus:ring-2 focus:ring-primary-500/20 outline-none">
             <Search class="w-4 h-4 text-slate-400 absolute left-3 top-3" />
           </div>
           <select v-model="filterType" class="px-4 py-2 rounded-lg border border-slate-300 dark:border-dark-600 bg-white dark:bg-dark-900 focus:ring-2 focus:ring-primary-500/20 outline-none">
               <option value="">Semua Filter</option>
               <option value="Customer">Customer</option>
               <option value="Supplier">Supplier</option>
               <option value="Karyawan">Karyawan</option>
               <option value="Lainnya">Lainnya</option>
           </select>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 dark:bg-dark-900 border-b border-slate-200 dark:border-dark-700 text-xs uppercase text-slate-500 font-semibold">
                        <th class="px-6 py-4">Kode</th>
                        <th class="px-6 py-4">Nama Kontak</th>
                        <th class="px-6 py-4">Tipe / Kategori</th>
                        <th class="px-6 py-4">Status & Telp</th>
                        <th class="px-6 py-4 text-center w-32">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-dark-700">
                    <tr v-if="loading" v-for="i in 3" :key="'loading-'+i" class="animate-pulse">
                        <td class="px-6 py-4"><div class="h-4 bg-slate-200 dark:bg-dark-700 rounded w-16"></div></td>
                        <td class="px-6 py-4"><div class="h-4 bg-slate-200 dark:bg-dark-700 rounded w-32"></div></td>
                        <td class="px-6 py-4"><div class="h-4 bg-slate-200 dark:bg-dark-700 rounded w-24"></div></td>
                        <td class="px-6 py-4"><div class="h-4 bg-slate-200 dark:bg-dark-700 rounded w-24"></div></td>
                        <td class="px-6 py-4"></td>
                    </tr>
                    <tr v-else v-for="item in filteredContacts" :key="item.id" class="hover:bg-slate-50 dark:hover:bg-dark-700/50 transition-colors">
                        <td class="px-6 py-4 font-mono font-bold text-slate-700 dark:text-slate-300">
                            {{ item.kode }}
                        </td>
                        <td class="px-6 py-4">
                            <div class="font-bold text-slate-900 dark:text-white">{{ item.nama }}</div>
                            <div v-if="item.perusahaan" class="text-xs text-slate-500 flex items-center gap-1 mt-1"><Building2 class="w-3 h-3"/> {{ item.perusahaan }}</div>
                        </td>
                        <td class="px-6 py-4">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-md text-xs font-bold leading-none border" 
                                :class="{
                                    'bg-blue-50 text-blue-600 border-blue-200 dark:bg-blue-900/30 dark:border-blue-800/50 dark:text-blue-400': item.tipe === 'Customer',
                                    'bg-purple-50 text-purple-600 border-purple-200 dark:bg-purple-900/30 dark:border-purple-800/50 dark:text-purple-400': item.tipe === 'Supplier',
                                    'bg-amber-50 text-amber-600 border-amber-200 dark:bg-amber-900/30 dark:border-amber-800/50 dark:text-amber-400': item.tipe === 'Karyawan',
                                    'bg-slate-100 text-slate-600 border-slate-200 dark:bg-dark-700 dark:border-dark-600 dark:text-slate-400': item.tipe === 'Lainnya',
                                }">
                                {{ item.tipe }}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-sm">
                            <div class="flex flex-col gap-1.5">
                                <span v-if="item.is_active" class="inline-flex w-fit items-center gap-1 px-2 py-0.5 rounded bg-emerald-50 text-emerald-600 dark:bg-emerald-900/30 dark:text-emerald-400 text-xs font-bold"><CheckCircle class="w-3 h-3"/> Aktif</span>
                                <span v-else class="inline-flex w-fit items-center gap-1 px-2 py-0.5 rounded bg-slate-100 text-slate-500 dark:bg-dark-700 dark:text-slate-400 text-xs font-bold"><XCircle class="w-3 h-3"/> Non-Aktif</span>
                                <span v-if="item.no_hp" class="text-xs text-slate-500 flex items-center gap-1"><Phone class="w-3 h-3"/> {{ item.no_hp }}</span>
                            </div>
                        </td>
                        <td class="px-6 py-4 text-center">
                            <div class="flex items-center justify-center gap-2">
                                <NuxtLink :to="'/master/kontak-form?id=' + item.id" class="p-2 text-blue-500 hover:bg-blue-50 dark:hover:bg-blue-900/20 rounded-lg transition-colors border border-transparent hover:border-blue-100 dark:hover:border-blue-800/50" title="Edit">
                                    <Edit2 class="w-4 h-4" />
                                </NuxtLink>
                                <button @click="deleteContact(item.id)" class="p-2 text-red-500 hover:bg-red-50 dark:hover:bg-red-900/20 rounded-lg transition-colors border border-transparent hover:border-red-100 dark:hover:border-red-800/50" title="Hapus">
                                    <Trash2 class="w-4 h-4" />
                                </button>
                            </div>
                        </td>
                    </tr>
                    <tr v-if="!loading && filteredContacts.length === 0">
                        <td colspan="5" class="px-6 py-10 text-center text-slate-500">
                             Belum ada data Kontak. Silakan tambah data baru.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
  </div>
</template>

<script setup>
const { withApi } = useAppPath()
import { ref, onMounted, computed } from 'vue'
import { Plus, Edit2, Trash2, Users, Search, Building2, CheckCircle, XCircle, Phone } from 'lucide-vue-next'
import Swal from 'sweetalert2'

const contacts = ref([])
const loading = ref(true)
const search = ref('')
const filterType = ref('')

// Determine API Base
const isLocal = typeof window !== 'undefined' && window.location.hostname === 'localhost'
const port = typeof window !== 'undefined' ? window.location.port : ''
const apiBase = (isLocal && port === '3000') ? 'http://localhost/Zynero_Vue/api-php' : withApi('')

const filteredContacts = computed(() => {
    return contacts.value.filter(c => {
        const sm = search.value.toLowerCase()
        const matchesSearch = c.nama.toLowerCase().includes(sm) || c.kode.toLowerCase().includes(sm)
        const matchesType = filterType.value === '' || c.tipe === filterType.value
        return matchesSearch && matchesType
    })
})

const fetchData = async () => {
    loading.value = true
    try {
        const cRes = await fetch(`${apiBase}/kontak.php`)
        contacts.value = await cRes.json()
    } catch (error) {
        console.error('Error fetching data:', error)
    } finally {
        loading.value = false
    }
}

const deleteContact = async (id) => {
    const result = await Swal.fire({
        title: 'Hapus Kontak?', text: "Data beserta harga khusus yang terkait akan dihapus permanen!", icon: 'warning',
        showCancelButton: true, confirmButtonColor: '#ef4444', cancelButtonColor: '#64748b', confirmButtonText: 'Ya, Hapus!'
    })

    if (result.isConfirmed) {
        try {
            const response = await fetch(`${apiBase}/kontak.php?id=${id}`, { method: 'DELETE' })
            const output = await response.json()
            if (!response.ok) throw new Error(output.error || 'Terjadi kesalahan')
            
            await fetchData()
            Swal.fire('Terhapus!', output.message, 'success')
        } catch (error) {
            Swal.fire('Gagal!', error.message, 'error')
        }
    }
}

onMounted(() => {
    fetchData()
})
</script>
