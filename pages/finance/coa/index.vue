<template>
  <div>
    <!-- Header -->
    <div class="flex items-center justify-between mb-8">
      <div>
        <h1 class="text-3xl font-bold text-slate-900 dark:text-white mb-2">Chart of Accounts</h1>
        <p class="text-slate-500">Master data for financial accounts.</p>
      </div>
      <NuxtLink to="/finance/coa/create" class="flex items-center gap-2 px-5 py-2.5 bg-primary-600 text-white font-medium rounded-xl shadow-lg shadow-primary-500/30 hover:bg-primary-500 transition-all hover:scale-105 active:scale-95">
        <Plus class="w-5 h-5" />
        Create Account
      </NuxtLink>
    </div>

    <!-- Table Card -->
    <div class="bg-white dark:bg-dark-800 rounded-2xl border border-slate-200 dark:border-dark-700 shadow-sm overflow-hidden">
      
      <!-- Filter/Search Bar -->
      <div class="p-4 border-b border-slate-100 dark:border-dark-700 flex gap-4">
        <div class="relative flex-1">
          <Search class="absolute left-3 top-2.5 w-5 h-5 text-slate-400" />
          <input v-model="search" type="text" placeholder="Search account..." class="w-full pl-10 pr-4 py-2 rounded-lg border border-slate-200 dark:border-dark-600 bg-slate-50 dark:bg-dark-900 focus:outline-none focus:ring-2 focus:ring-primary-500/20">
        </div>
        <div class="relative min-w-[220px]">
          <Filter class="absolute left-3 top-2.5 w-4 h-4 text-slate-400" />
          <select v-model="selectedClass" class="w-full appearance-none pl-10 pr-4 py-2 rounded-lg border border-slate-200 dark:border-dark-600 bg-slate-50 dark:bg-dark-900 focus:outline-none focus:ring-2 focus:ring-primary-500/20 text-slate-700 dark:text-slate-200">
            <option value="">All Classes</option>
            <option v-for="accountClass in accountClasses" :key="accountClass" :value="accountClass">{{ accountClass }}</option>
          </select>
        </div>
      </div>

      <!-- Loading State Removed -->
      <!-- <div v-if="pending && (!accounts?.data || accounts.data.length === 0)" class="p-12 text-center text-slate-500">
        <div class="w-8 h-8 border-4 border-primary-500 border-t-transparent rounded-full animate-spin mx-auto mb-4"></div>
        Loading accounts...
      </div> -->

      <!-- Error State -->
      <div v-if="error" class="p-8 text-center text-red-500 bg-red-50 dark:bg-red-900/10">
        <p class="font-bold">Error loading accounts</p>
        <p class="text-sm">{{ error.message }}</p>
        <button @click="refresh" class="mt-4 px-4 py-2 bg-red-100 text-red-700 rounded-lg text-sm hover:bg-red-200">Retry</button>
      </div>

      <!-- Table Header -->
      <div v-else class="overflow-x-auto">
        <table class="w-full text-left text-sm text-slate-600 dark:text-slate-400">
          <thead class="bg-slate-50 dark:bg-dark-900 text-xs uppercase font-semibold text-slate-500">
            <tr>
              <th class="px-6 py-4">Code</th>
              <th class="px-6 py-4">Account Name</th>
              <th class="px-6 py-4">Class</th>
              <th class="px-6 py-4">Balance</th>
              <th class="px-6 py-4 text-center">Active</th>
              <th class="px-6 py-4 text-right">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100 dark:divide-dark-700">
            <tr v-if="accounts?.data?.length === 0" class="text-center py-8">
              <td colspan="6" class="p-8 text-slate-400">No accounts found. Create one to get started.</td>
            </tr>
            <tr v-for=" acc in accounts?.data" :key="acc.coa_id" class="hover:bg-slate-50 dark:hover:bg-dark-700/50 transition-colors">
              <td class="px-6 py-4 font-bold text-slate-900 dark:text-white">{{ acc.coa_code }}</td>
              <td class="px-6 py-4">
                <div :style="{ paddingLeft: ((acc.coa_level - 1) * 20) + 'px' }">
                  {{ acc.coa_name }}
                  <span v-if="isChildAccount(acc)" class="text-slate-300 ml-[-15px] mr-1"></span>
                </div>
              </td>
              <td class="px-6 py-4">
                <span class="px-2 py-1 rounded text-xs font-bold bg-slate-100 text-slate-600 border border-slate-200">{{ acc.account_class }}</span>
              </td>
              <td class="px-6 py-4 font-mono">{{ acc.normal_balance }}</td>
              <td class="px-6 py-4 text-center">
                <span v-if="acc.is_active" class="w-2.5 h-2.5 rounded-full bg-green-500 inline-block ring-2 ring-green-100"></span>
                <span v-else class="w-2.5 h-2.5 rounded-full bg-red-500 inline-block ring-2 ring-red-100"></span>
              </td>
              <td class="px-6 py-4 text-right">
                <NuxtLink :to="`/finance/coa/create?id=${acc.coa_id}`" class="text-primary-600 hover:text-primary-700 font-medium text-xs bg-primary-50 px-3 py-1.5 rounded-lg transition-colors hover:bg-primary-100">Edit</NuxtLink>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <div v-if="accounts?.data" class="bg-indigo-50/50 dark:bg-dark-800 p-4 border-t border-slate-100 dark:border-dark-700 flex items-center justify-between">
        <span class="text-sm text-slate-500">
          Page <strong>{{ page }}</strong> of <strong>{{ accounts.totalPages }}</strong> ({{ accounts.total }} records)
        </span>
        <div class="flex gap-2">
           <button 
            @click="page--" 
            :disabled="isFirstPage"
            class="px-3 py-1.5 rounded-lg border border-slate-200 dark:border-dark-600 bg-white dark:bg-dark-900 text-sm hover:bg-slate-50 disabled:opacity-50 disabled:cursor-not-allowed text-slate-600 dark:text-slate-400"
          >
            Previous
          </button>
          
          <button 
            @click="page++" 
            :disabled="isLastPage"
            class="px-3 py-1.5 rounded-lg border border-slate-200 dark:border-dark-600 bg-white dark:bg-dark-900 text-sm hover:bg-slate-50 disabled:opacity-50 disabled:cursor-not-allowed text-slate-600 dark:text-slate-400"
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
import { Plus, Search, Filter } from 'lucide-vue-next'
import { refDebounced } from '@vueuse/core'

// Query Parameters State
const page = ref(1)
const limit = ref(10)
const search = ref('')
const selectedClass = ref('')
const error = ref(null)
const accountClasses = ['ASSET', 'LIABILITY', 'EQUITY', 'REVENUE', 'EXPENSE']

// Debounce search input
const searchDebounced = refDebounced(search, 500)

// useState persists data across route navigations (no empty flash)
const accounts = useState('coa-accounts', () => ({ data: [], total: 0, page: 1, totalPages: 1 }))

// Fetch function using $fetch
const fetchAccounts = async () => {
  try {
    error.value = null
    
    // API Base handling (development port 3000 -> Apache port )
    const isLocal = typeof window !== 'undefined' && window.location.hostname === 'localhost'
    const port = typeof window !== 'undefined' ? window.location.port : ''
    const apiBase = (isLocal && port === '3000') ? 'http://localhost/Zynero_Vue/api-php' : withApi('')

    const result = await $fetch(`${apiBase}/finance_coa.php`, {
      query: {
        page: page.value,
        limit: limit.value,
        search: searchDebounced.value,
        account_class: selectedClass.value
      }
    })
    accounts.value = result
  } catch (e) {
    error.value = e
    console.error('Fetch COA Error:', e)
  }
}

// Refresh function for error retry button
const refresh = () => fetchAccounts()

// Watch for pagination/search changes -> refetch
watch([page, limit, searchDebounced, selectedClass], () => {
  fetchAccounts()
})

// Reset page to 1 when search changes
watch([searchDebounced, selectedClass], () => {
  page.value = 1
})

// Initial load: only fetch if no cached data
onMounted(() => {
  if (!accounts.value?.data?.length) {
    fetchAccounts()
  }
})
const isFirstPage = computed(() => page.value <= 1)
const isLastPage = computed(() => page.value >= (accounts.value?.totalPages || 1))
const isChildAccount = (acc) => acc.coa_level > 1
</script>
