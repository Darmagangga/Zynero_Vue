<template>
  <div class="max-w-7xl mx-auto space-y-6 animate-fade-in">
    
    <!-- Header -->
    <div class="flex items-center justify-between">
      <div>
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white">{{ t('reports_index.title') }}</h1>
        <p class="text-slate-500 text-sm mt-1">{{ t('reports_index.subtitle') }}</p>
      </div>
    </div>

    <!-- Filters -->
    <div class="bg-white dark:bg-dark-800 rounded-xl border border-slate-200 dark:border-dark-700 p-6 shadow-sm">
      <div class="grid grid-cols-1 lg:grid-cols-2 xl:grid-cols-4 gap-6 items-end">
        
        <!-- Report Type Tabs -->
        <div class="md:col-span-2">
          <label class="block text-sm font-semibold text-slate-700 dark:text-slate-200 mb-2">{{ t('reports_index.report_type') }}</label>
          <div class="flex bg-slate-100 dark:bg-dark-900 p-1 rounded-lg">
            <button 
              v-for="t in tabs" 
              :key="t.id"
              @click="activeTab = t.id"
              class="flex-1 px-4 py-2 text-sm font-medium rounded-md transition-all"
              :class="activeTab === t.id ? 'bg-white dark:bg-dark-700 shadow-sm text-primary-600 dark:text-primary-400' : 'text-slate-500 hover:text-slate-700'"
            >
              {{ t.label }}
            </button>
          </div>
        </div>

        <!-- Period Mode -->
        <div>
           <label class="block text-sm font-semibold text-slate-700 dark:text-slate-200 mb-2">{{ t('reports_common.period_mode') }}</label>
           <select v-model="periodMode" class="w-full px-4 py-2.5 rounded-lg border border-slate-300 dark:border-dark-600 bg-white dark:bg-dark-900 focus:outline-none focus:ring-2 focus:ring-primary-500/20 text-sm">
             <option value="monthly">{{ t('reports_common.monthly') }}</option>
             <option value="yearly">{{ t('reports_common.yearly') }}</option>
           </select>
        </div>

        <!-- Month / Year Selector -->
        <div class="flex gap-2">
          <div v-if="periodMode === 'monthly'" class="flex-1">
            <label class="block text-sm font-semibold text-slate-700 dark:text-slate-200 mb-2">{{ t('reports_common.month') }}</label>
            <select v-model="selectedMonth" class="w-full px-3 py-2.5 rounded-lg border border-slate-300 dark:border-dark-600 bg-white dark:bg-dark-900 focus:outline-none focus:ring-2 focus:ring-primary-500/20 text-sm">
              <option v-for="(m, i) in months" :key="i" :value="i">{{ m }}</option>
            </select>
          </div>
          <div class="flex-1">
            <label class="block text-sm font-semibold text-slate-700 dark:text-slate-200 mb-2">{{ t('reports_common.year') }}</label>
            <select v-model="selectedYear" class="w-full px-3 py-2.5 rounded-lg border border-slate-300 dark:border-dark-600 bg-white dark:bg-dark-900 focus:outline-none focus:ring-2 focus:ring-primary-500/20 text-sm">
              <option v-for="y in years" :key="y" :value="y">{{ y }}</option>
            </select>
          </div>
        </div>

      </div>
      
      <div class="mt-6 flex flex-col sm:flex-row sm:flex-wrap gap-3 xl:justify-end">
        <!-- Print Button -->
        <button 
          @click="printReport" 
          :disabled="loading || !reportData"
          :title="t('reports_common.print_pdf')"
          :aria-label="t('reports_common.print_pdf')"
          class="w-11 h-11 shrink-0 justify-center bg-slate-100 dark:bg-dark-700 text-slate-700 dark:text-slate-300 font-bold rounded-lg hover:bg-slate-200 dark:hover:bg-dark-600 border border-slate-300 dark:border-dark-600 transition-all flex items-center"
        >
          <Printer class="w-4 h-4" />
          <span class="sr-only">{{ t('reports_common.print_pdf') }}</span>
        </button>

        <!-- Excel Button (BS, PL, CF) -->
        <button 
          v-if="activeTab === 'bs' || activeTab === 'pl' || activeTab === 'cf'"
          @click="exportExcel" 
          :disabled="loading || !reportData"
          :title="t('reports_common.export_excel')"
          :aria-label="t('reports_common.export_excel')"
          class="w-11 h-11 shrink-0 justify-center bg-emerald-50 dark:bg-emerald-900/20 text-emerald-600 dark:text-emerald-400 font-bold rounded-lg hover:bg-emerald-100 dark:hover:bg-emerald-900/40 border border-emerald-200 dark:border-emerald-800 transition-all flex items-center"
        >
          <FileText class="w-4 h-4" />
          <span class="sr-only">{{ t('reports_common.export_excel') }}</span>
        </button>

        <button 
          @click="fetchReport" 
          :disabled="loading"
          class="w-full sm:w-auto justify-center px-6 py-2.5 bg-primary-600 text-white font-bold rounded-lg shadow-lg hover:bg-primary-500 disabled:opacity-50 transition-all flex items-center gap-2"
        >
          <PieChart class="w-4 h-4" /> {{ t('reports_common.generate_report') }}
        </button>
      </div>
    </div>

    <!-- REPORT CONTENT -->
    <div v-if="reportData" class="bg-white dark:bg-dark-800 rounded-xl border border-slate-200 dark:border-dark-700 shadow-sm overflow-hidden animate-fade-in-up p-8">
      
      <!-- Report Header -->
      <div class="text-center mb-8 border-b border-slate-100 pb-4">
        <h2 class="text-2xl font-bold text-slate-900 dark:text-white uppercase tracking-wider">{{ activeTabLabel }}</h2>
        <p class="text-slate-500">{{ t('reports_common.period') }}: {{ formatDate(filters.start_date) }} - {{ formatDate(filters.end_date) }}</p>
      </div>

      <!-- 1. PROFIT & LOSS -->
      <div v-if="activeTab === 'pl'" class="space-y-8">
        <!-- Revenue Section -->
        <div>
          <h3 class="font-bold text-lg text-slate-800 dark:text-slate-200 mb-4 border-b pb-2">{{ t('reports_common.revenue') }}</h3>
          <div v-for="item in reportData.revenue" :key="item.coa_id" class="flex justify-between py-2 text-sm border-b border-slate-50">
            <span class="text-slate-600 dark:text-slate-300">{{ item.coa_code }} - {{ item.coa_name }}</span>
            <span class="font-mono">{{ formatCurrency(item.amount) }}</span>
          </div>
          <div class="flex justify-between py-3 font-bold text-slate-900 dark:text-white bg-slate-50 dark:bg-dark-900 px-4 mt-2 rounded">
            <span>{{ t('reports_common.total_revenue') }}</span>
            <span>{{ formatCurrency(reportData.total_revenue) }}</span>
          </div>
        </div>

        <!-- Expense Section -->
        <div>
          <h3 class="font-bold text-lg text-slate-800 dark:text-slate-200 mb-4 border-b pb-2">{{ t('reports_common.expenses') }}</h3>
          <div v-for="item in reportData.expense" :key="item.coa_id" class="flex justify-between py-2 text-sm border-b border-slate-50">
            <span class="text-slate-600 dark:text-slate-300">{{ item.coa_code }} - {{ item.coa_name }}</span>
            <span class="font-mono">{{ formatCurrency(item.amount) }}</span>
          </div>
          <div class="flex justify-between py-3 font-bold text-slate-900 dark:text-white bg-slate-50 dark:bg-dark-900 px-4 mt-2 rounded">
            <span>{{ t('reports_common.total_expense') }}</span>
            <span>({{ formatCurrency(reportData.total_expense) }})</span>
          </div>
        </div>

        <!-- Net Profit -->
        <div class="flex justify-between py-4 font-bold text-xl border-t-2 border-slate-900 dark:border-white mt-8">
          <span>{{ t('reports_common.net_profit_loss') }}</span>
          <span :class="reportData.net_profit >= 0 ? 'text-green-600' : 'text-red-600'">
            {{ formatCurrency(reportData.net_profit) }}
          </span>
        </div>
      </div>

      <!-- 2. BALANCE SHEET -->
      <div v-else-if="activeTab === 'bs'" class="grid grid-cols-1 md:grid-cols-2 gap-12">
        <!-- Assets -->
        <div>
          <h3 class="font-bold text-lg text-slate-800 dark:text-slate-200 mb-4 border-b pb-2 bg-slate-50 dark:bg-dark-900 p-2">{{ t('reports_common.assets') }}</h3>
          <div v-for="item in reportData.assets" :key="item.coa_id" class="flex justify-between py-2 text-sm border-b border-slate-50">
            <span class="text-slate-600 dark:text-slate-300">{{ item.coa_code }} - {{ item.coa_name }}</span>
            <span class="font-mono">{{ formatCurrency(item.amount) }}</span>
          </div>
          <div class="flex justify-between py-3 font-bold text-slate-900 dark:text-white border-t-2 border-slate-300 mt-4">
            <span>{{ t('reports_common.total_assets') }}</span>
            <span>{{ formatCurrency(reportData.total_assets) }}</span>
          </div>
        </div>

        <!-- Liabilities & Equity -->
        <div>
          <h3 class="font-bold text-lg text-slate-800 dark:text-slate-200 mb-4 border-b pb-2 bg-slate-50 dark:bg-dark-900 p-2">{{ t('reports_common.liabilities_equity') }}</h3>
          
          <div class="mb-6">
            <h4 class="font-semibold text-slate-700 text-sm mb-2">{{ t('reports_common.liabilities') }}</h4>
            <div v-for="item in reportData.liabilities" :key="item.coa_id" class="flex justify-between py-2 text-sm border-b border-slate-50 pl-4">
              <span class="text-slate-600 dark:text-slate-300">{{ item.coa_code }} - {{ item.coa_name }}</span>
              <span class="font-mono">{{ formatCurrency(item.amount) }}</span>
            </div>
          </div>

          <div>
            <h4 class="font-semibold text-slate-700 text-sm mb-2">{{ t('reports_common.equity') }}</h4>
            <div v-for="item in reportData.equity" :key="item.coa_id" class="flex justify-between py-2 text-sm border-b border-slate-50 pl-4">
              <span class="text-slate-600 dark:text-slate-300">{{ item.coa_code }} - {{ item.coa_name }}</span>
              <span class="font-mono">{{ formatCurrency(item.amount) }}</span>
            </div>
          </div>

          <div class="flex justify-between py-3 font-bold text-slate-900 dark:text-white border-t-2 border-slate-300 mt-4">
            <span>{{ t('reports_common.total_liabilities_equity') }}</span>
            <span>{{ formatCurrency(reportData.total_liabilities + reportData.total_equity) }}</span>
          </div>
          
          <div v-if="!reportData.is_balanced" class="mt-4 p-3 bg-red-100 text-red-700 text-sm rounded text-center font-bold">
            Ã¢Å¡Â  NOT BALANCED (Diff: {{ formatCurrency(reportData.total_assets - (reportData.total_liabilities + reportData.total_equity)) }})
          </div>
        </div>
      </div>

      <!-- 3. CASH FLOW (Detailed) -->
      <div v-else-if="activeTab === 'cf'" class="space-y-8 animate-fade-in">
        
        <!-- Saldo Awal -->
        <div class="flex justify-between py-4 font-bold text-lg bg-slate-50 dark:bg-dark-900 px-4 rounded-xl border border-slate-200 dark:border-dark-700">
           <span class="text-slate-700 dark:text-slate-300">{{ t('reports_common.opening_cash_balance') }}</span>
           <span class="font-mono text-primary-600">{{ formatCurrency(reportData.opening_balance) }}</span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
          <!-- Inflow -->
          <div class="space-y-4">
            <h3 class="font-bold text-emerald-600 dark:text-emerald-400 border-b pb-2 flex items-center gap-2">
              <div class="w-2 h-2 rounded-full bg-emerald-500"</div> {{ t('reports_common.inflow') }}
            </h3>
            <div class="space-y-1">
              <div v-for="(val, label) in reportData.inflow" :key="label" class="flex justify-between py-2 text-sm border-b border-slate-50 dark:border-dark-700/50">
                <span class="text-slate-600 dark:text-slate-400">{{ label }}</span>
                <span class="font-mono text-slate-700 dark:text-slate-200">{{ formatCurrency(val) }}</span>
              </div>
            </div>
            <div class="flex justify-between p-3 bg-emerald-50 dark:bg-emerald-900/10 rounded-lg font-bold border border-emerald-100 dark:border-emerald-900/30 mt-2">
              <span>{{ t('reports_common.total_inflow') }}</span>
              <span>{{ formatCurrency(reportData.total_in) }}</span>
            </div>
          </div>

          <!-- Outflow -->
          <div class="space-y-4">
            <h3 class="font-bold text-red-600 dark:text-red-400 border-b pb-2 flex items-center gap-2">
              <div class="w-2 h-2 rounded-full bg-red-500"</div> {{ t('reports_common.outflow') }}
            </h3>
            <div class="space-y-1">
              <template v-for="(val, label) in reportData.outflow" :key="label">
                <!-- If not nested operational object -->
                <div v-if="label !== 'Operasional BUMDesa'" class="flex justify-between py-2 text-sm border-b border-slate-50 dark:border-dark-700/50">
                  <span class="text-slate-600 dark:text-slate-400">{{ label }}</span>
                  <span class="font-mono text-slate-700 dark:text-slate-200">{{ formatCurrency(val) }}</span>
                </div>
                <!-- If operational object -->
                <div v-else class="space-y-1 mt-2 mb-4 bg-slate-50/50 dark:bg-dark-900/30 p-3 rounded-lg border border-slate-100 dark:border-dark-700/50">
                   <div class="text-xs font-bold text-slate-400 uppercase mb-2">{{ t('reports_common.operational_bumdesa') }}</div>
                   <div v-for="(subVal, subLabel) in val" :key="subLabel" class="flex justify-between py-1 text-xs">
                     <span class="text-slate-500 dark:text-slate-400 italic">{{ subLabel }}</span>
                     <span class="font-mono text-slate-600 dark:text-slate-300">{{ formatCurrency(subVal) }}</span>
                   </div>
                </div>
              </template>
            </div>
            <div class="flex justify-between p-3 bg-red-50 dark:bg-red-900/10 rounded-lg font-bold border border-red-100 dark:border-red-900/30 mt-2">
              <span>{{ t('reports_common.total_outflow') }}</span>
              <span>{{ formatCurrency(reportData.total_out) }}</span>
            </div>
          </div>
        </div>

        <!-- Saldo Akhir -->
        <div class="mt-8 pt-6 border-t-4 border-slate-300 dark:border-white/80">
           <div class="flex justify-between items-center rounded-2xl border border-slate-200 !bg-white p-6 shadow-xl dark:border-dark-700 dark:!bg-dark-900">
              <div>
                <div class="text-slate-500 dark:text-slate-400 text-xs font-bold uppercase tracking-widest mb-1">{{ t('reports_common.ending_cash_status') }}</div>
                <div class="text-2xl font-bold italic text-slate-900 dark:text-white">{{ t('reports_common.ending_cash_balance') }}</div>
              </div>
              <div class="text-4xl font-mono font-bold text-slate-900 dark:text-white">{{ formatCurrency(reportData.ending_balance) }}</div>
           </div>
        </div>

      </div>

    </div>
    
  </div>
</template>

<script setup>
const { withApi } = useAppPath()
import { ref, reactive, computed, watch, onMounted } from 'vue'
import { PieChart, Printer, FileText } from 'lucide-vue-next'
import { useRoute } from 'vue-router'

const route = useRoute()
const { locale, t } = useLocale()
const localeCode = computed(() => locale.value === 'en' ? 'en-US' : 'id-ID')

const tabs = [
  { id: 'pl', label: 'Profit & Loss' },
  { id: 'bs', label: 'Balance Sheet' },
  { id: 'cf', label: 'Cash Flow' }
]

// ... (kode activeTab dan filters tetap sama) ...

const printReport = () => {
  // Tentukan Base URL PHP (sama seperti dashboard logic)
  const isLocal = window.location.hostname === 'localhost'
  const port = window.location.port
  
  // Jika sedang dev di port 3000, arahkan ke localhost port 80 Apache
  // Jika sudah build/hosting (port kosong atau 80), pakai relative path
  const baseUrl = (isLocal && port === '3000') 
    ? 'http://localhost/Zynero_Vue/api-php' 
    : withApi('')

  const url = `${baseUrl}/report.php?type=${activeTab.value}&start=${filters.start_date}&end=${filters.end_date}`
  
  window.open(url, '_blank')
}

const exportExcel = () => {
  const isLocal = window.location.hostname === 'localhost'
  const port = window.location.port
  const baseUrl = (isLocal && port === '3000') ? 'http://localhost/Zynero_Vue/api-php' : withApi('')
  
  let fileName = 'report_excel_pl.php'
  if (activeTab.value === 'bs') fileName = 'report_excel_bs.php'
  if (activeTab.value === 'cf') fileName = 'report_excel_cashflow.php'
  
  const url = `${baseUrl}/${fileName}?type=${activeTab.value}&start=${filters.start_date}&end=${filters.end_date}`
  window.open(url, '_blank')
}

const activeTab = ref('pl')
const filters = reactive({
  start_date: '',
  end_date: ''
})

// Period Logic
const periodMode = ref('monthly') // monthly, yearly

const todayWita = new Date(new Date().toLocaleString('en-US', { timeZone: 'Asia/Makassar' }))
const selectedMonth = ref(todayWita.getMonth())
const selectedYear = ref(todayWita.getFullYear())

const months = [
  'January', 'February', 'March', 'April', 'May', 'June',
  'July', 'August', 'September', 'October', 'November', 'December'
]

const years = computed(() => {
  const currentYear = new Date().getFullYear()
  const list = []
  for (let i = currentYear; i >= currentYear - 5; i--) {
    list.push(i)
  }
  return list
})

// Auto update filters when selectors change
watch([periodMode, selectedMonth, selectedYear], () => {
    // Construct YYYY-MM-DD strings directly to avoid timezone mess
    const y = selectedYear.value
    const m = selectedMonth.value // 0-indexed
    
    if (periodMode.value === 'monthly') {
        // Start: YYYY-MM-01
        const startStr = `${y}-${String(m + 1).padStart(2, '0')}-01`
        
        // End: YYYY-MM-LastDay
        // Get last day number
        const lastDay = new Date(y, m + 1, 0).getDate()
        const endStr = `${y}-${String(m + 1).padStart(2, '0')}-${lastDay}`
        
        filters.start_date = startStr
        filters.end_date = endStr
    } else {
        // Yearly
        filters.start_date = `${y}-01-01`
        filters.end_date = `${y}-12-31`
    }
}, { immediate: true })

// Handle URL query params
onMounted(() => {
    if (route.query.type) {
        activeTab.value = route.query.type
    }
})

// Watch route changes to update tab (when clicking sidebar menus)
watch(() => route.query.type, (newType) => {
    if (newType) activeTab.value = newType
})

const loading = ref(false)
const reportData = ref(null)

const activeTabLabel = computed(() => tabs.value.find(tab => tab.id === activeTab.value)?.label || '')

const formatCurrency = (val) => new Intl.NumberFormat(localeCode.value, { minimumFractionDigits: 0 }).format(val)
const formatDate = (dateString) => {
  if (!dateString) return ''
  const date = new Date(dateString)
  return new Intl.DateTimeFormat(localeCode.value, { day: 'numeric', month: 'long', year: 'numeric' }).format(date)
}

const fetchReport = async () => {
  loading.value = true
  reportData.value = null
  
  try {
    const isLocal = typeof window !== 'undefined' && window.location.hostname === 'localhost'
    const port = typeof window !== 'undefined' ? window.location.port : ''
    const apiBase = (isLocal && port === '3000') ? 'http://localhost/Zynero_Vue/api-php' : withApi('')

    // Semua report type di-handle oleh 1 PHP endpoint dengan ?type=pl|bs|cf
    const res = await $fetch(`${apiBase}/report_data.php`, {
      query: {
        type: activeTab.value,
        start_date: filters.start_date,
        end_date: filters.end_date
      }
    })
    reportData.value = res
  } catch (e) {
    console.error(e)
  } finally {
    loading.value = false
  }
}

// Watch Report Type Change
watch(activeTab, () => {
  reportData.value = null // Clear old data
  // fetchReport() // Auto fetch? Or let user click button? Let's auto fetch.
  fetchReport()
})

// Initial
// fetchReport()
</script>
