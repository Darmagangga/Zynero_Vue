<template>
  <div class="max-w-[1600px] mx-auto space-y-8 animate-fade-in relative z-10">
    
    <!-- Title Section -->
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
      <div>
        <h1 class="text-3xl font-bold text-slate-900 dark:text-white mb-2">{{ isEditMode ? t('journal_form.edit_title') : t('journal_form.create_title') }}</h1>
        <p class="text-slate-500">{{ isEditMode ? journalNumber : t('journal_form.create_subtitle') }}</p>
      </div>
      <button @click="$router.push('/finance/journal')" class="w-full rounded-lg border border-slate-200 bg-white px-4 py-2 text-sm font-medium transition-colors hover:bg-slate-50 dark:border-dark-700 dark:bg-dark-800 sm:w-auto">
        {{ t('journal_form.back_to_list') }}
      </button>
    </div>

    <!-- Form Card -->
    <form @submit.prevent="submitForm" class="bg-white dark:bg-dark-800 rounded-2xl border border-slate-200 dark:border-dark-700 shadow-sm overflow-hidden">

      <!-- Header Section -->
      <div class="space-y-6 border-b border-slate-100 p-4 dark:border-dark-700 sm:p-8">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
          
          <!-- Journal Date -->
          <div class="space-y-2">
            <label class="block text-sm font-semibold text-slate-700 dark:text-slate-200">
              {{ t('journal_form.date') }} <span class="text-red-500">*</span>
            </label>
            <input 
              v-model="form.journal_date" 
              type="date" 
              class="w-full px-4 py-2.5 rounded-lg border border-slate-300 dark:border-dark-700 bg-white dark:bg-dark-900 focus:ring-2 focus:ring-primary-500/20 focus:border-primary-500 outline-none transition-all"
              required
            />
          </div>

          <!-- {{ t('journal_form.status') }} -->
          <div class="space-y-2">
            <label class="block text-sm font-semibold text-slate-700 dark:text-slate-200">
              {{ t('journal_form.status') }}
            </label>
            <div class="flex items-center">
              <span 
                class="px-3 py-1.5 rounded-full text-xs font-bold capitalize border"
                :class="form.status === 'posted' 
                  ? 'bg-green-50 text-green-700 border-green-200 dark:bg-green-900/20 dark:text-green-400 dark:border-green-800' 
                  : (form.status === 'pending' ? 'bg-blue-50 text-blue-700 border-blue-200' : 'bg-amber-50 text-amber-700 border-amber-200')"
              >
                {{ form.status === 'pending' ? t('journal_form.need_approval') : (form.status || t('journal_form.draft')) }}
              </span>
            </div>
          </div>

        </div>

        <!-- Description -->
        <div class="space-y-2">
          <label class="block text-sm font-semibold text-slate-700 dark:text-slate-200">
            {{ t('journal_form.description') }}
          </label>
          <textarea 
            v-model="form.description" 
            rows="2" 
            :placeholder="t('journal_form.description_placeholder')"
            class="w-full px-4 py-3 rounded-lg border border-slate-300 dark:border-dark-700 bg-white dark:bg-dark-900 focus:ring-2 focus:ring-primary-500/20 focus:border-primary-500 outline-none transition-all placeholder:text-slate-400 resize-none"
          ></textarea>
        </div>
      </div>

      <!-- Detail Lines Section -->
      <div class="space-y-4 p-4 sm:p-8">
        <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
          <h3 class="text-lg font-bold text-slate-900 dark:text-white">{{ t('journal_form.journal_lines') }}</h3>
          <button type="button" @click="addLine" class="flex items-center justify-center gap-1.5 rounded-lg bg-primary-50 px-3 py-2 text-sm font-medium text-primary-600 transition-colors hover:bg-primary-100">
            <Plus class="w-4 h-4" /> {{ t('journal_form.add_line') }}
          </button>
        </div>

        <div class="space-y-3 md:hidden">
          <div
            v-for="(line, idx) in form.lines"
            :key="line._id"
            class="rounded-2xl border border-slate-200 bg-slate-50 p-4 dark:border-dark-700 dark:bg-dark-900"
          >
            <div class="mb-3 flex items-center justify-between">
              <h4 class="text-sm font-bold text-slate-900 dark:text-white">{{ t('journal_form.line', { number: idx + 1 }) }}</h4>
              <button
                type="button"
                @click="removeLine(idx)"
                class="rounded-lg p-2 text-slate-400 transition-colors hover:bg-red-50 hover:text-red-500"
              >
                <Trash2 class="w-4 h-4" />
              </button>
            </div>

            <div class="space-y-3">
              <div>
                <label class="mb-1 block text-xs font-bold uppercase tracking-wider text-slate-400">{{ t('journal_form.account_coa') }}</label>
                <Multiselect
                  v-model="line.coa_id"
                  :options="coaOptions"
                  :searchable="true"
                  valueProp="value"
                  label="label"
                  trackBy="label"
                  :placeholder="t('journal_form.select_account')"
                  :noOptionsText="t('journal_form.no_accounts_found')"
                  class="multiselect-custom"
                  :teleport="true"
                />
              </div>

              <div>
                <label class="mb-1 block text-xs font-bold uppercase tracking-wider text-slate-400">{{ t('journal_form.description') }}</label>
                <input
                  v-model="line.description"
                  type="text"
                  class="w-full rounded-lg border border-slate-200 bg-white px-3 py-3 text-sm focus:outline-none focus:ring-1 focus:ring-primary-500 dark:border-dark-600 dark:bg-dark-800"
                />
              </div>

              <div class="grid grid-cols-2 gap-3">
                <div>
                  <label class="mb-1 block text-xs font-bold uppercase tracking-wider text-slate-400">{{ t('journal_form.debit') }}</label>
                  <input
                    type="text"
                    :value="activeField === 'debit-' + line._id ? tempValues['debit-' + line._id] : formatMoney(line.debit)"
                    placeholder="0,00"
                    @focus="onFocusMoney(line, 'debit')"
                    @blur="onBlurMoney(line, 'debit')"
                    @input="onInputMoney($event, line, 'debit')"
                    class="w-full rounded-lg border border-slate-200 bg-white px-3 py-3 text-right font-mono text-sm focus:outline-none focus:ring-1 focus:ring-primary-500 dark:border-dark-600 dark:bg-dark-800"
                  />
                </div>
                <div>
                  <label class="mb-1 block text-xs font-bold uppercase tracking-wider text-slate-400">{{ t('journal_form.credit') }}</label>
                  <input
                    type="text"
                    :value="activeField === 'credit-' + line._id ? tempValues['credit-' + line._id] : formatMoney(line.credit)"
                    placeholder="0,00"
                    @focus="onFocusMoney(line, 'credit')"
                    @blur="onBlurMoney(line, 'credit')"
                    @input="onInputMoney($event, line, 'credit')"
                    class="w-full rounded-lg border border-slate-200 bg-white px-3 py-3 text-right font-mono text-sm focus:outline-none focus:ring-1 focus:ring-primary-500 dark:border-dark-600 dark:bg-dark-800"
                  />
                </div>
              </div>
            </div>
          </div>

          <div class="rounded-2xl border border-slate-200 bg-slate-50 p-4 dark:border-dark-700 dark:bg-dark-900">
            <div class="flex justify-between text-sm text-slate-500">
              <span>{{ t('journal_form.total_debit') }}</span>
              <span class="font-mono font-bold text-slate-900 dark:text-white">{{ formatCurrency(totalDebit) }}</span>
            </div>
            <div class="mt-2 flex justify-between text-sm text-slate-500">
              <span>{{ t('journal_form.total_credit') }}</span>
              <span class="font-mono font-bold text-slate-900 dark:text-white">{{ formatCurrency(totalCredit) }}</span>
            </div>
            <div v-if="isUnbalanced" class="mt-3 rounded-xl bg-red-50 px-3 py-2 text-center text-xs font-bold text-red-500 dark:bg-red-900/20">
              {{ t('journal_form.difference', { amount: formatCurrency(Math.abs(totalDebit - totalCredit)) }) }}
            </div>
          </div>
        </div>

        <!-- Lines Table -->
        <div class="hidden rounded-xl border border-slate-200 dark:border-dark-700 md:block">
          <table class="w-full text-sm">
            <thead class="bg-slate-50 dark:bg-dark-900">
              <tr>
                <th class="px-4 py-3 text-left text-xs uppercase font-semibold text-slate-500 w-[35%]">{{ t('journal_form.account_coa') }}</th>
                <th class="px-4 py-3 text-left text-xs uppercase font-semibold text-slate-500">{{ t('journal_form.description') }}</th>
                <th class="px-4 py-3 text-right text-xs uppercase font-semibold text-slate-500 w-[18%]">{{ t('journal_form.debit') }}</th>
                <th class="px-4 py-3 text-right text-xs uppercase font-semibold text-slate-500 w-[18%]">{{ t('journal_form.credit') }}</th>
                <th class="px-4 py-3 w-12"></th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-dark-700">
              <tr v-for="(line, idx) in form.lines" :key="line._id" class="group">
                <!-- COA Select -->
                <td class="px-4 py-2">
                  <Multiselect
                    v-model="line.coa_id"
                    :options="coaOptions"
                    :searchable="true"
                    valueProp="value"
                    label="label"
                    trackBy="label"
                    :placeholder="t('journal_form.select_account')"
                    :noOptionsText="t('journal_form.no_accounts_found')"
                    class="multiselect-custom"
                    :teleport="true"
                  />
                </td>

                <!-- Line Description -->
                <td class="px-4 py-2">
                  <input 
                    v-model="line.description" 
                    type="text" 
                    placeholder=""
                    class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-dark-600 bg-white dark:bg-dark-900 text-sm focus:outline-none focus:ring-1 focus:ring-primary-500 placeholder:text-slate-400"
                  />
                </td>

                <!-- Debit -->
                <td class="px-4 py-2">
                  <input 
                    type="text" 
                    :value="activeField === 'debit-' + line._id ? tempValues['debit-' + line._id] : formatMoney(line.debit)"
                    placeholder="0,00"
                    @focus="onFocusMoney(line, 'debit')"
                    @blur="onBlurMoney(line, 'debit')"
                    @input="onInputMoney($event, line, 'debit')"
                    class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-dark-600 bg-white dark:bg-dark-900 text-sm text-right font-mono focus:outline-none focus:ring-1 focus:ring-primary-500 placeholder:text-slate-400"
                  />
                </td>

                <!-- Credit -->
                <td class="px-4 py-2">
                  <input 
                    type="text" 
                    :value="activeField === 'credit-' + line._id ? tempValues['credit-' + line._id] : formatMoney(line.credit)"
                    placeholder="0,00"
                    @focus="onFocusMoney(line, 'credit')"
                    @blur="onBlurMoney(line, 'credit')"
                    @input="onInputMoney($event, line, 'credit')"
                    class="w-full px-3 py-2 rounded-lg border border-slate-200 dark:border-dark-600 bg-white dark:bg-dark-900 text-sm text-right font-mono focus:outline-none focus:ring-1 focus:ring-primary-500 placeholder:text-slate-400"
                  />
                </td>

                <!-- Remove -->
                <td class="px-2 py-2 text-center">
                  <button 
                    type="button" 
                    @click="removeLine(idx)" 
                    class="p-1.5 text-slate-400 hover:text-red-500 hover:bg-red-50 rounded-lg transition-colors"
                  >
                    <Trash2 class="w-4 h-4" />
                  </button>
                </td>
              </tr>
            </tbody>

            <!-- Totals -->
            <tfoot class="bg-slate-50 dark:bg-dark-900 border-t-2 border-slate-200 dark:border-dark-600">
              <tr>
                <td colspan="2" class="px-4 py-3 text-right text-sm font-bold text-slate-700 dark:text-slate-300">{{ t('journal_form.total') }}</td>
                <td class="px-4 py-3 text-right font-mono font-bold text-slate-900 dark:text-white">{{ formatCurrency(totalDebit) }}</td>
                <td class="px-4 py-3 text-right font-mono font-bold text-slate-900 dark:text-white">{{ formatCurrency(totalCredit) }}</td>
                <td></td>
              </tr>
              <tr v-if="isUnbalanced">
                <td colspan="5" class="px-4 py-2 text-center">
                  <span class="text-red-500 text-xs font-bold bg-red-50 dark:bg-red-900/20 px-3 py-1 rounded-full">
                    {{ t('journal_form.unbalanced', { amount: formatCurrency(Math.abs(totalDebit - totalCredit)) }) }}
                  </span>
                </td>
              </tr>
            </tfoot>
          </table>
        </div>
      </div>

      <!-- Submit Section -->
      <div class="flex flex-col gap-4 border-t border-slate-100 bg-slate-50 px-4 py-4 dark:border-dark-700 dark:bg-dark-900 sm:px-8 sm:py-6 lg:flex-row lg:items-center lg:justify-between">
        
        <!-- {{ t('journal_form.void') }} Button (Only in Edit Mode) -->
        <div class="w-full lg:w-auto">
          <button 
            v-if="isEditMode" 
            type="button" 
            @click="voidJournal" 
            class="flex w-full items-center justify-center gap-2 rounded-lg bg-red-50 px-6 py-3 font-medium text-red-600 transition-colors hover:bg-red-100 dark:bg-red-900/20 dark:text-red-400 dark:hover:bg-red-900/30 lg:w-auto"
          >
            <XCircle class="w-4 h-4" /> {{ t('journal_form.void') }}
          </button>
        </div>

        <!-- Actions -->
        <div class="flex w-full flex-col gap-3 sm:flex-row sm:flex-wrap lg:w-auto lg:justify-end">
          <!-- Post Immediately (When Approval is Not Needed) -->
          <button 
            v-if="!isEditMode && form.status === 'posted'"
            type="button" 
            @click="submitForm()"
            class="flex w-full items-center justify-center gap-2 rounded-xl bg-primary-600 px-6 py-3 font-bold text-white shadow-lg transition-all hover:bg-primary-500 hover:scale-105 active:scale-95 sm:w-auto"
            :disabled="isSubmitting"
          >
            <Send class="w-4 h-4" /> {{ t('journal_form.post_journal') }}
          </button>

          <!-- Approve Button (Manager) -->
          <button 
            v-if="canApprove && (form.status === 'draft' || form.status === 'pending')"
            type="button" 
            @click="form.status='posted'; submitForm()"
            class="flex w-full items-center justify-center gap-2 rounded-xl bg-green-600 px-6 py-3 font-bold text-white shadow-lg transition-all hover:bg-green-500 hover:scale-105 active:scale-95 sm:w-auto"
            :disabled="isSubmitting"
          >
            <CheckCircle class="w-4 h-4" /> {{ t('journal_form.approve_post') }}
          </button>

          <!-- {{ t('journal_form.submit_approval') }} (Draft -> Pending) -->
          <button 
            v-if="form.status === 'draft'"
            type="button" 
            @click="form.status='pending'; submitForm()"
            class="flex w-full items-center justify-center gap-2 rounded-xl bg-blue-600 px-6 py-3 font-bold text-white shadow-lg transition-all hover:bg-blue-500 hover:scale-105 active:scale-95 sm:w-auto"
            :disabled="isSubmitting"
          >
            <Send class="w-4 h-4" /> {{ t('journal_form.submit_approval') }}
          </button>
          
           <!-- Save Draft / Update -->
          <button 
            v-if="(form.status === 'draft' && !isEditMode) || isEditMode"
            type="button" 
            @click="isEditMode ? submitForm() : (form.status='draft', submitForm())"
            class="flex w-full items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-6 py-3 font-bold text-slate-700 transition-all hover:bg-slate-50 dark:border-dark-700 dark:bg-dark-800 dark:text-slate-200 sm:w-auto"
            :disabled="isSubmitting"
          >
            <Save class="w-4 h-4" /> {{ isEditMode ? (form.status === 'posted' ? t('journal_form.update_posted') : t('journal_form.update_journal')) : t('journal_form.save_draft') }}
          </button>

          <button type="button" @click="$router.push('/finance/journal')" class="w-full rounded-lg px-6 py-3 font-medium text-slate-500 transition-colors hover:bg-slate-100 dark:hover:bg-dark-800 sm:w-auto">
            {{ t('journal_form.cancel') }}
          </button>
        </div>
      </div>

    </form>
    
  </div>
</template>

<script setup>
const { withApi } = useAppPath()
import { ref, reactive, computed, watch, onMounted, onUnmounted, nextTick } from 'vue'
import { Plus, Trash2, CheckCircle, Send, Save, XCircle } from 'lucide-vue-next'
import Swal from 'sweetalert2'
import Multiselect from '@vueform/multiselect'
import '@vueform/multiselect/themes/default.css'
const { locale, t } = useLocale()

const router = useRouter()
const route = useRoute()

// --- Edit Mode ---
const editId = computed(() => route.query.id || null)
const isEditMode = computed(() => !!editId.value)
const journalNumber = ref('')

// --- State ---
const createLine = () => ({
  _id: Date.now() + Math.random(), // Unique ID for keying
  coa_id: null,
  coa_code: '',
  coa_name: '',
  description: '',
  debit: 0,
  credit: 0
})

const form = reactive({
  journal_date: new Date().toISOString().split('T')[0],
  description: '',
  status: 'draft',
  lines: [
    createLine(),
    createLine()
  ]
})

const isSubmitting = ref(false)
const coaAccounts = ref([])
const activeDropdown = ref(null)
const coaSearch = ref('')
const coaSearchInput = ref(null)
const dropdownRefs = {}

// --- Computed ---
const totalDebit = computed(() => form.lines.reduce((sum, l) => sum + (Number(l.debit) || 0), 0))
const totalCredit = computed(() => form.lines.reduce((sum, l) => sum + (Number(l.credit) || 0), 0))
const isUnbalanced = computed(() => Math.abs(totalDebit.value - totalCredit.value) > 0.01)
const canRemoveLine = computed(() => form.lines.length > 1)

const filteredCoaAccounts = computed(() => {
  const postable = coaAccounts.value.filter(a => a.is_postable)
  if (!coaSearch.value) return postable
  const q = coaSearch.value.toLowerCase()
  return postable.filter(a => 
    a.coa_code.toLowerCase().includes(q) || a.coa_name.toLowerCase().includes(q)
  )
})

const coaOptions = computed(() => {
  if (!coaAccounts.value) return []
  return coaAccounts.value
    .filter(acc => acc.is_postable == 1)
    .map(acc => ({
      value: acc.coa_id,
      label: `${acc.coa_code} - ${acc.coa_name}`
    }))
})

const voidJournal = async () => {
  const confirm = await Swal.fire({
    title: t('journal_form.void_title'),
    text: t('journal_form.void_text'),
    icon: 'warning',
    showCancelButton: true,
    confirmButtonText: t('journal_form.void_confirm'),
    confirmButtonColor: '#ef4444'
  })

  if (confirm.isConfirmed) {
    try {
      isSubmitting.value = true
      const isLocal = typeof window !== 'undefined' && window.location.hostname === 'localhost'
      const port = typeof window !== 'undefined' ? window.location.port : ''
      const apiBase = (isLocal && port === '3000') ? 'http://localhost/Zynero_Vue/api-php' : withApi('')

      await $fetch(`${apiBase}/finance_journal.php`, {
        method: 'DELETE',
        body: { journal_id: editId.value }
      })
      
      useState('journal-list').value = null // Clear cache
      
      await Swal.fire({
        title: t('journal_form.void_success_title'),
        text: t('journal_form.void_success_text'),
        icon: 'success',
        timer: 1500,
        showConfirmButton: false
      })
      router.push('/finance/journal')
    } catch (err) {
      console.error('Void error', err)
      Swal.fire(t('journal_form.failed_title'), err.data?.statusMessage || t('journal_form.void_failed'), 'error')
    } finally {
      isSubmitting.value = false
    }
  }
}

const { user } = useCurrentBranch()
const canApprove = computed(() => {
  if (!user.value) return false
  const role = (user.value.role_name || '').toLowerCase()
  return ['admin', 'owner', 'manager', 'head_office', 'finance_manager'].includes(role)
})

const approveJournal = async () => {
  isSubmitting.value = true
  try {
    const { branchId } = useCurrentBranch()
    // Reuse payload logic or just update status?
    // Let's reload lines to be safe or just use form data.
    // Assuming form is valid.
    
    // Validate lines first
    const validLines = form.lines.filter(l => l.coa_id && (l.debit > 0 || l.credit > 0))
    if (validLines.length < 2) {
       isSubmitting.value = false
       return Swal.fire({ icon: 'warning', title: t('journal_form.incomplete_title'), text: t('journal_form.invalid_data'), confirmButtonColor: '#3b82f6' })
    }

    const payload = {
       journal_id: editId.value,
       journal_date: form.journal_date,
       description: form.description,
       status: 'posted', // Force Posted
       branch_id: branchId.value,
       lines: validLines.map(l => ({
        coa_id: l.coa_id,
        description: l.description,
        debit: l.debit,
        credit: l.credit
      }))
    }
    
    const isLocal = typeof window !== 'undefined' && window.location.hostname === 'localhost'
    const port = typeof window !== 'undefined' ? window.location.port : ''
    const apiBase = (isLocal && port === '3000') ? 'http://localhost/Zynero_Vue/api-php' : withApi('')

    await $fetch(`${apiBase}/finance_journal.php`, {
        method: 'POST',
        body: payload
      })

    useState('journal-list').value = null // Clear cache
    
    await Swal.fire(t('journal_form.approved_title'), t('journal_form.approved_text'), 'success')
    router.push('/finance/journal')

  } catch (e) {
     Swal.fire(t('journal_form.failed_title'), e.message, 'error')
  } finally {
     isSubmitting.value = false
  }
}

// Close dropdown on click outside
const onClickOutside = (e) => {
  if (activeDropdown.value !== null) {
    const ref = dropdownRefs[activeDropdown.value]
    if (ref && !ref.contains(e.target)) {
      activeDropdown.value = null
      coaSearch.value = ''
    }
  }
}

// --- Methods ---
const setDropdownRef = (el, idx) => { if (el) dropdownRefs[idx] = el }

const getCoaLabel = (coaId) => {
  if (!coaId) return t('journal_form.select_account')
  const acc = coaAccounts.value.find(a => a.coa_id === coaId)
  return acc ? `${acc.coa_code} - ${acc.coa_name}` : t('journal_form.select_account')
}

const toggleCoaDropdown = (idx) => {
  if (activeDropdown.value === idx) {
    activeDropdown.value = null
    coaSearch.value = ''
  } else {
    activeDropdown.value = idx
    coaSearch.value = ''
    nextTick(() => coaSearchInput.value?.focus())
  }
}

const selectCoa = (idx, acc) => {
  form.lines[idx].coa_id = acc.coa_id
  form.lines[idx].coa_code = acc.coa_code
  form.lines[idx].coa_name = acc.coa_name
  activeDropdown.value = null
  coaSearch.value = ''
}

const addLine = () => {
  form.lines.push(createLine())
}

// --- Money Input Handling ---
const activeField = ref(null)
const tempValues = reactive({})

const formatMoney = (val) => {
  if (val === '' || val === null || val === undefined) return '0'
  return new Intl.NumberFormat('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 }).format(val)
}

const onFocusMoney = (line, type) => {
  const key = `${type}-${line._id}`
  activeField.value = key
  // Init temp value for this specific field
  tempValues[key] = line[type] === 0 ? '' : Number(line[type])
}

const onBlurMoney = (line, type) => {
  activeField.value = null
  const key = `${type}-${line._id}`
  delete tempValues[key] // Cleanup
  
  if (line[type] === '' || isNaN(line[type])) line[type] = 0
}

const onInputMoney = (event, line, type) => {
  const val = event.target.value
  const key = `${type}-${line._id}`
  
  // Store raw typing specifically for this field
  tempValues[key] = val 
  
  // Standard JS Float logic
  let clean = val.replace(/,/g, '.')
  const parsed = parseFloat(clean)
  line[type] = isNaN(parsed) ? 0 : parsed

  // Auto-zero opposite
  if (type === 'debit' && line.debit > 0) line.credit = 0
  if (type === 'credit' && line.credit > 0) line.debit = 0
}

const removeLine = (idx) => {
  form.lines.splice(idx, 1)
}

const formatCurrency = (val) => {
  return Number(val || 0).toLocaleString('id-ID', { minimumFractionDigits: 0 })
}

const fetchCoaAccounts = async () => {
  try {
    const isLocal = typeof window !== 'undefined' && window.location.hostname === 'localhost'
    const port = typeof window !== 'undefined' ? window.location.port : ''
    const apiBase = (isLocal && port === '3000') ? 'http://localhost/Zynero_Vue/api-php' : withApi('')

    const data = await $fetch(`${apiBase}/finance_coa.php?limit=1000`)
    if (data?.data) coaAccounts.value = data.data
  } catch (e) {
    console.error('Failed to load COA', e)
  }
}

const submitForm = async () => {
  // Validate lines
  const validLines = form.lines.filter(l => l.coa_id && (l.debit > 0 || l.credit > 0))
  if (validLines.length < 2) {
    return Swal.fire({ icon: 'warning', title: t('journal_form.incomplete_title'), text: t('journal_form.fill_two_lines'), confirmButtonColor: '#3b82f6' })
  }

  isSubmitting.value = true

  try {
const { branchId } = useCurrentBranch()

    const payload = {
      journal_id: isEditMode.value ? editId.value : undefined,
      journal_date: form.journal_date,
      description: form.description,
      status: form.status,
      branch_id: branchId.value,
      lines: validLines.map(l => ({
        coa_id: l.coa_id,
        description: l.description,
        debit: l.debit,
        credit: l.credit
      }))
    }

    const isLocal = typeof window !== 'undefined' && window.location.hostname === 'localhost'
    const port = typeof window !== 'undefined' ? window.location.port : ''
    const apiBase = (isLocal && port === '3000') ? 'http://localhost/Zynero_Vue/api-php' : withApi('')

    if (isEditMode.value) {
      await $fetch(`${apiBase}/finance_journal.php`, {
        method: 'POST',
        body: payload
      })
      await Swal.fire({
        icon: 'success',
        title: t('journal_form.updated_title'),
        text: t('journal_form.updated_text'),
        confirmButtonColor: '#3b82f6',
        timer: 2000,
        timerProgressBar: true
      })
    } else {
      await $fetch(`${apiBase}/finance_journal.php`, {
        method: 'POST',
        body: payload
      })
      await Swal.fire({
        icon: 'success',
        title: t('journal_form.saved_title'),
        text: t('journal_form.saved_text'),
        confirmButtonColor: '#3b82f6',
        timer: 2000,
        timerProgressBar: true
      })
    }

    useState('journal-list').value = null // Clear cache
    router.push('/finance/journal')

  } catch (error) {
    Swal.fire({
      icon: 'error',
      title: t('journal_form.failed_title'),
      text: error.data?.statusMessage || error.message,
      confirmButtonColor: '#3b82f6'
    })
  } finally {
    isSubmitting.value = false
  }
}

const fetchSettings = async () => {
  try {
    // Tentukan Base URL Settings (sama seperti di settings page logic)
    const isLocal = typeof window !== 'undefined' && window.location.hostname === 'localhost'
    const port = typeof window !== 'undefined' ? window.location.port : ''
    const apiBase = (isLocal && port === '3000') ? 'http://localhost/Zynero_Vue/api-php' : withApi('')

    const res = await fetch(`${apiBase}/settings.php`)
    if (res.ok) {
      const data = await res.json()
      if (data) {
        settings.value = data
        // Set Default {{ t('journal_form.status') }} bases on Approval
        if (!isEditMode.value) {
          form.status = data.enable_approval ? 'draft' : 'posted'
        }
      }
    }
  } catch (e) {
    console.warn('Failed to load settings', e)
  }
}

// Approval Logic State
const settings = ref({ enable_approval: false, allow_edit_posted: true })

const submitButtonText = computed(() => {
  if (isEditMode.value) return 'Update Journal'
  return settings.value.enable_approval ? 'Submit for Approval' : 'Post Journal'
})

// Load Journal Logic
const loadJournal = async (id) => {
  try {
    const isLocal = typeof window !== 'undefined' && window.location.hostname === 'localhost'
    const port = typeof window !== 'undefined' ? window.location.port : ''
    const apiBase = (isLocal && port === '3000') ? 'http://localhost/Zynero_Vue/api-php' : withApi('')

    const res = await $fetch(`${apiBase}/finance_journal.php?id=${id}`)
    const data = res?.header || res

    if (!data) return

    // CHECK PERMISSION: Allow Edit Posted?
    if (data.status === 'posted' && !settings.value.allow_edit_posted) {
      await Swal.fire({
        icon: 'warning',
        title: t('journal_form.locked_title'),
        text: t('journal_form.locked_text'),
        confirmButtonColor: '#3b82f6'
      })
      router.push('/finance/journal')
      return
    }

    form.journal_date = data.journal_date ? data.journal_date.split('T')[0] : new Date().toISOString().split('T')[0]
    form.description = data.description || ''
    form.status = data.status || 'draft'
    if (data.journal_number) journalNumber.value = data.journal_number

    // Map lines and init tempValues
    if (data.lines && data.lines.length > 0) {
      form.lines = data.lines.map(l => {
        const line = createLine()
        line.coa_id = l.coa_id
        line.description = l.description || ''
        line.debit = parseFloat(l.debit) || 0
        line.credit = parseFloat(l.credit) || 0
        
        // Init formatted values for inputs
        tempValues[`debit-${line._id}`] = formatMoney(line.debit)
        tempValues[`credit-${line._id}`] = formatMoney(line.credit)
        
        return line
      })
    }
  } catch (error) {
    console.error('Error loading journal:', error)
  }
}

onMounted(async () => {
  await fetchSettings() // Fetch settings first!
  fetchCoaAccounts()
  // No need for click outside listener on document if not using custom dropdown
  
  if (editId.value) {
    await loadJournal(editId.value)
  }
})
</script>

<style>
/* --- Multiselect Theme Logic --- */

/* 1. Default (Light Mode) */
.multiselect-custom {
  --ms-bg: #ffffff;
  --ms-border-color: #e2e8f0; /* slate-200 */
  --ms-text-color: #0f172a;   /* slate-900 */
  --ms-radius: 0.5rem;
  --ms-py: 0.5rem;
  --ms-px: 0.75rem;
  --ms-placeholder-color: #94a3b8;
  --ms-option-bg-selected: #6366f1; /* primary-500 */
  --ms-option-bg-selected-pointed: #6366f1;
  min-height: 42px;
}

/* Dropdown styling (Light) */
.multiselect-dropdown {
  background-color: #ffffff !important;
  border-color: #e2e8f0 !important;
  z-index: 9999 !important;
}

.multiselect-option {
  color: #0f172a !important;
}
.multiselect-option.is-pointed {
  background-color: #f1f5f9 !important; /* slate-100 */
}

/* 2. Dark Mode Overrides (Only when 'dark' class exists) */
html.dark .multiselect-custom {
  --ms-bg: #0f172a; /* dark-900 */
  --ms-border-color: #334155; /* dark-700 */
  --ms-text-color: #f1f5f9;   /* slate-100 */
  --ms-placeholder-color: #64748b;
  
  /* Fallback for wrapper */
  background-color: #0f172a !important;
  border-color: #334155 !important;
  color: #f1f5f9 !important;
}

/* Dropdown styling (Dark) */
html.dark .multiselect-dropdown {
  background-color: #0f172a !important;
  border-color: #334155 !important;
}

html.dark .multiselect-option {
   color: #f1f5f9 !important;
}
html.dark .multiselect-option.is-pointed {
   background-color: #1e293b !important; /* dark-800 */
}
html.dark .multiselect-option.is-selected {
   background-color: #6366f1 !important;
   color: white !important;
}

html.dark .multiselect-single-label {
  color: #f1f5f9 !important; 
}
</style>





