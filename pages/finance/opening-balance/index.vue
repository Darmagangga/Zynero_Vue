<template>
  <div class="p-6 md:p-8 space-y-8 max-w-[1600px] mx-auto">
    
    <!-- HEADER -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-white dark:bg-dark-800 p-6 rounded-2xl shadow-sm border border-slate-100 dark:border-dark-700">
      <div class="flex items-center gap-4">
        <div class="w-12 h-12 bg-primary-100 dark:bg-primary-900/30 text-primary-600 dark:text-primary-400 rounded-xl flex items-center justify-center">
          <Scale class="w-6 h-6" />
        </div>
        <div>
          <h1 class="text-2xl font-bold text-slate-900 dark:text-white leading-tight">Saldo Awal COA</h1>
          <!-- <p class="text-sm text-slate-500 mt-1">Atur saldo awal untuk masing-masing akun (Opening Balance).</p> -->
        </div>
      </div>
      
      <div class="flex items-center gap-3 w-full md:w-auto">
        <!-- Export & Import -->
        <div class="flex items-center gap-2 mr-2">
            <button 
                @click="exportData"
                class="flex items-center gap-2 px-4 py-2 bg-emerald-50 dark:bg-emerald-900/20 text-emerald-600 dark:text-emerald-400 font-bold rounded-xl border border-emerald-100 dark:border-emerald-800 hover:bg-emerald-100 transition-all text-sm"
                title="Unduh Saldo Awal ke Excel"
            >
                <Download class="w-4 h-4" /> Export Excel
            </button>
            <button 
                @click="$refs.fileInput.click()"
                class="flex items-center gap-2 px-4 py-2 bg-blue-50 dark:bg-blue-900/20 text-blue-600 dark:text-blue-400 font-bold rounded-xl border border-blue-100 dark:border-blue-800 hover:bg-blue-100 transition-all text-sm"
                title="Unggah Saldo Awal dari Excel/CSV"
            >
                <Upload class="w-4 h-4" /> Import Excel
            </button>
            <input 
                type="file" 
                ref="fileInput" 
                class="hidden" 
                accept=".csv,.xls,.xlsx"
                @change="handleImport"
            />
        </div>

       
        <div class="relative max-w-44">
          <input 
            type="date" 
            v-model="journalDate"
            class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 dark:border-dark-600 bg-white dark:bg-dark-900 text-sm focus:ring-2 focus:ring-primary-500/20 focus:border-primary-500 transition-all cursor-pointer shadow-sm"
          />
          <Calendar class="w-4 h-4 text-slate-400 absolute left-3.5 top-1/2 -translate-y-1/2 pointer-events-none" />
        </div>
        <button 
          @click="fetchData" 
          class="p-2.5 bg-slate-100 dark:bg-dark-700 hover:bg-slate-200 dark:hover:bg-dark-600 text-slate-600 dark:text-slate-300 rounded-xl transition-colors shadow-sm"
          title="Refresh Data"
        >
          <RefreshCw class="w-5 h-5" :class="{ 'animate-spin': loading }" />
        </button>
      </div>
    </div>

    <!-- MAIN FORM / TABLE -->
    <div class="bg-white dark:bg-dark-800 rounded-2xl border border-slate-200 dark:border-dark-700 shadow-xl overflow-hidden mb-24 relative">
      <div v-if="loading" class="absolute inset-0 z-10 bg-white/80 dark:bg-dark-900/80 backdrop-blur-sm flex justify-center items-center">
        <div class="flex flex-col items-center gap-3">
          <div class="w-10 h-10 border-4 border-primary-500 border-t-transparent rounded-full animate-spin"></div>
          <span class="text-sm font-medium text-slate-600">Loading akun...</span>
        </div>
      </div>

      <div class="overflow-x-auto">
        <table class="w-full text-left border-collapse">
          <thead>
            <tr class="bg-slate-50 dark:bg-dark-900/50 border-b border-slate-200 dark:border-dark-700">
              <th class="py-4 px-5 text-xs font-bold text-slate-500 uppercase tracking-widest whitespace-nowrap">Akun</th>
              <th class="py-4 px-5 text-xs font-bold text-slate-500 uppercase tracking-widest w-32 hidden sm:table-cell">Kategori</th>
              <th class="py-4 px-5 text-xs font-bold text-slate-500 uppercase tracking-widest text-right w-48">Debit (Rp)</th>
              <th class="py-4 px-5 text-xs font-bold text-slate-500 uppercase tracking-widest text-right w-48">Kredit (Rp)</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100 dark:divide-dark-700">
            <template v-for="(group, klass) in groupedCoas" :key="klass">
              <!-- Group Header -->
              <tr class="bg-slate-50/50 dark:bg-dark-800/50">
                <td colspan="4" class="py-2.5 px-5 text-xs font-bold text-primary-600 dark:text-primary-400 uppercase tracking-wider bg-primary-50/50 dark:bg-primary-900/10 border-y border-primary-100 dark:border-primary-900/30">
                  {{ klass }}
                </td>
              </tr>
              <!-- Items -->
              <tr v-for="c in group" :key="c.coa_id" class="hover:bg-slate-50 dark:hover:bg-dark-800/50 transition-colors group">
                <td class="py-3 px-5">
                  <div class="flex items-center gap-3">
                    <span class="text-xs font-mono font-bold text-slate-400 bg-slate-100 dark:bg-dark-700 px-2 py-1 rounded w-16 text-center">{{ c.coa_code }}</span>
                    <span class="font-medium text-slate-700 dark:text-slate-200">{{ c.coa_name }}</span>
                    <span 
                      v-if="c.normal_balance" 
                      class="text-[10px] uppercase font-bold px-1.5 py-0.5 rounded"
                      :class="c.normal_balance === 'Debit' ? 'bg-blue-50 text-blue-600 dark:bg-blue-900/30' : 'bg-emerald-50 text-emerald-600 dark:bg-emerald-900/30'"
                    >
                      NB {{ c.normal_balance === 'Debit' ? 'D' : 'K' }}
                    </span>
                    <span v-if="c.is_postable == 0" class="text-[10px] bg-slate-100 dark:bg-dark-700 text-slate-500 font-bold px-1.5 py-0.5 rounded">HEADER</span>
                  </div>
                </td>
                <td class="py-3 px-5 hidden sm:table-cell">
                  <span class="text-xs text-slate-500 line-clamp-1 truncate" :title="c.account_subclass">{{ c.account_subclass || '-' }}</span>
                </td>
                <td class="py-3 px-5 text-right w-48">
                  <div class="relative group" v-if="c.is_postable == 1">
                    <input 
                      type="text" 
                      class="w-full text-right bg-white dark:bg-dark-900 border border-slate-200 dark:border-dark-600 rounded-lg py-2 px-3 focus:outline-none focus:ring-2 focus:ring-blue-500/30 focus:border-blue-500 transition-all font-mono text-sm group-hover:border-blue-300"
                      :value="formatInput(c.debit)"
                      @input="e => updateValue(c, 'debit', e.target.value)"
                      @focus="e => e.target.select()"
                      :class="{'bg-blue-50/30 dark:bg-blue-900/10 border-blue-200 dark:border-blue-800 text-blue-700 dark:text-blue-400 font-bold': Number(c.debit) > 0}"
                    />
                  </div>
                  <div v-else class="text-right pr-4 text-slate-300">
                      -
                  </div>
                </td>
                <td class="py-3 px-5 text-right w-48">
                  <div class="relative group" v-if="c.is_postable == 1">
                    <input 
                      type="text" 
                      class="w-full text-right bg-white dark:bg-dark-900 border border-slate-200 dark:border-dark-600 rounded-lg py-2 px-3 focus:outline-none focus:ring-2 focus:ring-emerald-500/30 focus:border-emerald-500 transition-all font-mono text-sm group-hover:border-emerald-300"
                      :value="formatInput(c.credit)"
                      @input="e => updateValue(c, 'credit', e.target.value)"
                      @focus="e => e.target.select()"
                      :class="{'bg-emerald-50/30 dark:bg-emerald-900/10 border-emerald-200 dark:border-emerald-800 text-emerald-700 dark:text-emerald-400 font-bold': Number(c.credit) > 0}"
                    />
                  </div>
                  <div v-else class="text-right pr-4 text-slate-300">
                      -
                  </div>
                </td>
              </tr>
            </template>

            <!-- EMPTY STATE -->
            <tr v-if="coas.length === 0 && !loading">
              <td colspan="4" class="py-12 text-center text-slate-500">
                <div class="w-16 h-16 bg-slate-100 dark:bg-dark-800 rounded-full flex justify-center items-center mx-auto mb-4">
                  <Scale class="w-8 h-8 text-slate-400" />
                </div>
                <p>Tidak ada data COA aktif.</p>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- BOTTOM FLOATING ACTION BAR -->
    <div class="sticky bottom-0 -mx-6 md:-mx-8 mt-2 z-40 bg-white/90 dark:bg-dark-900/90 backdrop-blur-xl border-t border-slate-200 dark:border-dark-700 shadow-[0_-10px_40px_rgba(0,0,0,0.05)] px-6 sm:px-8 py-4 flex flex-col sm:flex-row items-center justify-between gap-4">
      <div class="flex items-center gap-6 text-sm">
        <div class="flex flex-col">
          <span class="text-slate-500 font-medium">Total Debit</span>
          <span class="text-xl font-bold font-mono text-blue-600">{{ formatCurrency(totalDebit) }}</span>
        </div>
        <div class="w-px h-8 bg-slate-200 dark:bg-dark-700"></div>
        <div class="flex flex-col">
          <span class="text-slate-500 font-medium">Total Kredit</span>
          <span class="text-xl font-bold font-mono text-emerald-600">{{ formatCurrency(totalCredit) }}</span>
        </div>
        <div class="w-px h-8 bg-slate-200 dark:bg-dark-700"></div>
        <div class="flex flex-col">
          <span class="text-slate-500 font-medium">Selisih (Balance)</span>
          <span 
            class="text-xl font-bold font-mono"
            :class="diff === 0 ? 'text-slate-800 dark:text-white' : 'text-red-500'"
          >
            {{ formatCurrency(diff) }}
          </span>
        </div>
      </div>
      
      <div class="flex items-center gap-3 w-full sm:w-auto">
        <div v-if="diff !== 0" class="text-red-500 text-xs font-bold px-3 py-1.5 bg-red-50 rounded-lg animate-pulse hidden md:block">
          Ã¢Å¡Â Ã¯Â¸Â Tidak Seimbang (Unbalanced)
        </div>
        <button 
          @click="saveBalance"
          :disabled="saving || diff !== 0"
          class="flex-1 sm:flex-none flex items-center justify-center gap-2 px-8 py-3 bg-primary-600 text-white font-bold rounded-xl shadow-lg shadow-primary-500/30 hover:bg-primary-500 hover:-translate-y-0.5 transition-all disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:translate-y-0"
        >
          <span v-if="saving" class="w-5 h-5 border-2 border-white/30 border-t-white rounded-full animate-spin"></span>
          <Save v-else class="w-5 h-5" />
          <span>{{ saving ? 'Menyimpan...' : 'Simpan Saldo Awal' }}</span>
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
const { withApi } = useAppPath()
import { ref, computed, watch, onMounted } from 'vue'
import { Scale, Calendar, RefreshCw, Save, Download, Upload } from 'lucide-vue-next'
import Swal from 'sweetalert2'

useHead({ title: 'Saldo Awal COA - Zynero' })

const selectedBranch = ref(null)
const journalDate = ref(new Date().toISOString().split('T')[0])
const coas = ref([])
const loading = ref(false)
const saving = ref(false)

// Grouping logic for clean UI
const groupedCoas = computed(() => {
  const groups = {}
  coas.value.forEach(c => {
    const k = c.account_class || 'Lainnya'
    if (!groups[k]) groups[k] = []
    groups[k].push(c)
  })
  return groups
})

const normalizeLineAmounts = (line) => {
    const debit = Number(line?.debit) || 0
    const credit = Number(line?.credit) || 0
    return {
        debit: Math.max(debit, 0) + Math.max(-credit, 0),
        credit: Math.max(credit, 0) + Math.max(-debit, 0)
    }
}

const parseSignedInput = (rawStr) => {
    const raw = String(rawStr ?? '').trim()
    if (!raw) return 0

    const negative = raw.startsWith('-')
    const digits = raw.replace(/[^0-9]/g, '')
    if (!digits) return 0

    const parsed = Number.parseInt(digits, 10)
    if (!Number.isFinite(parsed)) return 0
    return negative ? -parsed : parsed
}

// Totals calculation
const totalDebit = computed(() => coas.value.reduce((s, c) => s + normalizeLineAmounts(c).debit, 0))
const totalCredit = computed(() => coas.value.reduce((s, c) => s + normalizeLineAmounts(c).credit, 0))
const diff = computed(() => Math.abs(totalDebit.value - totalCredit.value))

// API Base
const getApiBase = () => {
    const isLocal = typeof window !== 'undefined' && window.location.hostname === 'localhost'
    const port = typeof window !== 'undefined' ? window.location.port : ''
    return (isLocal && port === '3000') ? 'http://localhost/Zynero_Vue/api-php' : withApi('')
}

// Formatters
const formatCurrency = (val) => new Intl.NumberFormat('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 0 }).format(Math.round(Number(val) || 0))

// Format input dynamically while typing
const formatInput = (val) => {
    if (!val || val == 0) return ''
    return formatCurrency(val)
}

// Update unformatted values into the array
const updateValue = (item, field, rawStr) => {
    item[field] = parseSignedInput(rawStr)
}

const exportData = () => {
    const apiBase = getApiBase()
    const bId = selectedBranch.value || 0
    window.open(`${apiBase}/finance_opening_balance_export.php?branch_id=${bId}`, '_blank')
}

const fileInput = ref(null)
const handleImport = async (e) => {
    const file = e.target.files[0]
    if (!file) return

    const formData = new FormData()
    formData.append('file', file)

    loading.value = true
    try {
        const apiBase = getApiBase()
        const res = await $fetch(`${apiBase}/finance_opening_balance_import.php`, {
            method: 'POST',
            body: formData
        })

        const parsed = typeof res === 'string' ? JSON.parse(res) : res
        
        if (parsed.success && parsed.data) {
            // Update coas list based on imported data
            let updatedCount = 0
            parsed.data.forEach(item => {
                const target = coas.value.find(c => c.coa_id == item.coa_id)
                if (target) {
                    target.debit = item.debit
                    target.credit = item.credit
                    updatedCount++
                }
            })

            Swal.fire({
                icon: 'success',
                title: 'Import Berhasil',
                text: `${updatedCount} akun berhasil diperbarui. Silakan periksa kembali sebelum menyimpan.`,
                confirmButtonColor: '#10b981'
            })
        }
        
        if (parsed.errors && parsed.errors.length > 0) {
            console.warn('Import warnings:', parsed.errors)
        }
    } catch (err) {
        console.error('Import failed', err)
        const errMsg = err.response?._data?.error || err.message || 'Gagal memproses file. Pastikan format file Excel atau CSV benar.'
        Swal.fire('Error', errMsg, 'error')
    } finally {
        loading.value = false
        // Reset input
        if (fileInput.value) fileInput.value.value = ''
    }
}

const fetchData = async () => {
    loading.value = true
    try {
        const apiBase = getApiBase()
        const bId = selectedBranch.value || 0
        const res = await $fetch(`${apiBase}/finance_opening_balance.php`, {
            params: { branch_id: bId }
        })
        
        let parsed = typeof res === 'string' ? JSON.parse(res) : res
        
        if (parsed.coas) {
            coas.value = parsed.coas.map(c => ({
                ...c,
                debit: Number(c.debit),
                credit: Number(c.credit)
            }))
        }
        
        // Only update date if it's the 1st time or we don't have user intention overriding it
        // Often we want to keep the loaded journal date 
        if (parsed.journal_date) {
            journalDate.value = parsed.journal_date
        }
    } catch (e) {
        console.error('Failed to load COAs', e)
        Swal.fire({
            icon: 'error',
            title: 'Gagal',
            text: 'Gagal memuat daftar akun.',
            confirmButtonColor: '#3b82f6'
        })
    } finally {
        loading.value = false
    }
}

// Auto-fetch data when branch changes
watch(selectedBranch, () => {
    fetchData()
})

const saveBalance = async () => {
    if (diff.value !== 0) {
        Swal.fire('Tidak Seimbang', 'Total Debit dan Kredit harus sama.', 'warning')
        return
    }
    
    // Check if there's any data
    const hasData = coas.value.some(c => {
        const normalized = normalizeLineAmounts(c)
        return normalized.debit > 0 || normalized.credit > 0
    })
    
    saving.value = true
    try {
        const payload = {
            branch_id: selectedBranch.value || 0,
            journal_date: journalDate.value,
            items: coas.value
                .map(c => {
                    const normalized = normalizeLineAmounts(c)
                    return {
                        coa_id: c.coa_id,
                        debit: normalized.debit,
                        credit: normalized.credit
                    }
                })
                .filter(c => c.debit > 0 || c.credit > 0)
        }
        
        const apiBase = getApiBase()
        const res = await $fetch(`${apiBase}/finance_opening_balance.php`, {
            method: 'POST',
            body: payload
        })
        
        const parsed = typeof res === 'string' ? JSON.parse(res) : res
        if (parsed.error) throw new Error(parsed.error)
        
        Swal.fire({
            icon: 'success',
            title: 'Berhasil',
            text: parsed.message || 'Saldo Awal Tersimpan!',
            confirmButtonColor: '#10b981',
            timer: 2000,
            timerProgressBar: true
        })
        
    } catch (e) {
        const msg = e.response?.data?.error || e.message || 'Gagal menyimpan saldo awal'
        Swal.fire('Error', msg, 'error')
    } finally {
        saving.value = false
    }
}

onMounted(() => {
    // fetchData is called by watch(selectedBranch) trigger on mount if it's set
    // but in case it stays null default, we manually fetch if it doesn't trigger
    setTimeout(() => {
        if (coas.value.length === 0 && !loading.value) fetchData()
    }, 500)
})
</script>
