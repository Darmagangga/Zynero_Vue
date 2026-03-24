<template>
  <div class="max-w-[1600px] mx-auto space-y-6 animate-fade-in">
    
    <div class="flex items-center justify-between">
      <div>
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white">General Ledger (Buku Besar)</h1>
        <p class="text-slate-500 text-sm mt-1">View account movements and balances.</p>
      </div>
    </div>

    <!-- Filters -->
    <div class="bg-white dark:bg-dark-800 rounded-xl border border-slate-200 dark:border-dark-700 p-6 shadow-sm">
      <div class="grid grid-cols-1 md:grid-cols-4 gap-6 items-end">
        
        <!-- Account Selection -->
        <div class="md:col-span-2 space-y-2">
          <label class="block text-sm font-semibold text-slate-700 dark:text-slate-200">Account (COA)</label>
          <Multiselect
            v-model="filters.coa_id"
            :options="coaOptions"
            :searchable="true"
            placeholder="Select Account"
            class="multiselect-custom"
          />
        </div>

        <!-- Date Range -->
        <div class="space-y-2">
          <label class="block text-sm font-semibold text-slate-700 dark:text-slate-200">Start Date</label>
          <input 
            v-model="filters.start_date" 
            type="date" 
            class="w-full px-4 py-2.5 rounded-lg border border-slate-300 dark:border-dark-600 bg-white dark:bg-dark-900 focus:ring-2 focus:ring-primary-500/20 focus:border-primary-500 outline-none transition-all"
          >
        </div>
        <div class="space-y-2">
          <label class="block text-sm font-semibold text-slate-700 dark:text-slate-200">End Date</label>
          <input 
            v-model="filters.end_date" 
            type="date" 
            class="w-full px-4 py-2.5 rounded-lg border border-slate-300 dark:border-dark-600 bg-white dark:bg-dark-900 focus:ring-2 focus:ring-primary-500/20 focus:border-primary-500 outline-none transition-all"
          >
        </div>
      </div>
      
      <div class="mt-6 flex justify-end">
        <button 
          @click="fetchLedger" 
          :disabled="!filters.coa_id || loading"
          class="px-6 py-2.5 bg-primary-600 text-white font-bold rounded-lg shadow-lg hover:bg-primary-500 disabled:opacity-50 transition-all flex items-center gap-2"
        >
          <Search class="w-4 h-4" /> View Transactions
        </button>
      </div>
    </div>

    <!-- Ledger View -->
    <div v-if="account" class="bg-white dark:bg-dark-800 rounded-xl border border-slate-200 dark:border-dark-700 shadow-sm overflow-hidden animate-fade-in-up">
      
      <!-- Account Header -->
      <div class="bg-slate-50 dark:bg-dark-900 p-6 border-b border-slate-200 dark:border-dark-700 flex flex-col md:flex-row justify-between md:items-center gap-4">
        <div>
          <h2 class="text-xl font-bold text-slate-900 dark:text-white">{{ account.coa_code }} - {{ account.coa_name }}</h2>
          <p class="text-sm text-slate-500">Period: {{ formatDate(filters.start_date) }} to {{ formatDate(filters.end_date) }}</p>
        </div>
        <div class="text-right">
          <p class="text-sm font-medium text-slate-500 uppercase">Opening Balance</p>
          <p class="text-2xl font-mono font-bold" :class="getBalanceClass(openingBalance)">
            {{ formatCurrency(openingBalance) }}
          </p>
        </div>
      </div>

      <!-- Transactions Table -->
      <div class="overflow-x-auto">
        <table class="w-full text-sm text-left">
          <thead class="bg-slate-50 dark:bg-dark-900 text-slate-500 uppercase font-semibold text-xs border-b border-slate-200 dark:border-dark-700">
            <tr>
              <th class="px-6 py-4 w-32">Date</th>
              <th class="px-6 py-4 w-32">Ref No</th>
              <th class="px-6 py-4">Description</th>
              <th class="px-6 py-4 text-right w-32">Debit</th>
              <th class="px-6 py-4 text-right w-32">Credit</th>
              <th class="px-6 py-4 text-right w-40 bg-slate-50/50 dark:bg-dark-800/50">Balance</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100 dark:divide-dark-700">
            
            <!-- Opening Balance Row -->
            <tr class="bg-slate-50/50 dark:bg-dark-900/30 font-medium text-slate-500 italic">
              <td class="px-6 py-3">{{ formatDate(filters.start_date) }}</td>
              <td colspan="4" class="px-6 py-3">Opening Balance</td>
              <td class="px-6 py-3 text-right font-mono">{{ formatCurrency(openingBalance) }}</td>
            </tr>

            <template v-if="transactions.length > 0">
              <tr 
                v-for="trx in computedTransactions" 
                :key="trx.line_id" 
                class="hover:bg-slate-50 dark:hover:bg-dark-750 transition-colors"
              >
                <td class="px-6 py-3 text-slate-600 dark:text-slate-400 font-mono text-xs">
                  {{ formatDate(trx.journal_date) }}
                </td>
                <td class="px-6 py-3 text-primary-600 hover:underline cursor-pointer font-medium text-xs">
                  <NuxtLink :to="`/finance/journal/create?id=${trx.journal_id}`">{{ trx.journal_number }}</NuxtLink>
                </td>
                <td class="px-6 py-3 text-slate-800 dark:text-slate-200">
                  <div class="font-medium">{{ trx.line_desc || trx.header_desc }}</div>
                  <div class="text-xs text-slate-400" v-if="trx.line_desc && trx.line_desc !== trx.header_desc">{{ trx.header_desc }}</div>
                </td>
                <td class="px-6 py-3 text-right font-mono text-slate-900 dark:text-white">
                  {{ trx.debit ? formatCurrency(trx.debit) : '-' }}
                </td>
                <td class="px-6 py-3 text-right font-mono text-slate-900 dark:text-white">
                  {{ trx.credit ? formatCurrency(trx.credit) : '-' }}
                </td>
                <td class="px-6 py-3 text-right font-mono font-bold bg-slate-50/30 dark:bg-dark-800/30" :class="getBalanceClass(trx.running_balance)">
                  {{ formatCurrency(trx.running_balance) }}
                </td>
              </tr>
            </template>
            <tr v-else>
              <td colspan="6" class="px-6 py-12 text-center text-slate-500">No transactions in this period.</td>
            </tr>

            <!-- Closing Row -->
            <tr class="bg-slate-100 dark:bg-dark-900 font-bold border-t-2 border-slate-200 dark:border-dark-600">
              <td colspan="3" class="px-6 py-4 text-right text-slate-700 dark:text-slate-300">TOTAL / ENDING BALANCE</td>
              <td class="px-6 py-4 text-right font-mono text-slate-900 dark:text-white">{{ formatCurrency(totalDebit) }}</td>
              <td class="px-6 py-4 text-right font-mono text-slate-900 dark:text-white">{{ formatCurrency(totalCredit) }}</td>
              <td class="px-6 py-4 text-right font-mono text-xl" :class="getBalanceClass(endingBalance)">
                {{ formatCurrency(endingBalance) }}
              </td>
            </tr>

          </tbody>
        </table>
      </div>
    </div>
    
    <!-- Empty State -->
    <div v-else-if="!loading" class="text-center py-20 text-slate-400">
      <p>Select an account and date range to view ledger.</p>
    </div>

  </div>
</template>

<script setup>
const { withApi } = useAppPath()
import { ref, reactive, computed, onMounted } from 'vue'
import { Search } from 'lucide-vue-next'
import Multiselect from '@vueform/multiselect'
import '@vueform/multiselect/themes/default.css'

const todayVal = new Date().toLocaleString('en-US', { timeZone: 'Asia/Makassar' })
const witaDate = new Date(todayVal)
const startMonth = new Date(witaDate.getFullYear(), witaDate.getMonth(), 1)

const filters = reactive({
  coa_id: null,
  start_date: startMonth.toLocaleDateString('sv-SE'),
  end_date: witaDate.toLocaleDateString('sv-SE')
})

const loading = ref(false)
const coaAccounts = ref([])
const account = ref(null)
const transactions = ref([])
const openingBalance = ref(0) // Default 0

// Helpers
const formatCurrency = (val) => new Intl.NumberFormat('id-ID').format(val)
const formatDate = (date) => new Date(date).toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' })
const getBalanceClass = (val) => val < 0 ? 'text-red-500' : 'text-slate-900 dark:text-white'

// Fetch COA for Dropdown
const fetchCoa = async () => {
  try {
    const isLocal = typeof window !== 'undefined' && window.location.hostname === 'localhost'
    const port = typeof window !== 'undefined' ? window.location.port : ''
    const apiBase = (isLocal && port === '3000') ? 'http://localhost/Zynero_Vue/api-php' : withApi('')

    const res = await $fetch(`${apiBase}/finance_coa.php?limit=1000`)
    coaAccounts.value = res.data
  } catch (e) {
    console.error(e)
  }
}

const coaOptions = computed(() => {
  if (!coaAccounts.value) return []
  return coaAccounts.value
    .filter(acc => acc.is_postable == 1) // Only postable accounts for ledger
    .map(acc => ({ value: acc.coa_id, label: `${acc.coa_code} - ${acc.coa_name}` }))
})

// Fetch Ledger Data
const fetchLedger = async () => {
  if (!filters.coa_id) return
  loading.value = true
  account.value = null // Reset view
  
  try {
    const isLocal = typeof window !== 'undefined' && window.location.hostname === 'localhost'
    const port = typeof window !== 'undefined' ? window.location.port : ''
    const apiBase = (isLocal && port === '3000') ? 'http://localhost/Zynero_Vue/api-php' : withApi('')

    const res = await $fetch(`${apiBase}/finance_ledger.php`, { query: filters })
    account.value = res.account
    openingBalance.value = Number(res.opening_balance) || 0
    transactions.value = res.transactions
  } catch (e) {
    console.error(e)
  } finally {
    loading.value = false
  }
}

// Compute Running Balance
const computedTransactions = computed(() => {
  let balance = openingBalance.value
  return transactions.value.map(trx => {
    // Current Logic: Balance = Prev + Debit - Credit
    // This is a simplified view assuming Asset/Expense nature.
    // For Liability/Equity, technically it should be Credit - Debit.
    // But consistent (Debit - Credit) is standard for raw ledger views, where negative means credit balance.
    const debit = Number(trx.debit) || 0
    const credit = Number(trx.credit) || 0
    balance = balance + debit - credit
    
    return {
      ...trx,
      debit,
      credit,
      running_balance: balance
    }
  })
})

const endingBalance = computed(() => {
  if (computedTransactions.value.length > 0) {
    return computedTransactions.value[computedTransactions.value.length - 1].running_balance
  }
  return openingBalance.value
})

const totalDebit = computed(() => transactions.value.reduce((sum, t) => sum + (Number(t.debit) || 0), 0))
const totalCredit = computed(() => transactions.value.reduce((sum, t) => sum + (Number(t.credit) || 0), 0))

onMounted(() => {
  fetchCoa()
})
</script>

<style>
/* Multiselect Theme Logic (Reused) */
.multiselect-custom {
  --ms-bg: #ffffff;
  --ms-border-color: #e2e8f0;
  --ms-radius: 0.5rem;
  --ms-py: 0.5rem;
  min-height: 42px;
}
html.dark .multiselect-custom {
  --ms-bg: #0f172a;
  --ms-border-color: #334155;
  --ms-text-color: #f1f5f9;
  background-color: #0f172a !important;
  border-color: #334155 !important;
  color: #f1f5f9 !important;
}
html.dark .multiselect-dropdown {
  background-color: #0f172a !important;
  border-color: #334155 !important;
}
html.dark .multiselect-option { color: #f1f5f9 !important; }
html.dark .multiselect-option.is-pointed { background-color: #1e293b !important; }
html.dark .multiselect-single-label { color: #f1f5f9 !important; }
</style>
