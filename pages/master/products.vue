<template>
  <div class="space-y-6 animate-fade-in">
    <!-- Header -->
    <div class="flex items-center justify-between">
      <div>
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white">Product Master</h1>
        <p class="text-slate-500 text-sm mt-1">Manage items for Point of Sales and link them to Revenue Accounts.</p>
      </div>
      <NuxtLink 
        to="/master/product-form" 
        class="bg-primary-600 hover:bg-primary-500 text-white px-4 py-2 rounded-lg font-bold flex items-center gap-2 shadow-lg shadow-primary-500/30 transition-all"
      >
        <Plus class="w-5 h-5" /> Add Product
      </NuxtLink>
    </div>

    <!-- Table -->
    <div class="bg-white dark:bg-dark-800 rounded-xl shadow-sm border border-slate-200 dark:border-dark-700 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 dark:bg-dark-900 border-b border-slate-200 dark:border-dark-700 text-xs uppercase text-slate-500 font-semibold">
                        <th class="px-6 py-4">Product Name</th>
                        <th class="px-6 py-4">Category</th>
                        <th class="px-6 py-4">Harga Product</th>
                        <th class="px-6 py-4">Revenue Account (COA)</th>
                        <th class="px-6 py-4 text-center">Status</th>
                        <th class="px-6 py-4 text-center">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-dark-700">
                    <tr v-if="loading" v-for="i in 3" :key="i" class="animate-pulse">
                        <td class="px-6 py-4"><div class="h-4 bg-slate-200 dark:bg-dark-700 rounded w-32"></div></td>
                        <td class="px-6 py-4"><div class="h-4 bg-slate-200 dark:bg-dark-700 rounded w-20"></div></td>
                        <td class="px-6 py-4"><div class="h-4 bg-slate-200 dark:bg-dark-700 rounded w-16"></div></td>
                        <td class="px-6 py-4"><div class="h-4 bg-slate-200 dark:bg-dark-700 rounded w-24"></div></td>
                        <td class="px-6 py-4"></td>
                        <td class="px-6 py-4"></td>
                    </tr>
                    <tr v-else v-for="product in products" :key="product.id" class="hover:bg-slate-50 dark:hover:bg-dark-700/50 transition-colors">
                        <td class="px-6 py-4 font-medium text-slate-900 dark:text-white flex items-center gap-3">
                            <div class="w-8 h-8 rounded-full flex items-center justify-center text-white text-xs font-bold" :class="getColorClass(product.image_color)">
                                {{ product.name.charAt(0) }}
                            </div>
                            {{ product.name }}
                        </td>
                        <td class="px-6 py-4 text-slate-600 dark:text-slate-400">
                            <span class="bg-slate-100 dark:bg-dark-700 px-2 py-1 rounded text-xs font-semibold">{{ product.category }}</span>
                        </td>
                        <td class="px-6 py-4 text-slate-900 dark:text-white font-mono">{{ formatCurrency(product.price) }}</td>
                        <td class="px-6 py-4 text-sm">
                            <div v-if="product.revenue_account_name" class="flex items-center gap-2 text-primary-600 dark:text-primary-400">
                                <span class="font-mono text-xs bg-primary-50 dark:bg-dark-700 px-1.5 rounded">{{ product.revenue_account_code }}</span>
                                {{ product.revenue_account_name }}
                            </div>
                            <span v-else class="text-slate-400 italic text-xs">Unmapped</span>
                        </td>
                        <td class="px-6 py-4 text-center">
                            <span v-if="product.is_active == 1" class="text-emerald-500 bg-emerald-50 dark:bg-emerald-900/20 px-2 py-1 rounded-full text-xs font-bold">Active</span>
                            <span v-else class="text-slate-500 bg-slate-100 px-2 py-1 rounded-full text-xs font-bold">Inactive</span>
                        </td>
                        <td class="px-6 py-4 text-center">
                            <div class="flex items-center justify-center gap-2">
                                <NuxtLink :to="`/master/product-form?id=${product.id}`" class="p-2 text-blue-500 hover:bg-blue-50 dark:hover:bg-blue-900/20 rounded-lg flex items-center transition-colors" title="Edit">
                                    <Edit2 class="w-4 h-4" />
                                </NuxtLink>
                                <button
                                    v-if="Number(product.is_serial) === 1"
                                    @click="resetTicketCounter(product)"
                                    class="p-2 text-amber-500 hover:bg-amber-50 dark:hover:bg-amber-900/20 rounded-lg transition-colors"
                                    title="Reset Ticket Start Number"
                                >
                                    <RotateCcw class="w-4 h-4" />
                                </button>
                                <button @click="deleteProduct(product.id)" class="p-2 text-red-500 hover:bg-red-50 dark:hover:bg-red-900/20 rounded-lg transition-colors" title="Delete">
                                    <Trash2 class="w-4 h-4" />
                                </button>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
            
            <div v-if="!loading && products.length === 0" class="p-10 text-center text-slate-500">
                No products found. Start by adding one!
            </div>
        </div>
    </div>


  </div>
</template>

<script setup>
const { withApi } = useAppPath()
import { ref, onMounted } from 'vue'
import { Plus, Edit2, Trash2, RotateCcw } from 'lucide-vue-next'
import Swal from 'sweetalert2'

const products = ref([])
const loading = ref(false)

// Determine API Base
const isLocal = typeof window !== 'undefined' && window.location.hostname === 'localhost'
const port = typeof window !== 'undefined' ? window.location.port : ''
const apiBase = (isLocal && port === '3000') ? 'http://localhost/Zynero_Vue/api-php' : withApi('')

const fetchData = async () => {
    loading.value = true
    try {
        const prodRes = await fetch(`${apiBase}/products.php`)
        if (prodRes.ok) products.value = await prodRes.json()
    } catch (e) {
        console.error(e)
    } finally {
        loading.value = false
    }
}

const deleteProduct = (id) => {
    Swal.fire({
        title: 'Delete Product?',
        text: "This action cannot be undone!",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        confirmButtonText: 'Yes, delete it!'
    }).then(async (result) => {
        if (result.isConfirmed) {
            try {
                const res = await fetch(`${apiBase}/products.php?id=${id}`, { method: 'DELETE' })
                if (res.ok) {
                   Swal.fire('Deleted!', 'Product has been deleted.', 'success')
                   fetchData()
                } else {
                   const data = await res.json()
                   throw new Error(data.error)
                }
            } catch (e) {
                Swal.fire('Error', e.message, 'error')
            }
        }
    })
}

const resetTicketCounter = async (product) => {
    const prefix = String(product.ticket_prefix || '')
    const currentStartNo = Number(product.ticket_start_no) || 1
    const previewSerial = `${prefix}${String(currentStartNo).padStart(4, '0')}`
    const formattedStartNo = String(currentStartNo).padStart(4, '0')

    const { value: startNo } = await Swal.fire({
        title: 'Reset Nomor Awal Ticket',
        html: `
            <div class="text-left text-sm text-slate-500">
                <p class="mb-3">${product.name}</p>
                <p class="mb-2 text-xs">Prefix: <b>${prefix || '(tanpa prefix)'}</b></p>
                <p class="mb-2 text-xs">Format serial: <b>${previewSerial}</b></p>
                <input id="ticket-start-no" type="text" inputmode="numeric" maxlength="4" class="swal2-input" value="${formattedStartNo}" placeholder="Nomor awal (contoh: 0001)" oninput="this.value = this.value.replace(/\\D/g, '').slice(0, 4)">
                <p class="mt-2 text-[11px] text-slate-400">Gunakan angka 1 sampai 9999. Sistem akan menampilkan format 4 digit, misalnya 0001.</p>
            </div>
        `,
        showCancelButton: true,
        confirmButtonText: 'Simpan',
        cancelButtonText: 'Batal',
        focusConfirm: false,
        preConfirm: () => {
            const startInput = document.getElementById('ticket-start-no')
            const rawValue = String(startInput?.value || '').replace(/\D/g, '')
            const startValue = Number(rawValue || 0)

            if (!rawValue) {
                Swal.showValidationMessage('Nomor awal wajib diisi')
                return false
            }
            if (!/^\d{1,4}$/.test(rawValue)) {
                Swal.showValidationMessage('Nomor awal hanya boleh angka maksimal 4 digit')
                return false
            }
            if (!startValue || startValue < 1) {
                Swal.showValidationMessage('Nomor awal harus lebih dari 0')
                return false
            }
            if (startValue > 9999) {
                Swal.showValidationMessage('Nomor awal maksimal 9999 agar format tetap 4 digit')
                return false
            }
            return startValue
        }
    })

    if (!startNo) return

    try {
        const res = await fetch(`${apiBase}/products.php?action=reset_ticket_counter`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                id: product.id,
                ticket_start_no: startNo
            })
        })

        const data = await res.json()
        if (!res.ok || data.error) throw new Error(data.error || 'Gagal reset nomor ticket')

        const batchInfo = data.ticket_reset_batch ? ` Batch reset: ${data.ticket_reset_batch}.` : ''
        await Swal.fire('Berhasil', `Nomor ticket ${product.name} direset mulai ${startNo}.${batchInfo}`, 'success')
        fetchData()
    } catch (e) {
        Swal.fire('Error', e.message || 'Gagal reset nomor ticket', 'error')
    }
}

const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val)

const getColorClass = (color) => {
    const map = {
        orange: 'bg-orange-500',
        emerald: 'bg-emerald-500',
        yellow: 'bg-yellow-500',
        purple: 'bg-purple-500',
        red: 'bg-red-500',
        blue: 'bg-blue-500'
    }
    return map[color] || 'bg-slate-500'
}

onMounted(() => {
    fetchData()
})
</script>
