<template>
  <div class="max-w-[1600px] mx-auto space-y-8 animate-fade-in relative z-10">
    
    <!-- Header -->
    <div class="flex items-center justify-between">
      <div>
        <h1 class="text-3xl font-bold text-slate-900 dark:text-white mb-2">{{ isEditMode ? 'Edit Revenue' : 'Add Revenue' }}</h1>
        <p class="text-slate-500">Record incoming funds with multiple detail lines.</p>
      </div>
      <button @click="$router.push('/finance/revenue')" class="px-4 py-2 bg-white dark:bg-dark-800 border border-slate-200 dark:border-dark-700 rounded-lg text-sm font-medium hover:bg-slate-50 transition-colors">
        Back to List
      </button>
    </div>

    <form @submit.prevent="submitForm" class="bg-white dark:bg-dark-800 rounded-2xl border border-slate-200 dark:border-dark-700 shadow-sm overflow-hidden">
      
      <!-- Transaction Settings -->
      <div class="p-8 border-b border-slate-100 dark:border-dark-700 space-y-6">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
          <!-- Date -->
          <div class="space-y-2">
            <label class="block text-sm font-semibold text-slate-700 dark:text-slate-200">Date <span class="text-red-500">*</span></label>
            <input v-model="form.date" type="date" class="w-full px-4 py-2.5 rounded-lg border border-slate-300 dark:border-dark-600 bg-white dark:bg-dark-900 focus:ring-2 focus:ring-green-500/20 focus:border-green-500 outline-none transition-all" required />
          </div>

          <!-- Cash Account -->
          <div class="space-y-2 relative z-20">
            <label class="block text-sm font-semibold text-slate-700 dark:text-slate-200">
              Deposit To (Masuk Ke) <span class="text-red-500">*</span>
            </label>
            <Multiselect
              v-model="form.cash_coa_id"
              :options="cashCoaOptions"
              :searchable="true"
              placeholder="e.g BCA, Tunai"
              class="multiselect-custom"
            />
          </div>

          <!-- Description -->
          <div class="col-span-1 md:col-span-2 space-y-2">
            <label class="block text-sm font-semibold text-slate-700 dark:text-slate-200">General Notes / Description</label>
            <textarea v-model="form.description" rows="2" class="w-full px-4 py-2.5 rounded-lg border border-slate-300 dark:border-dark-600 bg-white dark:bg-dark-900 focus:ring-2 focus:ring-green-500/20 focus:border-green-500 outline-none transition-all resize-none"></textarea>
          </div>
        </div>
      </div>

      <!-- Details -->
      <div class="p-8 space-y-4 bg-slate-50/50 dark:bg-dark-800/50">
        <h3 class="text-lg font-bold text-slate-900 dark:text-white mb-4">
          Income Details (Rincian Pendapatan)
        </h3>

        <div class="border border-slate-200 dark:border-dark-700 rounded-xl overflow-hidden bg-white dark:bg-dark-900 shadow-sm relative z-10">
          <table class="w-full text-sm">
            <thead class="bg-slate-50 dark:bg-dark-800 border-b border-slate-200 dark:border-dark-700">
              <tr>
                <th class="px-4 py-3 text-left font-semibold text-slate-500 w-[40%]">Revenue Category (Kategori)</th>
                <th class="px-4 py-3 text-left font-semibold text-slate-500">Description</th>
                <th class="px-4 py-3 text-right font-semibold text-slate-500 w-[20%]">Amount</th>
                <th class="w-10"></th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-dark-700">
              <tr v-for="(line, idx) in form.lines" :key="line._id">
                <td class="px-4 py-2">
                  <Multiselect
                    v-model="line.coa_id"
                    :options="revenueCategoryOptions"
                    :searchable="true"
                    placeholder="Select Category"
                    class="multiselect-custom"
                    :teleport="true"
                  />
                </td>
                <td class="px-4 py-2">
                  <input v-model="line.description" type="text" class="w-full px-3 py-2 rounded border border-slate-200 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-green-500 outline-none" placeholder="Line note" />
                </td>
                <td class="px-4 py-2">
                  <input 
                    type="text" 
                    :value="activeField === idx ? tempValue : formatMoney(line.amount)"
                    @focus="onFocusMoney(idx, line.amount)"
                    @blur="onBlurMoney(idx, line)"
                    @input="onInputMoney($event)"
                    class="w-full px-3 py-2 rounded border border-slate-200 dark:border-dark-600 bg-transparent text-right font-mono focus:ring-1 focus:ring-green-500 outline-none" placeholder="0" 
                  />
                </td>
                <td class="px-2 text-center">
                  <button type="button" @click="removeLine(idx)" class="p-1 text-slate-400 hover:text-red-500 transition-colors">
                    <Trash2 class="w-4 h-4" />
                  </button>
                </td>
              </tr>
            </tbody>
            <tfoot class="bg-slate-50 dark:bg-dark-800 border-t border-slate-200 dark:border-dark-700">
              <tr>
                <td colspan="4" class="p-2 text-center">
                  <button type="button" @click="addLine" class="text-green-600 font-medium hover:underline text-sm flex items-center justify-center gap-1 w-full">
                    <Plus class="w-4 h-4" /> Add Line
                  </button>
                </td>
              </tr>
              <tr class="border-t border-slate-200 dark:border-dark-700">
                <td colspan="2" class="px-4 py-3 text-right font-bold text-slate-700 dark:text-slate-300">TOTAL</td>
                <td class="px-4 py-3 text-right font-mono font-bold text-xl text-green-600 dark:text-green-400">{{ formatCurrency(totalAmount) }}</td>
                <td></td>
              </tr>
            </tfoot>
          </table>
        </div>
      </div>

      <div class="px-8 py-6 bg-slate-50 dark:bg-dark-900 border-t border-slate-100 dark:border-dark-700 flex justify-end gap-3 flex-wrap">
        
        <!-- Post Immediately (No Approval Needed) -->
        <button 
          v-if="!isEditMode && form.status === 'posted'"
          type="button" 
          @click="updateStatus('posted')"
          class="px-6 py-2.5 bg-green-600 text-white font-bold rounded-xl shadow-lg hover:bg-green-500 hover:scale-105 active:scale-95 transition-all flex items-center gap-2"
          :disabled="isSubmitting"
        >
          <CheckCircle class="w-4 h-4" /> Post Revenue
        </button>

        <!-- Approve (Manager Only) -->
        <button 
          v-if="isEditMode && canApprove && (form.status === 'draft' || form.status === 'pending')"
          type="button" 
          @click="updateStatus('posted')"
          class="px-6 py-2.5 bg-green-600 text-white font-bold rounded-xl shadow-lg hover:bg-green-500 hover:scale-105 active:scale-95 transition-all flex items-center gap-2"
          :disabled="isSubmitting"
        >
          <CheckCircle class="w-4 h-4" /> Approve & Post
        </button>

        <!-- Submit for Approval (Draft -> Pending) -->
        <button 
          v-if="form.status === 'draft' && settings.enable_approval"
          type="button" 
          @click="updateStatus('pending')"
          class="px-6 py-2.5 bg-blue-600 text-white font-bold rounded-xl shadow-lg hover:bg-blue-500 hover:scale-105 active:scale-95 transition-all flex items-center gap-2"
          :disabled="isSubmitting"
        >
          <Send class="w-4 h-4" /> Request Approval
        </button>

        <!-- Save Draft / Update -->
        <button 
          v-if="(form.status === 'draft' && settings.enable_approval) || isEditMode"
          type="button" 
          @click="updateStatus(isEditMode ? form.status : 'draft')"
          class="px-6 py-2.5 bg-white dark:bg-dark-800 border border-slate-200 dark:border-dark-700 text-slate-700 dark:text-slate-200 font-bold rounded-xl hover:bg-slate-50 dark:hover:bg-dark-700 transition-all flex items-center gap-2"
          :disabled="isSubmitting"
        >
          <Save class="w-4 h-4" /> {{ isEditMode ? (form.status === 'posted' ? 'Update Posted Revenue' : 'Update Draft') : 'Save Draft' }}
        </button>

        <button type="button" @click="$router.push('/finance/revenue')" class="px-6 py-2.5 text-slate-500 font-medium hover:bg-slate-100 rounded-lg transition-colors">Cancel</button>
      </div>

    </form>
  </div>
</template>

<script setup>
const { withApi } = useAppPath()
import { ref, reactive, computed, onMounted } from 'vue'
import { Plus, Trash2, CheckCircle, Send, Save } from 'lucide-vue-next'
import Swal from 'sweetalert2'
import Multiselect from '@vueform/multiselect'
import '@vueform/multiselect/themes/default.css'

const router = useRouter()
const route = useRoute()

const isEditMode = computed(() => !!route.query.id)

// State
const form = reactive({
  type: 'in', // always in for Revenue
  status: 'draft',
  date: new Date().toISOString().split('T')[0],
  cash_coa_id: null,
  description: '',
  lines: [
    { _id: 1, coa_id: null, description: '', amount: 0 }
  ]
})

const isSubmitting = ref(false)
const coaAccounts = ref([])
const settings = ref({ enable_approval: false, allow_edit_posted: true })

// Money Input Logic
const activeField = ref(null)
const tempValue = ref('')

const onFocusMoney = (idx, val) => {
  activeField.value = idx
  tempValue.value = val === 0 ? '' : val
}
const onInputMoney = (e) => {
  tempValue.value = e.target.value
}
const onBlurMoney = (idx, line) => {
  activeField.value = null
  let val = tempValue.value.toString().replace(/[^0-9,.-]/g, '').replace(/\./g, '').replace(',', '.')
  line.amount = parseFloat(val) || 0
  tempValue.value = ''
}

const formatMoney = (val) => {
  if (!val) return '0'
  return new Intl.NumberFormat('id-ID', { minimumFractionDigits: 0 }).format(val)
}
const formatCurrency = (val) => new Intl.NumberFormat('id-ID').format(val)

// Computed
const totalAmount = computed(() => form.lines.reduce((sum, l) => sum + (l.amount || 0), 0))

const cashCoaOptions = computed(() => {
  if (!coaAccounts.value) return []
  return coaAccounts.value
    .filter(a => {
      if (!a.is_postable) return false
      const sub = (a.account_subclass || '').toUpperCase()
      const name = (a.coa_name || '').toLowerCase()
      if (['KAS', 'CASH', 'PETTY_CASH', 'BANK'].includes(sub)) return true
      if (name.includes('kas') || name.includes('cash') || name.includes('bank')) return true
      return false
    })
    .map(acc => ({ value: acc.coa_id, label: acc.coa_name }))
})

const revenueCategoryOptions = computed(() => {
  if (!coaAccounts.value) return []
  return coaAccounts.value
    .filter(a => {
      if (!a.is_postable) return false
      const sub = (a.account_subclass || '').toUpperCase()
      const name = (a.coa_name || '').toLowerCase()
      if (['KAS', 'CASH', 'PETTY_CASH', 'BANK'].includes(sub)) return false
      if (name.includes('kas') || name.includes('cash') || name.includes('bank')) return false
      return true
    })
    .map(acc => ({ value: acc.coa_id, label: acc.coa_name }))
})

// Methods
const addLine = () => {
  form.lines.push({ _id: Date.now(), coa_id: null, description: '', amount: 0 })
}
const removeLine = (idx) => {
  form.lines.splice(idx, 1)
}

const fetchCoa = async () => {
  try {
    const isLocal = typeof window !== 'undefined' && window.location.hostname === 'localhost'
    const port = typeof window !== 'undefined' ? window.location.port : ''
    const apiBase = (isLocal && port === '3000') ? 'http://localhost/Zynero_Vue/api-php' : withApi('')

    const res = await $fetch(`${apiBase}/finance_coa.php?limit=1000`)
    coaAccounts.value = res.data 
  } catch (e) { console.error(e) }
}

const fetchSettings = async () => {
  try {
    const isLocal = typeof window !== 'undefined' && window.location.hostname === 'localhost'
    const port = typeof window !== 'undefined' ? window.location.port : ''
    const apiBase = (isLocal && port === '3000') ? 'http://localhost/Zynero_Vue/api-php' : withApi('')

    const res = await fetch(`${apiBase}/settings.php`)
    if (res.ok) {
      const data = await res.json()
      if (data) {
        settings.value = data
        if (!isEditMode.value) {
            form.status = data.enable_approval ? 'draft' : 'posted'
        }
      }
    }
  } catch (e) { console.warn('Failed to load settings', e) }
}

const { user, branchId, initBranch } = useCurrentBranch()

const canApprove = computed(() => {
  if (!user.value) return false
  const role = (user.value.role_name || '').toLowerCase()
  return ['admin', 'owner', 'manager', 'head_office', 'finance_manager'].includes(role)
})

const updateStatus = async (newStatus) => {
  if (!form.cash_coa_id) return Swal.fire('Wait', 'Tolong pilih Deposit To', 'warning')
  if (totalAmount.value <= 0) return Swal.fire('Wait', 'Total amount must be greater than 0', 'warning')

  const validLines = form.lines.filter(l => l.amount > 0)
  if (validLines.length === 0) return Swal.fire('Wait', 'Harus ada rincian yang diisi', 'warning')
  for (const l of validLines) {
      if(!l.coa_id) return Swal.fire('Wait', 'Tolong pilih kategori untuk semua rincian yang diisi', 'warning')
  }

  isSubmitting.value = true
  
  try {
     const payload = {
         cash_id: route.query.id || null,
         status: newStatus,
         branch_id: branchId.value,
         type: 'in', // always in
         date: form.date,
         cash_coa_id: form.cash_coa_id,
         description: form.description,
         lines: validLines.map(l => ({
            coa_id: l.coa_id,
            description: l.description,
            amount: l.amount
         }))
     }

     const isLocal = typeof window !== 'undefined' && window.location.hostname === 'localhost'
     const port = typeof window !== 'undefined' ? window.location.port : ''
     const apiBase = (isLocal && port === '3000') ? 'http://localhost/Zynero_Vue/api-php' : withApi('')

     await $fetch(`${apiBase}/finance_cash_transaction.php`, { 
         method: 'POST',
         body: payload
     })

     let msg = 'Transaction saved.'
     if (newStatus === 'pending') msg = 'Submitted for Approval'
     if (newStatus === 'posted') msg = 'Transaction Approved & Posted'
     
     await Swal.fire({
          icon: 'success',
          title: 'Success',
          text: msg,
          timer: 1500,
          showConfirmButton: false
     })
     
     router.push('/finance/revenue')

  } catch (e) {
      Swal.fire('Error', e.message || 'Failed to save', 'error')
  } finally {
      isSubmitting.value = false
  }
}

const submitForm = () => updateStatus('draft')

const loadTransaction = async (id) => {
  try {
    const isLocal = typeof window !== 'undefined' && window.location.hostname === 'localhost'
    const port = typeof window !== 'undefined' ? window.location.port : ''
    const apiBase = (isLocal && port === '3000') ? 'http://localhost/Zynero_Vue/api-php' : withApi('')

    const res = await $fetch(`${apiBase}/finance_cash_transaction.php?id=${id}`)
    
    // Check permission logic
    if (res.status === 'posted' && !settings.value.allow_edit_posted) { 
      await Swal.fire({
        icon: 'warning',
        title: 'Locked',
        text: 'This transaction is posted and cannot be edited due to system settings.',
        confirmButtonColor: '#3b82f6'
      })
      router.push('/finance/revenue')
      return
    }
    
    form.status = res.status || 'draft'
    form.date = res.transaction_date.split('T')[0]
    form.cash_coa_id = res.cash_account_id
    form.description = res.description
    
    if (res.lines && res.lines.length > 0) {
      form.lines = res.lines.map(l => ({
        _id: Date.now() + Math.random(),
        coa_id: l.coa_id,
        description: l.description,
        amount: Number(l.amount)
      }))
    }
  } catch (e) {
    Swal.fire('Error', 'Failed to load transaction', 'error')
    router.push('/finance/revenue')
  }
}

onMounted(async () => {
  initBranch()
  await fetchSettings()
  fetchCoa()
  if (route.query.id) loadTransaction(route.query.id)
})
</script>

<style>
/* Multiselect Theme Logic */
.multiselect-custom {
  --ms-bg: #ffffff;
  --ms-border-color: #cbd5e1;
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
