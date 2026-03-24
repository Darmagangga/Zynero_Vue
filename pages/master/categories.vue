<template>
  <div class="space-y-6 animate-fade-in">
    <!-- Header -->
    <div class="flex items-center justify-between">
      <div>
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white">Kategori Barang</h1>
        <p class="text-slate-500 text-sm mt-1">Kelola kategori produk dan pemetaan akun akuntansi (COA).</p>
      </div>
      <button 
        @click="openModal()" 
        class="bg-primary-600 hover:bg-primary-500 text-white px-4 py-2 rounded-lg font-bold flex items-center gap-2 shadow-lg shadow-primary-500/30 transition-all"
      >
        <Plus class="w-5 h-5" /> Tambah Kategori
      </button>
    </div>

    <!-- Table -->
    <div class="bg-white dark:bg-dark-800 rounded-xl shadow-sm border border-slate-200 dark:border-dark-700 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 dark:bg-dark-900 border-b border-slate-200 dark:border-dark-700 text-xs uppercase text-slate-500 font-semibold">
                        <th class="px-6 py-4">Kode</th>
                        <th class="px-6 py-4">Nama Kategori</th>
                        <th class="px-6 py-4">Tipe</th>
                        <th class="px-6 py-4">Akun Persediaan</th>
                        <th class="px-6 py-4">Akun Harga Pokok</th>
                        <th class="px-6 py-4">Akun Penjualan</th>
                        <th class="px-6 py-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-dark-700">
                    <tr v-if="loading" v-for="i in 3" :key="'loading-'+i" class="animate-pulse">
                        <td class="px-6 py-4"><div class="h-4 bg-slate-200 dark:bg-dark-700 rounded w-16"></div></td>
                        <td class="px-6 py-4"><div class="h-4 bg-slate-200 dark:bg-dark-700 rounded w-32"></div></td>
                        <td class="px-6 py-4"><div class="h-4 bg-slate-200 dark:bg-dark-700 rounded w-24"></div></td>
                        <td class="px-6 py-4"><div class="h-4 bg-slate-200 dark:bg-dark-700 rounded w-24"></div></td>
                        <td class="px-6 py-4"><div class="h-4 bg-slate-200 dark:bg-dark-700 rounded w-24"></div></td>
                        <td class="px-6 py-4"></td>
                    </tr>
                    <tr v-else v-for="cat in categories" :key="cat.id" class="hover:bg-slate-50 dark:hover:bg-dark-700/50 transition-colors">
                        <td class="px-6 py-4 font-mono font-bold text-slate-700 dark:text-slate-300">
                            {{ cat.kbkode }}
                        </td>
                        <td class="px-6 py-4 font-medium text-slate-900 dark:text-white">
                            {{ cat.kbnama }}
                        </td>
                        <td class="px-6 py-4">
                            <span :class="cat.category_type === 'Expense' ? 'bg-red-100 text-red-600 dark:bg-red-900/30' : 'bg-green-100 text-green-600 dark:bg-green-900/30'"
                                  class="px-2 py-0.5 rounded text-[10px] font-bold uppercase tracking-wider">
                                {{ cat.category_type || 'Revenue' }}
                            </span>
                        </td>
                        <td class="px-6 py-4 text-sm">
                            <div v-if="cat.persediaan_name" class="flex flex-col text-indigo-600 dark:text-indigo-400">
                                <span class="font-mono text-xs font-bold">{{ cat.persediaan_code }}</span>
                                <span class="text-slate-600 dark:text-slate-400 text-xs">{{ cat.persediaan_name }}</span>
                            </div>
                            <span v-else class="text-slate-400 italic text-xs">Belum diatur</span>
                        </td>
                        <td class="px-6 py-4 text-sm">
                            <div v-if="cat.hpp_name" class="flex flex-col text-orange-600 dark:text-orange-400">
                                <span class="font-mono text-xs font-bold">{{ cat.hpp_code }}</span>
                                <span class="text-slate-600 dark:text-slate-400 text-xs">{{ cat.hpp_name }}</span>
                            </div>
                            <span v-else class="text-slate-400 italic text-xs">Belum diatur</span>
                        </td>
                         <td class="px-6 py-4 text-sm">
                            <div v-if="cat.revenue_name" class="flex flex-col text-emerald-600 dark:text-emerald-400">
                                <span class="font-mono text-xs font-bold">{{ cat.revenue_code }}</span>
                                <span class="text-slate-600 dark:text-slate-400 text-xs">{{ cat.revenue_name }}</span>
                            </div>
                            <span v-else class="text-slate-400 italic text-xs">Belum diatur</span>
                        </td>
                        <td class="px-6 py-4 text-center">
                            <div class="flex items-center justify-center gap-2">
                                <button @click="openModal(cat)" class="p-2 text-blue-500 hover:bg-blue-50 dark:hover:bg-blue-900/20 rounded-lg transition-colors" title="Edit">
                                    <Edit2 class="w-4 h-4" />
                                </button>
                                <button @click="deleteCategory(cat.id)" class="p-2 text-red-500 hover:bg-red-50 dark:hover:bg-red-900/20 rounded-lg transition-colors" title="Hapus">
                                    <Trash2 class="w-4 h-4" />
                                </button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
            
            <div v-if="!loading && categories.length === 0" class="p-10 text-center text-slate-500">
                Belum ada data Kategori Barang. Silakan tambah kategori baru.
            </div>
        </div>
    </div>

    <!-- MODAL FORM (Follows user's requested layout conceptually but uses premium design) -->
    <div v-if="showModal" class="fixed inset-0 z-50 flex justify-center">
        <!-- Backdrop -->
        <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" @click="closeModal"></div>
        
        <!-- Scrollable Wrapper -->
        <div class="absolute inset-0 overflow-y-auto py-10 px-4 flex justify-center items-start">
            <div class="bg-white dark:bg-dark-800 rounded-xl shadow-2xl w-full max-w-2xl z-10 animate-slide-up relative">
            
            <!-- Modal Header -->
            <div class="px-6 py-4 border-b border-slate-100 dark:border-dark-700 flex justify-between items-center bg-primary-600 text-white rounded-t-xl">
                <h3 class="font-bold text-lg flex items-center gap-2">
                    <FolderTree class="w-5 h-5"/>
                    {{ isEdit ? 'Edit Kategori Barang' : 'Kategori Barang Baru' }}
                </h3>
                <button @click="closeModal" class="text-white/70 hover:text-white transition-colors"><X class="w-6 h-6"/></button>
            </div>
            
            <form @submit.prevent="submitCategory" class="p-8 space-y-6">
                
                <!-- Basic Info Grid -->
                <!-- Kode & Aktif -->
                <div class="grid grid-cols-[1fr_120px] gap-6 items-end">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 dark:text-slate-200 mb-1">
                            <span class="text-red-500">*</span> Kode
                        </label>
                        <input v-model="form.kbkode" type="text" required maxlength="10" class="w-full px-4 py-2.5 rounded-lg border border-slate-300 dark:border-dark-600 bg-white dark:bg-dark-900 focus:ring-2 focus:ring-primary-500/20 outline-none uppercase font-mono" placeholder="Mis. K001">
                    </div>
                    <div class="flex items-center gap-2 h-11 pb-1">
                        <input type="checkbox" id="k_aktif" v-model="form.aktif" class="w-5 h-5 text-primary-600 rounded cursor-pointer border-slate-300">
                        <label for="k_aktif" class="text-sm font-semibold text-slate-700 dark:text-slate-300 cursor-pointer">Aktif</label>
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 dark:text-slate-200 mb-1">
                        <span class="text-red-500">*</span> Nama
                    </label>
                    <input v-model="form.kbnama" type="text" required class="w-full px-4 py-2.5 rounded-lg border border-slate-300 dark:border-dark-600 bg-white dark:bg-dark-900 focus:ring-2 focus:ring-primary-500/20 outline-none" placeholder="Mis. ATK / Sparepart">
                </div>

                <!-- Type -->
                <div>
                    <label class="block text-sm font-semibold text-slate-700 dark:text-slate-200 mb-1">
                        Tipe Kategori
                    </label>
                    <div class="flex gap-4">
                        <label class="flex-1 flex items-center justify-center gap-2 p-3 rounded-lg border-2 cursor-pointer transition-all"
                            :class="form.category_type === 'Revenue' ? 'border-primary-600 bg-primary-50 dark:bg-primary-900/20 text-primary-700' : 'border-slate-100 dark:border-dark-700 bg-slate-50 dark:bg-dark-900'">
                            <input type="radio" v-model="form.category_type" value="Revenue" class="hidden">
                            <span class="font-bold">Pemasukan (Revenue)</span>
                        </label>
                        <label class="flex-1 flex items-center justify-center gap-2 p-3 rounded-lg border-2 cursor-pointer transition-all"
                            :class="form.category_type === 'Expense' ? 'border-red-600 bg-red-50 dark:bg-red-900/20 text-red-700' : 'border-slate-100 dark:border-dark-700 bg-slate-50 dark:bg-dark-900'">
                            <input type="radio" v-model="form.category_type" value="Expense" class="hidden">
                            <span class="font-bold">Pengeluaran (Expense)</span>
                        </label>
                    </div>
                    <p class="text-[10px] text-slate-400 mt-1 italic">Tipe menentukan apakah transaksi di POS akan menambah Kas (Revenue) atau mengurangi Kas (Expense).</p>
                </div>

                <div class="border-t border-slate-100 dark:border-dark-700 pt-6">
                    <h4 class="text-xs uppercase font-bold text-slate-400 mb-4 tracking-wider">Pemetaan Akuntansi (Mapping COA)</h4>
                    
                    <div class="space-y-4">
                        <!-- Akun Persediaan -->
                        <div class="grid grid-cols-1 md:grid-cols-[160px_1fr] items-center gap-2">
                            <label class="text-sm font-semibold text-slate-700 dark:text-slate-300">Akun Persediaan</label>
                            <SearchableSelect
                                v-model="form.persediaan_coa_id"
                                :options="coaList"
                                valueKey="id"
                                :searchKeys="['code', 'name']"
                                :formatFn="(opt) => opt ? `${opt.code} - ${opt.name}` : ''"
                                placeholder="-- Cari & Pilih Akun Persediaan --"
                            >
                                <template #icon>
                                    <Search class="w-4 h-4 text-slate-400" />
                                </template>
                            </SearchableSelect>
                        </div>

                        <!-- Akun Harga Pokok -->
                        <div class="grid grid-cols-1 md:grid-cols-[160px_1fr] items-center gap-2">
                            <label class="text-sm font-semibold text-slate-700 dark:text-slate-300">Akun Harga Pokok (HPP)</label>
                            <SearchableSelect
                                v-model="form.hpp_coa_id"
                                :options="coaList"
                                valueKey="id"
                                :searchKeys="['code', 'name']"
                                :formatFn="(opt) => opt ? `${opt.code} - ${opt.name}` : ''"
                                placeholder="-- Cari & Pilih Akun Harga Pokok --"
                            >
                                <template #icon>
                                    <Search class="w-4 h-4 text-slate-400" />
                                </template>
                            </SearchableSelect>
                        </div>

                        <!-- Akun Penjualan -->
                        <div class="grid grid-cols-1 md:grid-cols-[160px_1fr] items-center gap-2">
                            <label class="text-sm font-semibold text-slate-700 dark:text-slate-300">Akun Penjualan</label>
                            <SearchableSelect
                                v-model="form.revenue_coa_id"
                                :options="coaList"
                                valueKey="id"
                                :searchKeys="['code', 'name']"
                                :formatFn="(opt) => opt ? `${opt.code} - ${opt.name}` : ''"
                                placeholder="-- Cari & Pilih Akun Penjualan --"
                            >
                                <template #icon>
                                    <Search class="w-4 h-4 text-slate-400" />
                                </template>
                            </SearchableSelect>
                        </div>
                    </div>
                </div>

                <!-- Footer Actions -->
                <div class="flex justify-end gap-3 mt-8 pt-6 border-t border-slate-100 dark:border-dark-700">
                    <button type="button" @click="closeModal" class="px-6 py-2.5 text-slate-600 font-semibold hover:bg-slate-100 dark:hover:bg-dark-700 rounded-lg transition-colors">Batal</button>
                    <button type="submit" :disabled="submitting" class="px-8 py-2.5 bg-primary-600 text-white font-bold rounded-lg shadow-lg shadow-primary-500/30 hover:bg-primary-500 hover:-translate-y-0.5 transition-all disabled:opacity-50 disabled:hover:translate-y-0 flex items-center gap-2">
                        <span v-if="submitting" class="w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
                        <CheckCircle2 v-else class="w-5 h-5" />
                        Simpan
                    </button>
                </div>

            </form>
            </div>
        </div>
    </div>

  </div>
</template>

<script setup>
const { withApi } = useAppPath()
import { ref, onMounted } from 'vue'
import { Plus, Edit2, Trash2, X, Search, CheckCircle2, FolderTree } from 'lucide-vue-next'
import Swal from 'sweetalert2'

const categories = ref([])
const coaList = ref([])
const loading = ref(false)
const submitting = ref(false)
const showModal = ref(false)
const isEdit = ref(false)

const form = ref({
    id: null,
    kbkode: '',
    kbnama: '',
    persediaan_coa_id: null,
    hpp_coa_id: null,
    revenue_coa_id: null,
    category_type: 'Revenue',
    aktif: true // Additional matching for UI
})

// Determine API Base
const isLocal = typeof window !== 'undefined' && window.location.hostname === 'localhost'
const port = typeof window !== 'undefined' ? window.location.port : ''
const apiBase = (isLocal && port === '3000') ? 'http://localhost/Zynero_Vue/api-php' : withApi('')

const fetchData = async () => {
    loading.value = true
    try {
        const catRes = await fetch(`${apiBase}/category_product.php`)
        if (catRes.ok) {
            const allCats = await catRes.json()
            categories.value = allCats.filter(c => 
                ['revenue', 'expense'].includes((c.category_type || '').toLowerCase())
            )
        }

        const coaRes = await fetch(`${apiBase}/category_product.php?action=coa`)
        if (coaRes.ok) coaList.value = await coaRes.json()

        console.log(coaList.value);
        
    } catch (e) {
        console.error("Gagal mengambil data", e)
    } finally {
        loading.value = false
    }
}

const openModal = (category = null) => {
    isEdit.value = !!category
    if (category) {
        form.value = { 
            id: category.id,
            kbkode: category.kbkode || '',
            kbnama: category.kbnama || '',
            persediaan_coa_id: category.persediaan_coa_id || null,
            hpp_coa_id: category.hpp_coa_id || null,
            revenue_coa_id: category.revenue_coa_id || null,
            category_type: category.category_type || 'Revenue',
            aktif: true
        }
    } else {
        form.value = { 
            id: null, kbkode: '', kbnama: '', 
            persediaan_coa_id: null, hpp_coa_id: null, revenue_coa_id: null,
            category_type: 'Revenue', 
            aktif: true 
        }
    }
    showModal.value = true
}

const closeModal = () => {
    showModal.value = false
}

const submitCategory = async () => {
    submitting.value = true
    const action = isEdit.value ? 'update' : 'create'
    
    // Ensure payload properly wraps data
    const payload = {
        ...form.value
    }

    try {
        const res = await fetch(`${apiBase}/category_product.php?action=${action}`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(payload)
        })
        
        const data = await res.json()
        if (!res.ok) throw new Error(data.error || 'Terjadi kesalahan sistem')
        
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
        Swal.fire('Gagal', e.message, 'error')
    } finally {
        submitting.value = false
    }
}

const deleteCategory = (id) => {
    Swal.fire({
        title: 'Hapus Kategori?',
        text: "Kategori yang dihapus tidak dapat dikembalikan!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        cancelButtonText: 'Batal',
        confirmButtonText: 'Ya, Hapus!'
    }).then(async (result) => {
        if (result.isConfirmed) {
            try {
                const res = await fetch(`${apiBase}/category_product.php?id=${id}`, { method: 'DELETE' })
                if (res.ok) {
                   Swal.fire('Terhapus!', 'Kategori berhasil dihapus.', 'success')
                   fetchData()
                } else {
                   const data = await res.json()
                   throw new Error(data.error || 'Gagal menghapus kategori')
                }
            } catch (e) {
                Swal.fire('Error', e.message, 'error')
            }
        }
    })
}

onMounted(() => {
    fetchData()
})
</script>
