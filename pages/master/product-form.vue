<template>
  <div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col md:flex-row justify-between md:items-center gap-4">
      <div class="flex items-center gap-3">
        <NuxtLink to="/master/products" class="p-2 bg-white dark:bg-dark-800 rounded-lg shadow-sm border border-slate-200 dark:border-dark-700 hover:bg-slate-50 dark:hover:bg-dark-700 transition-colors">
            <ArrowLeft class="w-5 h-5 text-slate-600 dark:text-slate-300" />
        </NuxtLink>
        <div>
            <h2 class="text-2xl font-bold bg-clip-text text-transparent bg-gradient-to-r from-slate-800 to-slate-600 dark:from-white dark:to-slate-300">
                {{ isEdit ? 'Edit Barang' : 'Barang Baru' }}
            </h2>
            <p class="text-sm text-slate-500 dark:text-slate-400">Pengaturan informasi dan pemetaan barang</p>
        </div>
      </div>
      <div>
        <button @click="submitProduct" :disabled="submitting" class="px-6 py-2.5 bg-primary-600 text-white font-bold rounded-lg shadow-lg shadow-primary-500/30 hover:bg-primary-500 hover:-translate-y-0.5 transition-all flex items-center gap-2">
            <span v-if="submitting" class="w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
            <Save class="w-5 h-5" v-else />
            Simpan
        </button>
      </div>
    </div>

    <!-- Main Form Content -->
    <div class="bg-white dark:bg-dark-800 rounded-2xl shadow-sm border border-slate-200 dark:border-dark-700">
        
        <!-- Top Section (Basic Info) -->
        <div class="p-6 md:p-8">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-x-12 gap-y-6">
                <!-- Left Column -->
                <div class="space-y-5">
                    <!-- Kode -->
                    <div class="grid grid-cols-[120px_1fr] items-center gap-4">
                        <label class="text-sm font-semibold text-slate-700 dark:text-slate-300 relative">
                            <span class="text-red-500 absolute -left-3">*</span> Kode
                        </label>
                        <input v-model="form.kode" type="text" class="w-full px-4 py-2 rounded-lg border border-slate-300 dark:border-dark-600 bg-slate-50 dark:bg-dark-900 focus:ring-2 focus:ring-primary-500/20 outline-none uppercase" placeholder="Mis. BRG001">
                    </div>

                    <!-- Nama -->
                    <div class="grid grid-cols-[120px_1fr] items-center gap-4">
                        <label class="text-sm font-semibold text-slate-700 dark:text-slate-300 relative">
                            <span class="text-red-500 absolute -left-3">*</span> Nama
                        </label>
                        <input v-model="form.name" type="text" required class="w-full px-4 py-2 rounded-lg border border-slate-300 dark:border-dark-600 bg-white dark:bg-dark-900 focus:ring-2 focus:ring-primary-500/20 outline-none" placeholder="Masukkan nama barang">
                    </div>

                    <!-- Pricing moved to tabs -->
                </div>

                <!-- Right Column -->
                <div class="space-y-5">
                    <!-- Checkboxes: Aktif, Batch, Serial -->
                     <div class="grid grid-cols-[120px_1fr] items-start gap-4">
                        <label class="text-sm font-semibold text-slate-700 dark:text-slate-300 mt-1">Status & Tipe</label>
                        <div class="flex flex-col gap-3">
                            <div class="flex items-center gap-6">
                                <div class="flex items-center gap-2">
                                    <input type="checkbox" id="k_aktif" v-model="form.is_active" :true-value="1" :false-value="0" class="w-5 h-5 text-primary-600 border-slate-300 rounded cursor-pointer">
                                    <label for="k_aktif" class="text-sm font-semibold text-slate-700 dark:text-slate-300 cursor-pointer">Aktif</label>
                                </div>
                                <div class="flex items-center gap-2">
                                    <input type="checkbox" id="k_serial" v-model="form.is_serial" :true-value="1" :false-value="0" class="w-5 h-5 text-primary-600 border-slate-300 rounded cursor-pointer">
                                    <label for="k_serial" class="text-sm font-semibold text-slate-700 dark:text-slate-300 cursor-pointer">Ticket Serial</label>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>

        <!-- TABS Navigation -->
        <div class="border-y border-slate-200 dark:border-dark-700 bg-slate-50 dark:bg-dark-900 px-6">
            <div class="flex overflow-x-auto hide-scrollbar">
                <button v-for="tab in tabs" :key="tab.id" @click="activeTab = tab.id"
                    class="px-6 py-4 text-sm font-bold border-b-2 transition-colors whitespace-nowrap outline-none"
                    :class="activeTab === tab.id ? 'border-primary-600 text-primary-600' : 'border-transparent text-slate-500 hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-300'">
                    {{ tab.label }}
                </button>
            </div>
        </div>

        <!-- TABS Content -->
        <div class="p-6 md:p-8 bg-white dark:bg-dark-800 min-h-[300px]">
             
             <!-- Tab: Harga -->
             <div v-if="activeTab === 'harga'" class="animate-fade-in max-w-4xl">
                 <div class="grid grid-cols-1 md:grid-cols-2 gap-10">
                     <!-- Harga Product -->
                     <div class="space-y-5">
                         <h3 class="text-sm border-b border-slate-200 dark:border-dark-700 pb-2 font-bold text-slate-800 dark:text-slate-200">Informasi Harga Product</h3>
                         <div class="grid grid-cols-[120px_1fr] items-center gap-4">
                             <label class="text-sm font-semibold text-slate-700 dark:text-slate-300">Harga Product</label>
                             <input v-model.number="form.price" type="number" min="0" class="w-full px-4 py-2 rounded-lg border border-slate-300 dark:border-dark-600 bg-white dark:bg-dark-900 focus:ring-2 focus:ring-primary-500/20 outline-none" placeholder="0">
                         </div>
                         <div class="grid grid-cols-[120px_1fr] items-center gap-4">
                             <label class="text-sm font-semibold text-slate-700 dark:text-slate-300">Diskon Beli</label>
                             <input v-model.number="form.diskon_beli" type="number" step="0.01" min="0" class="w-full px-4 py-2 rounded-lg border border-slate-300 dark:border-dark-600 bg-white dark:bg-dark-900 focus:ring-2 focus:ring-primary-500/20 outline-none" placeholder="0">
                         </div>
                     </div>

                 </div>
             </div>
             
             <!-- Tab: Komisi Karyawan -->
             <div v-if="activeTab === 'komisi'" class="animate-fade-in max-w-4xl">
                 <div class="grid grid-cols-1 md:grid-cols-2 gap-10">
                     <div class="space-y-5">
                         <h3 class="text-sm border-b border-slate-200 dark:border-dark-700 pb-2 font-bold text-slate-800 dark:text-slate-200">Pengaturan Komisi Penjualan</h3>
                         
                         <div class="grid grid-cols-[140px_1fr] items-center gap-4">
                             <label class="text-sm font-semibold text-slate-700 dark:text-slate-300">Tipe Komisi</label>
                             <select v-model="form.commission_type" class="w-full px-4 py-2 rounded-lg border border-slate-300 dark:border-dark-600 bg-white dark:bg-dark-900 focus:ring-2 focus:ring-primary-500/20 outline-none cursor-pointer">
                                 <option value="percentage">Persentase (%)</option>
                                 <option value="amount">Nominal Rupiah (Rp)</option>
                             </select>
                         </div>

                         <div class="grid grid-cols-[140px_1fr] items-center gap-4">
                             <label class="text-sm font-semibold text-slate-700 dark:text-slate-300">
                                {{ form.commission_type === 'percentage' ? 'Persentase (%)' : 'Nominal (Rp)' }}
                             </label>
                             <input v-model.number="form.commission_amount" type="number" step="0.01" min="0" class="w-full px-4 py-2 rounded-lg border border-slate-300 dark:border-dark-600 bg-white dark:bg-dark-900 focus:ring-2 focus:ring-primary-500/20 outline-none" :placeholder="form.commission_type === 'percentage' ? 'Mis. 5 untuk 5%' : 'Mis. 15000'">
                         </div>

                         <div class="grid grid-cols-1 md:grid-cols-[140px_1fr] items-center gap-4 pt-4 border-t border-slate-100 dark:border-dark-700">
                             <label class="text-sm font-semibold text-slate-700 dark:text-slate-300">Akun Biaya Komisi</label>
                             <SearchableSelect
                                 v-model="form.commission_coa_id"
                                 :options="coaList"
                                 valueKey="id"
                                 :searchKeys="['code', 'name']"
                                 :formatFn="(opt) => opt ? `${opt.code} - ${opt.name}` : ''"
                                 placeholder="-- Cari Beban/Biaya Komisi --"
                             />
                         </div>
                     </div>
                 </div>
             </div>

             <!-- Tab: Akun (COA Mapping) -->
             <!-- Removed overflow constraints that were clipping dropdowns -->
             <div v-if="activeTab === 'akun'" class="animate-fade-in max-w-3xl pb-32">
                 <div class="space-y-5">
                    <!-- Penjualan -->
                    <div class="grid grid-cols-1 md:grid-cols-[180px_1fr] items-center gap-4">
                        <label class="text-sm font-semibold text-slate-700 dark:text-slate-300 relative">
                            <span class="text-red-500 absolute -left-3">*</span> Akun Penjualan
                        </label>
                        <SearchableSelect
                            v-model="form.revenue_account_id"
                            :options="revenueCoaList"
                            valueKey="id"
                            :searchKeys="['code', 'name']"
                            :formatFn="(opt) => opt ? `${opt.code} - ${opt.name}` : ''"
                            placeholder="-- Cari & Pilih Akun Penjualan --"
                        />
                    </div>
                 </div>
             </div>

             <!-- Tab: Lain-lain -->
             <div v-if="activeTab === 'other'" class="animate-fade-in py-10">
                 <div class="mx-auto max-w-3xl space-y-8">
                    <div v-if="form.is_serial == 1" class="space-y-5 rounded-2xl border border-slate-200 p-5 dark:border-dark-700">
                        <div>
                            <h3 class="text-sm font-bold text-slate-800 dark:text-slate-200">Pengaturan Nomor Ticket</h3>
                            <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">POS akan membuat nomor serial tiket otomatis per produk mulai dari nomor awal ini.</p>
                        </div>

                        <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                            <div class="space-y-2">
                                <label class="text-sm font-semibold text-slate-700 dark:text-slate-300">Awalan Ticket</label>
                                <input v-model="form.ticket_prefix" type="text" class="w-full rounded-lg border border-slate-300 bg-white px-4 py-2 dark:border-dark-600 dark:bg-dark-900 dark:text-white" placeholder="Mis. TKT-">
                            </div>
                            <div class="space-y-2">
                                <label class="text-sm font-semibold text-slate-700 dark:text-slate-300">Nomor Awal</label>
                                <input :value="formatTicketStartInput(form.ticket_start_no)" type="text" inputmode="numeric" maxlength="4" class="w-full rounded-lg border border-slate-300 bg-white px-4 py-2 dark:border-dark-600 dark:bg-dark-900 dark:text-white" placeholder="0001" @input="handleTicketStartInput">
                                <p class="text-xs text-slate-400">Format 4 digit, contoh: 0001 sampai 9999.</p>
                            </div>
                            <div class="space-y-2 md:col-span-2">
                                <label class="text-sm font-semibold text-slate-700 dark:text-slate-300">Nomor Terakhir Dipakai</label>
                                <input :value="formatTicketNumber(form.ticket_last_no, form.ticket_prefix)" type="text" readonly class="w-full rounded-lg border border-slate-300 bg-slate-50 px-4 py-2 dark:border-dark-600 dark:bg-dark-900 dark:text-slate-300">
                            </div>
                        </div>
                    </div>

                    <div class="text-center text-slate-500">
                        <label class="block text-sm font-semibold text-slate-700 dark:text-slate-200 mb-2">Pilih Warna Penanda POS</label>
                        <div class="flex gap-3 justify-center">
                            <button type="button" v-for="color in ['orange','emerald','blue','red','purple','yellow']" :key="color"
                            @click="form.image_color = color"
                            class="w-8 h-8 rounded-full border-2 transition-transform hover:scale-110"
                            :class="[
                                getColorClass(color), 
                                form.image_color === color ? 'border-slate-800 dark:border-white scale-125 ring-2 ring-slate-300' : 'border-transparent'
                            ]"
                            ></button>
                        </div>
                    </div>
                 </div>
             </div>

         </div>
    </div>
  </div>
</template>

<script setup>
const { withApi } = useAppPath()
import { ref, onMounted, computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { Save, ArrowLeft } from 'lucide-vue-next'
import Swal from 'sweetalert2'

const route = useRoute()
const router = useRouter()
const isEdit = ref(false)
const submitting = ref(false)

const coaList = ref([])
const satuans = ref([])
const revenueCoaList = computed(() =>
    coaList.value.filter(coa => (coa.account_class || '').toUpperCase() === 'REVENUE')
)

const tabs = [
    { id: 'harga', label: 'Harga' },
    { id: 'akun', label: 'Akun (COA)' },
    { id: 'komisi', label: 'Komisi' },
    { id: 'other', label: 'Tampilan POS & Lain-lain' },
]
const activeTab = ref('harga')

const form = ref({
    id: null,
    kode: '',
    barcode: '',
    name: '',
    merk: '',
    jenis: 0,
    is_batch: 0,
    is_serial: 0,
    is_taxable: 0,
    berat: 0,
    stok_minimum: 0,
    lokasi_rak: '',
    category: 'Revenue',
    satuan: null,
    price: 0,
    price_sell: 0,
    diskon_beli: 0,
    diskon_jual: 0,
    revenue_account_id: null,
    persediaan_coa_id: null,
    hpp_coa_id: null,
    retur_penjualan_coa_id: null,
    diskon_jual_coa_id: null,
    retur_pembelian_coa_id: null,
    diskon_beli_coa_id: null,
    konsinyasi_coa_id: null,
    image_color: 'orange',
    is_active: 1,
    commission_coa_id: null,
    commission_type: 'percentage',
    commission_amount: 0,
    ticket_prefix: '',
    ticket_start_no: 1,
    ticket_last_no: null,
    units: [] // [{satuan_id, konversi, barcode}]
})

const getColorClass = (color) => {
    const map = {
        'orange': 'bg-orange-500',
        'emerald': 'bg-emerald-500',
        'blue': 'bg-blue-500',
        'red': 'bg-red-500',
        'purple': 'bg-purple-500',
        'yellow': 'bg-yellow-500',
        'slate' : 'bg-slate-500'
    }
    return map[color] || 'bg-slate-500'
}

const formatTicketNumber = (value, prefix = '') => {
    if (value === null || value === undefined || value === '') return '-'

    const numberValue = Number(value)
    if (!Number.isFinite(numberValue) || numberValue < 1) return '-'

    return `${String(prefix || '')}${String(numberValue).padStart(4, '0')}`
}

const formatTicketStartInput = (value) => {
    const numberValue = Number(value)
    if (!Number.isFinite(numberValue) || numberValue < 1) return '0001'
    return String(numberValue).padStart(4, '0')
}

const handleTicketStartInput = (event) => {
    const rawValue = String(event.target.value || '').replace(/\D/g, '').slice(0, 4)
    event.target.value = rawValue
    form.value.ticket_start_no = rawValue ? Number(rawValue) : null
}

// Determine API Base
const isLocal = typeof window !== 'undefined' && window.location.hostname === 'localhost'
const port = typeof window !== 'undefined' ? window.location.port : ''
const apiBase = (isLocal && port === '3000') ? 'http://localhost/Zynero_Vue/api-php' : withApi('')

const fetchData = async () => {
    try {
        // Fetch COA
        const coaRes = await fetch(`${apiBase}/category_product.php?action=coa`)
        if (coaRes.ok) coaList.value = await coaRes.json()

        // Fetch Satuan
        const satRes = await fetch(`${apiBase}/satuan.php`)
        if (satRes.ok) satuans.value = await satRes.json()
        if (!form.value.satuan && satuans.value.length > 0) {
            form.value.satuan = satuans.value[0].sid
        }

        // Load existing product if ID in query
        if (route.query.id) {
            isEdit.value = true
            const prodRes = await fetch(`${apiBase}/products.php?id=${route.query.id}`)
            if (prodRes.ok) {
                const product = await prodRes.json()
                if (product) {
                    form.value = {
                        ...product,
                        units: product.units || []
                    }
                    if (form.value.jenis === undefined || form.value.jenis === null) form.value.jenis = 0;
                    if (form.value.is_batch === undefined || form.value.is_batch === null) form.value.is_batch = 0;
                    if (form.value.is_serial === undefined || form.value.is_serial === null) form.value.is_serial = 0;
                    if (!form.value.price_sell) form.value.price_sell = 0;
                    if (!form.value.diskon_beli) form.value.diskon_beli = 0;
                    if (!form.value.diskon_jual) form.value.diskon_jual = 0;
                    if (!form.value.commission_type) form.value.commission_type = 'percentage';
                    if (!form.value.commission_amount) form.value.commission_amount = 0;
                    if (!form.value.ticket_prefix) form.value.ticket_prefix = '';
                    if (!form.value.ticket_start_no) form.value.ticket_start_no = 1;
                    if (!form.value.category) form.value.category = 'Revenue';
                    if (!form.value.satuan && satuans.value.length > 0) form.value.satuan = satuans.value[0].sid;
                }
            }
        }
    } catch (e) {
        console.error(e)
    }
}

const submitProduct = async () => {
    if (!form.value.name || !form.value.category || !form.value.satuan) {
        return Swal.fire('Perhatian', 'Nama, Satuan, dan Kategori Barang wajib diisi', 'warning');
    }
    if (Number(form.value.is_serial) === 1) {
        const startNo = Number(form.value.ticket_start_no || 0)
        if (!startNo || startNo < 1 || startNo > 9999) {
            return Swal.fire('Perhatian', 'Nomor awal ticket harus diisi antara 0001 sampai 9999', 'warning');
        }
    }

    submitting.value = true
    const action = isEdit.value ? 'update' : 'create'
    
    try {
        const res = await fetch(`${apiBase}/products.php?action=${action}`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify(form.value)
        })
        
        const data = await res.json()
        if (!res.ok) throw new Error(data.error || 'Operation failed')
        
        Swal.fire({
            icon: 'success',
            title: 'Berhasil',
            text: 'Data barang berhasil disimpan!',
            timer: 1500,
            showConfirmButton: false
        })
        
        // Go back to product list
        router.push('/master/products')
    } catch (e) {
        Swal.fire('Error', e.message, 'error')
    } finally {
        submitting.value = false
    }
}

onMounted(() => {
    fetchData()
})

</script>
