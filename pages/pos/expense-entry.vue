<template>
  <div class="-m-6 grid min-h-[calc(100vh-4rem)] grid-cols-1 overflow-hidden bg-slate-100 dark:bg-dark-900 lg:grid-cols-[minmax(0,1fr)_22rem] xl:grid-cols-[minmax(0,1fr)_25rem]">
    <div class="border-b border-slate-200 bg-white px-4 py-3 shadow-sm dark:border-dark-700 dark:bg-dark-800 lg:hidden">
      <div class="grid grid-cols-2 gap-2 rounded-2xl bg-slate-100 p-1 dark:bg-dark-900">
        <button
          type="button"
          @click="mobileView = 'coa'"
          class="rounded-xl px-4 py-2.5 text-sm font-semibold transition"
          :class="mobileView === 'coa' ? 'bg-white text-slate-900 shadow-sm dark:bg-dark-800 dark:text-white' : 'text-slate-500'"
        >
          {{ t('expense_entry.coa') }}
        </button>
        <button
          type="button"
          @click="mobileView = 'order'"
          class="rounded-xl px-4 py-2.5 text-sm font-semibold transition"
          :class="mobileView === 'order' ? 'bg-white text-slate-900 shadow-sm dark:bg-dark-800 dark:text-white' : 'text-slate-500'"
        >
          {{ t('expense_entry.current_order') }}
        </button>
      </div>
    </div>

    <div
      class="flex min-h-0 min-w-0 flex-col border-b border-slate-200 dark:border-dark-700 xl:border-b-0 xl:border-r"
      :class="mobileView === 'order' ? 'hidden lg:flex' : 'flex'"
    >
      <div class="z-10 border-b border-slate-200 bg-white p-4 shadow-sm dark:border-dark-700 dark:bg-dark-800 sm:p-5 lg:p-6">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
          <div class="min-w-0 max-w-2xl">
            <h1 class="text-2xl font-bold text-slate-900 dark:text-white">{{ t('expense_entry.title') }}</h1>
          </div>
          <div class="relative w-full lg:max-w-md">
          <Search class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400" />
          <input
            v-model="searchQuery"
            type="text"
            :placeholder="t('expense_entry.search_placeholder')"
            class="w-full rounded-xl border border-slate-200 bg-slate-50 py-3 pl-10 pr-4 text-base outline-none transition focus:border-red-500 focus:ring-2 focus:ring-red-500/20 dark:border-dark-700 dark:bg-dark-900 sm:text-sm"
          />
          </div>
        </div>

      </div>

      <div class="min-h-0 flex-1 overflow-y-auto p-4 scrollbar-thin sm:p-5 lg:p-6">
        <div v-if="loading" class="flex justify-center py-20">
          <div class="h-10 w-10 animate-spin rounded-full border-4 border-red-500 border-t-transparent"></div>
        </div>

        <div v-else class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-3">
          <button
            v-for="account in filteredExpenseAccounts"
            :key="account.coa_id"
            type="button"
            @click="addExpense(account)"
            class="group relative overflow-hidden rounded-2xl border border-slate-200 bg-white p-4 text-left transition-all hover:-translate-y-0.5 hover:shadow-lg hover:ring-2 hover:ring-red-500/30 dark:border-dark-700 dark:bg-dark-800"
          >
            <p class="text-xs font-semibold uppercase tracking-[0.18em] text-slate-400">{{ account.coa_code }}</p>
            <h3 class="mt-2 line-clamp-2 text-sm font-bold leading-6 text-slate-800 dark:text-white sm:text-base">{{ account.coa_name }}</h3>
           
            <div
              v-if="isSelected(account.coa_id)"
              class="absolute right-3 top-3 flex h-6 w-6 items-center justify-center rounded-full bg-red-500 text-xs font-bold text-white shadow-md"
            >
              1
            </div>
          </button>
        </div>
      </div>
    </div>

    <div
      class="z-20 h-[calc(100vh-4rem)] min-h-0 flex-col border-l border-slate-200 bg-white shadow-xl dark:border-dark-700 dark:bg-dark-800"
      :class="mobileView === 'coa' ? 'hidden lg:flex' : 'flex'"
    >
      <div class="flex items-center justify-between border-b border-slate-100 p-4 dark:border-dark-700 sm:p-5">
        <h2 class="text-lg font-bold text-slate-900 dark:text-white">{{ t('expense_entry.current_order') }}</h2>
        <button v-if="cart.length" type="button" @click="clearCart" class="text-sm font-medium text-red-500 hover:text-red-600">
          {{ t('expense_entry.clear_all') }}
        </button>
      </div>

      <div class="space-y-3 overflow-y-auto p-4 scrollbar-thin" style="min-height: 120px; max-height: 40vh;">
        <div v-if="cart.length === 0" class="flex h-32 flex-col items-center justify-center text-slate-400 sm:h-40 xl:h-48">
          <div class="mb-3 flex h-16 w-16 items-center justify-center rounded-full bg-slate-100 dark:bg-dark-700">
            <TrendingDown class="h-7 w-7" />
          </div>
          <p>{{ t('expense_entry.empty') }}</p>
        </div>

        <div
          v-for="item in cart"
          :key="item.coa_id"
          class="rounded-xl border border-slate-100 bg-slate-50 p-3 dark:border-dark-700 dark:bg-dark-900"
        >
          <div class="mb-3 flex items-start justify-between gap-3">
            <div class="min-w-0 flex-1">
              <h4 class="text-sm font-bold text-slate-800 dark:text-white">{{ item.coa_name }}</h4>
              <p class="text-xs text-slate-500">{{ item.coa_code }}</p>
            </div>
            <button type="button" @click="removeExpense(item.coa_id)" class="rounded-full p-1 text-slate-400 transition hover:text-red-500">
              <Trash2 class="h-4 w-4" />
            </button>
          </div>

          <div class="space-y-2">
            <input
              v-model="item.description"
              type="text"
              :placeholder="t('expense_entry.note_placeholder')"
              class="w-full rounded-lg border border-slate-200 bg-white px-3 py-3 text-base outline-none transition focus:border-red-500 focus:ring-2 focus:ring-red-500/20 dark:border-dark-700 dark:bg-dark-800 sm:text-sm"
            />
            <input
              v-model.number="item.amount"
              type="number"
              min="0"
              step="1000"
              placeholder="0"
              class="w-full rounded-lg border border-slate-200 bg-white px-3 py-3 text-right text-base font-bold outline-none transition focus:border-red-500 focus:ring-2 focus:ring-red-500/20 dark:border-dark-700 dark:bg-dark-800"
            />
          </div>
        </div>
      </div>

      <div class="flex-1 overflow-y-auto border-t border-slate-200 dark:border-dark-700">
        <div class="space-y-1 border-b border-slate-100 bg-slate-50 px-4 py-3 text-sm dark:border-dark-700 dark:bg-dark-900">
          <div class="flex justify-between text-slate-500">
            <span>{{ t('expense_entry.total_item') }}</span>
            <span class="font-mono">{{ cart.length }}</span>
          </div>
          <div class="flex justify-between border-t border-slate-200 pt-1 text-xl font-extrabold dark:border-dark-700">
            <span>{{ t('expense_entry.total_expense') }}</span>
            <span class="text-red-600">{{ formatCurrency(totalAmount) }}</span>
          </div>
        </div>

        <div class="space-y-3 px-4 py-4">
          <div class="relative">
            <label class="absolute -top-2 left-2 z-10 bg-white px-1 text-[10px] text-slate-400 dark:bg-dark-800">{{ t('expense_entry.date_time') }}</label>
            <input
              v-model="transactionDate"
              type="datetime-local"
              class="w-full rounded-lg border border-slate-200 px-3 py-3 text-base outline-none focus:ring-2 focus:ring-red-500/20 dark:border-dark-700 dark:bg-dark-900 sm:text-sm"
            />
          </div>

          <div class="relative">
            <label class="absolute -top-2 left-2 z-10 bg-white px-1 text-[10px] text-slate-400 dark:bg-dark-800">{{ t('expense_entry.pay_from') }}</label>
            <select
              v-model="selectedCashCoaId"
              class="w-full rounded-lg border border-slate-200 bg-white px-3 py-3 text-base font-medium outline-none focus:ring-2 focus:ring-red-500/20 dark:border-dark-700 dark:bg-dark-900 sm:text-sm"
            >
              <option :value="null">{{ t('expense_entry.select_cash_bank') }}</option>
              <option v-for="account in cashAccounts" :key="account.coa_id" :value="account.coa_id">
                {{ account.coa_name }}
              </option>
            </select>
          </div>

          <div class="relative">
            <label class="absolute -top-2 left-2 z-10 bg-white px-1 text-[10px] text-slate-400 dark:bg-dark-800">{{ t('expense_entry.notes') }}</label>
            <textarea
              v-model="notes"
              rows="3"
              :placeholder="t('expense_entry.notes_placeholder')"
              class="w-full rounded-lg border border-slate-200 px-3 py-3 text-base outline-none focus:ring-2 focus:ring-red-500/20 dark:border-dark-700 dark:bg-dark-900 sm:text-sm"
            ></textarea>
          </div>
        </div>
      </div>

      <div class="shrink-0 border-t-2 border-slate-200 bg-white p-4 dark:border-dark-700 dark:bg-dark-800">
        <button
          type="button"
          @click="processExpense"
          :disabled="processing || totalAmount <= 0 || !selectedCashCoaId"
          class="flex w-full items-center justify-center gap-2 rounded-xl bg-red-600 py-4 text-base font-bold text-white shadow-lg shadow-red-500/20 transition-all hover:bg-red-500 active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-50 sm:text-lg"
        >
          <span v-if="processing" class="h-5 w-5 animate-spin rounded-full border-2 border-white border-t-transparent"></span>
          <span v-else>{{ t('expense_entry.post_expense', { amount: formatCurrency(totalAmount) }) }}</span>
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
const { withApi } = useAppPath()
import { ref, computed, onMounted } from 'vue'
import { Search, Trash2, TrendingDown } from 'lucide-vue-next'
import Swal from 'sweetalert2'
const { t } = useLocale()

const loading = ref(false)
const processing = ref(false)
const searchQuery = ref('')
const notes = ref('')
const expenseAccounts = ref([])
const cashAccounts = ref([])
const cart = ref([])
const selectedCashCoaId = ref(null)
const mobileView = ref('coa')

const { branchId, initBranch } = useCurrentBranch()

const getCurrentMakassarDateTime = () => {
  const makassarNow = new Date(new Date().toLocaleString('en-US', { timeZone: 'Asia/Makassar' }))
  const year = makassarNow.getFullYear()
  const month = String(makassarNow.getMonth() + 1).padStart(2, '0')
  const day = String(makassarNow.getDate()).padStart(2, '0')
  const hours = String(makassarNow.getHours()).padStart(2, '0')
  const minutes = String(makassarNow.getMinutes()).padStart(2, '0')

  return `${year}-${month}-${day}T${hours}:${minutes}`
}

const transactionDate = ref(getCurrentMakassarDateTime())

const isPostableAccount = (account) => {
  const value = account?.is_postable
  return value === true || value === 1 || value === '1'
}

const filteredExpenseAccounts = computed(() => {
  const keyword = searchQuery.value.trim().toLowerCase()
  if (!keyword) return expenseAccounts.value
  return expenseAccounts.value.filter(account =>
    (account.coa_name || '').toLowerCase().includes(keyword) ||
    (account.coa_code || '').toLowerCase().includes(keyword)
  )
})

const totalAmount = computed(() =>
  cart.value.reduce((sum, item) => sum + (Number(item.amount) || 0), 0)
)

const getApiBase = () => {
  const isLocal = typeof window !== 'undefined' && window.location.hostname === 'localhost'
  const port = typeof window !== 'undefined' ? window.location.port : ''
  return (isLocal && port === '3000') ? 'http://localhost/Zynero_Vue/api-php' : withApi('')
}

const isSelected = (coaId) => cart.value.some(item => item.coa_id === coaId)

const addExpense = (account) => {
  if (isSelected(account.coa_id)) return
  cart.value.push({
    coa_id: account.coa_id,
    coa_code: account.coa_code,
    coa_name: account.coa_name,
    amount: '',
    description: ''
  })
  mobileView.value = 'order'
}

const removeExpense = (coaId) => {
  cart.value = cart.value.filter(item => item.coa_id !== coaId)
}

const clearCart = () => {
  cart.value = []
}

const fetchAccounts = async () => {
  loading.value = true
  try {
    const res = await $fetch(`${getApiBase()}/finance_coa.php?limit=1000`)
    const rows = res.data || []

    expenseAccounts.value = rows.filter(account =>
      isPostableAccount(account) &&
      (account.account_class || '').toUpperCase() === 'EXPENSE'
    )

    cashAccounts.value = rows.filter(account => {
      if (!isPostableAccount(account)) return false
      if ((account.account_class || '').toUpperCase() !== 'ASSET') return false

      const name = (account.coa_name || '').toLowerCase()
      const code = (account.coa_code || '').toLowerCase()
      return name.includes('kas') || name.includes('bank') || name.includes('cash') || code.startsWith('1.1.01') || code.startsWith('1.1.03')
    })

    if (!selectedCashCoaId.value && cashAccounts.value.length > 0) {
      selectedCashCoaId.value = cashAccounts.value[0].coa_id
    }
  } catch (error) {
    console.error(error)
    Swal.fire(t('expense_entry.wait_title'), t('expense_entry.load_failed'), 'error')
  } finally {
    loading.value = false
  }
}

const processExpense = async () => {
  const validLines = cart.value
    .filter(item => Number(item.amount) > 0)
    .map(item => ({
      coa_id: item.coa_id,
      description: item.description || item.coa_name,
      amount: Number(item.amount)
    }))

  if (!selectedCashCoaId.value) {
    return Swal.fire(t('expense_entry.wait_title'), t('expense_entry.select_cash_account'), 'warning')
  }
  if (validLines.length === 0) {
    return Swal.fire(t('expense_entry.wait_title'), t('expense_entry.minimum_amount'), 'warning')
  }

  processing.value = true
  try {
    await $fetch(`${getApiBase()}/finance_cash_transaction.php`, {
      method: 'POST',
      body: {
        branch_id: branchId.value || 1,
        type: 'out',
        status: 'posted',
        date: transactionDate.value,
        cash_coa_id: selectedCashCoaId.value,
        description: notes.value ? `Expense Entry - ${notes.value}` : 'Expense Entry',
        lines: validLines
      }
    })

    await Swal.fire({
      icon: 'success',
      title: t('expense_entry.posted_title'),
      text: t('expense_entry.posted_text'),
      timer: 1500,
      showConfirmButton: false
    })

    cart.value = []
    notes.value = ''
    transactionDate.value = getCurrentMakassarDateTime()
  } catch (error) {
    Swal.fire(t('pos.error_title'), error.message || t('expense_entry.save_failed'), 'error')
  } finally {
    processing.value = false
  }
}

onMounted(async () => {
  initBranch()
  await fetchAccounts()
})
</script>



