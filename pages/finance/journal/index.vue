<template>
  <div class="max-w-[1600px] mx-auto space-y-8 animate-fade-in">
    <!-- Header -->
    <div class="flex items-center justify-between mb-8">
      <div>
        <h1 class="text-3xl font-bold text-slate-900 dark:text-white mb-2">{{ t('journal_list.title') }}</h1>
        <p class="text-slate-500">{{ t('journal_list.subtitle') }}</p>
      </div>
      <NuxtLink to="/finance/journal/create" class="flex items-center gap-2 px-5 py-2.5 bg-primary-600 text-white font-medium rounded-xl shadow-lg shadow-primary-500/30 hover:bg-primary-500 transition-all hover:scale-105 active:scale-95">
        <Plus class="w-5 h-5" />
        {{ t('journal_list.new_journal') }}
      </NuxtLink>
    </div>

    <!-- Table Card -->
    <div class="bg-white dark:bg-dark-800 rounded-2xl border border-slate-200 dark:border-dark-700 shadow-sm overflow-hidden">
      
      <!-- Search & Filters -->
      <!-- Search & Filters -->
      <div class="p-4 border-b border-slate-100 dark:border-dark-700 grid grid-cols-1 md:grid-cols-6 gap-4">
        <div class="md:col-span-2 relative">
          <Search class="absolute left-3 top-2.5 w-5 h-5 text-slate-400" />
          <input v-model="search" type="text" :placeholder="t('journal_list.search_placeholder')" class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 dark:border-dark-600 bg-slate-50 dark:bg-dark-900 focus:outline-none focus:ring-2 focus:ring-primary-500/20">
        </div>

        <div>
          <input v-model="startDate" type="date" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-dark-600 bg-slate-50 dark:bg-dark-900 focus:outline-none focus:ring-2 focus:ring-primary-500/20" :title="t('journal_list.start_date')">
        </div>
        <div>
          <input v-model="endDate" type="date" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 dark:border-dark-600 bg-slate-50 dark:bg-dark-900 focus:outline-none focus:ring-2 focus:ring-primary-500/20" :title="t('journal_list.end_date')">
        </div>
        <div class="md:col-span-2 flex items-center justify-end">
          <button
            type="button"
            @click="resetAllFilters"
            class="w-full md:w-auto px-4 py-2.5 rounded-xl border border-slate-200 dark:border-dark-600 text-sm font-semibold text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-dark-900 transition-colors"
          >
            {{ t('journal_list.reset_filter') }}
          </button>
        </div>
      </div>

      <!-- Error State -->
      <div v-if="error" class="p-8 text-center text-red-500 bg-red-50 dark:bg-red-900/10">
        <p class="font-bold">{{ t('journal_list.error_loading') }}</p>
        <p class="text-sm">{{ error.data?.error || error.message }}</p>
        <button @click="fetchJournals" class="mt-4 px-4 py-2 bg-red-100 text-red-700 rounded-lg text-sm hover:bg-red-200">{{ t('journal_list.retry') }}</button>
      </div>

      <!-- Table -->
      <div v-else class="overflow-x-auto">
        <table class="w-full text-left text-sm text-slate-600 dark:text-slate-400">
          <thead class="bg-slate-50 dark:bg-dark-900 text-xs uppercase font-semibold text-slate-500 select-none border-b border-slate-200 dark:border-dark-700">
            <tr>
              <th @click="setSort('journal_number')" class="px-6 py-4 cursor-pointer hover:bg-slate-100 dark:hover:bg-dark-800 transition-colors group">
                <div class="flex items-center gap-1">
                  {{ t('journal_list.journal_number') }}
                  <ArrowUp v-if="sortKey === 'journal_number' && sortOrder === 'asc'" class="w-3 h-3 text-primary-600" />
                  <ArrowDown v-if="sortKey === 'journal_number' && sortOrder === 'desc'" class="w-3 h-3 text-primary-600" />
                </div>
              </th>
              <th @click="setSort('journal_date')" class="px-6 py-4 cursor-pointer hover:bg-slate-100 dark:hover:bg-dark-800 transition-colors group">
                <div class="flex items-center gap-1">
                  {{ t('journal_list.date') }}
                  <ArrowUp v-if="sortKey === 'journal_date' && sortOrder === 'asc'" class="w-3 h-3 text-primary-600" />
                  <ArrowDown v-if="sortKey === 'journal_date' && sortOrder === 'desc'" class="w-3 h-3 text-primary-600" />
                </div>
              </th>

              <th @click="setSort('description')" class="px-6 py-4 cursor-pointer hover:bg-slate-100 dark:hover:bg-dark-800 transition-colors group">
                <div class="flex items-center gap-1">
                  {{ t('journal_list.description') }}
                  <ArrowUp v-if="sortKey === 'description' && sortOrder === 'asc'" class="w-3 h-3 text-primary-600" />
                  <ArrowDown v-if="sortKey === 'description' && sortOrder === 'desc'" class="w-3 h-3 text-primary-600" />
                </div>
              </th>
              <th @click="setSort('total_debit')" class="px-6 py-4 text-right cursor-pointer hover:bg-slate-100 dark:hover:bg-dark-800 transition-colors group">
                <div class="flex items-center justify-end gap-1">
                  {{ t('journal_list.debit') }}
                  <ArrowUp v-if="sortKey === 'total_debit' && sortOrder === 'asc'" class="w-3 h-3 text-primary-600" />
                  <ArrowDown v-if="sortKey === 'total_debit' && sortOrder === 'desc'" class="w-3 h-3 text-primary-600" />
                </div>
              </th>
              <th @click="setSort('total_credit')" class="px-6 py-4 text-right cursor-pointer hover:bg-slate-100 dark:hover:bg-dark-800 transition-colors group">
                <div class="flex items-center justify-end gap-1">
                  {{ t('journal_list.credit') }}
                  <ArrowUp v-if="sortKey === 'total_credit' && sortOrder === 'asc'" class="w-3 h-3 text-primary-600" />
                  <ArrowDown v-if="sortKey === 'total_credit' && sortOrder === 'desc'" class="w-3 h-3 text-primary-600" />
                </div>
              </th>
              <th class="px-6 py-4 text-center relative">
                <div class="flex items-center justify-center gap-2">
                  <button @click="setSort('status')" class="flex items-center justify-center gap-1 cursor-pointer hover:text-slate-700 dark:hover:text-slate-200 transition-colors group" type="button">
                  {{ t('journal_list.status') }}
                  <ArrowUp v-if="sortKey === 'status' && sortOrder === 'asc'" class="w-3 h-3 text-primary-600" />
                  <ArrowDown v-if="sortKey === 'status' && sortOrder === 'desc'" class="w-3 h-3 text-primary-600" />
                  </button>
                  <button :ref="setFilterButtonRef('status')" type="button" @click.stop="toggleHeaderFilter('status')" class="rounded p-1 hover:bg-slate-200 dark:hover:bg-dark-700">
                    <Filter class="w-3.5 h-3.5" />
                  </button>
                </div>
              </th>
              <th class="px-6 py-4 text-right">{{ t('journal_list.actions') }}</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100 dark:divide-dark-700">
            <tr v-if="journals?.data?.length === 0" class="text-center">
              <td colspan="7" class="p-8 text-slate-400">{{ t('journal_list.no_entries') }}</td>
            </tr>
            <tr v-for="j in journals?.data" :key="j.journal_id" class="hover:bg-slate-50 dark:hover:bg-dark-700/50 transition-colors">
              <td class="px-6 py-4 font-bold text-primary-600 whitespace-nowrap">{{ j.journal_number }}</td>
              <td class="px-6 py-4 whitespace-nowrap font-mono text-slate-600 dark:text-slate-400">{{ formatDate(j.journal_date) }}</td>

              <td class="px-6 py-4 max-w-xs truncate whitespace-nowrap">{{ j.description || '-' }}</td>
              <td class="px-6 py-4 text-right font-mono whitespace-nowrap">{{ formatCurrency(j.total_debit) }}</td>
              <td class="px-6 py-4 text-right font-mono whitespace-nowrap">{{ formatCurrency(j.total_credit) }}</td>
              <td class="px-6 py-4 text-center whitespace-nowrap">
                <span 
                  class="px-2.5 py-1 rounded-full text-xs font-bold"
                  :class="{
                    'bg-amber-100 text-amber-700': j.status === 'draft',
                    'bg-green-100 text-green-700': j.status === 'posted',
                    'bg-blue-100 text-blue-700': j.status === 'pending',
                    'bg-red-100 text-red-700': j.status === 'void'
                  }"
                >{{ formatStatusLabel(j.status) }}</span>
              </td>
              <td class="px-6 py-4 text-right whitespace-nowrap">
                <NuxtLink :to="`/finance/journal/create?id=${j.journal_id}`" class="inline-flex p-1.5 text-slate-400 hover:text-primary-600 bg-white dark:bg-dark-800 border border-slate-200 dark:border-dark-700 rounded shadow-sm hover:shadow">
                  <Edit3 class="w-4 h-4" />
                </NuxtLink>
                <button 
                  v-if="j.status !== 'void'"
                  @click="confirmVoid(j.journal_id)"
                  class="ml-2 inline-flex p-1.5 text-slate-400 hover:text-red-500 bg-white dark:bg-dark-800 border border-slate-200 dark:border-dark-700 rounded shadow-sm hover:shadow"
                  :title="t('journal_list.void_journal')"
                >
                  <XCircle class="w-4 h-4" />
                </button>
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Pagination -->
      <div v-if="journals?.total > 0" class="bg-white dark:bg-dark-800 p-4 border-t border-slate-200 dark:border-dark-700 flex flex-col sm:flex-row items-center justify-between gap-4">
        
        <!-- Rows per page -->
        <div class="flex items-center gap-2 text-sm text-slate-500 dark:text-slate-400">
            <span>{{ t('journal_list.show') }}</span>
            <select v-model="limit" class="border border-slate-300 dark:border-dark-600 rounded px-2 py-1 bg-white dark:bg-dark-800 outline-none focus:ring-1 focus:ring-primary-500 transition-all">
                <option :value="5">5</option>
                <option :value="10">10</option>
                <option :value="20">20</option>
                <option :value="50">50</option>
                <option :value="100">100</option>
            </select>
            <span>{{ t('journal_list.entries') }}</span>
            <span class="ml-2 hidden sm:inline">
                {{ t('journal_list.showing', { start: ((page - 1) * limit) + 1, end: Math.min(page * limit, journals.total), total: journals.total }) }}
            </span>
        </div>

        <!-- Pagination Buttons -->
        <div class="flex items-center gap-2">
            <button 
                @click="page > 1 && page--" 
                :disabled="page === 1"
                class="px-3 py-1 text-sm rounded border border-slate-300 dark:border-dark-600 hover:bg-slate-50 dark:hover:bg-dark-700 disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
            >
                {{ t('journal_list.previous') }}
            </button>
            
            <div class="flex gap-1 hidden sm:flex">
                <button 
                    v-for="p in visiblePages" 
                    :key="p"
                    @click="page = p"
                    class="px-3 py-1 text-sm rounded border transition-colors"
                    :class="page === p ? 'bg-primary-600 text-white border-primary-600' : 'border-slate-300 dark:border-dark-600 hover:bg-slate-50 dark:hover:bg-dark-700'"
                >
                    {{ p }}
                </button>
            </div>
            
            <!-- Simple count for mobile if hidden -->
            <span class="sm:hidden text-sm text-slate-500">{{ t('journal_list.page_of', { page, total: journals.totalPages }) }}</span>

            <button 
                @click="page < journals.totalPages && page++" 
                :disabled="page >= journals.totalPages"
                class="px-3 py-1 text-sm rounded border border-slate-300 dark:border-dark-600 hover:bg-slate-50 dark:hover:bg-dark-700 disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
            >
                {{ t('journal_list.next') }}
            </button>
        </div>
      </div>
    </div>

    <Teleport to="body">
      <div
        v-if="openHeaderFilter"
        ref="headerFilterPanel"
        :style="filterPanelStyle"
        class="fixed z-[99999] rounded-xl border border-slate-200 bg-white p-3 text-left normal-case shadow-xl dark:border-dark-700 dark:bg-dark-800"
      >
        <template v-if="openHeaderFilter === 'status'">
          <p class="mb-2 text-[11px] font-bold uppercase tracking-wider text-slate-400">{{ t('journal_list.filter_status') }}</p>
          <label v-for="option in statusFilterOptions" :key="option.value" class="flex items-center gap-2 rounded-lg px-2 py-2 text-sm text-slate-600 hover:bg-slate-50 dark:text-slate-300 dark:hover:bg-dark-700">
            <input :checked="selectedStatuses.includes(option.value)" type="checkbox" class="rounded border-slate-300 text-primary-600 focus:ring-primary-500" @change="toggleStatusFilter(option.value)">
            <span>{{ option.label }}</span>
          </label>
          <button type="button" class="mt-2 text-xs font-semibold text-primary-600" @click="resetStatusFilter">{{ t('journal_list.reset') }}</button>
        </template>
      </div>
    </Teleport>
  </div>
</template>

<script setup>
const { withApi } = useAppPath()
import { ref, computed, watch, onMounted, onBeforeUnmount, nextTick } from 'vue'
import { Plus, Search, Edit3, XCircle, ArrowUp, ArrowDown, Filter } from 'lucide-vue-next'
import { refDebounced } from '@vueuse/core'
import Swal from 'sweetalert2'
const { locale, t } = useLocale()

const page = ref(1)
const limit = ref(10)
const sortKey = ref('journal_date')
const sortOrder = ref('desc')
const search = ref('')
const today = new Date().toLocaleDateString('sv-SE', { timeZone: 'Asia/Makassar' })
const startDate = ref(today)
const endDate = ref(today)
const error = ref(null)
const openHeaderFilter = ref(null)
const selectedStatuses = ref(['posted', 'void'])
const headerFilterPanel = ref(null)
const filterPanelStyle = ref({})
const filterButtonRefs = ref({})

const statusFilterOptions = computed(() => [
  { label: t('journal_list.posted'), value: 'posted' },
  { label: t('journal_list.void'), value: 'void' }
])

const confirmVoid = async (id) => {
  const result = await Swal.fire({
    title: t('journal_list.void_title'),
    text: t('journal_list.void_text'),
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#d33',
    cancelButtonColor: '#3085d6',
    confirmButtonText: t('journal_list.void_confirm')
  })

  if (result.isConfirmed) {
    try {
      const isLocal = typeof window !== 'undefined' && window.location.hostname === 'localhost'
      const port = typeof window !== 'undefined' ? window.location.port : ''
      const apiBase = (isLocal && port === '3000') ? 'http://localhost/Zynero_Vue/api-php' : withApi('')

      await $fetch(`${apiBase}/finance_journal.php`, {
        method: 'DELETE',
        body: { journal_id: id }
      })
      Swal.fire(t('journal_list.void_success_title'), t('journal_list.void_success_text'), 'success')
      fetchJournals()
    } catch (e) {
      Swal.fire(t('pos.error_title'), e.message || t('journal_list.void_failed'), 'error')
    }
  }
}

const searchDebounced = refDebounced(search, 500)

const journals = useState('journal-list', () => ({ data: [], total: 0, page: 1, totalPages: 1 }))

const { branchId, initBranch, setBranch } = useCurrentBranch()

const filterBranch = computed({
  get: () => branchId.value,
  set: (val) => setBranch(val)
})

const fetchJournals = async () => {
  try {
    error.value = null
    const isLocal = typeof window !== 'undefined' && window.location.hostname === 'localhost'
    const port = typeof window !== 'undefined' ? window.location.port : ''
    const apiBase = (isLocal && port === '3000') ? 'http://localhost/Zynero_Vue/api-php' : withApi('')

    const result = await $fetch(`${apiBase}/finance_journal.php`, {
      query: { 
        page: page.value, 
        limit: limit.value, 
        search: searchDebounced.value,
        startDate: startDate.value,
        endDate: endDate.value,
        branch_id: branchId.value,
        statuses: selectedStatuses.value.join(','),
        sortKey: sortKey.value,
        sortOrder: sortOrder.value
      }
    })
    journals.value = result
  } catch (e) {
    error.value = e
  }
}

watch([page, limit, searchDebounced, startDate, endDate, branchId, sortKey, sortOrder, selectedStatuses], () => fetchJournals())
watch([searchDebounced, startDate, endDate, selectedStatuses], () => { page.value = 1 })

onMounted(() => {
  document.addEventListener('click', handleDocumentClick, true)
  window.addEventListener('resize', handleViewportChange)
  window.addEventListener('scroll', handleViewportChange, true)
  initBranch()
  if (!journals.value?.data?.length || branchId.value) {
    fetchJournals()
  }
})

onBeforeUnmount(() => {
  document.removeEventListener('click', handleDocumentClick, true)
  window.removeEventListener('resize', handleViewportChange)
  window.removeEventListener('scroll', handleViewportChange, true)
})

const formatDate = (d) => {
  if (!d) return '-'
  return new Date(d).toLocaleDateString('id-ID', { day: '2-digit', month: 'short', year: 'numeric' })
}

const formatCurrency = (val) => {
  return Number(val || 0).toLocaleString('id-ID', { minimumFractionDigits: 0 })
}

const visiblePages = computed(() => {
    let pages = []
    const total = journals.value?.totalPages || 1
    let startPage = Math.max(1, page.value - 2)
    let endPage = Math.min(total, startPage + 4)
    
    if (endPage - startPage < 4) {
        startPage = Math.max(1, endPage - 4)
    }
    
    for (let i = startPage; i <= endPage; i++) {
        pages.push(i)
    }
    return pages
})

const setSort = (key) => {
    if (sortKey.value === key) {
        sortOrder.value = sortOrder.value === 'asc' ? 'desc' : 'asc'
    } else {
        sortKey.value = key
        sortOrder.value = 'asc'
    }
}

const setFilterButtonRef = (filterName) => (el) => {
  if (el) {
    filterButtonRefs.value[filterName] = el
  }
}

const updateFilterPanelPosition = () => {
  if (!openHeaderFilter.value) return

  const button = filterButtonRefs.value[openHeaderFilter.value]
  if (!button) return

  const rect = button.getBoundingClientRect()
  const panelWidth = 192
  const left = Math.max(12, Math.min(window.innerWidth - panelWidth - 12, rect.right - panelWidth))

  filterPanelStyle.value = {
    top: `${rect.bottom + 8}px`,
    left: `${left}px`,
    width: `${panelWidth}px`
  }
}

const toggleHeaderFilter = (filterName) => {
  openHeaderFilter.value = openHeaderFilter.value === filterName ? null : filterName
  if (openHeaderFilter.value) {
    nextTick(updateFilterPanelPosition)
  }
}

const handleViewportChange = () => {
  if (openHeaderFilter.value) {
    updateFilterPanelPosition()
  }
}

const handleDocumentClick = (event) => {
  if (!openHeaderFilter.value) return

  const activeButton = filterButtonRefs.value[openHeaderFilter.value]
  const clickedInsideButton = activeButton?.contains(event.target)
  const clickedInsidePanel = headerFilterPanel.value?.contains(event.target)

  if (!clickedInsideButton && !clickedInsidePanel) {
    openHeaderFilter.value = null
  }
}

const toggleStatusFilter = (value) => {
  selectedStatuses.value = selectedStatuses.value.includes(value)
    ? selectedStatuses.value.filter(item => item !== value)
    : [...selectedStatuses.value, value]
}

const resetStatusFilter = () => {
  selectedStatuses.value = statusFilterOptions.value.map(option => option.value)
}

const resetAllFilters = () => {
  search.value = ''
  startDate.value = today
  endDate.value = today
  selectedStatuses.value = statusFilterOptions.value.map(option => option.value)
  sortKey.value = 'journal_date'
  sortOrder.value = 'desc'
  page.value = 1
  openHeaderFilter.value = null
}
</script>

