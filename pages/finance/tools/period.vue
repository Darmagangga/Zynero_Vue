<template>
  <div class="px-6 py-4">
    <div class="flex justify-between items-center mb-6">
      <div>
        <h1 class="text-2xl font-semibold text-gray-800">Close Accounting Period</h1>
        <p class="text-sm text-gray-500 mt-1">Periods are automatically detected from transactions. Use current status to lock/unlock editing.</p>
      </div>
      <button @click="fetchPeriods()" class="bg-gray-100 hover:bg-gray-200 text-gray-700 px-4 py-2 rounded-lg flex items-center gap-2">
        <Icon name="lucide:refresh-cw" class="w-4 h-4" :class="{'animate-spin': loading}" />
        Sync Periods
      </button>
    </div>

    <!-- Period List -->
    <div class="bg-white rounded-xl shadow border border-gray-100 overflow-hidden">
      <table class="w-full text-left">
        <thead class="bg-gray-50 border-b border-gray-200">
          <tr>
            <th class="px-6 py-3 text-xs font-semibold text-gray-500 uppercase">Period Name</th>
            <th class="px-6 py-3 text-xs font-semibold text-gray-500 uppercase">Start Date</th>
            <th class="px-6 py-3 text-xs font-semibold text-gray-500 uppercase">End Date</th>
            <th class="px-6 py-3 text-xs font-semibold text-gray-500 uppercase">Status</th>
            <th class="px-6 py-3 text-xs font-semibold text-gray-500 uppercase text-right">Actions</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
          <tr v-for="period in periods" :key="period.period_id" class="hover:bg-gray-50">
            <td class="px-6 py-4 font-medium text-gray-900">{{ period.period_name }}</td>
            <td class="px-6 py-4 text-gray-600">{{ formatDate(period.start_date) }}</td>
            <td class="px-6 py-4 text-gray-600">{{ formatDate(period.end_date) }}</td>
            <td class="px-6 py-4">
              <span v-if="period.is_locked" class="px-2 py-1 text-xs font-medium bg-red-100 text-red-700 rounded-full flex items-center w-fit gap-1">
                <Icon name="lucide:lock" class="w-3 h-3" /> Locked
              </span>
              <span v-else class="px-2 py-1 text-xs font-medium bg-green-100 text-green-700 rounded-full flex items-center w-fit gap-1">
                 Open
              </span>
            </td>
            <td class="px-6 py-4 text-right">
               <button 
                 @click="toggleLock(period)" 
                 class="px-3 py-1.5 rounded-lg text-xs font-medium border flex items-center gap-1 ml-auto transition-all"
                 :class="period.is_locked 
                    ? 'border-gray-300 text-gray-600 hover:bg-gray-50' 
                    : 'bg-red-50 border-red-200 text-red-600 hover:bg-red-100'"
               >
                 <Icon :name="period.is_locked ? 'lucide:unlock' : 'lucide:lock'" class="w-3 h-3" />
                 {{ period.is_locked ? 'Unlock Period' : 'Lock Period' }}
               </button>
            </td>
          </tr>
          <tr v-if="periods.length === 0">
            <td colspan="5" class="px-6 py-8 text-center text-gray-500">
                No transaction data found to generate periods.
            </td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>

<script setup lang="ts">
import Swal from 'sweetalert2'

interface AccountingPeriod {
  period_id: number
  period_name: string
  start_date: string
  end_date: string
  is_locked: boolean | number
  notes: string
}

const periods = ref<AccountingPeriod[]>([])
const loading = ref(false)

const formatDate = (d: string) => {
  if (!d) return '-'
  return new Date(d).toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric' })
}

const fetchPeriods = async () => {
  loading.value = true
  try {
    const isLocal = typeof window !== 'undefined' && window.location.hostname === 'localhost'
    const port = typeof window !== 'undefined' ? window.location.port : ''
    const apiBase = (isLocal && port === '3000') ? 'http://localhost/Zynero_Vue/api-php' : withApi('')

    const data = await $fetch(`${apiBase}/finance_period.php`)
    periods.value = (Array.isArray(data) ? data : []) as AccountingPeriod[]
  } catch (err: any) {
    console.error(err)
    Swal.fire('Error', err.statusMessage || 'Failed to sync periods', 'error')
  } finally {
    loading.value = false
  }
}

const toggleLock = async (p: AccountingPeriod) => {
  const action = p.is_locked ? 'Unlock' : 'Lock'
  const result = await Swal.fire({
    title: `${action} Period?`,
    text: p.is_locked 
      ? "You are about to unlock this period. Edits will be allowed." 
      : "Locking this period will prevent any changes to transactions within these dates.",
    icon: p.is_locked ? 'question' : 'warning',
    showCancelButton: true,
    confirmButtonText: `Yes, ${action} it!`
  })

  if (result.isConfirmed) {
    try {
      const isLocal = typeof window !== 'undefined' && window.location.hostname === 'localhost'
      const port = typeof window !== 'undefined' ? window.location.port : ''
      const apiBase = (isLocal && port === '3000') ? 'http://localhost/Zynero_Vue/api-php' : withApi('')

      await $fetch(`${apiBase}/finance_period.php`, {
        method: 'PUT',
        body: {
            id: p.period_id,
            is_locked: !p.is_locked
        }
      })
      fetchPeriods()
      Swal.fire('Success', `Period ${action}ed successfully`, 'success')
    } catch (err: any) {
      Swal.fire('Error', err.statusMessage || 'Failed to update status', 'error')
    }
  }
}

onMounted(() => {
  fetchPeriods()
})
</script>
