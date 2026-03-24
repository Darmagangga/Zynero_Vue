<template>
  <div class="-m-6 flex min-h-[calc(100vh-4rem)] flex-col overflow-hidden bg-slate-100 dark:bg-dark-900 lg:h-[calc(100vh-4rem)] lg:flex-row">
    <div class="border-b border-slate-200 bg-white px-4 py-3 shadow-sm dark:border-dark-700 dark:bg-dark-800 lg:hidden">
      <div class="grid grid-cols-2 gap-2 rounded-2xl bg-slate-100 p-1 dark:bg-dark-900">
        <button
          type="button"
          @click="mobileView = 'products'"
          class="rounded-xl px-4 py-3 text-sm font-semibold transition"
          :class="mobileView === 'products' ? 'bg-white text-slate-900 shadow-sm dark:bg-dark-800 dark:text-white' : 'text-slate-500'"
        >
          {{ t('pos.products') }}
        </button>
        <button
          type="button"
          @click="mobileView = 'order'"
          class="rounded-xl px-4 py-3 text-sm font-semibold transition"
          :class="mobileView === 'order' ? 'bg-white text-slate-900 shadow-sm dark:bg-dark-800 dark:text-white' : 'text-slate-500'"
        >
          {{ t('pos.order') }}
          <span v-if="cart.length" class="ml-2 rounded-full bg-primary-600 px-2 py-0.5 text-[10px] font-bold text-white">{{ cart.length }}</span>
        </button>
      </div>
    </div>
    
    <!-- LEFT SIDE: MENU & PRODUCTS -->
    <div class="flex min-w-0 flex-1 flex-col border-r border-slate-200 dark:border-dark-700" :class="mobileView === 'order' ? 'hidden lg:flex' : 'flex'">
      
      <!-- Categories Header & Actions -->
      <div class="z-10 flex items-center justify-between gap-4 bg-white p-4 shadow-sm dark:bg-dark-800">
        <div class="flex flex-1 space-x-2 overflow-x-auto pb-2 scrollbar-hide">
          <button
            @click="activeCategory = 'All'"
            class="whitespace-nowrap rounded-full px-4 py-3 text-sm font-bold transition-all sm:px-5 sm:py-2.5"
            :class="activeCategory === 'All'
              ? 'bg-primary-600 text-white shadow-md shadow-primary-500/30'
              : 'bg-slate-100 dark:bg-dark-700 text-slate-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-dark-600'"
          >
            {{ t('common.all') }}
          </button>
          <button 
            v-for="cat in categories" 
            :key="cat"
            @click="activeCategory = cat"
            class="whitespace-nowrap rounded-full px-4 py-3 text-sm font-bold transition-all sm:px-5 sm:py-2.5"
            :class="activeCategory === cat 
              ? 'bg-primary-600 text-white shadow-md shadow-primary-500/30' 
              : 'bg-slate-100 dark:bg-dark-700 text-slate-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-dark-600'"
          >
            {{ cat }}
          </button>
        </div>
        
      </div>

      <!-- Products Grid -->
      <div class="flex-1 overflow-y-auto p-4 scrollbar-thin sm:p-6">
        <div v-if="loading" class="flex justify-center py-20" :aria-label="t('common.loading')">
          <div class="w-10 h-10 border-4 border-primary-500 border-t-transparent rounded-full animate-spin"></div>
        </div>

        <div v-else class="grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-3 xl:grid-cols-4">
          <div 
            v-for="product in filteredProducts" 
            :key="product.id"
            @click="addToCart(product)"
            class="group relative flex min-h-[180px] cursor-pointer flex-col items-center overflow-hidden rounded-2xl border border-slate-100 bg-white p-3 text-center transition-all hover:shadow-lg hover:ring-2 hover:ring-primary-500/50 dark:border-dark-700 dark:bg-dark-800 sm:min-h-[200px] sm:p-4"
          >
            <div 
              class="mb-3 flex h-16 w-16 items-center justify-center rounded-full text-xl font-bold text-white shadow-inner sm:h-20 sm:w-20 sm:text-2xl"
              :class="getColorClass(product.image_color)"
            >
              {{ product.name.charAt(0) }}
            </div>
            <h3 class="mb-1 line-clamp-2 px-1 text-sm font-bold leading-tight text-slate-800 dark:text-white sm:px-2">{{ product.name }}</h3>
            <p class="text-primary-600 font-extrabold text-sm">{{ formatCurrency(product.price) }}</p>
            <p
              v-if="getCurrentTicketNumber(product)"
              class="mt-1 rounded-full bg-sky-50 px-2 py-1 font-mono text-[10px] font-bold text-sky-700 dark:bg-sky-900/20 dark:text-sky-400"
            >
              {{ t('pos.ticket_current', { serial: getCurrentTicketNumber(product) }) }}
            </p>
            <p class="text-[10px] text-slate-400 mt-0.5 font-semibold">
              {{ product.commission_amount > 0 || product.commission_pct > 0 ? t('pos.commission') : '' }}
            </p>
            <div v-if="getItemQty(product.id) > 0" class="absolute top-2 right-2 bg-primary-600 text-white text-xs font-bold w-6 h-6 flex items-center justify-center rounded-full shadow-md">
                {{ getItemQty(product.id) }}
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- RIGHT SIDE: CART -->
    <div class="z-20 flex h-[calc(100vh-8.5rem)] flex-col bg-white shadow-xl dark:bg-dark-800 lg:h-auto lg:w-96" :class="mobileView === 'products' ? 'hidden lg:flex' : 'flex'">
      <!-- Order Header -->
      <div class="flex items-center justify-between border-b border-slate-100 p-4 dark:border-dark-700 sm:p-5">
        <h2 class="text-lg font-bold text-slate-900 dark:text-white">{{ t('pos.current_order') }}</h2>
        <button @click="clearCart" v-if="cart.length" class="text-red-500 hover:text-red-600 text-sm font-medium">{{ t('pos.clear_all') }}</button>
      </div>

      <!-- Cart Items - max height, scrollable -->
      <div class="overflow-y-auto p-4 space-y-3 scrollbar-thin" style="max-height: 35vh; min-height: 80px;">
        <div v-if="cart.length === 0" class="flex h-40 flex-col items-center justify-center text-slate-400 sm:h-48">
            <div class="w-16 h-16 bg-slate-100 dark:bg-dark-700 rounded-full flex items-center justify-center mb-3">
                <span class="text-2xl">🛒</span>
            </div>
            <p>{{ t('pos.no_items_selected') }}</p>
        </div>

        <div 
            v-for="item in cart" 
            :key="item.id"
            class="rounded-xl border border-slate-100 bg-slate-50 p-3 dark:border-dark-700 dark:bg-dark-900"
        >
            <div class="flex items-start justify-between gap-3">
              <div class="min-w-0 flex-1">
                <h4 class="font-bold text-slate-800 dark:text-white text-sm">{{ item.name }}</h4>
                <div v-if="Number(item.is_serial) === 1" class="hidden">
                  <button
                    type="button"
                    @click="toggleSerialPreview(item.id)"
                    class="inline-flex items-center rounded-full bg-sky-50 px-2.5 py-1 font-mono text-[10px] font-bold text-sky-700 transition hover:bg-sky-100 dark:bg-sky-900/20 dark:text-sky-400"
                  >
                    {{ isSerialPreviewOpen(item.id) ? t('pos.hide_serial') : t('pos.view_serial_ticket') }}
                  </button>
                  <div
                    v-if="isSerialPreviewOpen(item.id)"
                    class="mt-2 w-full rounded-lg border border-sky-100 bg-white p-2 dark:border-sky-900/30 dark:bg-dark-800"
                  >
                    <p class="mb-1 text-[10px] font-semibold uppercase tracking-wide text-slate-400">{{ t('pos.serial_to_issue') }}</p>
                    <div class="flex flex-wrap gap-1">
                      <span
                        v-for="serial in getPlannedSerialNumbers(item)"
                        :key="serial"
                        class="rounded-md bg-sky-50 px-2 py-1 font-mono text-[10px] font-bold text-sky-700 dark:bg-sky-900/20 dark:text-sky-400"
                      >
                        {{ serial }}
                      </span>
                    </div>
                  </div>
                </div>
                <p class="text-xs text-slate-500">{{ formatCurrency(item.price) }} × {{ item.quantity }}</p>
              </div>
              <div class="flex shrink-0 items-center gap-3">
                <button @click="decreaseQty(item)" class="flex h-9 w-9 items-center justify-center rounded-full bg-slate-200 text-base text-slate-600 transition hover:bg-slate-300 dark:bg-dark-700 dark:text-slate-300 dark:hover:bg-dark-600">-</button>
                <input
                  :value="item.quantityInput ?? String(item.quantity)"
                  @input="handleQtyInput(item, $event.target.value)"
                  @blur="handleQtyBlur(item)"
                  type="text"
                  inputmode="numeric"
                  pattern="[0-9]*"
                  class="h-9 w-16 rounded-lg border border-slate-200 bg-white px-2 text-center text-sm font-bold text-slate-700 outline-none transition focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 dark:border-dark-700 dark:bg-dark-800 dark:text-slate-100"
                />
                <button @click="increaseQty(item)" class="flex h-9 w-9 items-center justify-center rounded-full bg-primary-100 text-base text-primary-600 transition hover:bg-primary-200">+</button>
              </div>
            </div>
            <div v-if="Number(item.is_serial) === 1" class="mt-3 -mx-1 w-[calc(100%+0.5rem)]">
              <button
                type="button"
                @click="toggleSerialPreview(item.id)"
                class="inline-flex items-center rounded-full bg-sky-50 px-2.5 py-1 font-mono text-[10px] font-bold text-sky-700 transition hover:bg-sky-100 dark:bg-sky-900/20 dark:text-sky-400"
              >
                {{ isSerialPreviewOpen(item.id) ? t('pos.hide_serial') : t('pos.view_serial_ticket') }}
              </button>
              <div
                v-if="isSerialPreviewOpen(item.id)"
                class="mt-2 w-full rounded-xl border border-sky-100 bg-white p-3.5 dark:border-sky-900/30 dark:bg-dark-800"
              >
                <p class="mb-2 text-[10px] font-semibold uppercase tracking-wide text-slate-400">{{ t('pos.serial_to_issue') }}</p>
                <div class="grid grid-cols-3 gap-1.5 sm:grid-cols-4">
                  <span
                    v-for="serial in getPlannedSerialNumbers(item)"
                    :key="serial"
                    class="flex min-h-[2rem] items-center justify-center rounded-md bg-sky-50 px-2.5 py-1.5 text-center font-mono text-[10px] font-bold text-sky-700 dark:bg-sky-900/20 dark:text-sky-400"
                  >
                    {{ serial }}
                  </span>
                </div>
              </div>
            </div>
        </div>
      </div>
      <!-- Tax + Summary + Customer + Cash: semua dalam area scrollable -->
      <div class="flex-1 overflow-y-auto scrollbar-thin border-t border-slate-200 dark:border-dark-700">

        <!-- Commission Checklist -->
        <div class="px-4 pt-3 pb-2">
          <label class="flex items-center gap-2 cursor-pointer select-none">
            <input type="checkbox" v-model="withCommission"
              class="w-4 h-4 rounded accent-primary-600 cursor-pointer"
            />
            <span class="text-sm font-semibold text-slate-600 dark:text-slate-300 flex items-center gap-1">
              <Percent class="w-3.5 h-3.5 text-primary-500" />
              {{ t('pos.commission') }}
            </span>
          </label>
          <div v-if="withCommission" class="mt-2 p-2.5 bg-primary-50 dark:bg-primary-900/10 border border-primary-100 dark:border-primary-900/30 rounded-xl">
            <div class="text-xs text-primary-600 dark:text-primary-400">
              <div v-for="item in cartWithCommission" :key="item.id" class="flex justify-between py-0.5">
                <span class="truncate max-w-[150px]">{{ item.name }}</span>
                <span class="font-bold font-mono">{{ formatCurrency(item.commissionAmt) }}</span>
              </div>
              <div class="flex justify-between border-t border-primary-200 dark:border-primary-800 mt-1 pt-1 font-bold">
                <span>{{ t('pos.total_commission') }}</span>
                <span>{{ formatCurrency(totalCommission) }}</span>
              </div>
            </div>
          </div>
        </div>

        <!-- Summary -->
        <div class="px-4 py-3 border-t border-slate-100 dark:border-dark-700 space-y-1 text-sm bg-slate-50 dark:bg-dark-900">
          <div class="flex justify-between text-slate-500">
            <span>{{ t('common.subtotal') }}</span><span class="font-mono">{{ formatCurrency(cartSubtotal) }}</span>
          </div>
          <div class="flex justify-between text-xl font-extrabold pt-1 border-t border-slate-200 dark:border-dark-700">
            <span>{{ t('common.total') }}</span>
            <span class="text-primary-600">{{ formatCurrency(displayTotal) }}</span>
          </div>
        </div>

        <!-- Customer & Payment -->
        <div class="px-4 py-3 border-t border-slate-100 dark:border-dark-700 space-y-2">
          <div class="relative">
            <label class="text-[10px] absolute -top-2 left-2 px-1 bg-white dark:bg-dark-900 text-slate-400 z-10">{{ t('common.customer') }}</label>
            <input v-model="customerName" type="text" :placeholder="t('pos.general_customer')" 
              class="w-full pl-3 pr-4 py-2 text-sm rounded-lg border border-slate-200 dark:border-dark-700 dark:bg-dark-900 outline-none focus:ring-2 focus:ring-primary-500/20 font-medium">
          </div>
          <div>
            <label class="text-[10px] font-bold text-slate-400 uppercase tracking-widest">{{ t('pos.payment_via') }}</label>
            <div class="relative mt-1">
              <div @click="isPmDropdownOpen = !isPmDropdownOpen"
                class="w-full h-10 px-4 py-2 text-sm rounded-xl border border-slate-200 dark:border-dark-700 dark:bg-dark-900 cursor-pointer hover:border-primary-500 flex items-center justify-between bg-white">
                <div class="flex items-center gap-2">
                  <template v-if="selectedPm">
                    <CreditCard v-if="selectedPm.name.toLowerCase().includes('card') || selectedPm.name.toLowerCase().includes('qris')" class="w-4 h-4 text-primary-500" />
                    <Banknote v-else class="w-4 h-4 text-emerald-500" />
                    <span class="font-bold text-sm">{{ selectedPm.name }}</span>
                  </template>
                  <span v-else class="text-slate-400 text-sm">{{ t('pos.select_payment_method') }}</span>
                </div>
                <ChevronDown class="w-4 h-4 text-slate-400" />
              </div>
              <div v-if="isPmDropdownOpen" class="absolute bottom-full left-0 right-0 mb-1 bg-white dark:bg-dark-800 rounded-2xl shadow-2xl border border-slate-200 dark:border-dark-700 z-[100] overflow-hidden">
                <div class="p-2 border-b border-slate-100">
                  <div class="relative">
                    <Search class="w-4 h-4 absolute left-3 top-2.5 text-slate-400" />
                    <input v-model="pmSearchQuery" type="text" :placeholder="t('common.search')" class="w-full pl-10 pr-4 py-2 text-sm rounded-xl border border-slate-200 outline-none" @click.stop autoFocus>
                  </div>
                </div>
                <div class="max-h-40 overflow-y-auto p-2 space-y-0.5">
                  <div v-for="pm in filteredPaymentMethods" :key="pm.id" @click="selectPm(pm)"
                    class="flex items-center gap-3 px-3 py-2 rounded-xl cursor-pointer hover:bg-primary-50 dark:hover:bg-primary-900/20">
                    <CreditCard v-if="pm.name.toLowerCase().includes('card') || pm.name.toLowerCase().includes('qris')" class="w-4 h-4 text-primary-500" />
                    <Banknote v-else class="w-4 h-4 text-emerald-500" />
                    <span class="text-sm font-bold">{{ pm.name }}</span>
                  </div>
                  <div v-if="filteredPaymentMethods.length === 0" class="py-6 text-center text-sm text-slate-400">{{ t('pos.no_payment_method') }}</div>
                </div>
              </div>
            </div>
          </div>
        </div>



      </div><!-- end scrollable -->

      <!-- TOMBOL BAYAR - selalu tampil di bawah -->
      <div class="shrink-0 border-t-2 border-slate-200 bg-white p-4 dark:border-dark-700 dark:bg-dark-800">
        <button 
          @click="processPayment"
          :disabled="cart.length === 0 || processing || !selectedPm"
          class="flex w-full items-center justify-center gap-2 rounded-xl bg-primary-600 py-4 text-base font-bold text-white shadow-lg shadow-primary-500/30 transition-all hover:bg-primary-500 active:scale-[0.98] disabled:cursor-not-allowed disabled:opacity-50 sm:text-lg"
        >
          <span v-if="processing" class="w-5 h-5 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
          <span v-else>{{ t('pos.pay', { amount: formatCurrency(displayTotal) }) }}</span>
        </button>
      </div>

    </div>

  </div>
</template>

<script setup>
const { withApi } = useAppPath()
import { ref, computed, onMounted, watch } from 'vue'
import { Banknote, CreditCard, ChevronDown, Search, History, Percent } from 'lucide-vue-next'
import Swal from 'sweetalert2'
const { locale, t } = useLocale()

// DATA
const products      = ref([])
const cart          = ref([])
const paymentMethods = ref([])
const selectedPm    = ref(null)
const isPmDropdownOpen = ref(false)
const pmSearchQuery = ref('')
const customerName  = ref('')
const activeCategory = ref('All')
const serialPreviewState = ref({})
const loading       = ref(false)
const processing    = ref(false)
const mobileView    = ref('products')

// COMMISSION
const withCommission = ref(false)

const cartWithCommission = computed(() =>
  cart.value.map(item => {
    const pct  = parseFloat(item.commission_pct  || item.coa_commission_pct  || 0)
    const flat = parseFloat(item.commission_amount || item.coa_commission_amount || 0)
    const commissionAmt = flat > 0 ? flat * item.quantity : Math.round(item.price * item.quantity * pct / 100)
    return { ...item, commissionAmt }
  }).filter(i => i.commissionAmt > 0)
)

const totalCommission = computed(() =>
  withCommission.value ? cartWithCommission.value.reduce((s, i) => s + i.commissionAmt, 0) : 0
)

// COMPUTED
const categories = computed(() => {
    return [...new Set(
        products.value
            .map(p => p.category)
            .filter(cat => cat && cat !== 'Revenue')
    )]
})

const filteredProducts = computed(() => {
    if (activeCategory.value === 'All') {
        return products.value
    }
    return products.value.filter(p => p.category === activeCategory.value)
})

// Default tetap tampil semua produk, tapi tab Revenue disembunyikan dari UI
watch(categories, (newCats) => {
    if (activeCategory.value !== 'All' && !newCats.includes(activeCategory.value)) {
        activeCategory.value = 'All'
    }
}, { immediate: true })

// Subtotal = sum of qty * price (always before tax)
const cartSubtotal = computed(() => cart.value.reduce((s, i) => s + i.price * i.quantity, 0))

// Nilai kas tetap subtotal, total tampilan menambahkan komisi.
const grandTotal = computed(() => cartSubtotal.value)
const displayTotal = computed(() => cartSubtotal.value + totalCommission.value)

const filteredPaymentMethods = computed(() => {
    if (!pmSearchQuery.value) return paymentMethods.value
    return paymentMethods.value.filter(m => 
        m.name.toLowerCase().includes(pmSearchQuery.value.toLowerCase())
    )
})



// METHODS
const selectPm = (pm) => {
    selectedPm.value = pm
    isPmDropdownOpen.value = false
    pmSearchQuery.value = ''
}
const formatCurrency = (val) => new Intl.NumberFormat(locale.value === 'en' ? 'en-US' : 'id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val)
const getCurrentTicketNumber = (product) => {
    if (Number(product?.is_serial) !== 1) return ''

    const prefix = String(product?.ticket_prefix || '')
    const startNo = Math.max(1, Number(product?.ticket_start_no || 1))
    const lastNoRaw = product?.ticket_last_no

    if (lastNoRaw === null || lastNoRaw === undefined || lastNoRaw === '') {
        return `${prefix}${String(startNo).padStart(4, '0')}`
    }

    const lastNo = Number(lastNoRaw)
    if (!Number.isFinite(lastNo)) return ''

    const currentNo = Math.max(startNo, lastNo + 1)
    return `${prefix}${String(currentNo).padStart(4, '0')}`
}
const getPlannedSerialNumbers = (product) => {
    if (Number(product?.is_serial) !== 1) return []

    const prefix = String(product?.ticket_prefix || '')
    const startNo = Math.max(1, Number(product?.ticket_start_no || 1))
    const lastNoRaw = product?.ticket_last_no
    const lastNo = lastNoRaw === null || lastNoRaw === undefined || lastNoRaw === '' ? (startNo - 1) : Number(lastNoRaw)
    const nextNo = Number.isFinite(lastNo) ? Math.max(startNo, lastNo + 1) : startNo
    const quantity = Math.max(0, Number(product?.quantity) || 0)

    return Array.from({ length: quantity }, (_, index) => `${prefix}${String(nextNo + index).padStart(4, '0')}`)
}

const getColorClass = (color) => ({
    orange: 'bg-orange-400', emerald: 'bg-emerald-500', yellow: 'bg-yellow-400',
    purple: 'bg-purple-500', red: 'bg-red-500', blue: 'bg-blue-500'
})[color] || 'bg-slate-400'

const sanitizeQtyInput = (value) => String(value ?? '').replace(/\D/g, '')
const syncItemQuantity = (item, quantity) => {
    item.quantity = quantity
    item.quantityInput = String(quantity)
}
const isSerialPreviewOpen = (id) => Boolean(serialPreviewState.value[id])
const toggleSerialPreview = (id) => {
    serialPreviewState.value = {
        ...serialPreviewState.value,
        [id]: !serialPreviewState.value[id]
    }
}

const addToCart = (product) => {
    // Validasi: Tidak boleh campur Revenue & Expense
    if (cart.value.length > 0) {
        const cartType = cart.value[0].category_type || 'Revenue'
        const prodType = product.category_type || 'Revenue'
        
        if (cartType !== prodType) {
            Swal.fire({
                icon: 'warning',
                title: t('pos.mixed_transaction_title'),
                text: t('pos.mixed_transaction_text', { cartType, prodType }),
                confirmButtonColor: '#3b82f6'
            })
            return
        }
    }

    const existing = cart.value.find(i => i.id === product.id)
    if (existing) return
    cart.value.push({ ...product, quantity: 1, quantityInput: '1' })
    if (Number(product?.is_serial) === 1) {
        serialPreviewState.value = {
            ...serialPreviewState.value,
            [product.id]: true
        }
    }
    mobileView.value = 'order'
}
const decreaseQty = (item) => {
    if (item.quantity > 1) syncItemQuantity(item, item.quantity - 1)
    else {
        cart.value = cart.value.filter(i => i.id !== item.id)
        const nextState = { ...serialPreviewState.value }
        delete nextState[item.id]
        serialPreviewState.value = nextState
    }
}
const increaseQty = (item) => {
    const existing = cart.value.find(i => i.id === item.id)
    if (existing) syncItemQuantity(existing, existing.quantity + 1)
}
const handleQtyInput = (item, value) => {
    const sanitized = sanitizeQtyInput(value)
    item.quantityInput = sanitized
    if (!sanitized) return

    const parsed = Number.parseInt(sanitized, 10)
    if (Number.isFinite(parsed) && parsed > 0) {
        item.quantity = parsed
    }
}
const handleQtyBlur = (item) => {
    const sanitized = sanitizeQtyInput(item.quantityInput)
    const parsed = Number.parseInt(sanitized, 10)
    syncItemQuantity(item, Number.isFinite(parsed) && parsed > 0 ? parsed : 1)
}
const getItemQty = (id) => cart.value.find(i => i.id === id)?.quantity || 0
const clearCart = () => {
    cart.value = []
    serialPreviewState.value = {}
}

// API
const getApiBase = () => {
    const isLocal = typeof window !== 'undefined' && window.location.hostname === 'localhost'
    const port = typeof window !== 'undefined' ? window.location.port : ''
    return (isLocal && port === '3000') ? 'http://localhost/Zynero_Vue/api-php' : withApi('')
}

const fetchInitialData = async () => {
    loading.value = true
    try {
        const apiBase = getApiBase()

        // Products
        const prodRes = await fetch(`${apiBase}/pos.php`)
        if (prodRes.ok) products.value = await prodRes.json()

        // Payment Methods
        const pmRes = await fetch(`${apiBase}/payment_methods.php`)
        if (pmRes.ok) {
            const pms = await pmRes.json()
            paymentMethods.value = pms.filter(m => m.is_active == 1)
            if (paymentMethods.value.length > 0) selectedPm.value = paymentMethods.value[0]
        }

    } catch (e) {
        console.error(e)
    } finally {
        loading.value = false
    }
}

const processPayment = async () => {
    if (!selectedPm.value) return Swal.fire(t('pos.error_title'), t('pos.payment_method_required'), 'error')
    processing.value = true
    try {
        const apiBase = getApiBase()
        const { branchId } = useCurrentBranch()

        const cartType = cart.value.length > 0 ? (cart.value[0].category_type || 'Revenue') : 'Revenue'
        const posType = cartType === 'Expense' ? 'out' : 'in'

        const payload = {
            branch_id:         branchId.value,
            customer_name:     customerName.value || t('pos.general_customer'),
            transaction_type:  posType,
            items:             cart.value.map(i => {
                const com = cartWithCommission.value.find(c => c.id === i.id);
                return {
                    product_id: i.id, name: i.name, quantity: i.quantity,
                    price: i.price, coa_id: i.revenue_account_id,
                    category: i.category,
                    commission_amt: withCommission.value && com ? com.commissionAmt : 0,
                    commission_coa_id: i.commission_coa_id
                }
            }),
            total:             grandTotal.value,
            payment_method_id: selectedPm.value.id,
            with_commission:   withCommission.value ? 1 : 0,
            commission_total:  totalCommission.value,
            cash_paid:         grandTotal.value,
            cash_change:       0,
        }

        const res = await fetch(`${apiBase}/pos.php`, { method: 'POST', body: JSON.stringify(payload) })
        const result = await res.json()
        if (!res.ok) throw new Error(result.error || t('pos.transaction_failed'))
        const serialHtml = Array.isArray(result.serials) && result.serials.length
            ? `
                <div class="mt-3 border-t pt-3 text-left">
                    <div class="mb-2 font-bold text-slate-700">${t('pos.serial_ticket')}</div>
                    ${result.serials.map((entry) => `
                        <div class="mb-2">
                            <div><b>${entry.product_name}</b></div>
                            <div class="break-all font-mono text-xs text-slate-600">${(entry.serial_numbers || []).join(', ')}</div>
                        </div>
                    `).join('')}
                </div>
            `
            : ''

        await Swal.fire({
            icon: 'success',
            title: t('pos.payment_success'),
            html: `
                <div class="text-left space-y-1 text-sm">
                    <div><b>${t('pos.invoice')}:</b> ${result.invoice}</div>
                    <div><b>${t('common.total')}:</b> ${formatCurrency(displayTotal.value)}</div>
                    ${serialHtml}
                    ${withCommission.value && totalCommission.value > 0 ? `<div class="text-primary-600 font-semibold mt-1">${t('pos.success_commission', { amount: formatCurrency(totalCommission.value) })}</div>` : ''}
                </div>
            `,
            confirmButtonColor: '#10b981'
        })
        clearCart()

    } catch (e) {
        Swal.fire(t('pos.error_title'), e.message, 'error')
    } finally {
        processing.value = false
    }
}


onMounted(() => { fetchInitialData() })
</script>

<style scoped>
.scrollbar-hide::-webkit-scrollbar { display: none; }
.scrollbar-hide { -ms-overflow-style: none; scrollbar-width: none; }
</style>
