<template>
  <div class="max-w-7xl mx-auto space-y-6 animate-fade-in">
    <div class="flex items-center justify-between">
      <div>
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white">{{ t('reports_cf.title') }}</h1>
        <p class="text-slate-500 text-sm mt-1">{{ t('reports_cf.subtitle') }}</p>
      </div>
    </div>

    <div class="bg-white dark:bg-dark-800 rounded-xl border border-slate-200 dark:border-dark-700 p-6 shadow-sm">
      <div class="grid grid-cols-1 lg:grid-cols-2 xl:grid-cols-3 gap-6 items-end">
        <div>
          <label class="block text-sm font-semibold text-slate-700 dark:text-slate-200 mb-2">{{ t('reports_common.period_mode') }}</label>
          <select v-model="periodMode" class="w-full px-4 py-2.5 rounded-lg border border-slate-300 dark:border-dark-600 bg-white dark:bg-dark-900 focus:outline-none focus:ring-2 focus:ring-primary-500/20 text-sm">
            <option value="monthly">{{ t('reports_common.monthly') }}</option>
            <option value="yearly">{{ t('reports_common.yearly') }}</option>
          </select>
        </div>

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

        <div class="lg:col-span-2 xl:col-span-1 flex flex-col sm:flex-row sm:flex-wrap gap-3 pt-2 lg:pt-0 xl:justify-end">
          <button @click="printReport" :disabled="loading || !reportData" :title="t('reports_common.print_pdf')" :aria-label="t('reports_common.print_pdf')" class="w-11 h-11 shrink-0 justify-center bg-slate-100 dark:bg-dark-700 text-slate-700 dark:text-slate-300 font-bold rounded-lg hover:bg-slate-200 dark:hover:bg-dark-600 border border-slate-300 dark:border-dark-600 transition-all flex items-center">
            <Printer class="w-4 h-4" />
            <span class="sr-only">{{ t('reports_common.print_pdf') }}</span>
          </button>
          <button @click="exportExcel" :disabled="loading || !reportData" :title="t('reports_common.export_excel')" :aria-label="t('reports_common.export_excel')" class="w-11 h-11 shrink-0 justify-center bg-emerald-50 dark:bg-emerald-900/20 text-emerald-600 dark:text-emerald-400 font-bold rounded-lg hover:bg-emerald-100 dark:hover:bg-emerald-900/40 border border-emerald-200 dark:border-emerald-800 transition-all flex items-center">
            <FileText class="w-4 h-4" />
            <span class="sr-only">{{ t('reports_common.export_excel') }}</span>
          </button>
          <button @click="fetchReport" :disabled="loading" class="w-full sm:w-auto justify-center px-6 py-2.5 bg-primary-600 text-white font-bold rounded-lg shadow-lg hover:bg-primary-500 disabled:opacity-50 transition-all flex items-center gap-2">
            <PieChart class="w-4 h-4" /> {{ t('reports_common.generate_report') }}
          </button>
        </div>
      </div>
    </div>

    <div v-if="reportData" class="bg-white dark:bg-dark-800 rounded-xl border border-slate-200 dark:border-dark-700 shadow-sm overflow-hidden animate-fade-in-up p-8">
      <div class="text-center mb-8 border-b border-slate-100 pb-4">
        <h2 class="text-2xl font-bold text-slate-900 dark:text-white uppercase tracking-wider">{{ t('reports_cf.report_title') }}</h2>
        <p class="text-slate-500">{{ t('reports_common.period') }}: {{ formatDate(filters.start_date) }} - {{ formatDate(filters.end_date) }}</p>
      </div>

      <div class="space-y-8 animate-fade-in">
        <div class="flex justify-between py-4 font-bold text-lg bg-slate-50 dark:bg-dark-900 px-4 rounded-xl border border-slate-200 dark:border-dark-700">
          <span class="text-slate-700 dark:text-slate-300">{{ t('reports_common.opening_cash_balance') }}</span>
          <span class="font-mono text-primary-600">{{ formatCurrency(reportData.opening_balance) }}</span>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
          <div class="space-y-4">
            <h3 class="font-bold text-emerald-600 dark:text-emerald-400 border-b pb-2 flex items-center gap-2">
              <div class="w-2 h-2 rounded-full bg-emerald-500"></div> {{ t('reports_common.inflow') }}
            </h3>
            <div class="space-y-1">
              <div v-for="(val, label) in reportData.inflow" :key="label" class="flex justify-between py-2 text-sm border-b border-slate-50 dark:border-dark-700/50">
                <span class="text-slate-600 dark:text-slate-400">{{ label }}</span>
                <span class="font-mono text-slate-700 dark:text-slate-200 text-right">{{ formatCurrency(val) }}</span>
              </div>
            </div>
            <div class="flex justify-between p-3 bg-emerald-50 dark:bg-emerald-900/10 rounded-lg font-bold border border-emerald-100 dark:border-emerald-900/30 mt-2">
              <span>{{ t('reports_common.total_inflow') }}</span>
              <span>{{ formatCurrency(reportData.total_in) }}</span>
            </div>
          </div>

          <div class="space-y-4">
            <h3 class="font-bold text-red-600 dark:text-red-400 border-b pb-2 flex items-center gap-2">
              <div class="w-2 h-2 rounded-full bg-red-500"></div> {{ t('reports_common.outflow') }}
            </h3>
            <div class="space-y-1">
              <template v-for="(val, label) in reportData.outflow" :key="label">
                <div v-if="label !== 'Operasional BUMDesa'" class="flex justify-between py-2 text-sm border-b border-slate-50 dark:border-dark-700/50">
                  <span class="text-slate-600 dark:text-slate-400">{{ label }}</span>
                  <span class="font-mono text-slate-700 dark:text-slate-200 text-right">{{ formatCurrency(val) }}</span>
                </div>
                <div v-else class="space-y-1 mt-2 mb-4 bg-slate-50/50 dark:bg-dark-900/30 p-3 rounded-lg border border-slate-100 dark:border-dark-700/50">
                  <div class="text-xs font-bold text-slate-400 uppercase mb-2">{{ t('reports_common.operational_bumdesa') }}</div>
                  <div v-for="(subVal, subLabel) in val" :key="subLabel" class="flex justify-between py-1 text-xs">
                    <span class="text-slate-500 dark:text-slate-400 italic">{{ subLabel }}</span>
                    <span class="font-mono text-slate-600 dark:text-slate-300 text-right">{{ formatCurrency(subVal) }}</span>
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

const { locale, t } = useLocale()
const localeCode = computed(() => locale.value === 'en' ? 'en-US' : 'id-ID')
const reportType = 'cf'
const loading = ref(false)
const reportData = ref(null)
const periodMode = ref('monthly')

const todayWita = new Date(new Date().toLocaleString('en-US', { timeZone: 'Asia/Makassar' }))
const selectedMonth = ref(todayWita.getMonth())
const selectedYear = ref(todayWita.getFullYear())

const filters = reactive({
  start_date: '',
  end_date: ''
})

const months = computed(() => Array.from({ length: 12 }, (_, i) => new Intl.DateTimeFormat(localeCode.value, { month: 'long' }).format(new Date(2024, i, 1))))
const years = computed(() => {
  const currentYear = new Date().getFullYear()
  const list = []
  for (let i = currentYear; i >= currentYear - 5; i--) list.push(i)
  return list
})

watch([periodMode, selectedMonth, selectedYear], () => {
  const y = selectedYear.value
  const m = selectedMonth.value
  if (periodMode.value === 'monthly') {
    filters.start_date = `${y}-${String(m + 1).padStart(2, '0')}-01`
    const lastDay = new Date(y, m + 1, 0).getDate()
    filters.end_date = `${y}-${String(m + 1).padStart(2, '0')}-${lastDay}`
  } else {
    filters.start_date = `${y}-01-01`
    filters.end_date = `${y}-12-31`
  }
}, { immediate: true })

const fetchReport = async () => {
  loading.value = true
  try {
    const isLocal = window.location.hostname === 'localhost'
    const port = window.location.port
    const apiBase = (isLocal && port === '3000') ? 'http://localhost/Zynero_Vue/api-php' : withApi('')
    const res = await $fetch(`${apiBase}/report_data.php`, {
      query: { type: reportType, start_date: filters.start_date, end_date: filters.end_date }
    })
    reportData.value = res
  } catch (e) {
    console.error(e)
  } finally {
    loading.value = false
  }
}

const printReport = () => {
  const isLocal = window.location.hostname === 'localhost'
  const port = window.location.port
  const baseUrl = (isLocal && port === '3000') ? 'http://localhost/Zynero_Vue/api-php' : withApi('')
  window.open(`${baseUrl}/report.php?type=${reportType}&start=${filters.start_date}&end=${filters.end_date}`, '_blank')
}

const exportExcel = () => {
  const isLocal = window.location.hostname === 'localhost'
  const port = window.location.port
  const baseUrl = (isLocal && port === '3000') ? 'http://localhost/Zynero_Vue/api-php' : withApi('')
  window.open(`${baseUrl}/report_excel_cashflow.php?type=${reportType}&start=${filters.start_date}&end=${filters.end_date}`, '_blank')
}

const formatCurrency = (val) => new Intl.NumberFormat(localeCode.value, { minimumFractionDigits: 0 }).format(val)
const formatDate = (dateString) => {
  if (!dateString) return ''
  return new Intl.DateTimeFormat(localeCode.value, { day: 'numeric', month: 'long', year: 'numeric' }).format(new Date(dateString))
}

onMounted(() => fetchReport())
</script>
