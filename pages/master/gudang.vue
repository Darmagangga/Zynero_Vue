<template>
  <div class="space-y-6 animate-fade-in">
    <!-- Header -->
    <div class="flex items-center justify-between border-b border-slate-200 dark:border-dark-700 pb-4">
      <div>
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white flex items-center gap-3">
            <Warehouse class="w-8 h-8 text-primary-600" />
            Master Gudang
        </h1>
        <p class="text-slate-500 text-sm mt-1">Kelola data gudang, lokasi penyimpanan, dan alamat logistik.</p>
      </div>
      <button 
        @click="openModal()" 
        class="bg-primary-600 hover:bg-primary-500 text-white px-4 py-2.5 rounded-lg font-bold flex items-center gap-2 shadow-lg shadow-primary-500/30 transition-all hover:-translate-y-0.5"
      >
        <Plus class="w-5 h-5" /> Tambah Gudang
      </button>
    </div>

    <!-- Table -->
    <div class="bg-white dark:bg-dark-800 rounded-xl shadow-sm border border-slate-200 dark:border-dark-700 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 dark:bg-dark-900 border-b border-slate-200 dark:border-dark-700 text-xs uppercase text-slate-500 font-semibold">
                        <th class="px-6 py-4">Kode</th>
                        <th class="px-6 py-4">Nama Gudang</th>
                        <th class="px-6 py-4">Lokasi / Cabang</th>
                        <th class="px-6 py-4">Status & Info</th>
                        <th class="px-6 py-4 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-dark-700">
                    <tr v-if="loading" v-for="i in 3" :key="'loading-'+i" class="animate-pulse">
                        <td class="px-6 py-4"><div class="h-4 bg-slate-200 dark:bg-dark-700 rounded w-16"></div></td>
                        <td class="px-6 py-4"><div class="h-4 bg-slate-200 dark:bg-dark-700 rounded w-32"></div></td>
                        <td class="px-6 py-4"><div class="h-4 bg-slate-200 dark:bg-dark-700 rounded w-32"></div></td>
                        <td class="px-6 py-4"><div class="h-4 bg-slate-200 dark:bg-dark-700 rounded w-24"></div></td>
                        <td class="px-6 py-4"></td>
                    </tr>
                    <tr v-else v-for="item in gudangs" :key="item.id" class="hover:bg-slate-50 dark:hover:bg-dark-700/50 transition-colors">
                        <td class="px-6 py-4 font-mono font-bold text-slate-700 dark:text-slate-300">
                            {{ item.gkode }}
                        </td>
                        <td class="px-6 py-4 font-bold text-slate-900 dark:text-white">
                            {{ item.gnama }}
                        </td>
                        <td class="px-6 py-4 text-sm text-slate-600 dark:text-slate-400">
                             <div class="flex items-center gap-2">
                                <MapPin class="w-4 h-4 text-slate-400" />
                                <span class="font-semibold">{{ getBranchName(item.glokasi) || item.glokasi }}</span>
                             </div>
                             <div v-if="item.gkota" class="text-xs text-slate-400 mt-1 pl-6">{{ item.gkota }}</div>
                        </td>
                        <td class="px-6 py-4 text-sm">
                            <div class="flex flex-col gap-1.5 line-clamp-2">
                                <span v-if="item.is_active" class="inline-flex w-fit items-center gap-1.5 px-2 py-1 rounded bg-emerald-50 text-emerald-600 dark:bg-emerald-900/30 dark:text-emerald-400 text-xs font-bold leading-none"><CheckCircle class="w-3 h-3"/> Aktif</span>
                                <span v-else class="inline-flex items-center gap-1.5 px-2 py-1 rounded bg-slate-100 text-slate-500 dark:bg-dark-700 dark:text-slate-400 text-xs font-bold leading-none"><XCircle class="w-3 h-3"/> Non-Aktif</span>
                                
                                <span v-if="item.stok_booking" class="inline-flex w-fit items-center gap-1.5 px-2 py-1 rounded bg-blue-50 text-blue-600 dark:bg-blue-900/30 dark:text-blue-400 text-xs font-bold leading-none"><ShoppingBag class="w-3 h-3"/> Allow Booking</span>
                            </div>
                        </td>
                        <td class="px-6 py-4 text-center">
                            <div class="flex items-center justify-center gap-2">
                                <button @click="openModal(item)" class="p-2 text-blue-500 hover:bg-blue-50 dark:hover:bg-blue-900/20 rounded-lg transition-colors" title="Edit">
                                    <Edit2 class="w-4 h-4" />
                                </button>
                                <button @click="deleteGudang(item.id)" class="p-2 text-red-500 hover:bg-red-50 dark:hover:bg-red-900/20 rounded-lg transition-colors" title="Hapus">
                                    <Trash2 class="w-4 h-4" />
                                </button>
                            </div>
                        </td>
                    </tr>
                    <tr v-if="!loading && gudangs.length === 0">
                        <td colspan="5" class="px-6 py-10 text-center text-slate-500">
                             Belum ada data Gudang. Silakan tambah gudang baru.
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>

    <!-- MODAL FORM -->
    <div v-if="showModal" class="fixed inset-0 z-[100] flex justify-center">
        <!-- Backdrop -->
        <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" @click="closeModal"></div>
        
        <!-- Scrollable Wrapper -->
        <div class="absolute inset-0 overflow-y-auto py-10 px-4 flex justify-center items-start">
            <div class="bg-white dark:bg-dark-800 rounded-xl shadow-2xl w-full max-w-4xl z-10 animate-slide-up relative">
            
            <!-- Modal Header -->
            <div class="px-6 py-4 border-b border-primary-500/20 flex justify-between items-center bg-primary-600 text-white rounded-t-xl shadow-inner">
                <h3 class="font-bold text-lg flex items-center gap-2">
                    <Warehouse class="w-5 h-5"/>
                    {{ isEdit ? 'Edit Data Gudang' : 'Gudang Baru' }}
                </h3>
                <button @click="closeModal" class="text-white/70 hover:text-white transition-colors bg-white/10 hover:bg-white/20 p-1.5 rounded-lg"><X class="w-5 h-5"/></button>
            </div>
            
            <form @submit.prevent="submitForm" class="p-6 md:p-8 space-y-8">
                
                <div class="grid grid-cols-1 md:grid-cols-[1fr_1fr] gap-x-12 gap-y-6">
                    <!-- LEFT COLUMN -->
                    <div class="space-y-5">
                       
                        <!-- Kode & Aktif -->
                        <div class="grid grid-cols-[120px_1fr] items-center gap-4">
                            <label class="text-sm font-semibold text-slate-700 dark:text-slate-200">
                                <span class="text-red-500">*</span> Kode
                            </label>
                            <div class="flex items-center gap-4">
                                <input v-model="form.gkode" type="text" required maxlength="50" class="w-full px-4 py-2 rounded-lg border border-slate-300 dark:border-dark-600 bg-white dark:bg-dark-900 focus:ring-2 focus:ring-primary-500/20 outline-none uppercase font-mono" placeholder="GUD-01">
                                <div class="flex items-center gap-2 shrink-0">
                                    <input type="checkbox" id="is_active" v-model="form.is_active" :true-value="1" :false-value="0" class="w-4 h-4 text-primary-600 rounded cursor-pointer border-slate-300">
                                    <label for="is_active" class="text-sm font-semibold text-slate-700 dark:text-slate-300 cursor-pointer">Aktif</label>
                                </div>
                            </div>
                        </div>

                        <!-- Nama -->
                        <div class="grid grid-cols-[120px_1fr] items-center gap-4">
                            <label class="text-sm font-semibold text-slate-700 dark:text-slate-200">
                                <span class="text-red-500">*</span> Nama Gudang
                            </label>
                            <input v-model="form.gnama" type="text" required class="w-full px-4 py-2 rounded-lg border border-slate-300 dark:border-dark-600 bg-white dark:bg-dark-900 focus:ring-2 focus:ring-primary-500/20 outline-none" placeholder="Mis. Gudang Utama">
                        </div>

                        <!-- Divisi -->
                        <div class="grid grid-cols-[120px_1fr] items-center gap-4">
                            <label class="text-sm font-semibold text-slate-700 dark:text-slate-200">
                                Divisi
                            </label>
                            <div class="relative">
                               <input v-model="form.gdivisi" type="text" class="w-full px-4 py-2 rounded-lg border border-slate-300 dark:border-dark-600 bg-white dark:bg-dark-900 focus:ring-2 focus:ring-primary-500/20 outline-none pr-10" placeholder="Pencarian divisi...">
                               <Search class="w-4 h-4 text-slate-400 absolute right-3 top-3" />
                            </div>
                        </div>

                        <!-- Lokasi -->
                        <div class="grid grid-cols-[120px_1fr] items-center gap-4">
                            <label class="text-sm font-semibold text-slate-700 dark:text-slate-200">
                                <span class="text-red-500">*</span> Lokasi (Branch)
                            </label>
                            <SearchableSelect
                                v-model="form.glokasi"
                                :options="branches"
                                valueKey="branch_id"
                                :searchKeys="['branch_name']"
                                :formatFn="(opt) => opt ? opt.branch_name : ''"
                                placeholder="-- Pilih Cabang / Branch --"
                                class="w-full"
                            />
                        </div>
                        
                        <!-- Catatan -->
                        <div class="grid grid-cols-[120px_1fr] items-start gap-4">
                            <label class="text-sm font-semibold text-slate-700 dark:text-slate-200 mt-2">
                                Catatan
                            </label>
                            <textarea v-model="form.gcatatan" rows="3" class="w-full px-4 py-2 rounded-lg border border-slate-300 dark:border-dark-600 bg-white dark:bg-dark-900 focus:ring-2 focus:ring-primary-500/20 outline-none resize-none" placeholder="Keterangan tambahan..."></textarea>
                        </div>
                        
                    </div>

                    <!-- RIGHT COLUMN -->
                    <div class="space-y-5">
                       <h4 class="text-xs uppercase font-bold text-slate-400 mb-2 tracking-wider border-b border-slate-100 dark:border-dark-700 pb-2">Informasi Kontak & Alamat</h4>
                       
                       <!-- Alamat 1 -->
                       <div class="grid grid-cols-[100px_1fr] items-start gap-4">
                           <label class="text-sm font-semibold text-slate-700 dark:text-slate-200 mt-2">Alamat 1</label>
                           <textarea v-model="form.galamat" rows="2" class="w-full px-4 py-2 rounded-lg border border-slate-300 dark:border-dark-600 bg-white dark:bg-dark-900 focus:ring-2 focus:ring-primary-500/20 outline-none resize-none" placeholder="Jalan..."></textarea>
                       </div>
                       
                       <!-- Alamat 2 -->
                       <div class="grid grid-cols-[100px_1fr] items-start gap-4">
                           <label class="text-sm font-semibold text-slate-700 dark:text-slate-200 mt-2">Alamat 2</label>
                           <textarea v-model="form.galamat2" rows="2" class="w-full px-4 py-2 rounded-lg border border-slate-300 dark:border-dark-600 bg-white dark:bg-dark-900 focus:ring-2 focus:ring-primary-500/20 outline-none resize-none" placeholder="Blok / Patokan..."></textarea>
                       </div>

                       <!-- Kota & Stok Booking -->
                       <div class="grid grid-cols-[100px_1fr] items-center gap-4">
                           <label class="text-sm font-semibold text-slate-700 dark:text-slate-200">Kota</label>
                           <div class="flex items-center gap-4">
                               <input v-model="form.gkota" type="text" class="w-full px-4 py-2 rounded-lg border border-slate-300 dark:border-dark-600 bg-white dark:bg-dark-900 focus:ring-2 focus:ring-primary-500/20 outline-none" placeholder="Nama Kota">
                               <div class="flex items-center gap-2 shrink-0">
                                   <input type="checkbox" id="stok_booking" v-model="form.stok_booking" :true-value="1" :false-value="0" class="w-4 h-4 text-primary-600 rounded cursor-pointer border-slate-300">
                                   <label for="stok_booking" class="text-sm font-semibold text-slate-700 dark:text-slate-300 cursor-pointer whitespace-nowrap">Stok Booking</label>
                               </div>
                           </div>
                       </div>

                       <!-- Kode Pos -->
                       <div class="grid grid-cols-[100px_1fr] items-center gap-4">
                           <label class="text-sm font-semibold text-slate-700 dark:text-slate-200">Kode Pos</label>
                           <input v-model="form.gkodepos" type="text" class="w-full px-4 py-2 rounded-lg border border-slate-300 dark:border-dark-600 bg-white dark:bg-dark-900 focus:ring-2 focus:ring-primary-500/20 outline-none" placeholder="Kode Pos">
                       </div>

                       <!-- Telp & Fax -->
                       <div class="grid grid-cols-[100px_1fr] items-center gap-4">
                            <label class="text-sm font-semibold text-slate-700 dark:text-slate-200">Kontak</label>
                            <div class="grid grid-cols-2 gap-4">
                                <input v-model="form.gtelp" type="text" class="w-full px-4 py-2 rounded-lg border border-slate-300 dark:border-dark-600 bg-white dark:bg-dark-900 focus:ring-2 focus:ring-primary-500/20 outline-none" placeholder="No Telp">
                                <input v-model="form.gfax" type="text" class="w-full px-4 py-2 rounded-lg border border-slate-300 dark:border-dark-600 bg-white dark:bg-dark-900 focus:ring-2 focus:ring-primary-500/20 outline-none" placeholder="No Fax">
                            </div>
                       </div>

                    </div>
                </div>

                <!-- FORM FOOTER -->
                <div class="flex justify-end gap-3 pt-6 border-t border-slate-100 dark:border-dark-700">
                    <button type="button" @click="closeModal" class="px-6 py-2.5 rounded-lg font-bold text-slate-600 dark:text-slate-300 bg-slate-100 dark:bg-dark-700 hover:bg-slate-200 dark:hover:bg-dark-600 transition-colors">
                        Batal
                    </button>
                    <button type="submit" :disabled="submitting" class="px-6 py-2.5 rounded-lg font-bold text-white bg-primary-600 hover:bg-primary-500 flex items-center gap-2 transition-colors shadow-lg shadow-primary-500/30">
                        <span v-if="submitting" class="w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
                        <Save class="w-4 h-4" v-else />
                        Kirim Simpan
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
import { Plus, Edit2, Trash2, X, Save, Warehouse, Search, MapPin, CheckCircle, XCircle, ShoppingBag } from 'lucide-vue-next'
import Swal from 'sweetalert2'

const gudangs = ref([])
const branches = ref([])
const loading = ref(true)
const showModal = ref(false)
const isEdit = ref(false)
const submitting = ref(false)

const form = ref({
    id: null,
    gkode: '',
    gnama: '',
    gdivisi: '',
    glokasi: '',
    galamat: '',
    galamat2: '',
    gkota: '',
    gkodepos: '',
    gtelp: '',
    gfax: '',
    gcatatan: '',
    is_active: 1,
    stok_booking: 0
})

// Determine API Base
const isLocal = typeof window !== 'undefined' && window.location.hostname === 'localhost'
const port = typeof window !== 'undefined' ? window.location.port : ''
const apiBase = (isLocal && port === '3000') ? 'http://localhost/Zynero_Vue/api-php' : withApi('')

const getGudangs = async () => {
    loading.value = true
    try {
        const response = await fetch(`${apiBase}/gudang.php`)
        gudangs.value = await response.json()
    } catch (error) {
        console.error('Error fetching gudang:', error)
    } finally {
        loading.value = false
    }
}

const fetchBranches = async () => {
    try {
        let userId = null
        if (typeof localStorage !== 'undefined') {
             const storedUser = sessionStorage.getItem('user_info') || localStorage.getItem('user_info')
             if (storedUser) {
                 const u = JSON.parse(storedUser)
                 userId = u.id || u.user_id
             }
        }

        const data = await $fetch(`${apiBase}/settings_branches.php`, {
            query: { user_id: userId }
        })
        let parsed = typeof data === 'string' ? JSON.parse(data) : data
        branches.value = Array.isArray(parsed) ? parsed : (parsed || [])
    } catch (err) {
        console.error('Error fetching branches:', err)
    }
}

const getBranchName = (lokasiId) => {
    const b = branches.value.find(x => String(x.branch_id) === String(lokasiId))
    return b ? b.branch_name : lokasiId
}

const openModal = (gudang = null) => {
    if (gudang) {
        isEdit.value = true
        form.value = { ...gudang }
    } else {
        isEdit.value = false
        form.value = {
            id: null,
            gkode: '',
            gnama: '',
            gdivisi: '',
            glokasi: '',
            galamat: '',
            galamat2: '',
            gkota: '',
            gkodepos: '',
            gtelp: '',
            gfax: '',
            gcatatan: '',
            is_active: 1,
            stok_booking: 0
        }
    }
    showModal.value = true
}

const closeModal = () => {
    showModal.value = false
}

const submitForm = async () => {
    submitting.value = true
    try {
        const response = await fetch(`${apiBase}/gudang.php` + (isEdit.value ? '?action=update' : '?action=create'), {
            method: isEdit.value ? 'PUT' : 'POST',
            body: JSON.stringify(form.value)
        })
        
        const result = await response.json()
        
        if (!response.ok) throw new Error(result.error || 'Terjadi kesalahan')

        await getGudangs()
        closeModal()
        Swal.fire({
            icon: 'success',
            title: 'Berhasil!',
            text: result.message,
            showConfirmButton: false,
            timer: 1500
        })
    } catch (error) {
        Swal.fire({
            icon: 'error',
            title: 'Gagal',
            text: error.message
        })
    } finally {
        submitting.value = false
    }
}

const deleteGudang = async (id) => {
    const result = await Swal.fire({
        title: 'Apakah Anda yakin?',
        text: "Data gudang ini akan dihapus permanen!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        cancelButtonColor: '#64748b',
        confirmButtonText: 'Ya, Hapus!',
        cancelButtonText: 'Batal'
    })

    if (result.isConfirmed) {
        try {
            const response = await fetch(`${apiBase}/gudang.php?id=${id}`, {
                method: 'DELETE'
            })
            const output = await response.json()
            
            if (!response.ok) throw new Error(output.error || 'Terjadi kesalahan')

            await getGudangs()
            Swal.fire('Terhapus!', output.message, 'success')
        } catch (error) {
            Swal.fire('Gagal!', error.message, 'error')
        }
    }
}

onMounted(() => {
    fetchBranches()
    getGudangs()
})
</script>
