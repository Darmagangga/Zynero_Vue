<template>
  <div class="space-y-5 animate-fade-in">
    <!-- Header -->
    <div class="flex items-center justify-between">
      <div>
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white flex items-center gap-2">
          <ShoppingCart class="w-6 h-6 text-primary-600" /> Order Pembelian (PO)
        </h1>
        <p class="text-slate-500 text-sm mt-1">Kelola semua purchase order ke supplier.</p>
      </div>
      <NuxtLink to="/pembelian/po-form" class="bg-primary-600 hover:bg-primary-500 text-white px-4 py-2 rounded-lg font-bold flex items-center gap-2 shadow-lg shadow-primary-500/30 transition-all">
        <Plus class="w-5 h-5" /> Buat PO Baru
      </NuxtLink>
    </div>

    <!-- Filter -->
    <div class="bg-white dark:bg-dark-800 rounded-xl border border-slate-200 dark:border-dark-700 p-4 flex flex-wrap items-end gap-4">
      <div class="flex-1 min-w-36">
        <label class="block text-xs font-semibold text-slate-500 mb-1">Dari Tgl</label>
        <input v-model="filter.date_from" type="date" class="w-full px-3 py-2 text-sm rounded-lg border border-slate-200 dark:border-dark-700 bg-transparent focus:ring-2 focus:ring-primary-500 outline-none dark:text-white">
      </div>
      <div class="flex-1 min-w-36">
        <label class="block text-xs font-semibold text-slate-500 mb-1">Sampai Tgl</label>
        <input v-model="filter.date_to" type="date" class="w-full px-3 py-2 text-sm rounded-lg border border-slate-200 dark:border-dark-700 bg-transparent focus:ring-2 focus:ring-primary-500 outline-none dark:text-white">
      </div>
      <div class="w-44">
        <label class="block text-xs font-semibold text-slate-500 mb-1">Status</label>
        <select v-model="filter.status" class="w-full px-3 py-2 text-sm rounded-lg border border-slate-200 dark:border-dark-700 bg-white dark:bg-dark-900 outline-none dark:text-white focus:ring-2 focus:ring-primary-500">
          <option value="">Semua Status</option>
          <option value="draft">Draft</option>
          <option value="need_approve">Need Approve</option>
          <option value="approved">Approved</option>
          <option value="partial">Partial</option>
          <option value="done">Done</option>
          <option value="void">Void</option>
        </select>
      </div>
      <div class="flex-1 min-w-48 relative">
        <label class="block text-xs font-semibold text-slate-500 mb-1">Cari</label>
        <div class="relative">
          <Search class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400" />
          <input v-model="filter.search" type="text" placeholder="Nomor PO / Supplier..." class="w-full pl-9 pr-3 py-2 text-sm rounded-lg border border-slate-200 dark:border-dark-700 bg-transparent focus:ring-2 focus:ring-primary-500 outline-none dark:text-white">
        </div>
      </div>
      <button @click="fetchData" :disabled="loading" class="px-5 py-2 bg-primary-600 hover:bg-primary-500 text-white font-bold rounded-lg shadow flex items-center gap-2 transition-all">
        <RefreshCw class="w-4 h-4" :class="{'animate-spin': loading}" /> Tampilkan
      </button>
    </div>

    <!-- Table -->
    <div class="bg-white dark:bg-dark-800 rounded-xl shadow-sm border border-slate-200 dark:border-dark-700 overflow-hidden">
      <div class="overflow-x-auto">
        <table class="w-full text-sm text-left border-collapse">
          <thead class="bg-slate-50 dark:bg-dark-900 border-b border-slate-200 dark:border-dark-700 text-xs uppercase text-slate-500 font-semibold">
            <tr>
              <th class="px-4 py-3" nowrap>No. PO</th>
              <th class="px-4 py-3" nowrap>Tgl PO</th>
              <th class="px-4 py-3" nowrap>Supplier</th>
              <th class="px-4 py-3" nowrap>Gudang</th>
              <th class="px-4 py-3 text-center" nowrap>Status</th>
              <th class="px-4 py-3 text-right" nowrap>Total</th>
              <th class="px-4 py-3">Keterangan</th>
              <th class="px-4 py-3 text-center">Aksi</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100 dark:divide-dark-700">
            <!-- Loading -->
            <tr v-if="loading" v-for="i in 5" :key="i" class="animate-pulse">
              <td v-for="c in 8" :key="c" class="px-4 py-3"><div class="h-4 bg-slate-200 dark:bg-dark-700 rounded"></div></td>
            </tr>

            <!-- Rows -->
            <tr v-else v-for="row in filtered" :key="row.id" class="hover:bg-slate-50 dark:hover:bg-dark-700/50 transition-colors">
              <td class="px-4 py-3 font-mono font-bold text-primary-600 dark:text-primary-400 text-xs">
                {{ row.nomor_po }}
              </td>
              <td class="px-4 py-3 text-slate-600 dark:text-slate-400 text-xs font-mono whitespace-nowrap">{{ row.tgl_po }}</td>
              <td class="px-4 py-3">
                <div class="font-medium text-slate-800 dark:text-white leading-tight">{{ row.supplier_nama }}</div>
                <div class="text-xs text-slate-400 font-mono">{{ row.supplier_kode }}</div>
              </td>
              <td class="px-4 py-3 text-sm text-slate-500">{{ row.gudang_nama || '-' }}</td>
              <td class="px-4 py-3 text-center">
                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-bold whitespace-nowrap" :class="statusClass(row.status)">
                  {{ statusLabel(row.status) }}
                </span>
              </td>
              <td class="px-4 py-3 text-right font-mono font-semibold text-slate-800 dark:text-white">
                {{ fmt(row.total_transaksi) }}
              </td>
              <td class="px-4 py-3 text-xs text-slate-500 max-w-xs truncate">{{ row.uraian || '-' }}</td>
              <td class="px-4 py-3 text-center">
                <div class="flex items-center justify-center gap-1">
                  <NuxtLink :to="`/pembelian/po-form?id=${row.id}`" class="p-2 text-blue-500 hover:bg-blue-50 dark:hover:bg-blue-900/20 rounded-lg transition-colors" title="Edit">
                    <Edit2 class="w-4 h-4" />
                  </NuxtLink>
                  <button v-if="['draft','need_approve'].includes(row.status)" @click="deleteRow(row)" class="p-2 text-red-500 hover:bg-red-50 dark:hover:bg-red-900/20 rounded-lg transition-colors" title="Hapus">
                    <Trash2 class="w-4 h-4" />
                  </button>
                  <button v-if="row.status === 'need_approve'" @click="approveRow(row)" class="p-2 text-emerald-500 hover:bg-emerald-50 dark:hover:bg-emerald-900/20 rounded-lg transition-colors" title="Approve">
                    <CheckCircle class="w-4 h-4" />
                  </button>
                </div>
              </td>
            </tr>

            <!-- Empty -->
            <tr v-if="!loading && filtered.length === 0">
              <td colspan="8" class="px-6 py-16 text-center text-slate-400">
                <div class="flex flex-col items-center gap-3">
                  <ShoppingCart class="w-12 h-12 text-slate-200 dark:text-slate-700" />
                  <p>Belum ada Purchase Order{{ filter.search ? ' yang cocok' : '' }}.</p>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
      <div v-if="pos.length > 0" class="px-4 py-3 border-t border-slate-100 dark:border-dark-700 text-xs text-slate-400 flex justify-between">
        <span>{{ filtered.length }} PO ditampilkan</span>
        <span>Total Nilai: <strong class="text-primary-600 dark:text-primary-400">{{ fmt(totalNilai) }}</strong></span>
      </div>
    </div>
  </div>
</template>

<script setup>
const { withApi } = useAppPath()
import { ref, computed, onMounted } from 'vue'
import { ShoppingCart, Plus, Search, RefreshCw, Edit2, Trash2, CheckCircle } from 'lucide-vue-next'
import Swal from 'sweetalert2'

const isLocal = typeof window !== 'undefined' && window.location.hostname === 'localhost'
const port = typeof window !== 'undefined' ? window.location.port : ''
const apiBase = (isLocal && port === '3000') ? 'http://localhost/Zynero_Vue/api-php' : withApi('')

const pos = ref([])
const loading = ref(false)
const today = new Date().toISOString().slice(0,10)
const firstOfMonth = today.slice(0,8) + '01'
const filter = ref({ date_from: firstOfMonth, date_to: today, status: '', search: '' })

const statusMap = {
  draft:        { label: 'Draft',        cls: 'bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-300' },
  need_approve: { label: 'Need Approve', cls: 'bg-amber-100 dark:bg-amber-900/30 text-amber-700 dark:text-amber-400' },
  approved:     { label: 'Approved',     cls: 'bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400' },
  partial:      { label: 'Partial',      cls: 'bg-violet-100 dark:bg-violet-900/30 text-violet-700 dark:text-violet-400' },
  done:         { label: 'Done',         cls: 'bg-emerald-100 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-400' },
  void:         { label: 'Void',         cls: 'bg-red-100 dark:bg-red-900/30 text-red-600 dark:text-red-400' },
}
const statusLabel = (s) => statusMap[s]?.label ?? s
const statusClass = (s) => statusMap[s]?.cls ?? ''

const fmt = (v) => new Intl.NumberFormat('id-ID', { minimumFractionDigits: 2 }).format(v ?? 0)

const filtered = computed(() => {
  if (!filter.value.search) return pos.value
  const q = filter.value.search.toLowerCase()
  return pos.value.filter(r => r.nomor_po?.toLowerCase().includes(q) || r.supplier_nama?.toLowerCase().includes(q))
})
const totalNilai = computed(() => filtered.value.reduce((s,r) => s + parseFloat(r.total_transaksi || 0), 0))

const fetchData = async () => {
  loading.value = true
  try {
    const p = new URLSearchParams()
    if (filter.value.date_from) p.append('date_from', filter.value.date_from)
    if (filter.value.date_to)   p.append('date_to',   filter.value.date_to)
    if (filter.value.status)    p.append('status',    filter.value.status)
    const res = await fetch(`${apiBase}/purchase_order.php?${p}`)
    if (res.ok) pos.value = await res.json()
  } catch(e) { console.error(e) }
  finally { loading.value = false }
}

const deleteRow = (row) => {
  Swal.fire({
    title: `Hapus ${row.nomor_po}?`,
    text: 'Data yang dihapus tidak dapat dikembalikan!',
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#ef4444',
    cancelButtonText: 'Batal',
    confirmButtonText: 'Ya, Hapus!'
  }).then(async (r) => {
    if (r.isConfirmed) {
      const res = await fetch(`${apiBase}/purchase_order.php?id=${row.id}`, { method: 'DELETE' })
      const d = await res.json()
      if (!res.ok) return Swal.fire('Gagal', d.error, 'error')
      Swal.fire({ icon: 'success', title: 'Terhapus!', timer: 1200, showConfirmButton: false })
      fetchData()
    }
  })
}

const approveRow = (row) => {
  Swal.fire({
    title: `Approve ${row.nomor_po}?`,
    icon: 'question',
    showCancelButton: true,
    cancelButtonText: 'Batal',
    confirmButtonText: 'Ya, Approve!'
  }).then(async (r) => {
    if (r.isConfirmed) {
      const res = await fetch(`${apiBase}/purchase_order.php?action=approve`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id: row.id })
      })
      const d = await res.json()
      if (!res.ok) return Swal.fire('Gagal', d.error, 'error')
      Swal.fire({ icon: 'success', title: 'PO Diapprove!', timer: 1200, showConfirmButton: false })
      fetchData()
    }
  })
}

onMounted(() => fetchData())
</script>
