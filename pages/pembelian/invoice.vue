<template>
  <div class="space-y-5 animate-fade-in">

    <!-- Header -->
    <div class="flex items-center justify-between">
      <div>
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white flex items-center gap-2">
          <PackageCheck class="w-6 h-6 text-primary-600" /> Faktur Pembelian (PI)
        </h1>
        <p class="text-slate-500 text-sm mt-1">Kelola semua tagihan pembelian dari supplier.</p>
      </div>
      <NuxtLink to="/pembelian/invoice-form"
        class="bg-primary-600 hover:bg-primary-500 text-white px-4 py-2 rounded-lg font-bold flex items-center gap-2 shadow-lg shadow-primary-500/30 transition-all">
        <Plus class="w-5 h-5" /> Buat Invoice Baru
      </NuxtLink>
    </div>

    <!-- Filter -->
    <div class="bg-white dark:bg-dark-800 rounded-xl border border-slate-200 dark:border-dark-700 p-4 flex flex-wrap items-end gap-4">
      <div class="flex-1 min-w-36">
        <label class="block text-xs font-semibold text-slate-500 mb-1">Dari Tgl</label>
        <input v-model="filter.date_from" type="date"
          class="w-full px-3 py-2 text-sm rounded-lg border border-slate-200 dark:border-dark-700 bg-transparent focus:ring-2 focus:ring-primary-500 outline-none dark:text-white">
      </div>
      <div class="flex-1 min-w-36">
        <label class="block text-xs font-semibold text-slate-500 mb-1">Sampai Tgl</label>
        <input v-model="filter.date_to" type="date"
          class="w-full px-3 py-2 text-sm rounded-lg border border-slate-200 dark:border-dark-700 bg-transparent focus:ring-2 focus:ring-primary-500 outline-none dark:text-white">
      </div>
      <div class="w-44">
        <label class="block text-xs font-semibold text-slate-500 mb-1">Status</label>
        <select v-model="filter.status"
          class="w-full px-3 py-2 text-sm rounded-lg border border-slate-200 dark:border-dark-700 bg-white dark:bg-dark-900 outline-none dark:text-white focus:ring-2 focus:ring-primary-500">
          <option value="">Semua Status</option>
          <option value="draft">Draft</option>
          <option value="need_approve">Need Approve</option>
          <option value="approved">Approved</option>
          <option value="void">Void</option>
        </select>
      </div>
      <div class="flex-1 min-w-48">
        <label class="block text-xs font-semibold text-slate-500 mb-1">Cari</label>
        <div class="relative">
          <Search class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400" />
          <input v-model="filter.search" type="text" placeholder="Nomor Invoice / supplier..."
            class="w-full pl-9 pr-3 py-2 text-sm rounded-lg border border-slate-200 dark:border-dark-700 bg-transparent focus:ring-2 focus:ring-primary-500 outline-none dark:text-white">
        </div>
      </div>
      <button @click="fetchData" :disabled="loading"
        class="px-5 py-2 bg-primary-600 hover:bg-primary-500 text-white font-bold rounded-lg shadow flex items-center gap-2 transition-all">
        <RefreshCw class="w-4 h-4" :class="{'animate-spin': loading}" /> Tampilkan
      </button>
    </div>

    <!-- Table -->
    <div class="bg-white dark:bg-dark-800 rounded-xl shadow-sm border border-slate-200 dark:border-dark-700 overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full text-sm text-left border-collapse">
          <thead class="bg-slate-50 dark:bg-dark-900 border-b border-slate-200 dark:border-dark-700 text-xs uppercase text-slate-500 font-semibold">
            <tr>
              <th class="px-4 py-3" nowrap>No. Invoice</th>
              <th class="px-4 py-3" nowrap>Tgl Invoice</th>
              <th class="px-4 py-3" nowrap>Supplier</th>
              <th class="px-4 py-3" nowrap>Gudang</th>
              <th class="px-4 py-3">Uraian</th>
              <th class="px-4 py-3 text-center" nowrap>Status</th>
              <th class="px-4 py-3 text-center">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100 dark:divide-dark-700">
            <!-- Loading skeleton -->
            <tr v-if="loading" v-for="i in 5" :key="i" class="animate-pulse">
              <td v-for="c in 7" :key="c" class="px-4 py-3">
                <div class="h-4 bg-slate-200 dark:bg-dark-700 rounded"></div>
              </td>
            </tr>

            <!-- Rows -->
            <tr v-else v-for="row in filtered" :key="row.id"
              @click="$router.push(`/pembelian/invoice-form?id=${row.id}`)"
              class="cursor-pointer hover:bg-slate-50 dark:hover:bg-dark-700/50 transition-colors">
              <td class="px-4 py-3 font-mono font-bold text-primary-600 dark:text-primary-400 text-xs whitespace-nowrap">
                {{ row.nomor_invoice }}
              </td>
              <td class="px-4 py-3 text-slate-600 dark:text-slate-400 text-xs font-mono whitespace-nowrap">{{ row.tgl_invoice }}</td>
              <td class="px-4 py-3 font-medium text-slate-800 dark:text-white">{{ row.supplier_nama || '-' }}</td>
              <td class="px-4 py-3 text-sm text-slate-500">{{ row.gudang_nama || '-' }}</td>
              <td class="px-4 py-3 text-xs text-slate-400 max-w-xs truncate">{{ row.uraian || '-' }}</td>
              <td class="px-4 py-3 text-center">
                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-bold whitespace-nowrap"
                  :class="statusClass(row.status)">
                  {{ statusLabel(row.status) }}
                </span>
              </td>
              <td class="px-4 py-3 text-center" @click.stop>
                <div class="flex items-center justify-center gap-1">
                  <NuxtLink :to="`/pembelian/invoice-form?id=${row.id}`"
                    class="p-2 text-blue-500 hover:bg-blue-50 dark:hover:bg-blue-900/20 rounded-lg transition-colors">
                    <Edit2 class="w-4 h-4" />
                  </NuxtLink>
                  <button v-if="!['approved'].includes(row.status)"
                    @click="deleteRow(row)"
                    class="p-2 text-red-500 hover:bg-red-50 dark:hover:bg-red-900/20 rounded-lg transition-colors">
                    <Trash2 class="w-4 h-4" />
                  </button>
                </div>
              </td>
            </tr>

            <!-- Empty -->
            <tr v-if="!loading && filtered.length === 0">
              <td colspan="7" class="px-6 py-16 text-center text-slate-400">
                <div class="flex flex-col items-center gap-3">
                  <PackageCheck class="w-12 h-12 text-slate-200 dark:text-slate-700" />
                  <p>Belum ada invoice pembelian{{ filter.search ? ' yang cocok' : '' }}.</p>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <div v-if="filtered.length > 0" class="px-4 py-3 border-t border-slate-100 dark:border-dark-700 text-xs text-slate-400 flex justify-between">
        <span>{{ filtered.length }} Invoice ditampilkan</span>
      </div>
    </div>
  </div>
</template>

<script setup>
const { withApi } = useAppPath()
import { ref, computed, onMounted } from 'vue'
import { PackageCheck, Plus, Search, RefreshCw, Edit2, Trash2 } from 'lucide-vue-next'
import Swal from 'sweetalert2'

const isLocal = typeof window !== 'undefined' && window.location.hostname === 'localhost'
const port    = typeof window !== 'undefined' ? window.location.port : ''
const apiBase = (isLocal && port === '3000') ? 'http://localhost/Zynero_Vue/api-php' : withApi('')

const list    = ref([])
const loading = ref(false)
const today   = new Date().toISOString().slice(0, 10)
const firstOfMonth = today.slice(0, 8) + '01'
const filter  = ref({ date_from: firstOfMonth, date_to: today, status: '', search: '' })

const statusMap = {
  draft:        { label: 'Draft',        cls: 'bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-300' },
  need_approve: { label: 'Need Approve', cls: 'bg-amber-100 dark:bg-amber-900/30 text-amber-700 dark:text-amber-400' },
  approved:     { label: 'Approved',     cls: 'bg-emerald-100 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-400' },
  void:         { label: 'Void',         cls: 'bg-red-100 dark:bg-red-900/30 text-red-600 dark:text-red-400' },
}
const statusLabel = (s) => statusMap[s]?.label ?? s
const statusClass = (s) => statusMap[s]?.cls ?? ''

const filtered = computed(() => {
  if (!filter.value.search) return list.value
  const q = filter.value.search.toLowerCase()
  return list.value.filter(r => r.nomor_invoice?.toLowerCase().includes(q) || r.supplier_nama?.toLowerCase().includes(q))
})

const fetchData = async () => {
  loading.value = true
  try {
    const p = new URLSearchParams()
    if (filter.value.date_from) p.append('date_from', filter.value.date_from)
    if (filter.value.date_to)   p.append('date_to',   filter.value.date_to)
    if (filter.value.status)    p.append('status',    filter.value.status)
    const res = await fetch(`${apiBase}/purchase_invoice.php?${p}`)
    if (res.ok) {
      const d = await res.json()
      list.value = Array.isArray(d) ? d : (d.data || [])
    }
  } catch(e) { console.error(e) }
  finally { loading.value = false }
}

const deleteRow = (row) => {
  Swal.fire({
    title: `Hapus ${row.nomor_invoice}?`,
    text: 'Data tidak dapat dikembalikan!',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#ef4444',
    cancelButtonText: 'Batal',
    confirmButtonText: 'Ya, Hapus!'
  }).then(async (r) => {
    if (r.isConfirmed) {
      const res = await fetch(`${apiBase}/purchase_invoice.php?id=${row.id}`, { method: 'DELETE' })
      const d = await res.json()
      if (!res.ok) return Swal.fire('Gagal', d.error, 'error')
      Swal.fire({ icon: 'success', title: 'Terhapus!', timer: 1200, showConfirmButton: false })
      fetchData()
    }
  })
}

onMounted(() => fetchData())
</script>
