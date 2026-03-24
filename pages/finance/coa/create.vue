<template>
  <div class="max-w-4xl mx-auto space-y-8 animate-fade-in relative z-10">
    
    <!-- Title Section -->
    <div class="flex items-center justify-between">
      <div>
        <h1 class="text-3xl font-bold text-slate-900 dark:text-white mb-2">{{ isEditMode ? 'Edit Account' : 'Create New Account' }}</h1>
        <p class="text-slate-500">{{ isEditMode ? 'Update your Chart of Accounts data.' : 'Manage your Chart of Accounts master data.' }}</p>
      </div>
      <button @click="$router.push('/finance/coa')" class="px-4 py-2 bg-white dark:bg-dark-800 border border-slate-200 dark:border-dark-700 rounded-lg text-sm font-medium hover:bg-slate-50 transition-colors">
        Cancel
      </button>
    </div>

    <!-- Form Card -->
    <form @submit.prevent="submitForm" class="bg-white dark:bg-dark-800 rounded-2xl border border-slate-200 dark:border-dark-700 shadow-sm p-8 space-y-6">

      <!-- Header Information -->
      <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        
        <!-- Account Code -->
        <div class="space-y-2">
          <label class="block text-sm font-semibold text-slate-700 dark:text-slate-200">
            Account Code <span class="text-red-500">*</span>
          </label>
          <input 
            v-model="form.coa_code" 
            type="text" 
            placeholder="e.g. 1-1001" 
            class="w-full px-4 py-2.5 rounded-lg border border-slate-300 dark:border-dark-600 bg-white dark:bg-dark-900 focus:ring-2 focus:ring-primary-500/20 focus:border-primary-500 outline-none transition-all placeholder:text-slate-400"
            required
          />
        </div>

        <!-- Account Name -->
        <div class="space-y-2">
          <label class="block text-sm font-semibold text-slate-700 dark:text-slate-200">
            Account Name <span class="text-red-500">*</span>
          </label>
          <input 
            v-model="form.coa_name" 
            type="text" 
            placeholder="e.g. Petty Cash" 
            class="w-full px-4 py-2.5 rounded-lg border border-slate-300 dark:border-dark-600 bg-white dark:bg-dark-900 focus:ring-2 focus:ring-primary-500/20 focus:border-primary-500 outline-none transition-all placeholder:text-slate-400"
            required
          />
        </div>

      </div>

      <!-- Parent Selection (Custom Searchable Select) -->
      <div class="space-y-2">
        <label class="block text-sm font-semibold text-slate-700 dark:text-slate-200">
          Parent Account <span class="text-slate-400 font-normal">(Optional)</span>
        </label>
        <div class="relative" ref="parentDropdownRef">
          <div 
            @click="showParentDropdown = !showParentDropdown"
            class="w-full px-4 py-2.5 rounded-lg border border-slate-300 dark:border-dark-700 bg-white dark:bg-dark-900 focus-within:ring-2 focus-within:ring-primary-500/20 focus-within:border-primary-500 outline-none transition-all cursor-pointer flex items-center justify-between"
          >
            <span :class="form.parent_coa_id ? 'text-slate-900 dark:text-white' : 'text-slate-400'">{{ selectedParentLabel }}</span>
            <div class="flex items-center gap-1">
              <button v-if="form.parent_coa_id" type="button" @click.stop="form.parent_coa_id = null" class="text-slate-400 hover:text-red-400 transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
              </button>
              <svg class="w-4 h-4 text-slate-400 transition-transform" :class="{ 'rotate-180': showParentDropdown }" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
            </div>
          </div>
          
          <!-- Dropdown -->
          <div v-if="showParentDropdown" class="absolute z-50 w-full mt-1 bg-white dark:bg-dark-800 border border-slate-200 dark:border-dark-700 rounded-lg shadow-xl overflow-hidden">
            <div class="p-2 border-b border-slate-100 dark:border-dark-700">
              <input 
                v-model="parentSearch" 
                type="text" 
                placeholder="Type to search..." 
                class="w-full px-3 py-2 text-sm rounded-md border border-slate-200 dark:border-dark-600 bg-slate-50 dark:bg-dark-900 focus:outline-none focus:ring-1 focus:ring-primary-500 text-slate-900 dark:text-white placeholder:text-slate-400"
                ref="parentSearchInput"
                @click.stop
              />
            </div>
            <ul class="max-h-60 overflow-y-auto">
              <li 
                @click="selectParent(null)" 
                class="px-4 py-2.5 text-sm cursor-pointer hover:bg-primary-50 dark:hover:bg-primary-900/20 text-slate-600 dark:text-slate-400 transition-colors"
                :class="{ 'bg-primary-50 dark:bg-primary-900/20 text-primary-700 dark:text-primary-400 font-medium': form.parent_coa_id === null }"
              >
                -- No Parent (Top Level) --
              </li>
              <li 
                v-for="acc in filteredParentAccounts" 
                :key="acc.coa_id" 
                @click="selectParent(acc.coa_id)"
                class="px-4 py-2.5 text-sm cursor-pointer hover:bg-primary-50 dark:hover:bg-primary-900/20 text-slate-700 dark:text-slate-300 transition-colors"
                :class="{ 'bg-primary-50 dark:bg-primary-900/20 text-primary-700 dark:text-primary-400 font-medium': form.parent_coa_id === acc.coa_id }"
              >
                {{ acc.coa_code }} - {{ acc.coa_name }}
              </li>
              <li v-if="filteredParentAccounts.length === 0" class="px-4 py-3 text-sm text-slate-400 text-center">
                No matching accounts found
              </li>
            </ul>
          </div>
        </div>
      </div>

      <hr class="border-slate-100 dark:border-dark-700 my-6" />

      <!-- Classification -->
      <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

        <!-- Account Class -->
        <div class="space-y-2">
          <label class="block text-sm font-semibold text-slate-700 dark:text-slate-200">
            Account Class <span class="text-red-500">*</span>
          </label>
          <div class="grid grid-cols-2 gap-3">
            <button 
              type="button" 
              v-for="type in accountClasses" 
              :key="type"
              @click="setAccountClass(type)"
              class="px-4 py-2.5 rounded-lg text-sm font-medium border transition-all text-left flex items-center justify-between group"
              :class="form.account_class === type 
                ? 'bg-primary-50 border-primary-500 text-primary-700 dark:bg-primary-900/20 dark:text-primary-400' 
                : 'border-slate-200 dark:border-dark-600 hover:border-primary-300'"
            >
              {{ type }}
              <div v-if="form.account_class === type" class="w-2 h-2 rounded-full bg-primary-500"></div>
            </button>
          </div>
        </div>

        <!-- Subclass -->
        <div class="space-y-4">
           
           <!-- Account Subclass -->
           <div class="space-y-2">
            <label class="block text-sm font-semibold text-slate-700 dark:text-slate-200">
              Account Subclass <span class="text-red-500">*</span>
            </label>
            <select 
              v-model="form.account_subclass" 
              class="w-full px-4 py-2.5 rounded-lg border border-slate-300 dark:border-dark-600 bg-white dark:bg-dark-900 focus:ring-2 focus:ring-primary-500/20 focus:border-primary-500 outline-none transition-all appearance-none cursor-pointer"
              required
            >
              <option value="" disabled>-- Select Subclass --</option>
              <!-- Asset Subclasses -->
              <optgroup v-if="form.account_class === 'ASSET'" label="Asset Types">
                <option value="CASH">Cash</option>
                <option value="BANK">Bank</option>
                <option value="AR">Accounts Receivable (AR)</option>
                <option value="INVENTORY">Inventory</option>
                <option value="PREPAID">Prepaid Expenses</option>
                <option value="FIXED_ASSET">Fixed Asset</option>
                <option value="ACC_DEPRECIATION">Accumulated Depreciation</option>
                <option value="OTHER_CURRENT_ASSET">Other Current Asset</option>
              </optgroup>
              
              <!-- Liability Subclasses -->
              <optgroup v-if="form.account_class === 'LIABILITY'" label="Liability Types">
                <option value="AP">Accounts Payable (AP)</option>
                <option value="TAX_PAYABLE">Tax Payable</option>
                <option value="OTHER_CURRENT_LIABILITY">Other Current Liability</option>
                <option value="LONG_TERM_LIABILITY">Long Term Liability</option>
              </optgroup>

              <!-- Equity Subclasses -->
              <optgroup v-if="form.account_class === 'EQUITY'" label="Equity Types">
                <option value="CAPITAL">Capital</option>
                <option value="RETAINED_EARNINGS">Retained Earnings</option>
              </optgroup>

              <!-- Revenue Subclasses -->
               <optgroup v-if="form.account_class === 'REVENUE'" label="Revenue Types">
                <option value="SALES">Sales Revenue</option>
                <option value="SERVICE_REVENUE">Service Revenue</option>
                <option value="OTHER_REVENUE">Other Revenue</option>
              </optgroup>

              <!-- Expense Subclasses -->
               <optgroup v-if="form.account_class === 'EXPENSE'" label="Expense Types">
                <option value="COGS">Cost of Goods Sold (COGS)</option>
                <option value="OPERATING_EXPENSE">Operating Expense</option>
                <option value="TAX_EXPENSE">Tax Expense</option>
                <option value="OTHER_EXPENSE">Other Expense</option>
              </optgroup>

              <!-- Fallback if no class selected -->
               <optgroup v-if="!form.account_class" label="Please select Class first">
                 <option disabled>Select Account Class above...</option>
               </optgroup>
            </select>
          </div>

          <!-- Cashflow Category -->
          <div class="space-y-2">
            <label class="block text-sm font-semibold text-slate-700 dark:text-slate-200">
              Cashflow Category <span class="text-slate-400 font-normal">(Optional)</span>
            </label>
            <select 
              v-model="form.cashflow_category" 
              class="w-full px-4 py-2.5 rounded-lg border border-slate-300 dark:border-dark-600 bg-white dark:bg-dark-900 focus:ring-2 focus:ring-primary-500/20 focus:border-primary-500 outline-none transition-all appearance-none cursor-pointer"
            >
              <option :value="null">-- None --</option>
              <option value="OPERATING">Operating Activity</option>
              <option value="INVESTING">Investing Activity</option>
              <option value="FINANCING">Financing Activity</option>
            </select>
          </div>

        </div>

      </div>


      <hr class="border-slate-100 dark:border-dark-700 my-6" />


      <!-- Configurations -->
      <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
        
        <!-- Checkboxes -->
        <div class="space-y-4">
          <label class="block text-sm font-semibold text-slate-700 dark:text-slate-200 mb-2">Configurations</label>
          
          <!-- Is Postable -->
          <label class="flex items-start gap-3 p-3 rounded-xl border border-slate-200 dark:border-dark-700 cursor-pointer hover:bg-slate-50 transition-colors group">
            <input type="checkbox" v-model="form.is_postable" class="mt-1 w-4 h-4 text-primary-600 rounded border-slate-300 focus:ring-primary-500">
            <div>
              <p class="font-bold text-sm text-slate-900 dark:text-white group-hover:text-primary-600 transition-colors">Postable (Detail Account)</p>
              <p class="text-xs text-slate-500 mt-0.5">Allow journal entries on this account. Uncheck for Header/Group accounts.</p>
            </div>
          </label>

          <!-- Is Active -->
          <label class="flex items-start gap-3 p-3 rounded-xl border border-slate-200 dark:border-dark-700 cursor-pointer hover:bg-slate-50 transition-colors group">
            <input type="checkbox" v-model="form.is_active" class="mt-1 w-4 h-4 text-primary-600 rounded border-slate-300 focus:ring-primary-500">
            <div>
              <p class="font-bold text-sm text-slate-900 dark:text-white group-hover:text-primary-600 transition-colors">Active Status</p>
              <p class="text-xs text-slate-500 mt-0.5">Disable instead of deleting to keep historical data integrity.</p>
            </div>
          </label>

        </div>

        <!-- Notes -->
        <div class="space-y-2">
          <label class="block text-sm font-semibold text-slate-700 dark:text-slate-200">
            Notes <span class="text-slate-400 font-normal">(Optional)</span>
          </label>
          <textarea 
            v-model="form.coa_note" 
            rows="4" 
            placeholder="Additional description for this account..."
            class="w-full px-4 py-3 rounded-lg border border-slate-300 dark:border-dark-600 bg-white dark:bg-dark-900 focus:ring-2 focus:ring-primary-500/20 focus:border-primary-500 outline-none transition-all placeholder:text-slate-400 resize-none"
          ></textarea>
        </div>

      </div>

      <!-- Submit Section -->
      <div class="flex items-center justify-end gap-4 pt-6">
        <button type="button" @click="resetForm" class="px-6 py-2.5 text-slate-500 font-medium hover:bg-slate-50 rounded-lg transition-colors">
          Reset
        </button>
        <button 
          type="submit" 
          :disabled="isSubmitting"
          class="flex items-center gap-2 px-8 py-2.5 bg-primary-600 text-white font-bold rounded-xl shadow-lg shadow-primary-500/30 hover:bg-primary-500 hover:scale-105 active:scale-95 transition-all disabled:opacity-70 disabled:cursor-not-allowed"
        >
          <span v-if="isSubmitting" class="w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
          <span v-else>{{ isEditMode ? 'Update Account' : 'Save Account' }}</span>
        </button>
      </div>

    </form>
    
  </div>
</template>

<script setup>
const { withApi } = useAppPath()
import Swal from 'sweetalert2'

const router = useRouter()
const route = useRoute()

// --- Edit Mode Detection ---
const editId = computed(() => route.query.id || null)
const isEditMode = computed(() => !!editId.value)

// --- State ---
const form = reactive({
  coa_code: '',
  coa_name: '',
  parent_coa_id: null,
  account_class: '',
  account_subclass: '',
  normal_balance: 'D',
  is_postable: true,
  is_active: true,
  cashflow_category: null,
  coa_note: ''
})

const isSubmitting = ref(false)
const parentAccounts = ref([])

// --- Custom Searchable Select for Parent Account ---
const showParentDropdown = ref(false)
const parentSearch = ref('')
const parentDropdownRef = ref(null)
const parentSearchInput = ref(null)

const selectedParentLabel = computed(() => {
  if (!form.parent_coa_id) return '-- No Parent (Top Level) --'
  const found = parentAccounts.value.find(a => a.coa_id === form.parent_coa_id)
  return found ? `${found.coa_code} - ${found.coa_name}` : 'Select...'
})

const filteredParentAccounts = computed(() => {
  if (!parentSearch.value) return parentAccounts.value
  const q = parentSearch.value.toLowerCase()
  return parentAccounts.value.filter(a => 
    a.coa_code.toLowerCase().includes(q) || a.coa_name.toLowerCase().includes(q)
  )
})

const selectParent = (id) => {
  form.parent_coa_id = id
  showParentDropdown.value = false
  parentSearch.value = ''
}

// Close dropdown when clicking outside
const onClickOutside = (e) => {
  if (parentDropdownRef.value && !parentDropdownRef.value.contains(e.target)) {
    showParentDropdown.value = false
    parentSearch.value = ''
  }
}

// Focus search input when dropdown opens
watch(showParentDropdown, (val) => {
  if (val) {
    nextTick(() => parentSearchInput.value?.focus())
  }
})

const accountClasses = ['ASSET', 'LIABILITY', 'EQUITY', 'REVENUE', 'EXPENSE']

// --- Computed Normal Balance Logic ---
const computedNormalBalance = computed(() => {
  if (['ASSET', 'EXPENSE'].includes(form.account_class)) {
    return 'D (Debit)'
  } else if (['LIABILITY', 'EQUITY', 'REVENUE'].includes(form.account_class)) {
    return 'K (Credit)'
  }
  return '-'
})

// --- Methods ---
const getApiBase = () => {
  if (typeof window === 'undefined') return withApi('')
  const isLocal = window.location.hostname === 'localhost'
  const port = window.location.port
  return (isLocal && port === '3000') ? 'http://localhost/Zynero_Vue/api-php' : withApi('')
}

const fetchParentAccounts = async () => {
  try {
    const data = await $fetch(`${getApiBase()}/finance_coa.php`, {
      query: { limit: 1000 }
    })
    if (data?.data) {
      parentAccounts.value = data.data
    }
  } catch (error) {
    console.error('Failed to load parents', error)
  }
}

const fetchAccountForEdit = async () => {
  if (!editId.value) return
  try {
    const data = await $fetch(`${getApiBase()}/finance_coa.php`, {
      query: { id: editId.value }
    })
    if (data) {
      form.coa_code = data.coa_code || ''
      form.coa_name = data.coa_name || ''
      form.parent_coa_id = data.parent_coa_id || null
      form.account_class = data.account_class || ''
      form.account_subclass = data.account_subclass || ''
      form.normal_balance = data.normal_balance || 'D'
      form.is_postable = !!data.is_postable
      form.is_active = !!data.is_active
      form.cashflow_category = data.cashflow_category || null
      form.coa_note = data.coa_note || ''
    }
  } catch (error) {
    Swal.fire({
      icon: 'error',
      title: 'Failed to Load',
      text: error.data?.statusMessage || error.message,
      confirmButtonColor: '#3b82f6'
    })
    router.push('/finance/coa')
  }
}

const submitForm = async () => {
  isSubmitting.value = true
  try {
    const balanceCode = ['ASSET', 'EXPENSE'].includes(form.account_class) ? 'D' : 'K';
    
    if (isEditMode.value) {
      await $fetch(`${getApiBase()}/finance_coa.php`, {
        method: 'PUT',
        query: { id: editId.value },
        body: { ...form, normal_balance: balanceCode }
      })
    } else {
      await $fetch(`${getApiBase()}/finance_coa.php`, {
        method: 'POST',
        body: { ...form, normal_balance: balanceCode }
      })
    }
    
    // Clear cached COA list so it refreshes on next visit
    useState('coa-accounts').value = null
    
    await Swal.fire({
      icon: 'success',
      title: isEditMode.value ? 'Updated!' : 'Created!',
      text: isEditMode.value ? 'Account has been updated successfully.' : 'Account has been created successfully.',
      confirmButtonColor: '#3b82f6',
      timer: 2000,
      timerProgressBar: true
    })
    router.push('/finance/coa')
    
  } catch (error) {
    Swal.fire({
      icon: 'error',
      title: 'Failed to Save',
      text: error.data?.statusMessage || error.message,
      confirmButtonColor: '#3b82f6'
    })
  } finally {
    isSubmitting.value = false
  }
}

const resetForm = async () => {
  const result = await Swal.fire({
    title: 'Reset Form?',
    text: isEditMode.value ? 'Reload original data from server?' : 'Clear all fields?',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#3b82f6',
    cancelButtonColor: '#64748b',
    confirmButtonText: 'Yes, reset',
    cancelButtonText: 'Cancel'
  })
  
  if (result.isConfirmed) {
    if (isEditMode.value) {
      fetchAccountForEdit()
    } else {
      form.coa_code = ''
      form.coa_name = ''
      form.parent_coa_id = null
      form.account_class = ''
      form.account_subclass = ''
      form.is_postable = true
      form.is_active = true
      form.cashflow_category = null
      form.coa_note = ''
    }
  }
}

// --- Init ---
onMounted(() => {
  fetchParentAccounts()
  if (isEditMode.value) {
    fetchAccountForEdit()
  }
  document.addEventListener('click', onClickOutside)
})

onUnmounted(() => {
  document.removeEventListener('click', onClickOutside)
})
</script>


