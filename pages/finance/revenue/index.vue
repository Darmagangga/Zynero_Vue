<template>
  <div class="max-w-[1600px] mx-auto space-y-6 animate-fade-in">
    
    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <div>
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white">Revenue List</h1>
        <p class="text-slate-500 text-sm mt-1">Manage and track all incoming revenue entries.</p>
      </div>
      <div class="flex items-center gap-3">
        <NuxtLink 
          to="/finance/revenue/create" 
          class="flex items-center gap-2 px-4 py-2 bg-green-600 text-white text-sm font-bold rounded-lg shadow-lg hover:bg-green-500 hover:scale-105 transition-all"
        >
          <Plus class="w-4 h-4" /> Add Revenue
        </NuxtLink>
      </div>
    </div>

    <!-- Filters & Search -->
    <div class="bg-white dark:bg-dark-800 rounded-xl border border-slate-200 dark:border-dark-700 p-4 shadow-sm flex flex-col md:flex-row gap-4 justify-between items-center">
      
      <!-- Search -->
      <div class="relative w-full md:w-72">
        <Search class="absolute left-3 top-2.5 w-4 h-4 text-slate-400" />
        <input 
          v-model="search" 
          type="text" 
          placeholder="Search number or description..." 
          class="w-full pl-10 pr-4 py-2 rounded-lg border border-slate-200 dark:border-dark-600 bg-slate-50 dark:bg-dark-900 focus:outline-none focus:ring-2 focus:ring-primary-500/20 focus:border-primary-500 transition-all text-sm"
        >
      </div>



      <!-- Date Filters -->
      <div class="flex flex-col sm:flex-row gap-2 w-full md:w-auto">
        <input v-model="startDate" type="date" class="px-4 py-2 text-xs rounded-lg border border-slate-200 dark:border-dark-600 bg-slate-50 dark:bg-dark-900 focus:outline-none focus:ring-2 focus:ring-primary-500/20 focus:border-primary-500 transition-all" title="Start Date">
        <input v-model="endDate" type="date" class="px-4 py-2 text-xs rounded-lg border border-slate-200 dark:border-dark-600 bg-slate-50 dark:bg-dark-900 focus:outline-none focus:ring-2 focus:ring-primary-500/20 focus:border-primary-500 transition-all" title="End Date">
      </div>

      <!-- Type Filter Removed for Revenue Only Screen -->
    </div>

    <!-- Data Table -->
    <div class="bg-white dark:bg-dark-800 rounded-xl border border-slate-200 dark:border-dark-700 shadow-sm overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
          <thead class="bg-slate-50 dark:bg-dark-900 text-slate-500 uppercase font-semibold text-xs border-b border-slate-200 dark:border-dark-700">
            <tr>
              <th class="px-6 py-4 w-32">Date</th>
              <th class="px-6 py-4 w-40">Number</th>

              <th class="px-6 py-4 w-24 text-center">Status</th>
              <th class="px-6 py-4 w-32 text-center">Type</th>
              <th class="px-6 py-4">Account / Description</th>
              <th class="px-6 py-4 text-right w-40">Amount</th>
              <th class="px-6 py-4 w-20"></th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100 dark:divide-dark-700">
            <template v-if="loading">
              <tr v-for="i in 5" :key="i">
                <td class="px-6 py-4"><div class="h-4 bg-slate-200 dark:bg-dark-700 rounded w-20 animate-pulse"></div></td>
                <td class="px-6 py-4"><div class="h-4 bg-slate-200 dark:bg-dark-700 rounded w-24 animate-pulse"></div></td>

                <td class="px-6 py-4"><div class="h-6 bg-slate-200 dark:bg-dark-700 rounded-full w-16 mx-auto animate-pulse"></div></td>
                <td class="px-6 py-4 space-y-2">
                  <div class="h-4 bg-slate-200 dark:bg-dark-700 rounded w-32 animate-pulse"></div>
                  <div class="h-3 bg-slate-200 dark:bg-dark-700 rounded w-48 animate-pulse"></div>
                </td>
                <td class="px-6 py-4"><div class="h-4 bg-slate-200 dark:bg-dark-700 rounded w-20 ml-auto animate-pulse"></div></td>
              </tr>
            </template>
            
            <template v-else-if="transactions.length > 0">
              <tr v-for="item in transactions" :key="item.cash_id" class="hover:bg-slate-50 dark:hover:bg-dark-750 transition-colors group">
                <!-- Date -->
                <td class="px-6 py-4 font-mono text-slate-600 dark:text-slate-400 whitespace-nowrap">
                  {{ formatDate(item.transaction_date) }}
                </td>
                
                <!-- Number -->
                <td class="px-6 py-4 font-medium text-slate-900 dark:text-white whitespace-nowrap">
                  {{ item.transaction_number }}
                </td>



                <!-- Status -->
                <td class="px-6 py-4 text-center whitespace-nowrap">
                  <span 
                    class="px-2.5 py-1 rounded-full text-xs font-bold capitalize border"
                    :class="item.status === 'posted' 
                      ? 'bg-green-50 text-green-700 border-green-200 dark:bg-green-900/20 dark:text-green-400 dark:border-green-800' 
                      : (item.status === 'pending' 
                        ? 'bg-blue-50 text-blue-700 border-blue-200 dark:bg-blue-900/20 dark:text-blue-400 dark:border-blue-800'
                        : 'bg-amber-50 text-amber-700 border-amber-200 dark:bg-amber-900/20 dark:text-amber-400 dark:border-amber-800')"
                  >
                    {{ item.status === 'pending' ? 'Need Approve' : (item.status || 'Draft') }}
                  </span>
                </td>

                <!-- Type Badge -->
                <td class="px-6 py-4 text-center whitespace-nowrap">
                  <span 
                    class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold border"
                    :class="item.is_pos 
                      ? 'bg-purple-50 text-purple-700 border-purple-200 shadow-sm dark:bg-purple-900/20 dark:text-purple-400 dark:border-purple-800'
                      : (item.transaction_type === 'in' 
                        ? 'bg-white text-green-700 border-green-200 shadow-sm dark:bg-green-900/20 dark:text-green-400 dark:border-green-800' 
                        : 'bg-white text-red-700 border-red-200 shadow-sm dark:bg-red-900/20 dark:text-red-400 dark:border-red-800')"
                  >
                    <ShoppingCart v-if="item.is_pos" class="w-3 h-3" />
                    <ArrowDownLeft v-else-if="item.transaction_type === 'in'" class="w-3 h-3" />
                    <ArrowUpRight v-else class="w-3 h-3" />
                    <span v-if="item.status === 'void'" class="ml-1 line-through opacity-70">
                      {{ item.is_pos ? 'POS' : (item.transaction_type === 'in' ? 'IN' : 'OUT') }}
                    </span>
                    <span v-else>
                      {{ item.is_pos ? 'POS' : (item.transaction_type === 'in' ? 'IN' : 'OUT') }}
                    </span>
                  </span>
                  <span v-if="item.status === 'void'" class="ml-2 inline-flex font-bold text-[10px] text-red-500 bg-red-50 px-1.5 rounded uppercase tracking-wider">VOID</span>
                </td>

                <!-- Account & Desc -->
                <td class="px-6 py-4">
                  <div class="font-semibold text-slate-800 dark:text-slate-200 mb-0.5">
                    {{ item.cash_account_name }}
                  </div>
                  <div class="text-xs text-slate-500 dark:text-slate-500 line-clamp-1">
                    {{ item.description || '-' }}
                  </div>
                  <div v-if="item.status === 'void' && item.void_reason" class="mt-1 text-xs text-red-600 dark:text-red-400">
                    Alasan void: {{ item.void_reason }}
                  </div>
                </td>

                <!-- Amount -->
                <td class="px-6 py-4 text-right font-mono font-bold" 
                   :class="[
                     item.status === 'void' ? 'text-slate-400 dark:text-slate-500 line-through' :
                     (item.transaction_type === 'in' ? 'text-green-600 dark:text-green-400' : 'text-slate-900 dark:text-white')
                   ]"
                >
                  {{ formatCurrency(item.total_amount) }}
                </td>

                <!-- Action -->
                <td class="px-6 py-4 text-right opacity-0 group-hover:opacity-100 transition-opacity" nowrap>
                  <!-- POS: read-only, show view link only -->
                  <template v-if="item.is_pos">
                    <button 
                      @click="viewPosJournal(item.transaction_number)"
                      class="inline-flex items-center gap-1 px-2 py-1 text-xs font-semibold text-purple-600 hover:text-purple-700 bg-purple-50 border border-purple-200 dark:bg-purple-900/20 dark:border-purple-800 rounded shadow-sm hover:shadow"
                    >
                      <ShoppingCart class="w-3 h-3" /> Lihat Jurnal
                    </button>
                    <button 
                      v-if="item.status !== 'void'"
                      @click="confirmVoidPos(item.pos_order_id)"
                      class="ml-2 inline-flex items-center gap-1 px-2 py-1 text-xs font-semibold text-red-500 hover:text-red-700 bg-white border border-red-200 dark:bg-dark-800 dark:border-red-800/30 rounded shadow-sm hover:bg-red-50 transition-colors"
                      title="Batalkan (Void) Transaksi POS Ini"
                    >
                      <XCircle class="w-3 h-3" /> Void
                    </button>
                  </template>
                  <!-- Regular cash transaction: editable -->
                  <template v-else>
                    <NuxtLink 
                      :to="`/finance/revenue/create?id=${item.cash_id}`"
                      class="inline-flex p-1.5 text-slate-400 hover:text-primary-600 bg-white dark:bg-dark-800 border border-slate-200 dark:border-dark-700 rounded shadow-sm hover:shadow"
                    >
                      <Edit3 class="w-4 h-4" />
                    </NuxtLink>
                    <button 
                      @click="confirmDelete(item.cash_id)"
                      class="ml-2 inline-flex p-1.5 text-slate-400 hover:text-red-500 bg-white dark:bg-dark-800 border border-slate-200 dark:border-dark-700 rounded shadow-sm hover:shadow"
                    >
                      <Trash2 class="w-4 h-4" />
                    </button>
                  </template>
                </td>
              </tr>
            </template>

            <tr v-else>
              <td colspan="5" class="px-6 py-12 text-center text-slate-500 dark:text-slate-400">
                <div class="flex flex-col items-center justify-center gap-2">
                  <FileX class="w-8 h-8 opacity-50" />
                  <p>No transactions found</p>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Datatable Pagination Footer -->
      <div v-if="totalItems > 0" class="bg-white dark:bg-dark-800 p-4 border-t border-slate-200 dark:border-dark-700 flex flex-col sm:flex-row items-center justify-between gap-4">
        
        <!-- Rows per page -->
        <div class="flex items-center gap-2 text-sm text-slate-500 dark:text-slate-400">
            <span>Show</span>
            <select v-model="limit" @change="page=1; fetchTransactions()" class="border border-slate-300 dark:border-dark-600 rounded px-2 py-1 bg-white dark:bg-dark-800 outline-none focus:ring-1 focus:ring-primary-500 transition-all">
                <option :value="5">5</option>
                <option :value="10">10</option>
                <option :value="20">20</option>
                <option :value="50">50</option>
                <option :value="100">100</option>
            </select>
            <span>entries</span>
            <span class="ml-2 hidden sm:inline">
                Showing {{ ((page - 1) * limit) + 1 }} to {{ Math.min(page * limit, totalItems) }} of {{ totalItems }} entries
            </span>
        </div>

        <!-- Pagination Buttons -->
        <div class="flex items-center gap-2">
            <button 
                @click="page > 1 && (page--, fetchTransactions())" 
                :disabled="page === 1"
                class="px-3 py-1 text-sm rounded border border-slate-300 dark:border-dark-600 hover:bg-slate-50 dark:hover:bg-dark-700 disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
            >
                Previous
            </button>
            
            <div class="flex gap-1 hidden sm:flex">
                <button 
                    v-for="p in totalPages" 
                    :key="p"
                    @click="page = p; fetchTransactions()"
                    class="px-3 py-1 text-sm rounded border transition-colors"
                    :class="page === p ? 'bg-primary-600 text-white border-primary-600' : 'border-slate-300 dark:border-dark-600 hover:bg-slate-50 dark:hover:bg-dark-700'"
                    v-show="p >= page - 2 && p <= page + 2"
                >
                    {{ p }}
                </button>
            </div>
            
            <!-- Simple count for mobile if hidden -->
            <span class="sm:hidden text-sm text-slate-500">Page {{ page }} of {{ totalPages }}</span>

            <button 
                @click="page < totalPages && (page++, fetchTransactions())" 
                :disabled="page >= totalPages"
                class="px-3 py-1 text-sm rounded border border-slate-300 dark:border-dark-600 hover:bg-slate-50 dark:hover:bg-dark-700 disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
            >
                Next
            </button>
        </div>
      </div>
    </div>

  </div>
</template>

<script setup>
const { withApi } = useAppPath()
import { ref, watch } from 'vue'
import { Plus, Search, ArrowDownLeft, ArrowUpRight, FileX, Edit3, Trash2, ShoppingCart, XCircle } from 'lucide-vue-next'
import { useDebounceFn } from '@vueuse/core'
import Swal from 'sweetalert2'

const transactions = ref([])
const loading = ref(true)
const search = ref('')
const filterType = ref('in')
const today = new Date().toLocaleDateString('sv-SE', { timeZone: 'Asia/Makassar' })
const startDate = ref(today)
const endDate = ref(today)
const page = ref(1)
const limit = ref(10)
const totalPages = ref(1)
const totalItems = ref(0)

const confirmDelete = async (id) => {
  const result = await Swal.fire({
    title: 'Delete / Void Transaction?',
    text: "You won't be able to revert this!",
    icon: 'warning',
    input: 'textarea',
    inputPlaceholder: 'Masukkan alasan void/delete...',
    showCancelButton: true,
    confirmButtonColor: '#d33',
    cancelButtonColor: '#3085d6',
    confirmButtonText: 'Yes, delete it!',
    preConfirm: (reason) => {
      if (!reason) {
        Swal.showValidationMessage('Alasan harus diisi')
      }
      return reason
    }
  })

  if (result.isConfirmed) {
    try {
      const isLocal = typeof window !== 'undefined' && window.location.hostname === 'localhost'
      const port = typeof window !== 'undefined' ? window.location.port : ''
      const apiBase = (isLocal && port === '3000') ? 'http://localhost/Zynero_Vue/api-php' : withApi('')

      Swal.fire({ title: 'Memproses...', allowOutsideClick: false, didOpen: () => Swal.showLoading() })

      await $fetch(`${apiBase}/finance_cash_transaction.php`, {
        method: 'DELETE',
        body: { cash_id: id, reason: result.value }
      })
      await Swal.fire('Deleted!', 'Transaction has been deleted/voided.', 'success')
      fetchTransactions() // Refresh list
    } catch (e) {
      Swal.fire('Error', e.message || 'Failed to delete', 'error')
    }
  }
}

const confirmVoidPos = async (posOrderId) => {
  const result = await Swal.fire({
    title: 'Batalkan / Void Transaksi?',
    text: "Status transaksi POS dan semua jurnal pendapatannya akan di-nol-kan (Void). Transaksi ini tidak dapat dipulihkan!",
    icon: 'warning',
    input: 'textarea',
    inputPlaceholder: 'Masukkan alasan void di sini...',
    showCancelButton: true,
    confirmButtonColor: '#ef4444',
    cancelButtonColor: '#64748b',
    confirmButtonText: 'Ya, Void (Batalkan)!',
    preConfirm: (reason) => {
      if (!reason) {
        Swal.showValidationMessage('Alasan harus diisi untuk melakukan void')
      }
      return reason
    }
  })

  if (result.isConfirmed) {
    try {
      const isLocal = typeof window !== 'undefined' && window.location.hostname === 'localhost'
      const port = typeof window !== 'undefined' ? window.location.port : ''
      const apiBase = (isLocal && port === '3000') ? 'http://localhost/Zynero_Vue/api-php' : withApi('')

      Swal.fire({ title: 'Memproses...', allowOutsideClick: false, didOpen: () => Swal.showLoading() })

      const res = await $fetch(`${apiBase}/pos.php?action=void`, {
        method: 'POST',
        body: { order_id: posOrderId, reason: result.value }
      })

      const parsed = typeof res === 'string' ? JSON.parse(res) : res
      if (parsed.error) throw new Error(parsed.error)

      await Swal.fire('Berhasil Void!', 'Transaksi POS berhasil dibatalkan dan jurnalnya telah disesuaikan.', 'success')
      fetchTransactions() // Refresh list
    } catch (e) {
      Swal.fire('Error', e.message || 'Gagal melakukan void', 'error')
    }
  }
}

const viewPosJournal = async (invoiceNo) => {
    try {
        const isLocal = typeof window !== 'undefined' && window.location.hostname === 'localhost'
        const port = typeof window !== 'undefined' ? window.location.port : ''
        const apiBase = (isLocal && port === '3000') ? 'http://localhost/Zynero_Vue/api-php' : withApi('')

        // Tampilkan loading pakai Swal
        Swal.fire({
            title: 'Memuat data...',
            allowOutsideClick: false,
            didOpen: () => { Swal.showLoading() }
        })

        const res = await $fetch(`${apiBase}/finance_journal_by_no.php`, {
            params: { no: invoiceNo }
        })

        const parsed = typeof res === 'string' ? JSON.parse(res) : res
        if (parsed.error) throw new Error(parsed.error)

        // Buat tabel HTML jurnal
        let linesHtml = parsed.lines.map(l => `
            <tr>
                <td style="text-align:left; font-size:13px; border-bottom:1px solid #e2e8f0; padding:6px;">
                    <b>${l.coa_code}</b> - ${l.coa_name}
                </td>
                <td style="text-align:right; font-size:13px; border-bottom:1px solid #e2e8f0; padding:6px; color:#2563eb;">
                    ${Number(l.debit) ? new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(l.debit) : '-'}
                </td>
                <td style="text-align:right; font-size:13px; border-bottom:1px solid #e2e8f0; padding:6px; color:#16a34a;">
                    ${Number(l.credit) ? new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(l.credit) : '-'}
                </td>
            </tr>
        `).join('')

        const html = `
            <div style="font-family:sans-serif; text-align:left;">
                <div style="margin-bottom:15px; background:#f8fafc; border:1px solid #e2e8f0; padding:12px; border-radius:8px;">
                    <div style="display:flex; justify-content:space-between; margin-bottom:8px;">
                        <div>
                            <div style="font-size:11px; color:#64748b; text-transform:uppercase; font-weight:bold;">No. Transaksi (POS)</div>
                            <div style="font-size:14px; font-weight:900; color:#0f172a;">${parsed.journal_number}</div>
                        </div>
                        <div style="text-align:right;">
                            <div style="font-size:11px; color:#64748b; text-transform:uppercase; font-weight:bold;">Tanggal</div>
                            <div style="font-size:14px; font-weight:900; color:#0f172a;">${parsed.journal_date}</div>
                        </div>
                    </div>
                    <div>
                        <div style="font-size:11px; color:#64748b; text-transform:uppercase; font-weight:bold;">Keterangan</div>
                        <div style="font-size:13px; color:#334155;">${parsed.description || '-'}</div>
                    </div>
                </div>
                
                <div style="border:1px solid #e2e8f0; border-radius:8px; overflow:hidden;">
                    <table style="width:100%; border-collapse:collapse;">
                        <thead style="background:#f1f5f9; border-bottom:2px solid #e2e8f0;">
                            <tr>
                                <th style="text-align:left; padding:8px 10px; font-size:12px; color:#475569; font-weight:bold;">Details Akun</th>
                                <th style="text-align:right; padding:8px 10px; font-size:12px; color:#475569; font-weight:bold; width:110px;">Debit</th>
                                <th style="text-align:right; padding:8px 10px; font-size:12px; color:#475569; font-weight:bold; width:110px;">Kredit</th>
                            </tr>
                        </thead>
                        <tbody>
                            ${linesHtml}
                        </tbody>
                        <tfoot style="background:#f8fafc; border-top:2px solid #e2e8f0; font-weight:bold;">
                            <tr>
                                <td style="text-align:right; padding:10px; font-size:13px; color:#0f172a;">Total:</td>
                                <td style="text-align:right; padding:10px; font-size:13px; color:#2563eb;">
                                    ${new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(parsed.total_debit)}
                                </td>
                                <td style="text-align:right; padding:10px; font-size:13px; color:#16a34a;">
                                    ${new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(parsed.total_credit)}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
        `

        Swal.fire({
            title: 'Detail Jurnal Transaksi',
            html: html,
            width: 700,
            showCloseButton: true,
            confirmButtonText: 'Tutup',
            confirmButtonColor: '#3b82f6',
            customClass: {
                title: 'text-xl font-bold bg-slate-50',
                popup: 'rounded-xl shadow-xl'
            }
        })

    } catch(e) {
        console.error(e)
        Swal.fire('Gagal', e.message || 'Jurnal POS tidak ditemukan', 'error')
    }
}

const formatCurrency = (val) => new Intl.NumberFormat('id-ID').format(val)
const formatDate = (date) => new Date(date).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' })

const { branchId, initBranch, setBranch } = useCurrentBranch()

const filterBranch = computed({
  get: () => branchId.value,
  set: (val) => setBranch(val)
})

const fetchTransactions = async () => {
  loading.value = true
  try {
    const params = {
      page: page.value,
      limit: limit.value,
      search: search.value,
      type: filterType.value,
      startDate: startDate.value,
      endDate: endDate.value,
      branch_id: branchId.value
    }
    
    // Manual query string construction to ensure undefined params are skipped
    // Usually $fetch handles this well with 'query' option
    const isLocal = typeof window !== 'undefined' && window.location.hostname === 'localhost'
    const port = typeof window !== 'undefined' ? window.location.port : ''
    const apiBase = (isLocal && port === '3000') ? 'http://localhost/Zynero_Vue/api-php' : withApi('')

    const res = await $fetch(`${apiBase}/finance_cash_transaction.php`, { query: params })
    
    const parsedData = typeof res === 'string' ? JSON.parse(res) : res
    
    transactions.value = parsedData.data || []
    totalPages.value = parsedData.totalPages || 1
    totalItems.value = parsedData.total || 0
  } catch (e) {
    console.error('Cash Transaction GET Error:', e, e.data)
  } finally {
    loading.value = false
  }
}

// Watchers
watch([page, filterType, startDate, endDate, branchId], () => { page.value = 1; fetchTransactions() })

onMounted(() => {
    initBranch()
    fetchTransactions()
})

const debouncedSearch = useDebounceFn(() => {
  page.value = 1
  fetchTransactions()
}, 500)

watch(search, debouncedSearch)
</script>
