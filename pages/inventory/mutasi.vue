<template>
  <div class="space-y-5 animate-fade-in">

    <!-- Header -->
    <div class="flex items-center justify-between">
      <div>
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white flex items-center gap-2">
          <ArrowLeftRight class="w-6 h-6 text-primary-600" />
          Mutasi Stok Barang
        </h1>
        <p class="text-slate-500 text-sm mt-1">Rekam jejak semua pergerakan stok Ã¢â‚¬â€ masuk, keluar, transfer, dan koreksi.</p>
      </div>
      <div class="flex items-center gap-2">
        <button @click="activeView = 'mutasi'" :class="activeView === 'mutasi' ? 'bg-primary-600 text-white shadow-lg shadow-primary-500/30' : 'bg-white dark:bg-dark-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-dark-700'" class="px-4 py-2 rounded-lg text-sm font-bold transition-all flex items-center gap-2">
          <List class="w-4 h-4" /> Mutasi
        </button>
        <button @click="activeView = 'saldo'" :class="activeView === 'saldo' ? 'bg-primary-600 text-white shadow-lg shadow-primary-500/30' : 'bg-white dark:bg-dark-800 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-dark-700'" class="px-4 py-2 rounded-lg text-sm font-bold transition-all flex items-center gap-2">
          <BarChart3 class="w-4 h-4" /> Saldo Stok
        </button>
      </div>
    </div>

    <!-- Filter Bar -->
    <div class="bg-white dark:bg-dark-800 rounded-xl border border-slate-200 dark:border-dark-700 p-4 flex flex-wrap items-end gap-4">
      <div class="flex-1 min-w-36">
        <label class="block text-xs font-semibold text-slate-500 mb-1">Dari Tanggal</label>
        <input v-model="filter.date_from" type="date" class="w-full px-3 py-2 text-sm rounded-lg border border-slate-200 dark:border-dark-700 bg-transparent focus:ring-2 focus:ring-primary-500 outline-none dark:text-white">
      </div>
      <div class="flex-1 min-w-36">
        <label class="block text-xs font-semibold text-slate-500 mb-1">Sampai Tanggal</label>
        <input v-model="filter.date_to" type="date" class="w-full px-3 py-2 text-sm rounded-lg border border-slate-200 dark:border-dark-700 bg-transparent focus:ring-2 focus:ring-primary-500 outline-none dark:text-white">
      </div>
      <div class="flex-1 min-w-48">
        <label class="block text-xs font-semibold text-slate-500 mb-1">Produk</label>
        <SearchableSelect v-model="filter.product_id" :options="products" valueKey="id" :searchKeys="['name','code']" :formatFn="(o) => o ? `${o.code} - ${o.name}` : ''" placeholder="Semua Produk" class="text-sm" />
      </div>
      <div class="flex-1 min-w-40">
        <label class="block text-xs font-semibold text-slate-500 mb-1">Gudang</label>
        <SearchableSelect v-model="filter.gudang_id" :options="gudangs" valueKey="id" :searchKeys="['gkode','gnama']" :formatFn="(o) => o ? `${o.gkode} - ${o.gnama}` : ''" placeholder="Semua Gudang" class="text-sm" />
      </div>
      <div class="w-40" v-if="activeView === 'mutasi'">
        <label class="block text-xs font-semibold text-slate-500 mb-1">Jenis</label>
        <select v-model="filter.jenis" class="w-full px-3 py-2 text-sm rounded-lg border border-slate-200 dark:border-dark-700 bg-white dark:bg-dark-900 outline-none dark:text-white focus:ring-2 focus:ring-primary-500">
          <option value="">Semua Jenis</option>
          <option v-for="j in jenisOptions" :key="j.value" :value="j.value">{{ j.label }}</option>
        </select>
      </div>
      <button @click="fetchData" :disabled="loading" class="px-5 py-2 bg-primary-600 hover:bg-primary-500 text-white font-bold rounded-lg shadow flex items-center gap-2 transition-all disabled:opacity-50">
        <RefreshCw class="w-4 h-4" :class="{ 'animate-spin': loading }" /> Tampilkan
      </button>
    </div>

    <!-- ========== VIEW: MUTASI ========== -->
    <div v-if="activeView === 'mutasi'">
      <!-- Summary chips -->
      <div class="grid grid-cols-2 md:grid-cols-4 gap-3 mb-4">
        <div v-for="chip in summaryChips" :key="chip.label" class="bg-white dark:bg-dark-800 rounded-xl border border-slate-200 dark:border-dark-700 p-4 flex items-center gap-3">
          <div class="p-2 rounded-lg" :class="chip.bg">
            <component :is="chip.icon" class="w-5 h-5" :class="chip.color" />
          </div>
          <div>
            <div class="text-xs text-slate-400 font-medium">{{ chip.label }}</div>
            <div class="font-bold text-slate-800 dark:text-white mt-0.5">{{ chip.value }}</div>
          </div>
        </div>
      </div>

      <!-- Table -->
      <div class="bg-white dark:bg-dark-800 rounded-xl shadow-sm border border-slate-200 dark:border-dark-700 overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full text-sm text-left border-collapse">
            <thead class="bg-slate-50 dark:bg-dark-900 border-b border-slate-200 dark:border-dark-700 text-xs uppercase text-slate-500 font-semibold">
              <tr>
                <th class="px-4 py-3">Tanggal</th>
                <th class="px-4 py-3">Jenis</th>
                <th class="px-4 py-3">No. Referensi</th>
                <th class="px-4 py-3">Produk</th>
                <th class="px-4 py-3">Gudang</th>
                <th class="px-4 py-3 text-right">Qty</th>
                <th class="px-4 py-3">Satuan</th>
                <th class="px-4 py-3 text-right">Harga/Unit</th>
                <th class="px-4 py-3 text-right">Total Nilai</th>
                <th class="px-4 py-3 text-right">Saldo Sesudah</th>
                <th class="px-4 py-3">Batch / Serial</th>
                <th class="px-4 py-3">Keterangan</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-dark-700">
              <!-- Loading -->
              <tr v-if="loading" v-for="i in 6" :key="i" class="animate-pulse">
                <td class="px-4 py-3" v-for="c in 12" :key="c"><div class="h-4 bg-slate-200 dark:bg-dark-700 rounded w-full"></div></td>
              </tr>

              <!-- Data rows -->
              <tr v-else v-for="row in movements" :key="row.id" class="hover:bg-slate-50 dark:hover:bg-dark-700/50 transition-colors">
                <td class="px-4 py-3 font-mono text-xs text-slate-600 dark:text-slate-400 whitespace-nowrap">{{ row.tgl_mutasi }}</td>
                <td class="px-4 py-3">
                  <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-semibold whitespace-nowrap" :class="jenisClass(row.jenis)">
                    <component :is="jenisIcon(row.jenis)" class="w-3 h-3" />
                    {{ jenisLabel(row.jenis) }}
                  </span>
                </td>
                <td class="px-4 py-3 font-mono text-xs text-primary-600 dark:text-primary-400">{{ row.ref_no || '-' }}</td>
                <td class="px-4 py-3">
                  <div class="font-medium text-slate-800 dark:text-white leading-tight">{{ row.produk_nama }}</div>
                  <div class="text-xs text-slate-400 font-mono">{{ row.produk_kode }}</div>
                </td>
                <td class="px-4 py-3 text-sm text-slate-600 dark:text-slate-400">{{ row.gudang_nama || '-' }}</td>
                <td class="px-4 py-3 text-right font-mono font-bold" :class="isKeluar(row.jenis) ? 'text-red-500' : 'text-emerald-600 dark:text-emerald-400'">
                  {{ isKeluar(row.jenis) ? '-' : '+' }}{{ fmtQty(row.qty) }}
                </td>
                <td class="px-4 py-3 text-slate-500 text-xs">{{ row.satuan_kode || '-' }}</td>
                <td class="px-4 py-3 text-right font-mono text-sm text-slate-600 dark:text-slate-400">{{ fmt(row.harga_satuan) }}</td>
                <td class="px-4 py-3 text-right font-mono text-sm font-semibold text-slate-700 dark:text-slate-300">{{ fmt(row.total_nilai) }}</td>
                <td class="px-4 py-3 text-right font-mono font-bold text-slate-800 dark:text-white">{{ fmtQty(row.saldo_sesudah) }}</td>
                <td class="px-4 py-3 text-xs font-mono text-slate-500">
                  <span v-if="row.no_batch">Batch: {{ row.no_batch }}<br></span>
                  <span v-if="row.tgl_expired" class="text-amber-500">Exp: {{ row.tgl_expired }}<br></span>
                  <span v-if="row.no_serial">SN: {{ row.no_serial }}</span>
                  <span v-if="!row.no_batch && !row.no_serial && !row.tgl_expired">-</span>
                </td>
                <td class="px-4 py-3 text-sm text-slate-500 dark:text-slate-400 max-w-xs truncate">{{ row.keterangan || '-' }}</td>
              </tr>

              <!-- Empty -->
              <tr v-if="!loading && movements.length === 0">
                <td colspan="12" class="px-6 py-16 text-center">
                  <div class="flex flex-col items-center gap-3 text-slate-400">
                    <ArrowLeftRight class="w-12 h-12 text-slate-200 dark:text-slate-700" />
                    <p>Belum ada data mutasi stok.</p>
                    <p class="text-xs">Pilih filter dan klik <strong>Tampilkan</strong>, atau data akan muncul saat transaksi dibuat.</p>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
        <!-- Footer count -->
        <div v-if="movements.length > 0" class="px-4 py-3 text-xs text-slate-400 border-t border-slate-100 dark:border-dark-700 flex justify-between">
          <span>{{ movements.length }} baris ditampilkan</span>
          <span>Total Masuk: <strong class="text-emerald-600">{{ fmtQty(totalMasuk) }}</strong> | Total Keluar: <strong class="text-red-500">{{ fmtQty(totalKeluar) }}</strong></span>
        </div>
      </div>
    </div>

    <!-- ========== VIEW: SALDO ========== -->
    <div v-if="activeView === 'saldo'">
      <div class="bg-white dark:bg-dark-800 rounded-xl shadow-sm border border-slate-200 dark:border-dark-700 overflow-hidden">
        <div class="overflow-x-auto">
          <table class="w-full text-sm text-left border-collapse">
            <thead class="bg-slate-50 dark:bg-dark-900 border-b border-slate-200 dark:border-dark-700 text-xs uppercase text-slate-500 font-semibold">
              <tr>
                <th class="px-4 py-3">Kode</th>
                <th class="px-4 py-3">Nama Produk</th>
                <th class="px-4 py-3">Gudang</th>
                <th class="px-4 py-3 text-right">Saldo Stok</th>
                <th class="px-4 py-3">Satuan</th>
                <th class="px-4 py-3 text-right">Harga Rata-Rata</th>
                <th class="px-4 py-3 text-right">Nilai Stok</th>
                <th class="px-4 py-3 text-center">Status</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-dark-700">
              <!-- Loading -->
              <tr v-if="loadingBal" v-for="i in 5" :key="i" class="animate-pulse">
                <td v-for="c in 8" :key="c" class="px-4 py-3"><div class="h-4 bg-slate-200 dark:bg-dark-700 rounded"></div></td>
              </tr>

              <tr v-else v-for="row in balances" :key="row.id" class="hover:bg-slate-50 dark:hover:bg-dark-700/50 transition-colors">
                <td class="px-4 py-3 font-mono text-xs text-slate-500">{{ row.produk_kode }}</td>
                <td class="px-4 py-3 font-semibold text-slate-800 dark:text-white">{{ row.produk_nama }}</td>
                <td class="px-4 py-3 text-slate-600 dark:text-slate-400">{{ row.gudang_nama || '-' }}</td>
                <td class="px-4 py-3 text-right font-mono font-bold" :class="row.qty <= 0 ? 'text-red-500' : 'text-slate-800 dark:text-white'">
                  {{ fmtQty(row.qty) }}
                </td>
                <td class="px-4 py-3 text-slate-500 text-xs">{{ row.satuan_kode || '-' }}</td>
                <td class="px-4 py-3 text-right font-mono text-sm text-slate-600 dark:text-slate-400">{{ fmt(row.avg_price) }}</td>
                <td class="px-4 py-3 text-right font-mono font-semibold text-slate-700 dark:text-slate-300">
                  {{ fmt(row.qty * row.avg_price) }}
                </td>
                <td class="px-4 py-3 text-center">
                  <span v-if="row.qty <= 0" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-bold bg-red-100 dark:bg-red-900/30 text-red-600 dark:text-red-400">
                    <AlertTriangle class="w-3 h-3" /> Habis
                  </span>
                  <span v-else class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-bold bg-emerald-100 dark:bg-emerald-900/30 text-emerald-600 dark:text-emerald-400">
                    <CheckCircle class="w-3 h-3" /> Ada
                  </span>
                </td>
              </tr>

              <tr v-if="!loadingBal && balances.length === 0">
                <td colspan="8" class="px-6 py-16 text-center text-slate-400">Belum ada data saldo stok. Pastikan stok awal sudah diinput.</td>
              </tr>
            </tbody>
          </table>
        </div>
        <div v-if="balances.length > 0" class="px-4 py-3 border-t border-slate-100 dark:border-dark-700 text-xs text-slate-400 flex justify-between">
          <span>{{ balances.length }} produk</span>
          <span>Total Nilai Stok: <strong class="text-primary-600 dark:text-primary-400">{{ fmt(totalNilaiStok) }}</strong></span>
        </div>
      </div>
    </div>

  </div>
</template>

<script setup>
const { withApi } = useAppPath()
import { ref, computed, onMounted, watch } from 'vue'
import { useRoute } from 'vue-router'
import {
  ArrowLeftRight, List, BarChart3, RefreshCw,
  ArrowDownLeft, ArrowUpRight, Repeat2, ClipboardList,
  RotateCcw, AlertTriangle, CheckCircle
} from 'lucide-vue-next'

const route = useRoute()

// API base
const isLocal = typeof window !== 'undefined' && window.location.hostname === 'localhost'
const port = typeof window !== 'undefined' ? window.location.port : ''
const apiBase = (isLocal && port === '3000') ? 'http://localhost/Zynero_Vue/api-php' : withApi('')

const activeView = ref('mutasi')
const loading = ref(false)
const loadingBal = ref(false)
const movements = ref([])
const balances = ref([])
const products = ref([])
const gudangs = ref([])

const today = new Date().toISOString().slice(0, 10)
const firstOfMonth = today.slice(0, 8) + '01'
const filter = ref({ date_from: firstOfMonth, date_to: today, product_id: null, gudang_id: null, jenis: '' })

const jenisOptions = [
  { value: 'stok_awal',       label: 'Stok Awal' },
  { value: 'masuk',           label: 'Masuk (Pembelian)' },
  { value: 'keluar',          label: 'Keluar (Penjualan)' },
  { value: 'mutasi_masuk',    label: 'Mutasi Masuk (Transit/Pindah)' },
  { value: 'mutasi_keluar',   label: 'Mutasi Keluar (Transit/Pindah)' },
  { value: 'transfer_masuk',  label: 'Transfer Masuk' },
  { value: 'transfer_keluar', label: 'Transfer Keluar' },
  { value: 'retur_beli',      label: 'Retur Pembelian' },
  { value: 'retur_jual',      label: 'Retur Penjualan' },
  { value: 'opname_plus',     label: 'Opname (+)' },
  { value: 'opname_minus',    label: 'Opname (-)' },
]

const jenisMap = {
  stok_awal:       { label: 'Stok Awal',       cls: 'bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-300',           icon: ClipboardList },
  masuk:           { label: 'Beli / Masuk',     cls: 'bg-emerald-100 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-300', icon: ArrowDownLeft },
  keluar:          { label: 'Jual / Keluar',    cls: 'bg-red-100 dark:bg-red-900/30 text-red-700 dark:text-red-300',               icon: ArrowUpRight },
  mutasi_masuk:    { label: 'Mutasi Masuk',     cls: 'bg-cyan-100 dark:bg-cyan-900/30 text-cyan-700 dark:text-cyan-300',           icon: ArrowDownLeft },
  mutasi_keluar:   { label: 'Mutasi Keluar',    cls: 'bg-orange-100 dark:bg-orange-900/30 text-orange-700 dark:text-orange-300',    icon: ArrowUpRight },
  transfer_masuk:  { label: 'Transfer Masuk',   cls: 'bg-violet-100 dark:bg-violet-900/30 text-violet-700 dark:text-violet-300',   icon: Repeat2 },
  transfer_keluar: { label: 'Transfer Keluar',  cls: 'bg-violet-100 dark:bg-violet-900/30 text-violet-700 dark:text-violet-300',   icon: Repeat2 },
  retur_beli:      { label: 'Retur Beli',       cls: 'bg-amber-100 dark:bg-amber-900/30 text-amber-700 dark:text-amber-400',       icon: RotateCcw },
  retur_jual:      { label: 'Retur Jual',       cls: 'bg-amber-100 dark:bg-amber-900/30 text-amber-700 dark:text-amber-400',       icon: RotateCcw },
  opname_plus:     { label: 'Opname (+)',        cls: 'bg-teal-100 dark:bg-teal-900/30 text-teal-700 dark:text-teal-300',          icon: ArrowDownLeft },
  opname_minus:    { label: 'Opname (-)',        cls: 'bg-rose-100 dark:bg-rose-900/30 text-rose-700 dark:text-rose-300',          icon: ArrowUpRight },
}

const KELUAR_TYPES = new Set(['keluar','mutasi_keluar','transfer_keluar','retur_beli','opname_minus'])
const isKeluar = (j) => KELUAR_TYPES.has(j)
const jenisLabel = (j) => jenisMap[j]?.label ?? j
const jenisClass = (j) => jenisMap[j]?.cls ?? 'bg-slate-100 text-slate-600'
const jenisIcon  = (j) => jenisMap[j]?.icon ?? ClipboardList

// Summary chips
const totalMasuk = computed(() => movements.value.filter(r => !isKeluar(r.jenis)).reduce((s, r) => s + parseFloat(r.qty_dasar || 0), 0))
const totalKeluar = computed(() => movements.value.filter(r => isKeluar(r.jenis)).reduce((s, r) => s + parseFloat(r.qty_dasar || 0), 0))
const totalNilaiStok = computed(() => balances.value.reduce((s, r) => s + parseFloat(r.qty || 0) * parseFloat(r.avg_price || 0), 0))

const summaryChips = computed(() => [
  { label: 'Total Transaksi', value: movements.value.length + ' baris', icon: List, bg: 'bg-slate-100 dark:bg-slate-700', color: 'text-slate-500' },
  { label: 'Total Masuk',    value: fmtQty(totalMasuk.value), icon: ArrowDownLeft, bg: 'bg-emerald-100 dark:bg-emerald-900/30', color: 'text-emerald-600' },
  { label: 'Total Keluar',   value: fmtQty(totalKeluar.value), icon: ArrowUpRight, bg: 'bg-red-100 dark:bg-red-900/30', color: 'text-red-500' },
  { label: 'Neto Pergerakan',value: fmtQty(totalMasuk.value - totalKeluar.value), icon: ArrowLeftRight, bg: 'bg-blue-100 dark:bg-blue-900/30', color: 'text-blue-500' },
])

// Formatters
const fmt     = (v) => new Intl.NumberFormat('id-ID', { minimumFractionDigits: 2 }).format(v ?? 0)
const fmtQty  = (v) => new Intl.NumberFormat('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 4 }).format(v ?? 0)

const fetchData = async () => {
  if (activeView.value === 'mutasi') {
    loading.value = true
    try {
      const params = new URLSearchParams()
      if (filter.value.date_from)  params.append('date_from', filter.value.date_from)
      if (filter.value.date_to)    params.append('date_to',   filter.value.date_to)
      if (filter.value.product_id) params.append('product_id', filter.value.product_id)
      if (filter.value.gudang_id)  params.append('gudang_id',  filter.value.gudang_id)
      if (filter.value.jenis)      params.append('jenis',      filter.value.jenis)
      const res = await fetch(`${apiBase}/stock.php?${params}`)
      if (res.ok) movements.value = await res.json()
    } catch (e) { console.error(e) }
    finally { loading.value = false }

  } else {
    loadingBal.value = true
    try {
      const params = new URLSearchParams({ action: 'balances' })
      if (filter.value.product_id) params.append('product_id', filter.value.product_id)
      if (filter.value.gudang_id)  params.append('gudang_id',  filter.value.gudang_id)
      const res = await fetch(`${apiBase}/stock.php?${params}`)
      if (res.ok) balances.value = await res.json()
    } catch (e) { console.error(e) }
    finally { loadingBal.value = false }
  }
}

const fetchMasters = async () => {
  try {
    const [pRes, gRes] = await Promise.all([
      fetch(`${apiBase}/products.php`),
      fetch(`${apiBase}/gudang.php`)
    ])
    if (pRes.ok) products.value = await pRes.json()
    if (gRes.ok) gudangs.value  = await gRes.json()
  } catch(e) { console.error(e) }
}

// Reload when switching views
watch(activeView, () => fetchData())

onMounted(async () => {
  // Read ?view= query param (e.g. from sidebar "Saldo Stok" link)
  if (route.query.view === 'saldo') activeView.value = 'saldo'
  await fetchMasters()
  fetchData()
})
</script>
