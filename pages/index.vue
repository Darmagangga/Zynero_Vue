<template>
  <div class="max-w-[1600px] mx-auto space-y-8 animate-fade-in">

    <div v-if="hasDashboardAccess" class="space-y-8">
      <!-- Header Section -->
      <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
          <h1 class="text-3xl font-bold text-slate-900 dark:text-white">{{ t('dashboard.title') }}</h1>
          <p class="text-slate-500 mt-1">{{ t('dashboard.subtitle') }}</p>
        </div>
        
        <!-- Backend Switcher (ONLY FOR TESTING) -->
    </div>

      <div class="grid grid-cols-1 md:grid-cols-12 gap-6">

        <!-- Snapshot Cards Column (Span 4) -->
        <div class="md:col-span-4 flex flex-col gap-6">
        <!-- Pendapatan Snapshot -->
        <div class="bg-white dark:bg-dark-800 rounded-2xl border border-slate-100 dark:border-dark-700 shadow-sm p-6 relative overflow-hidden">
            <div class="absolute top-0 right-0 p-4 opacity-10">
                <TrendingUp class="w-16 h-16 text-green-500" />
            </div>
            <h3 class="font-bold text-lg text-slate-900 dark:text-white mb-4">{{ t('dashboard.daily_revenue') }}</h3>
            
            <div class="space-y-6">
                <div>
                    <p class="text-xs font-semibold text-slate-400 uppercase mb-1">{{ t('dashboard.selected_period_revenue') }}</p>
                    <h2 class="text-3xl font-bold text-slate-900 dark:text-white tabular-nums">
                        {{ formatCurrency(data?.analytics?.revenueSelectedRange || 0)}}
                    </h2>
                </div>

                <div class="flex items-center gap-4">
                    <div class="flex-1">
                        <p class="text-xs font-semibold text-slate-400 uppercase mb-1">{{ t('dashboard.previous_period') }}</p>
                        <p class="font-bold text-slate-600 dark:text-slate-300 tabular-nums">
                            {{ formatCurrency(data?.analytics?.revenuePreviousRange || 0) }}
                        </p>
                    </div>
                    <div class="flex-1 text-right">
                         <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold"
                            :class="(data?.analytics?.revenueSelectedRange || 0) >= (data?.analytics?.revenuePreviousRange || 0) 
                                ? 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400' 
                                : 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400'"
                         >
                            <TrendingUp v-if="(data?.analytics?.revenueSelectedRange || 0) >= (data?.analytics?.revenuePreviousRange || 0)" class="w-3 h-3" />
                            <TrendingDown v-else class="w-3 h-3" />
                            {{ 
                                (data?.analytics?.revenuePreviousRange || 0) > 0 
                                ? Math.round(((data?.analytics?.revenueSelectedRange - data?.analytics?.revenuePreviousRange) / data?.analytics?.revenuePreviousRange) * 100) 
                                : ((data?.analytics?.revenueSelectedRange || 0) > 0 ? 100 : 0)
                            }}%
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Biaya Snapshot -->
        <div class="bg-white dark:bg-dark-800 rounded-2xl border border-slate-100 dark:border-dark-700 shadow-sm p-6 relative overflow-hidden">
            <div class="absolute top-0 right-0 p-4 opacity-10">
                <TrendingDown class="w-16 h-16 text-red-500" />
            </div>
            <h3 class="font-bold text-lg text-slate-900 dark:text-white mb-4">{{ t('dashboard.daily_expense') }}</h3>
            
            <div class="space-y-6">
                <div>
                    <p class="text-xs font-semibold text-slate-400 uppercase mb-1">{{ t('dashboard.selected_period_expense') }}</p>
                    <h2 class="text-3xl font-bold text-slate-900 dark:text-white tabular-nums">
                        {{ formatCurrency(data?.analytics?.expenseSelectedRange || 0)}}
                    </h2>
                </div>

                <div class="flex items-center gap-4">
                    <div class="flex-1">
                        <p class="text-xs font-semibold text-slate-400 uppercase mb-1">{{ t('dashboard.previous_period') }}</p>
                        <p class="font-bold text-slate-600 dark:text-slate-300 tabular-nums">
                            {{ formatCurrency(data?.analytics?.expensePreviousRange || 0) }}
                        </p>
                    </div>
                    <div class="flex-1 text-right">
                         <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold"
                            :class="(data?.analytics?.expenseSelectedRange || 0) > (data?.analytics?.expensePreviousRange || 0) 
                                ? 'bg-red-100 text-red-700 dark:bg-red-900/30 dark:text-red-400' 
                                : 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400'"
                         >
                            <TrendingUp v-if="(data?.analytics?.expenseSelectedRange || 0) > (data?.analytics?.expensePreviousRange || 0)" class="w-3 h-3" />
                            <TrendingDown v-else class="w-3 h-3" />
                            {{ 
                                (data?.analytics?.expensePreviousRange || 0) > 0 
                                ? Math.round(((data?.analytics?.expenseSelectedRange - data?.analytics?.expensePreviousRange) / data?.analytics?.expensePreviousRange) * 100) 
                                : ((data?.analytics?.expenseSelectedRange || 0) > 0 ? 100 : 0)
                            }}%
                        </span>
                    </div>
                </div>
            </div>
        </div>
        </div>

        <!-- Right Column Dashboard Stats placeholder -->
        <div class="md:col-span-8 flex flex-col gap-6">

      <div class="grid grid-cols-1 xl:grid-cols-1 gap-8 w-full mt-2">
        
        <!-- Right Column: Quick Status -->
        <div class="space-y-6">
          
          <!-- Interactive Mini Calendar Full Width -->
          <div class="bg-white dark:bg-dark-800 rounded-2xl border border-slate-100 dark:border-dark-700 shadow-sm p-6">
            <div class="flex flex-col md:flex-row gap-6">
              
              <!-- Left side: Controls -->
              <div class="w-full md:w-1/3 space-y-4">
                <div class="flex items-center justify-between mb-2">
                  <h3 class="font-bold text-lg text-slate-900 dark:text-white">{{ t('dashboard.filter_period') }}</h3>
                  <button @click="resetToThisMonth" class="text-xs font-semibold text-primary-600 hover:text-primary-700">
                    {{ t('dashboard.reset') }}
                  </button>
                </div>

                <div class="space-y-3">
                  <div>
                    <label class="text-[10px] uppercase font-bold text-slate-400 mb-1 block">{{ t('dashboard.start_date') }}</label>
                    <input 
                      type="date" 
                      v-model="chartStartDate"
                      class="w-full text-xs font-semibold bg-slate-50 dark:bg-dark-900 border border-slate-200 dark:border-dark-600 rounded-lg px-2 py-2 focus:outline-none focus:border-primary-500 transition-colors text-slate-700 dark:text-slate-300"
                    />
                  </div>
                  <div>
                    <label class="text-[10px] uppercase font-bold text-slate-400 mb-1 block">{{ t('dashboard.end_date') }}</label>
                    <input 
                      type="date" 
                      v-model="chartEndDate"
                      class="w-full text-xs font-semibold bg-slate-50 dark:bg-dark-900 border border-slate-200 dark:border-dark-600 rounded-lg px-2 py-2 focus:outline-none focus:border-primary-500 transition-colors text-slate-700 dark:text-slate-300"
                    />
                  </div>
                </div>

                <div class="grid grid-cols-3 gap-2 pt-2">
                  <button @click="setToday" class="px-2 py-1.5 text-xs font-semibold rounded-lg bg-slate-100 dark:bg-dark-900 hover:bg-primary-100 dark:hover:bg-primary-900/20 hover:text-primary-600 transition-colors">
                    {{ t('dashboard.today') }}
                  </button>
                  <button @click="setThisWeek" class="px-2 py-1.5 text-xs font-semibold rounded-lg bg-slate-100 dark:bg-dark-900 hover:bg-primary-100 dark:hover:bg-primary-900/20 hover:text-primary-600 transition-colors">
                    {{ t('dashboard.week') }}
                  </button>
                  <button @click="setThisMonth" class="px-2 py-1.5 text-xs font-semibold rounded-lg bg-slate-100 dark:bg-dark-900 hover:bg-primary-100 dark:hover:bg-primary-900/20 hover:text-primary-600 transition-colors">
                    {{ t('dashboard.month') }}
                  </button>
                </div>

                <div class="mt-4 p-3 bg-primary-50 dark:bg-primary-900/10 border border-primary-100 dark:border-primary-900/30 rounded-xl">
                  <p class="text-xs font-semibold text-primary-600 dark:text-primary-400 mb-1">{{ t('dashboard.selected') }}</p>
                  <p class="text-xs font-bold text-primary-800 dark:text-primary-300">
                    {{ formatDate(chartStartDate) }} - {{ formatDate(chartEndDate) }}
                  </p>
                </div>
              </div>

              <!-- Right side: Grid -->
              <div class="w-full md:w-2/3 md:pl-6 md:border-l border-slate-100 dark:border-dark-700">
                <div class="flex items-center justify-between mb-4">
                  <button @click="prevMonth" class="p-1 hover:bg-slate-100 dark:hover:bg-dark-900 rounded transition-colors">
                    <ChevronDown class="w-4 h-4 rotate-90 text-slate-600 dark:text-slate-400" />
                  </button>
                  <span class="text-sm font-bold text-slate-900 dark:text-white">
                    {{ currentMonthName }} {{ currentYear }}
                  </span>
                  <button @click="nextMonth" class="p-1 hover:bg-slate-100 dark:hover:bg-dark-900 rounded transition-colors">
                    <ChevronDown class="w-4 h-4 -rotate-90 text-slate-600 dark:text-slate-400" />
                  </button>
                </div>

                <div class="grid grid-cols-7 gap-1 mb-2">
                  <div v-for="day in weekDayLabels" :key="day" 
                    class="text-center text-xs font-semibold text-slate-400 py-1">
                    {{ day }}
                  </div>
                </div>

                <div class="grid grid-cols-7 gap-2">
                  <div v-for="(day, idx) in calendarDays" :key="idx"
                    @click="selectDate(day)"
                    :class="[
                      'aspect-square flex items-center justify-center text-sm rounded-lg cursor-pointer transition-colors',
                      day.isCurrentMonth ? 'text-slate-900 dark:text-white' : 'text-slate-300 dark:text-slate-600',
                      day.isToday ? 'font-bold ring-2 ring-primary-500' : '',
                      day.isSelected ? 'bg-primary-500 text-white font-bold' : '',
                      day.isInRange ? 'bg-primary-100 dark:bg-primary-900/20 text-primary-700 dark:text-primary-300' : '',
                      !day.isSelected && !day.isInRange && day.isCurrentMonth ? 'hover:bg-slate-100 dark:hover:bg-dark-900' : ''
                    ]"
                  >
                    {{ day.date }}
                  </div>
                </div>
              </div>

            </div>
          </div>

          <div class="hidden bg-white dark:bg-dark-800 rounded-2xl border border-slate-100 dark:border-dark-700 shadow-sm p-6">
            <div class="flex items-center justify-between gap-4 mb-4">
              <div>
                <h3 class="font-bold text-lg text-slate-900 dark:text-white">{{ t('dashboard.latest_serial_ticket') }}</h3>
                <p class="text-xs text-slate-400 mt-1">{{ t('dashboard.click_item_serial_history') }}</p>
              </div>
              <button
                type="button"
                class="text-xs font-semibold text-primary-600 hover:text-primary-700"
                @click="router.push('/pos/history')"
              >
                {{ t('dashboard.view_history') }}
              </button>
            </div>

            <div v-if="latestSerialPerProduct.length" class="space-y-3">
              <button
                v-for="serialItem in latestSerialPerProduct"
                :key="serialItem.product_id"
                type="button"
                @click="openSerialTicketDetail(serialItem)"
                class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-left transition-colors hover:border-primary-300 hover:bg-primary-50 dark:border-dark-700 dark:bg-dark-900 dark:hover:border-primary-700 dark:hover:bg-primary-900/10"
              >
                <div class="flex items-start justify-between gap-3">
                  <div class="min-w-0">
                    <p class="truncate text-sm font-semibold text-slate-900 dark:text-white">{{ serialItem.product_name }}</p>
                    <p class="truncate text-xs text-slate-500">{{ serialItem.invoice_no }} Ã¢â‚¬Â¢ {{ serialItem.customer_name || t('dashboard.general_customer') }}</p>
                    <p class="mt-1 font-mono text-sm font-bold text-primary-600 dark:text-primary-400">{{ serialItem.current_serial_number }}</p>
                  </div>
                  <div class="shrink-0 text-right">
                    <p class="text-xs font-semibold text-slate-400">{{ formatDateTime(serialItem.created_at) }}</p>
                    <p class="mt-2 text-[11px] font-bold uppercase tracking-wider text-primary-600 dark:text-primary-400">{{ t('dashboard.view_serial_history') }}</p>
                  </div>
                </div>
              </button>
            </div>
            <div v-else class="rounded-xl bg-slate-50 px-4 py-8 text-center text-sm text-slate-400 dark:bg-dark-900">
              Belum ada serial ticket terbaru.
            </div>
          </div>
          </div>
        </div>
    </div> <!-- Close md:col-span-8 -->
    </div> <!-- Close grid-cols-12 wrapper -->

    <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 mt-8">
      <div class="xl:col-span-4">
        <div class="bg-white dark:bg-dark-800 rounded-2xl border border-slate-100 dark:border-dark-700 shadow-sm p-6 h-full">
          <div class="flex items-center justify-between gap-4 mb-4">
            <div>
              <h3 class="font-bold text-lg text-slate-900 dark:text-white">{{ t('dashboard.latest_serial_ticket') }}</h3>
              <p class="text-xs text-slate-400 mt-1">{{ t('dashboard.click_item_serial_history') }}</p>
            </div>
            <button
              type="button"
              class="text-xs font-semibold text-primary-600 hover:text-primary-700"
              @click="router.push('/pos/history')"
            >
              {{ t('dashboard.view_history') }}
            </button>
          </div>

          <div v-if="latestSerialPerProduct.length" class="space-y-3">
            <button
              v-for="serialItem in latestSerialPerProduct"
              :key="serialItem.product_id"
              type="button"
              @click="openSerialTicketDetail(serialItem)"
              class="w-full rounded-xl border border-slate-200 bg-slate-50 px-4 py-3 text-left transition-colors hover:border-primary-300 hover:bg-primary-50 dark:border-dark-700 dark:bg-dark-900 dark:hover:border-primary-700 dark:hover:bg-primary-900/10"
            >
              <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                  <p class="truncate text-sm font-semibold text-slate-900 dark:text-white">{{ serialItem.product_name }}</p>
                  <p class="truncate text-xs text-slate-500">{{ serialItem.invoice_no }} Ã¢â‚¬Â¢ {{ serialItem.customer_name || t('dashboard.general_customer') }}</p>
                  <p class="mt-1 font-mono text-sm font-bold text-primary-600 dark:text-primary-400">{{ serialItem.current_serial_number }}</p>
                </div>
                <div class="shrink-0 text-right">
                  <p class="text-xs font-semibold text-slate-400">{{ formatDateTime(serialItem.created_at) }}</p>
                  <p class="mt-2 text-[11px] font-bold uppercase tracking-wider text-primary-600 dark:text-primary-400">{{ t('dashboard.view_serial_history') }}</p>
                </div>
              </div>
            </button>
          </div>
          <div v-else class="rounded-xl bg-slate-50 px-4 py-8 text-center text-sm text-slate-400 dark:bg-dark-900">
            Belum ada serial ticket terbaru.
          </div>
        </div>
      </div>

      <div class="xl:col-span-8">
        <div class="bg-white dark:bg-dark-800 rounded-2xl border border-slate-100 dark:border-dark-700 shadow-sm p-6">
          <div class="flex justify-between items-start mb-6">
            <div>
              <h3 class="font-bold text-lg text-slate-900 dark:text-white">{{ t('dashboard.revenue_expense_comparison') }}</h3>
              <p class="text-xs text-slate-400 mt-1">{{ t('dashboard.daily_chart_selected_period') }}</p>
            </div>
            <div class="px-3 py-1.5 bg-primary-50 dark:bg-primary-900/10 border border-primary-100 dark:border-primary-900/30 rounded-lg">
              <p class="text-xs font-semibold text-primary-600 dark:text-primary-400">
                {{ formatDate(chartStartDate) }} - {{ formatDate(chartEndDate) }}
              </p>
            </div>
          </div>

          <div class="w-full h-[360px]">
            <ClientOnly>
              <template v-if="pending">
                <div class="h-full flex items-center justify-center bg-slate-50 dark:bg-dark-900 rounded-xl animate-pulse">
                  <LoadingIcon class="w-8 h-8 text-slate-300 animate-spin" />
                </div>
              </template>
              <template v-else-if="data?.chartRevExpLabels && data.chartRevExpLabels.length > 0">
                <apexchart type="bar" height="360" :options="chartOptions" :series="chartSeries"></apexchart>
              </template>
              <template v-else>
                <div class="h-full flex flex-col items-center justify-center bg-slate-50 dark:bg-dark-900 rounded-xl">
                  <p class="text-slate-400 text-sm">{{ t('dashboard.no_cashflow_data') }}</p>
                  <p class="text-slate-300 text-xs mt-1">{{ t('dashboard.record_transactions_to_see_trend') }}</p>
                </div>
              </template>
            </ClientOnly>
          </div>
        </div>
      </div>
    </div>

    <!-- Empty State for No Access -->
    </div>
    <div v-if="!hasDashboardAccess" class="flex flex-col items-center justify-center min-h-[50vh] text-center p-8 bg-white dark:bg-dark-800 rounded-3xl border border-dashed border-slate-200 dark:border-dark-700 animate-fade-in-up">
      <div class="w-20 h-20 bg-primary-50 dark:bg-primary-900/20 text-primary-600 rounded-full flex items-center justify-center mb-6">
        <ShieldCheck class="w-10 h-10" />
      </div>
      <h2 class="text-2xl font-bold text-slate-900 dark:text-white mb-2">{{ t('dashboard.no_access_title') }}</h2>
      <p class="text-slate-500 max-w-md mx-auto">
        {{ t('dashboard.no_access_subtitle') }}
      </p>
    </div>

  </div>

</template>

<script setup>
const { withApi } = useAppPath()
import { 
  Plus, 
  Wallet,
  TrendingUp,
  TrendingDown,
  Activity,
  LayoutDashboard,
  ChevronDown,
  AlertCircle,
  CheckCircle2,
  FileText,
  BookCopy,
  ArrowRight,
  ArrowDownLeft,
  ArrowUpRight,
  ShieldCheck, // New Icon
  Loader2 as LoadingIcon,
  ShoppingCart
} from 'lucide-vue-next'
import Swal from 'sweetalert2'

// Import global date helpers
import { toLocalDateString, formatDateDisplay, formatCurrency as formatCurrencyUtil } from '~/utils/dateHelpers'

const router = useRouter()
const { locale, t } = useLocale()
const localeCode = computed(() => locale.value === 'en' ? 'en-US' : 'id-ID')

// Backend Toggle Logic
// Otomatis pilih PHP jika tidak dijalankan di port 3000 (berarti di hosting/Apache)
const backendMode = ref('node')
const hasDashboardAccess = ref(false)

onMounted(() => {
  if (window.location.port !== '3000') {
    backendMode.value = 'php'
  }

  // CHECK PERMISSION (Show/Hide Content)
  const checkAccess = async () => {
    try {
        const storedUser = sessionStorage.getItem('user_info') || localStorage.getItem('user_info')
        let perms = []
        
        // 1. Try to get from session storage first
        const storedPerms = sessionStorage.getItem('permissions') || localStorage.getItem('permissions')
        if (storedPerms) perms = JSON.parse(storedPerms)

        if (storedUser) {
            const user = JSON.parse(storedUser)
            const role = (user.role || '').toLowerCase()
            const username = (user.username || '').toLowerCase()
            
            const isAdmin = role === 'admin' || username === 'admin'

            // 2. FETCH FRESH PERMISSIONS (Double Check)
            // Race condition fix: Layout might be fetching, but we need to be sure here too
            // Only fetch if not admin
            if (!isAdmin) {
                const apiBase = (window.location.hostname === 'localhost' && window.location.port === '3000') ? 'http://localhost/Zynero_Vue/api-php' : withApi('')
                const userId = user.id || user.user_id
                if (userId) {
                    try {
                        const res = await fetch(`${apiBase}/get_user_permissions.php?user_id=${userId}`)
                        if (res.ok) {
                            const freshPerms = await res.json()
                            if (Array.isArray(freshPerms)) {
                                perms = freshPerms
                                // Update Storage to be in sync
                                sessionStorage.setItem('permissions', JSON.stringify(perms))
                            }
                        }
                    } catch (err) {
                        console.warn('Dashboard perms fetch failed, using stored', err)
                    }
                }
            }
            
            // DEBUG LOG
            console.log('Dashboard Access Logic:', { 
                role, isAdmin, hasMenuDashboard: perms.includes('menu_dashboard'), perms 
            })
            
            if (isAdmin || (Array.isArray(perms) && perms.includes('menu_dashboard'))) {
                hasDashboardAccess.value = true
            } else {
                hasDashboardAccess.value = false
            }
        }
    } catch (e) {
        console.error('Permission check error', e)
    }
  }

  checkAccess()
})

// Date filters for chart
const today = new Date(new Date().toLocaleString('en-US', { timeZone: 'Asia/Makassar' }))
const firstDayOfMonth = new Date(today.getFullYear(), today.getMonth(), 1)
const chartStartDate = ref(toLocalDateString(firstDayOfMonth))
const chartEndDate = ref(toLocalDateString(today))

// Calendar state
const calendarMonth = ref(today.getMonth())
const calendarYear = ref(today.getFullYear())

const currentMonthName = computed(() => {
  return new Date(calendarYear.value, calendarMonth.value).toLocaleDateString(localeCode.value, { month: 'long' })
})

const currentYear = computed(() => calendarYear.value)
const weekDayLabels = computed(() => locale.value === 'en' ? ['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa'] : ['Mg', 'Sn', 'Sl', 'Rb', 'Km', 'Jm', 'Sb'])

// Generate calendar days
const calendarDays = computed(() => {
  const year = calendarYear.value
  const month = calendarMonth.value
  const firstDay = new Date(year, month, 1)
  const lastDay = new Date(year, month + 1, 0)
  const prevLastDay = new Date(year, month, 0)
  
  const firstDayOfWeek = firstDay.getDay()
  const daysInMonth = lastDay.getDate()
  const daysInPrevMonth = prevLastDay.getDate()
  
  const days = []
  
  // Previous month days
  for (let i = firstDayOfWeek - 1; i >= 0; i--) {
    const date = daysInPrevMonth - i
    const fullDate = new Date(year, month - 1, date)
    days.push({
      date,
      fullDate: toLocalDateString(fullDate),
      isCurrentMonth: false,
      isToday: false,
      isSelected: false,
      isInRange: false
    })
  }
  
  // Current month days
  const todayStr = toLocalDateString(new Date())
  for (let date = 1; date <= daysInMonth; date++) {
    const fullDate = new Date(year, month, date)
    const dateStr = toLocalDateString(fullDate)
    const isSelected = dateStr === chartStartDate.value || dateStr === chartEndDate.value
    const isInRange = dateStr > chartStartDate.value && dateStr < chartEndDate.value
    
    days.push({
      date,
      fullDate: dateStr,
      isCurrentMonth: true,
      isToday: dateStr === todayStr,
      isSelected,
      isInRange
    })
  }
  
  // Next month days to fill the grid
  const remainingDays = 42 - days.length
  for (let date = 1; date <= remainingDays; date++) {
    const fullDate = new Date(year, month + 1, date)
    days.push({
      date,
      fullDate: toLocalDateString(fullDate),
      isCurrentMonth: false,
      isToday: false,
      isSelected: false,
      isInRange: false
    })
  }
  
  return days
})

// Calendar navigation
const prevMonth = () => {
  if (calendarMonth.value === 0) {
    calendarMonth.value = 11
    calendarYear.value--
  } else {
    calendarMonth.value--
  }
}

const nextMonth = () => {
  if (calendarMonth.value === 11) {
    calendarMonth.value = 0
    calendarYear.value++
  } else {
    calendarMonth.value++
  }
}

// State untuk melacak langkah seleksi (jika true, berarti user sedang memilih tanggal akhir)
const isSelectingEnd = ref(false)

// Date selection
const selectDate = (day) => {
  if (!day.isCurrentMonth) {
    if (day.date > 15) {
      prevMonth()
    } else {
      nextMonth()
    }
    return
  }
  
  const clickedDate = day.fullDate
  
  if (!isSelectingEnd.value) {
    // KLIK PERTAMA: Set Start Date
    chartStartDate.value = clickedDate
    chartEndDate.value = clickedDate
    isSelectingEnd.value = true // Tandai kita menunggu klik kedua
  } else {
    // KLIK KEDUA: Set End Date (Finalisasi Range)
    if (clickedDate < chartStartDate.value) {
      // Jika user klik tanggal yang lebih lampau dari start, otomatis tukar
      chartEndDate.value = chartStartDate.value
      chartStartDate.value = clickedDate
    } else {
      chartEndDate.value = clickedDate
    }
    isSelectingEnd.value = false // Reset langkah, klik berikutnya akan mulai range baru
  }
}

const resetToThisMonth = () => {
  setThisMonth()
  calendarMonth.value = today.getMonth()
  calendarYear.value = today.getFullYear()
}

// Date preset functions
const setToday = () => {
  const todayStr = toLocalDateString(new Date())
  chartStartDate.value = todayStr
  chartEndDate.value = todayStr
  isSelectingEnd.value = false // Reset selection state
}

const setThisWeek = () => {
  const now = new Date()
  const dayOfWeek = now.getDay()
  const monday = new Date(now)
  monday.setDate(now.getDate() - (dayOfWeek === 0 ? 6 : dayOfWeek - 1))
  const sunday = new Date(monday)
  sunday.setDate(monday.getDate() + 6)
  
  chartStartDate.value = toLocalDateString(monday)
  chartEndDate.value = toLocalDateString(sunday)
  isSelectingEnd.value = false // Reset selection state
}

const setThisMonth = () => {
  const now = new Date()
  const firstDay = new Date(now.getFullYear(), now.getMonth(), 1)
  const lastDay = new Date(now.getFullYear(), now.getMonth() + 1, 0)
  
  chartStartDate.value = toLocalDateString(firstDay)
  chartEndDate.value = toLocalDateString(lastDay)
  isSelectingEnd.value = false // Reset selection state
}

// Use global formatDate helper
const formatDate = formatDateDisplay
const formatDateTime = (date) => new Date(date).toLocaleString(localeCode.value, {
  day: 'numeric',
  month: 'short',
  year: 'numeric',
  hour: '2-digit',
  minute: '2-digit'
})
const formatSerialFromState = (serialState) => {
  if (!serialState) return '-'

  const prefix = String(serialState.ticket_prefix || '')
  const startNo = Math.max(1, Number(serialState.ticket_start_no || 1))
  const lastNoRaw = serialState.ticket_last_no

  if (lastNoRaw === null || lastNoRaw === undefined || lastNoRaw === '') {
    return `${prefix}${String(startNo).padStart(4, '0')}`
  }

  const lastNo = Number(lastNoRaw)
  if (!Number.isFinite(lastNo)) return `${prefix}${String(startNo).padStart(4, '0')}`

  const currentNo = Math.max(startNo, lastNo + 1)
  return `${prefix}${String(currentNo).padStart(4, '0')}`
}

const getNextSerialNumber = (serialNumber) => {
  const currentValue = String(serialNumber || '').trim()
  if (!currentValue) return '-'

  const numericMatch = currentValue.match(/(\d+)$/)
  if (!numericMatch) return currentValue

  const numericPart = numericMatch[1]
  const prefix = currentValue.slice(0, -numericPart.length)
  const incrementedValue = String(Number(numericPart) + 1).padStart(numericPart.length, '0')

  return `${prefix}${incrementedValue}`
}

// Fetch Data with date filters
const apiUrl = computed(() => {
  const params = new URLSearchParams({
    start_date: chartStartDate.value,
    end_date: chartEndDate.value
  })
  
  const isLocal = typeof window !== 'undefined' && window.location.hostname === 'localhost'
  const port = typeof window !== 'undefined' ? window.location.port : ''
  const apiBase = (isLocal && port === '3000') ? 'http://localhost/Zynero_Vue/api-php' : withApi('')
  const endpoint = `${apiBase}/dashboard.php`
  return `${endpoint}?${params.toString()}`
})

const { data, pending, refresh } = await useAsyncData('dashboard', () => $fetch(apiUrl.value), {
  watch: [apiUrl] // Otomatis refresh jika apiUrl berubah
})

console.log(data.value);


// Refetch when backend or date changes
watch(backendMode, () => {
  refresh()
})

watch([chartStartDate, chartEndDate], () => {
  refresh()
})

// Use global formatCurrency helper
const formatCurrency = formatCurrencyUtil

const navigateToActivity = (act) => {
  if (act.link === 'journal') {
    router.push(`/finance/journal/create?id=${act.ref_id || ''}`) // Need ID in API, but using string ref for list
  } else {
    router.push('/finance/cash-transaction')
  }
}

const openSerialTicketDetail = async (ticket) => {
  try {
    const rows = Array.isArray(data.value?.recentSerialTickets) ? data.value.recentSerialTickets : []
    const serialState = serialProductStateMap.value.get(Number(ticket.product_id))
    const historyRows = rows
      .filter(row => Number(row.product_id) === Number(ticket.product_id))
      .sort((a, b) => new Date(b.created_at || 0).getTime() - new Date(a.created_at || 0).getTime())

    const historyHtml = historyRows
      .map(row => `
        <div style="padding:12px 0;border-top:1px solid #e2e8f0;">
          <div style="display:flex;justify-content:space-between;gap:12px;align-items:start;">
            <div style="min-width:0;">
              <div style="font-family:monospace;font-size:14px;font-weight:700;color:#0284c7;">${row.serial_number}</div>
              <div style="margin-top:4px;font-size:12px;color:#64748b;">${row.invoice_no} Ã¢â‚¬Â¢ ${row.customer_name || t('dashboard.general_customer')}</div>
            </div>
            <div style="flex-shrink:0;font-size:12px;font-weight:600;color:#94a3b8;">${formatDateTime(row.created_at)}</div>
          </div>
        </div>
      `)
      .join('')

    await Swal.fire({
      title: ticket.product_name || t('dashboard.serial_history_title'),
      width: 760,
      html: `
        <div style="text-align:left;font-size:14px;color:#475569;">
          <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;padding:12px 0;">
            <div>
              <div style="font-size:11px;text-transform:uppercase;color:#94a3b8;">${t('dashboard.item')}</div>
              <div style="font-weight:600;color:#0f172a;">${ticket.product_name || '-'}</div>
            </div>
            <div>
              <div style="font-size:11px;text-transform:uppercase;color:#94a3b8;">${t('dashboard.current_ticket')}</div>
              <div style="font-family:monospace;font-size:14px;font-weight:700;color:#0284c7;">${formatSerialFromState(serialState)}</div>
            </div>
          </div>
          <div style="padding-top:12px;">
            <div style="font-size:11px;text-transform:uppercase;color:#94a3b8;margin-bottom:8px;">${t('dashboard.serial_history_title')}</div>
            ${historyHtml || `<div style="color:#94a3b8;">${t('dashboard.no_serial_history')}</div>`}
          </div>
        </div>
      `,
      confirmButtonText: t('common.close')
    })
  } catch (e) {
    Swal.fire(t('pos.error_title'), e.message || t('dashboard.failed_load_serial_history'), 'error')
  }
}

const serialProductStateMap = computed(() => {
  const states = Array.isArray(data.value?.serialProductStates) ? data.value.serialProductStates : []
  return new Map(states.map(item => [Number(item.product_id), item]))
})

const latestSerialPerProduct = computed(() => {
  const rows = Array.isArray(data.value?.recentSerialTickets) ? data.value.recentSerialTickets : []
  const grouped = new Map()

  for (const row of rows) {
    const existingItem = grouped.get(row.product_id)
    const currentTime = new Date(row.created_at || 0).getTime()

    if (!existingItem) {
      grouped.set(row.product_id, {
        order_id: row.order_id,
        product_id: row.product_id,
        invoice_no: row.invoice_no,
        customer_name: row.customer_name,
        product_name: row.product_name,
        serial_number: row.serial_number,
        sequence_number: row.sequence_number,
        created_at: row.created_at
      })
    } else {
      const existingTime = new Date(existingItem.created_at || 0).getTime()

      if (currentTime > existingTime || (currentTime === existingTime && Number(row.sequence_number || 0) > Number(existingItem.sequence_number || 0))) {
        existingItem.order_id = row.order_id
        existingItem.invoice_no = row.invoice_no
        existingItem.customer_name = row.customer_name
        existingItem.product_name = row.product_name
        existingItem.serial_number = row.serial_number
        existingItem.sequence_number = row.sequence_number
        existingItem.created_at = row.created_at
      }
    }
  }

  return Array.from(grouped.values())
    .map(item => ({
      ...item,
      current_serial_number: formatSerialFromState(serialProductStateMap.value.get(Number(item.product_id)))
    }))
    .sort((a, b) => new Date(b.created_at || 0).getTime() - new Date(a.created_at || 0).getTime())
    .slice(0, 8)
})

// Chart Logic
const chartSeries = computed(() => {
  return [
    {
      name: t('dashboard.revenue_series'),
      data: data.value?.chartRevData || []
    },
    {
      name: t('dashboard.expense_series'),
      data: data.value?.chartExpData || []
    }
  ]
})

const chartOptions = computed(() => ({
    chart: {
      type: 'bar',
      toolbar: { show: false },
    },
    colors: ['#10b981', '#ef4444'], // Green and Red
    plotOptions: {
      bar: {
        borderRadius: 4,
        columnWidth: '55%',
      }
    },
    stroke: {
      show: true,
      width: 2,
      colors: ['transparent']
    },
    dataLabels: { enabled: false },
    grid: { 
      show: true,
      borderColor: '#e2e8f0',
      strokeDashArray: 4,
      xaxis: { lines: { show: false } },
      yaxis: { lines: { show: true } }
    },
    xaxis: {
      categories: data.value?.chartRevExpLabels?.map(d => formatDate(d)) || [],
      labels: { 
        show: true,
        rotate: -45,
        style: { fontSize: '10px', colors: '#94a3b8' }
      },
      axisBorder: { show: true, color: '#e2e8f0' },
      axisTicks: { show: true }
    },
    yaxis: { 
      labels: { 
        show: true,
        style: { colors: '#94a3b8' },
        formatter: (val) => formatCurrency(val)
      }
    },
    tooltip: { 
      theme: 'dark',
      y: { 
        formatter: (val) => formatCurrency(val)
      }
    }
}))
// Payment Chart Logic
const paymentChartSeries = computed(() => {
    return (data.value?.retail?.paymentMethods || []).map(pm => Number(pm.total))
})

const paymentChartOptions = computed(() => {
    return {
        chart: { type: 'donut' },
        labels: (data.value?.retail?.paymentMethods || []).map(pm => pm.name),
        colors: ['#6366f1', '#10b981', '#f59e0b', '#ef4444', '#8b5cf6'],
        dataLabels: { enabled: false },
        plotOptions: {
            pie: {
                donut: {
                    size: '65%',
                    labels: {
                        show: true,
                        total: {
                            show: true,
                            showAlways: true,
                            label: t('dashboard.total'),
                            fontSize: '12px',
                            fontWeight: 600,
                            color: '#64748b',
                            formatter: function (w) {
                                const total = w.globals.seriesTotals.reduce((a, b) => a + b, 0)
                                return formatCurrency(total) // Compact view?
                            }
                        },
                        value: {
                            offsetY: 0,
                            fontSize: '14px',
                            fontWeight: 700,
                        }
                    }
                }
            }
        },
        tooltip: {
            y: { formatter: (val) => formatCurrency(val) }
        },
        stroke: { show: false },
        legend: { show: false }
    }
})

const totalRevenue = computed(() => {
    return (data.value?.retail?.paymentMethods || []).reduce((acc, curr) => acc + Number(curr.total), 0)
})

// Add ShoppingCart icon import if missing in lines 369-386 (It was used in template)
</script>

