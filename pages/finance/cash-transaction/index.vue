<template>
  <div class="max-w-[1600px] mx-auto space-y-6 animate-fade-in">
    
    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <div>
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white">Cash Transactions</h1>
        <p class="text-slate-500 text-sm mt-1">Manage all cash in and cash out records.</p>
      </div>
      <div class="flex items-center gap-3">
        <NuxtLink 
          to="/finance/cash-transaction/create" 
          class="flex items-center gap-2 px-4 py-2 bg-primary-600 text-white text-sm font-bold rounded-lg shadow-lg hover:bg-primary-500 hover:scale-105 transition-all"
        >
          <Plus class="w-4 h-4" /> New Transaction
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

      <!-- Type Filter -->
      <div class="flex bg-slate-100 dark:bg-dark-900 p-1 rounded-lg">
        <button 
          v-for="t in ['all', 'in', 'out']" 
          :key="t"
          @click="filterType = t"
          class="px-4 py-1.5 text-xs font-bold rounded-md transition-all capitalize"
          :class="filterType === t ? 'bg-white dark:bg-dark-700 shadow-sm text-slate-900 dark:text-white' : 'text-slate-500 hover:text-slate-700'"
        >
          {{ t === 'all' ? 'All' : (t === 'in' ? 'Cash In' : 'Cash Out') }}
        </button>
      </div>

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
                    :class="item.transaction_type === 'in' 
                      ? 'bg-white text-green-700 border-green-200 shadow-sm dark:bg-green-900/20 dark:text-green-400 dark:border-green-800' 
                      : 'bg-white text-red-700 border-red-200 shadow-sm dark:bg-red-900/20 dark:text-red-400 dark:border-red-800'"
                  >
                    <ArrowDownLeft v-if="item.transaction_type === 'in'" class="w-3 h-3" />
                    <ArrowUpRight v-else class="w-3 h-3" />
                    {{ item.transaction_type === 'in' ? 'IN' : 'OUT' }}
                  </span>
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
                   :class="item.transaction_type === 'in' ? 'text-green-600 dark:text-green-400' : 'text-slate-900 dark:text-white'"
                >
                  {{ formatCurrency(item.total_amount) }}
                </td>

                <!-- Action -->
                <td class="px-6 py-4 text-right opacity-0 group-hover:opacity-100 transition-opacity" nowrap>
                  <NuxtLink 
                    :to="`/finance/cash-transaction/create?id=${item.cash_id}`"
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

      <!-- Pagination -->
      <div class="px-6 py-4 border-t border-slate-100 dark:border-dark-700 flex items-center justify-between" v-if="totalPages > 1">
        <button 
          @click="page--" 
          :disabled="page <= 1"
          class="px-3 py-1.5 text-xs font-medium border border-slate-200 dark:border-dark-700 rounded-lg hover:bg-slate-50 dark:hover:bg-dark-700 disabled:opacity-50 transition-colors"
        >
          Previous
        </button>
        <span class="text-xs text-slate-500">Page {{ page }} of {{ totalPages }}</span>
        <button 
          @click="page++" 
          :disabled="page >= totalPages"
          class="px-3 py-1.5 text-xs font-medium border border-slate-200 dark:border-dark-700 rounded-lg hover:bg-slate-50 dark:hover:bg-dark-700 disabled:opacity-50 transition-colors"
        >
          Next
        </button>
      </div>
    </div>

  </div>
</template>

<script setup>
const { withApi } = useAppPath()
import { ref, watch } from 'vue'
import { Plus, Search, ArrowDownLeft, ArrowUpRight, FileX, Edit3, Trash2 } from 'lucide-vue-next'
import { useDebounceFn } from '@vueuse/core'
import Swal from 'sweetalert2'

const transactions = ref([])
const loading = ref(true)
const search = ref('')
const filterType = ref('all')
const today = new Date().toLocaleDateString('sv-SE', { timeZone: 'Asia/Makassar' })
const startDate = ref(today)
const endDate = ref(today)
const page = ref(1)
const totalPages = ref(1)

const confirmDelete = async (id) => {
  const result = await Swal.fire({
    title: 'Delete Transaction?',
    text: "You won't be able to revert this!",
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#d33',
    cancelButtonColor: '#3085d6',
    confirmButtonText: 'Yes, delete it!'
  })

  if (result.isConfirmed) {
    try {
      const isLocal = typeof window !== 'undefined' && window.location.hostname === 'localhost'
      const port = typeof window !== 'undefined' ? window.location.port : ''
      const apiBase = (isLocal && port === '3000') ? 'http://localhost/Zynero_Vue/api-php' : withApi('')

      await $fetch(`${apiBase}/finance_cash_transaction.php`, {
        method: 'DELETE',
        body: { cash_id: id }
      })
      await Swal.fire('Deleted!', 'Transaction has been deleted.', 'success')
      fetchTransactions() // Refresh list
    } catch (e) {
      Swal.fire('Error', e.message || 'Failed to delete', 'error')
    }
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
      limit: 10,
      search: search.value,
      filterType: filterType.value === 'all' ? undefined : filterType.value,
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
    
    transactions.value = res.data || []
    totalPages.value = res.totalPages || 1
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
