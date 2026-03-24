<template>
  <div class="space-y-5 animate-fade-in">

    <!-- Page Header -->
    <div class="flex items-center justify-between">
      <div class="flex items-center gap-3">
        <NuxtLink to="/pembelian/invoice" class="p-2 rounded-lg hover:bg-slate-100 dark:hover:bg-dark-700 text-slate-500 dark:text-slate-400">
          <ArrowLeft class="w-5 h-5"/>
        </NuxtLink>
        <div>
          <h1 class="text-2xl font-bold text-slate-900 dark:text-white flex items-center gap-2">
            <PackageCheck class="w-6 h-6 text-primary-600"/> Faktur Pembelian (PI)
          </h1>
          <p class="text-slate-500 text-sm mt-0.5">{{ isEdit ? `Edit: ${form.nomor_invoice}` : 'Form Penerimaan Baru' }}</p>
        </div>
      </div>
    </div>

    <div class="flex flex-wrap items-center gap-2">
      <button @click="submitForm" :disabled="submitting"
        class="flex items-center gap-1.5 px-4 py-1.5 bg-primary-600 hover:bg-primary-500 text-white text-sm font-bold rounded-lg shadow transition-all disabled:opacity-60">
        <Save class="w-4 h-4"/> Simpan
      </button>

      <!-- Ambil GRN dropdown Ã¢â‚¬â€ hanya aktif jika supplier sudah dipilih -->
      <div class="relative" ref="poDropRef">
        <button @click="form.supplier_id ? (showPoMenu = !showPoMenu) : null"
          :disabled="!form.supplier_id"
          :title="!form.supplier_id ? 'Pilih Supplier terlebih dahulu' : 'Ambil dari PO'"
          class="flex items-center gap-1.5 px-3 py-1.5 text-white text-sm font-bold rounded-lg shadow transition-all"
          :class="form.supplier_id ? 'bg-sky-600 hover:bg-sky-500 cursor-pointer' : 'bg-slate-300 dark:bg-dark-600 text-slate-400 cursor-not-allowed'">
          <FolderOpen class="w-4 h-4"/> Ambil GRN <ChevronDown class="w-3 h-3"/>
        </button>
        <div v-if="showPoMenu" class="absolute top-full left-0 mt-1 z-30 bg-white dark:bg-dark-800 rounded-xl shadow-xl border border-slate-200 dark:border-dark-700 w-44 py-1">
          <button @click="openPoModal('header')" class="w-full text-left px-4 py-2 text-sm hover:bg-slate-50 dark:hover:bg-dark-700">Per No Transaksi</button>
          <button @click="openPoModal('detail')" class="w-full text-left px-4 py-2 text-sm hover:bg-slate-50 dark:hover:bg-dark-700">Per Detail</button>
        </div>
      </div>

      <button @click="openBatchModal" :disabled="!hasBatchSerial"
        class="flex items-center gap-1.5 px-3 py-1.5 bg-violet-600 hover:bg-violet-500 disabled:opacity-40 text-white text-sm font-bold rounded-lg shadow">
        <Layers class="w-4 h-4"/> Batch / Serial In
      </button>
      <button @click="resetForm" class="flex items-center gap-1.5 px-3 py-1.5 border border-slate-300 dark:border-dark-600 text-sm font-medium rounded-lg hover:bg-slate-100 dark:hover:bg-dark-700 dark:text-white">
        <RotateCcw class="w-4 h-4"/> Reset
      </button>
    </div>

    <!-- Header Form -->
    <div class="bg-white dark:bg-dark-800 rounded-xl border border-slate-200 dark:border-dark-700 p-4">
      <div class="grid grid-cols-1 md:grid-cols-3 gap-x-8 gap-y-3 text-sm">

        <!-- Kol 1 -->
        <div class="space-y-3">
          <div class="grid grid-cols-[90px_1fr] items-center gap-2">
            <label class="text-right text-slate-600 dark:text-slate-400 font-medium"><span class="text-red-500">*</span> Supplier</label>
            <SearchableSelect
              v-model="form.supplier_id"
              :options="suppliers"
              valueKey="id"
              labelKey="nama"
              placeholder="Pilih supplier..."
              @change="onSupplierChange"
            />
          </div>
          <div class="grid grid-cols-[90px_1fr] items-center gap-2">
            <label class="text-right text-slate-600 dark:text-slate-400 font-medium"><span class="text-red-500">*</span> Gudang</label>
            <SearchableSelect v-model="form.gudang_id" :options="gudangs" valueKey="id" labelKey="gnama" placeholder="Pilih gudang..." @change="onGudangChange"/>
          </div>
          <div class="grid grid-cols-[90px_1fr] items-center gap-2">
            <label class="text-right text-slate-600 dark:text-slate-400 font-medium">Uraian</label>
            <input v-model="form.uraian" type="text" placeholder="Keterangan..."
              class="w-full px-3 py-1.5 rounded-lg border border-slate-300 dark:border-dark-600 bg-transparent text-sm dark:text-white outline-none focus:ring-1 focus:ring-primary-500">
          </div>
        </div>

        <!-- Kol 2 -->
        <div class="space-y-3">
          <div class="grid grid-cols-[100px_1fr] items-center gap-2">
            <label class="text-right text-slate-600 dark:text-slate-400 font-medium"><span class="text-red-500">*</span> Tanggal</label>
            <input v-model="form.tgl_invoice" type="date" class="w-full px-3 py-1.5 rounded-lg border border-slate-300 dark:border-dark-600 bg-transparent text-sm dark:text-white outline-none focus:ring-1 focus:ring-primary-500">
          </div>
          <div class="grid grid-cols-[100px_1fr] items-center gap-2">
            <label class="text-right text-slate-600 dark:text-slate-400 font-medium"><span class="text-red-500">*</span> No Transaksi</label>
            <div class="flex gap-2">
              <input v-model="form.nomor_invoice" type="text" :placeholder="autoNomor ? '(Auto)' : 'No. GR...'" :readonly="autoNomor"
                :class="autoNomor ? 'bg-slate-100 dark:bg-dark-900 text-slate-400 cursor-not-allowed' : 'bg-transparent dark:text-white'"
                class="flex-1 px-3 py-1.5 rounded-lg border border-slate-300 dark:border-dark-600 text-sm font-mono outline-none focus:ring-1 focus:ring-primary-500">
              <label class="flex items-center gap-1 text-xs text-slate-500 whitespace-nowrap cursor-pointer">
                <input type="checkbox" v-model="autoNomor" @change="onAutoNomorChange" class="w-4 h-4"> Auto
              </label>
            </div>
          </div>
          <div class="grid grid-cols-[100px_1fr] items-center gap-2">
            <label class="text-right text-slate-600 dark:text-slate-400 font-medium">Jatuh Tempo</label>
            <input v-model="form.tgl_jatuh_tempo" type="date" class="w-full px-3 py-1.5 rounded-lg border border-slate-300 dark:border-dark-600 bg-transparent text-sm dark:text-white outline-none focus:ring-1 focus:ring-primary-500">
          </div>
          <div class="grid grid-cols-[100px_1fr] items-center gap-2">
            <label class="text-right text-slate-600 dark:text-slate-400 font-medium">Uang</label>
            <div class="flex gap-2">
              <select v-model="form.uang" class="flex-1 px-3 py-1.5 rounded-lg border border-slate-300 dark:border-dark-600 bg-white dark:bg-dark-900 text-sm dark:text-white outline-none">
                <option>IDR</option><option>USD</option><option>EUR</option><option>SGD</option>
              </select>
            </div>
          </div>
        </div>

        <!-- Kol 3 -->
        <div class="space-y-3">
          <div class="grid grid-cols-[90px_1fr] items-center gap-2">
            <label class="text-right text-slate-600 dark:text-slate-400 font-medium"><span class="text-red-500">*</span> Status</label>
            <select v-model="form.status" class="w-full px-3 py-1.5 rounded-lg border border-slate-300 dark:border-dark-600 bg-white dark:bg-dark-900 text-sm dark:text-white outline-none">
              <option value="draft">Draft</option>
              <option value="need_approve">Need Approve</option>
              <option v-if="canApprove || form.status === 'approved'" value="approved">Approved</option>
            </select>
          </div>
          <div class="grid grid-cols-[90px_1fr] items-center gap-2">
            <label class="text-right text-slate-600 dark:text-slate-400 font-medium">Kurs</label>
            <input v-model.number="form.kurs" type="number" step="0.0001" class="w-full px-3 py-1.5 rounded-lg border border-slate-300 dark:border-dark-600 bg-transparent text-sm dark:text-white outline-none text-right font-mono">
          </div>
          <div class="grid grid-cols-[90px_1fr] items-center gap-2">
            <label class="text-right text-slate-600 dark:text-slate-400 font-medium">Catatan</label>
            <input v-model="form.catatan" type="text" class="w-full px-3 py-1.5 rounded-lg border border-slate-300 dark:border-dark-600 bg-transparent text-sm dark:text-white outline-none focus:ring-1 focus:ring-primary-500">
          </div>
        </div>
      </div>
    </div>

    <!-- Tabs + Content -->
    <div class="bg-white dark:bg-dark-800 rounded-xl border border-slate-200 dark:border-dark-700 overflow-hidden">
      <div class="flex border-b border-slate-200 dark:border-dark-700 px-4">
        <button v-for="t in tabs" :key="t.id" @click="activeTab = t.id"
          class="px-5 py-3 text-sm font-bold border-b-2 -mb-px transition-colors"
          :class="activeTab === t.id ? 'border-primary-600 text-primary-600' : 'border-transparent text-slate-500 hover:text-slate-700 dark:text-slate-400'">
          {{ t.label }}
          <span v-if="t.id === 'batch' && batchItems.length" class="ml-1 px-1.5 py-0.5 text-xs bg-violet-100 text-violet-700 rounded-full">{{ batchItems.length }}</span>
          <span v-if="t.id === 'serial' && serialItems.length" class="ml-1 px-1.5 py-0.5 text-xs bg-sky-100 text-sky-700 rounded-full">{{ serialItems.length }}</span>
        </button>
      </div>

      <!-- TAB DETAIL -->
      <div v-if="activeTab === 'detail'" class="p-4">
        <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-dark-700">
          <table class="w-full text-sm border-collapse min-w-[900px]">
            <thead class="bg-slate-50 dark:bg-dark-900 text-xs text-slate-500 uppercase font-semibold border-b border-slate-200 dark:border-dark-700">
              <tr>
                <th class="px-3 py-2 w-8">#</th>
                <th class="px-3 py-2">Kode Barang</th>
                <th class="px-3 py-2">Nama Barang</th>
                <th class="px-3 py-2 text-right w-24">Jml Tagih</th>
                <th class="px-3 py-2 text-right w-28">Harga</th>
                <th class="px-3 py-2 text-right w-24">Diskon</th>
                <th class="px-3 py-2 text-right w-28">Subtotal</th>
                <th class="px-3 py-2 text-right">Sisa GRN</th>
                <th class="px-3 py-2">Satuan</th>
                <th class="px-3 py-2">No GRN</th>
                <th class="px-3 py-2">Catatan</th>
                <th class="px-3 py-2">Cost Center</th>
                <th class="px-3 py-2">Proyek</th>
                <th class="px-3 py-2 text-center">Batch/SN</th>
                <th class="px-3 py-2 text-center w-12">Aksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-dark-700">
              <tr v-for="(item, idx) in form.items" :key="idx" @click="openItemModal(idx)" class="cursor-pointer hover:bg-slate-50 dark:hover:bg-dark-700/40 transition-colors">
                <td class="px-3 py-2 text-slate-400 text-xs">{{ idx+1 }}</td>
                <td class="px-3 py-2 font-mono text-xs text-slate-600 dark:text-slate-400">{{ item.produk_kode }}</td>
                <td class="px-3 py-2 font-medium max-w-[180px] truncate dark:text-white">{{ item.produk_nama }}</td>
                <td class="px-2 py-1.5" @click.stop>
                  <input v-model.number="item.qty_invoice" type="number" min="0" :max="item.qty_sisa"
                    @change="validateQty(item)"
                    class="w-full px-2 py-1 text-right border border-slate-300 dark:border-dark-600 rounded bg-transparent dark:text-white text-sm font-mono outline-none focus:ring-1 focus:ring-primary-500">
                </td>
                <td class="px-2 py-1.5" @click.stop>
                  <input v-model.number="item.harga_satuan" type="number" min="0" step="0.01"
                    class="w-full px-2 py-1 text-right border border-slate-300 dark:border-dark-600 rounded bg-transparent dark:text-white text-sm font-mono outline-none focus:ring-1 focus:ring-primary-500">
                </td>
                <td class="px-2 py-1.5" @click.stop>
                  <input v-model.number="item.diskon" type="number" min="0"
                    class="w-full px-2 py-1 text-right border border-slate-300 dark:border-dark-600 rounded bg-transparent dark:text-white text-sm font-mono outline-none focus:ring-1 focus:ring-primary-500">
                </td>
                <td class="px-3 py-2 text-right font-mono text-xs dark:text-white font-semibold">
                  {{ fmt((item.qty_invoice * item.harga_satuan) - (item.diskon || 0)) }}
                </td>
                <td class="px-3 py-2 text-right font-mono text-xs text-slate-500">{{ item.qty_sisa }}</td>
                <td class="px-3 py-2 text-xs text-slate-500">{{ item.satuan_kode }}</td>
                <td class="px-3 py-2 font-mono text-xs text-slate-400">{{ item.nomor_invoice || '-' }}</td>
                <td class="px-3 py-2 text-xs text-slate-500 max-w-[120px] truncate">{{ item.catatan || '-' }}</td>
                <td class="px-3 py-2 text-xs text-slate-500">{{ item.cost_center || '-' }}</td>
                <td class="px-3 py-2 text-xs text-slate-500">{{ item.proyek || '-' }}</td>
                <td class="px-3 py-2 text-center" @click.stop>
                  <button v-if="item.use_batch" @click="openBatchModalFromRow(idx)" class="text-[10px] px-1.5 py-0.5 bg-violet-600 hover:bg-violet-700 text-white rounded font-semibold transition-colors">
                    BATCH
                  </button>
                  <button v-else-if="item.use_serial" @click="openBatchModalFromRow(idx)" class="text-[10px] px-1.5 py-0.5 bg-sky-600 hover:bg-sky-700 text-white rounded font-semibold transition-colors">
                    SERIAL
                  </button>
                  <span v-else class="text-slate-300">Ã¢â‚¬â€</span>
                </td>
                <td class="px-3 py-2 text-center">
                  <button @click="form.items.splice(idx,1)" class="p-1 text-red-500 hover:bg-red-50 dark:hover:bg-red-900/20 rounded">
                    <Trash2 class="w-3.5 h-3.5"/>
                  </button>
                </td>
              </tr>
              <tr v-if="!form.items.length">
                <td colspan="12" class="py-12 text-center text-slate-400 text-sm">Klik <strong>Ambil GRN</strong> untuk menambah item</td>
              </tr>
            </tbody>
          </table>
        </div>
        <!-- Financial Summary -->
        <div class="px-4 py-4 bg-slate-50 dark:bg-dark-900 border-t border-slate-200 dark:border-dark-700 flex flex-col items-end text-sm space-y-2">
          <div class="grid grid-cols-[120px_150px] items-center">
            <span class="text-right font-medium text-slate-500">Subtotal:</span>
            <span class="text-right font-mono dark:text-white">{{ fmt(calcSubtotal) }}</span>
          </div>
          <div class="grid grid-cols-[120px_150px] items-center">
            <span class="text-right font-medium text-slate-500">Diskon Total:</span>
            <input v-model.number="form.diskon" type="number" min="0" class="w-full ml-4 px-2 py-1 text-right border border-slate-300 dark:border-dark-600 rounded bg-white dark:bg-dark-800 dark:text-white font-mono outline-none">
          </div>
          <div class="grid grid-cols-[120px_150px] items-center">
            <span class="text-right font-medium text-slate-500">Pajak (PPN):</span>
            <input v-model.number="form.pajak" type="number" min="0" class="w-full ml-4 px-2 py-1 text-right border border-slate-300 dark:border-dark-600 rounded bg-white dark:bg-dark-800 dark:text-white font-mono outline-none">
          </div>
          <div class="grid grid-cols-[120px_150px] items-center pt-2 border-t border-slate-200 dark:border-dark-700 font-bold text-lg">
            <span class="text-right text-slate-700 dark:text-slate-300">Total Akhir:</span>
            <span class="text-right font-mono text-primary-600 dark:text-primary-400">{{ fmt(calcTotal) }}</span>
          </div>
        </div>
      </div>

      <!-- TAB BATCH -->
      <div v-if="activeTab === 'batch'" class="p-4">
        <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-dark-700">
          <table class="w-full text-sm border-collapse min-w-[700px]">
            <thead class="bg-slate-50 dark:bg-dark-900 text-xs text-slate-500 uppercase font-semibold border-b border-slate-200 dark:border-dark-700">
              <tr>
                <th class="px-3 py-2">Kode Barang</th>
                <th class="px-3 py-2">Nama Barang</th>
                <th class="px-3 py-2">No Batch</th>
                <th class="px-3 py-2 text-right">Qty</th>
                <th class="px-3 py-2">Tgl Produksi</th>
                <th class="px-3 py-2">Tgl Expired</th>
                <th class="px-3 py-2">No GRN</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-dark-700">
              <template v-for="item in batchItems" :key="item.idx">
                <tr v-for="(b, bi) in item.batches" :key="bi" class="hover:bg-slate-50 dark:hover:bg-dark-700/40">
                  <td class="px-3 py-2 font-mono text-xs text-slate-500">{{ bi===0 ? item.produk_kode : '' }}</td>
                  <td class="px-3 py-2 text-xs dark:text-white">{{ bi===0 ? item.produk_nama : '' }}</td>
                  <td class="px-3 py-2 font-mono text-xs text-violet-700 dark:text-violet-400 font-semibold">{{ b.batch_no }}</td>
                  <td class="px-3 py-2 text-right font-mono text-xs">{{ b.qty }}</td>
                  <td class="px-3 py-2 text-xs text-slate-500">{{ b.tgl_produksi || '-' }}</td>
                  <td class="px-3 py-2 text-xs" :class="isExpiringSoon(b.tgl_expired) ? 'text-red-500 font-semibold' : 'text-slate-500'">{{ b.tgl_expired || '-' }}</td>
                  <td class="px-3 py-2 font-mono text-xs text-slate-400">{{ item.nomor_invoice }}</td>
                </tr>
              </template>
              <tr v-if="!batchItems.length"><td colspan="7" class="py-10 text-center text-slate-400 text-sm">Belum ada data batch</td></tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- TAB SERIAL -->
      <div v-if="activeTab === 'serial'" class="p-4">
        <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-dark-700">
          <table class="w-full text-sm border-collapse min-w-[600px]">
            <thead class="bg-slate-50 dark:bg-dark-900 text-xs text-slate-500 uppercase font-semibold border-b border-slate-200 dark:border-dark-700">
              <tr>
                <th class="px-3 py-2">Kode Barang</th>
                <th class="px-3 py-2">Nama Barang</th>
                <th class="px-3 py-2">No Serial</th>
                <th class="px-3 py-2">Tgl Expired</th>
                <th class="px-3 py-2">No GRN</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-dark-700">
              <template v-for="item in serialItems" :key="item.idx">
                <tr v-for="(s, si) in item.batches" :key="si" class="hover:bg-slate-50 dark:hover:bg-dark-700/40">
                  <td class="px-3 py-2 font-mono text-xs text-slate-500">{{ si===0 ? item.produk_kode : '' }}</td>
                  <td class="px-3 py-2 text-xs dark:text-white">{{ si===0 ? item.produk_nama : '' }}</td>
                  <td class="px-3 py-2 font-mono text-xs text-sky-700 dark:text-sky-400 font-semibold">{{ s.serial_no }}</td>
                  <td class="px-3 py-2 text-xs" :class="isExpiringSoon(s.tgl_expired) ? 'text-red-500 font-semibold' : 'text-slate-500'">{{ s.tgl_expired || '-' }}</td>
                  <td class="px-3 py-2 font-mono text-xs text-slate-400">{{ item.nomor_invoice }}</td>
                </tr>
              </template>
              <tr v-if="!serialItems.length"><td colspan="5" class="py-10 text-center text-slate-400 text-sm">Belum ada data serial</td></tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- TAB INFO -->
      <div v-if="activeTab === 'info'" class="p-4 text-sm text-slate-500 space-y-2">
        <div v-if="form.id"><span class="font-medium">ID PI:</span> {{ form.id }}</div>
        <div><span class="font-medium">Total Item:</span> {{ form.items.length }}</div>
        <div><span class="font-medium">Total Qty:</span> {{ totalQty }}</div>
        <div><span class="font-medium">Status Pembayaran:</span> {{ form.status === 'paid' ? 'LUNAS' : 'Belum Lunas' }}</div>
      </div>
    </div>

    <!-- ===== MODAL: PO per Header ===== -->
    <div v-if="showPoModal === 'header'" class="fixed inset-0 z-50 flex items-center justify-center p-4">
      <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" @click="showPoModal = null"></div>
      <div class="relative bg-white dark:bg-dark-800 rounded-2xl shadow-2xl w-full max-w-3xl z-10 flex flex-col max-h-[90vh]">
        <div class="flex items-center justify-between px-5 py-3 border-b border-slate-100 dark:border-dark-700">
          <h4 class="font-bold text-sm text-slate-800 dark:text-white">Cari Order Pembelian</h4>
          <button @click="showPoModal = null" class="text-slate-400 hover:text-slate-600"><X class="w-4 h-4"/></button>
        </div>
        <div class="p-4 border-b border-slate-100 dark:border-dark-700 flex gap-2">
          <input v-model="poSearch" @input="fetchPoList" type="text" placeholder="Cari no transaksi / supplier..."
            class="flex-1 px-3 py-2 text-sm border border-slate-300 dark:border-dark-600 rounded-lg bg-transparent dark:text-white outline-none focus:ring-2 focus:ring-primary-500">
        </div>
        <div class="flex-1 overflow-y-auto">
          <table class="w-full text-sm border-collapse">
            <thead class="sticky top-0 bg-slate-50 dark:bg-dark-900 text-xs text-slate-500 uppercase font-semibold">
              <tr>
                <th class="px-3 py-2 text-left">No Transaksi</th>
                <th class="px-3 py-2 text-left">Tanggal</th>
                <th class="px-3 py-2 text-left">Supplier</th>
                <th class="px-3 py-2 text-left">Uraian</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-dark-700">
              <tr v-for="po in poList" :key="po.id" @click="selectPoHeader(po)"
                class="cursor-pointer hover:bg-primary-50 dark:hover:bg-primary-900/20 transition-colors">
                <td class="px-3 py-2 font-mono text-xs font-semibold text-primary-700 dark:text-primary-400">{{ po.nomor_gr }}</td>
                <td class="px-3 py-2 text-xs text-slate-500">{{ po.tgl_terima }}</td>
                <td class="px-3 py-2 font-medium dark:text-white">{{ po.supplier_nama }}</td>
                <td class="px-3 py-2 text-xs text-slate-400 max-w-[200px] truncate">{{ po.uraian }}</td>
              </tr>
              <tr v-if="!poList.length"><td colspan="4" class="py-8 text-center text-slate-400">Tidak ada data</td></tr>
            </tbody>
          </table>
        </div>
        <!-- Pagination -->
        <div class="px-5 py-3 border-t border-slate-100 dark:border-dark-700 flex items-center justify-between text-xs text-slate-500">
          <span>Page {{ poPage }} / {{ poTotalPages }}</span>
          <div class="flex gap-1">
            <button @click="poPage=1;fetchPoList()" :disabled="poPage===1" class="px-2 py-1 rounded border disabled:opacity-40 hover:bg-slate-50 dark:hover:bg-dark-700">Ã‚Â«</button>
            <button @click="poPage--;fetchPoList()" :disabled="poPage===1" class="px-2 py-1 rounded border disabled:opacity-40 hover:bg-slate-50 dark:hover:bg-dark-700">Ã¢â‚¬Â¹</button>
            <button @click="poPage++;fetchPoList()" :disabled="poPage>=poTotalPages" class="px-2 py-1 rounded border disabled:opacity-40 hover:bg-slate-50 dark:hover:bg-dark-700">Ã¢â‚¬Âº</button>
            <button @click="poPage=poTotalPages;fetchPoList()" :disabled="poPage>=poTotalPages" class="px-2 py-1 rounded border disabled:opacity-40 hover:bg-slate-50 dark:hover:bg-dark-700">Ã‚Â»</button>
          </div>
        </div>
      </div>
    </div>

    <!-- ===== MODAL: PO per Detail ===== -->
    <div v-if="showPoModal === 'detail'" class="fixed inset-0 z-50 flex items-center justify-center p-4">
      <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" @click="showPoModal = null"></div>
      <div class="relative bg-white dark:bg-dark-800 rounded-2xl shadow-2xl w-full max-w-4xl z-10 flex flex-col max-h-[90vh]">
        <div class="flex items-center justify-between px-5 py-3 border-b border-slate-100 dark:border-dark-700">
          <h4 class="font-bold text-sm text-slate-800 dark:text-white">Cari Order Pembelian Detail</h4>
          <button @click="showPoModal = null" class="text-slate-400 hover:text-slate-600"><X class="w-4 h-4"/></button>
        </div>
        <div class="p-4 border-b border-slate-100 dark:border-dark-700 flex gap-2">
          <input v-model="poSearch" @input="fetchPoDetail" type="text" placeholder="Cari kode / nama barang / no PO..."
            class="flex-1 px-3 py-2 text-sm border border-slate-300 dark:border-dark-600 rounded-lg bg-transparent dark:text-white outline-none focus:ring-2 focus:ring-primary-500">
        </div>
        <div class="flex-1 overflow-y-auto">
          <table class="w-full text-sm border-collapse">
            <thead class="sticky top-0 bg-slate-50 dark:bg-dark-900 text-xs text-slate-500 uppercase font-semibold">
              <tr>
                <th class="px-3 py-2 w-8"><input type="checkbox" @change="toggleAllDetail($event)" class="w-3.5 h-3.5"></th>
                <th class="px-3 py-2">Kode Barang</th>
                <th class="px-3 py-2">Nama Barang</th>
                <th class="px-3 py-2">Satuan</th>
                <th class="px-3 py-2 text-right">Jml Sisa</th>
                <th class="px-3 py-2">Uang</th>
                <th class="px-3 py-2">No Transaksi</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-dark-700">
              <tr v-for="item in poDetailList" :key="item.gr_item_id"
                @click="item._checked = !item._checked"
                :class="item._checked ? 'bg-primary-50 dark:bg-primary-900/20' : 'hover:bg-slate-50 dark:hover:bg-dark-700/40'"
                class="cursor-pointer transition-colors">
                <td class="px-3 py-2"><input type="checkbox" v-model="item._checked" @click.stop class="w-3.5 h-3.5"></td>
                <td class="px-3 py-2 font-mono text-xs text-slate-600 dark:text-slate-400">{{ item.product_code || item.produk_kode }}</td>
                <td class="px-3 py-2 font-medium max-w-[200px] truncate dark:text-white">{{ item.product_name || item.produk_nama }}</td>
                <td class="px-3 py-2 text-xs text-slate-500">{{ item.satuan_kode }}</td>
                <td class="px-3 py-2 text-right font-mono text-xs font-semibold text-emerald-700 dark:text-emerald-400">{{ item.qty_sisa }}</td>
                <td class="px-3 py-2 text-xs text-slate-400">IDR</td>
                <td class="px-3 py-2 font-mono text-xs text-primary-700 dark:text-primary-400">{{ item.nomor_gr }}</td>
              </tr>
              <tr v-if="!poDetailList.length"><td colspan="7" class="py-8 text-center text-slate-400">Tidak ada data outstanding</td></tr>
            </tbody>
          </table>
        </div>
        <div class="px-5 py-3 border-t border-slate-100 dark:border-dark-700 flex items-center justify-between">
          <div class="flex items-center gap-2 text-xs text-slate-500">
            <span>Page {{ poPage }} / {{ poTotalPages }}</span>
            <div class="flex gap-1">
              <button @click="poPage=1;fetchPoDetail()" :disabled="poPage===1" class="px-2 py-1 rounded border disabled:opacity-40">Ã‚Â«</button>
              <button @click="poPage--;fetchPoDetail()" :disabled="poPage===1" class="px-2 py-1 rounded border disabled:opacity-40">Ã¢â‚¬Â¹</button>
              <button @click="poPage++;fetchPoDetail()" :disabled="poPage>=poTotalPages" class="px-2 py-1 rounded border disabled:opacity-40">Ã¢â‚¬Âº</button>
              <button @click="poPage=poTotalPages;fetchPoDetail()" :disabled="poPage>=poTotalPages" class="px-2 py-1 rounded border disabled:opacity-40">Ã‚Â»</button>
            </div>
          </div>
          <div class="flex gap-2">
            <button @click="showPoModal=null" class="px-4 py-1.5 border border-slate-300 dark:border-dark-600 rounded-lg text-sm hover:bg-slate-50 dark:hover:bg-dark-700 dark:text-white">Cancel</button>
            <button @click="applyPoDetail" class="px-4 py-1.5 bg-primary-600 hover:bg-primary-500 text-white text-sm rounded-lg font-semibold">
              OK ({{ poDetailList.filter(x=>x._checked).length }} dipilih)
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- ===== MODAL: Detail Item ===== -->
    <div v-if="showItemDetailModal" class="fixed inset-0 z-50 flex justify-center items-center p-4">
      <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" @click="closeItemModal"></div>
      <div class="bg-white dark:bg-dark-800 rounded-xl shadow-2xl w-full max-w-3xl z-10 relative">
        <!-- Modal Header -->
        <div class="flex items-center justify-between px-6 py-4 bg-[#1e88e5] rounded-t-xl">
          <h3 class="font-bold text-lg text-white">Detail Transaksi</h3>
          <button @click="closeItemModal" class="text-white/80 hover:text-white"><X class="w-5 h-5" /></button>
        </div>
        <!-- Modal Toolbar -->
        <div class="px-6 py-3 border-b border-slate-100 dark:border-dark-700 bg-slate-50 dark:bg-dark-900 flex gap-2">
          <button @click="saveItemModal" type="button" class="flex items-center gap-1.5 px-4 py-1.5 bg-white dark:bg-dark-800 border border-slate-200 dark:border-dark-600 text-slate-700 dark:text-slate-300 text-sm font-bold rounded-lg shadow-sm hover:bg-slate-50 dark:hover:bg-dark-700 transition-colors">
            <CheckCircle class="w-4 h-4 text-primary-500" /> Simpan
          </button>
        </div>
        <!-- Modal Body -->
        <div class="p-6 grid grid-cols-2 gap-x-8 gap-y-4 min-w-0 overflow-hidden">
          <!-- Nama Barang -->
          <div class="grid grid-cols-[130px_1fr] items-center gap-2 min-w-0 col-span-2">
            <label class="text-sm font-medium text-[#1e88e5] text-right">Nama Barang</label>
            <input :value="`${itemDetailForm.product_code || itemDetailForm.produk_kode} - ${itemDetailForm.product_name || itemDetailForm.produk_nama}`" readonly class="w-full px-3 py-1.5 rounded-lg border border-slate-300 dark:border-dark-600 bg-slate-50 dark:bg-dark-900 text-sm font-semibold dark:text-white outline-none">
          </div>
          <!-- Jumlah -->
          <div class="grid grid-cols-[130px_1fr] items-center gap-2">
            <label class="text-sm font-medium text-[#1e88e5] text-right"><span class="text-red-500">*</span> Jml Tagih</label>
            <input v-model.number="itemDetailForm.qty_invoice" type="number" min="0" :max="itemDetailForm.qty_sisa" class="w-full px-3 py-1.5 rounded-lg border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white text-right font-mono">
          </div>
          <div class="grid grid-cols-[130px_1fr] items-center gap-2">
            <label class="text-sm font-medium text-[#1e88e5] text-right">Harga Satuan</label>
            <input v-model.number="itemDetailForm.harga_satuan" type="number" min="0" step="0.01" class="w-full px-3 py-1.5 rounded-lg border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white text-right font-mono">
          </div>
          <div class="grid grid-cols-[130px_1fr] items-center gap-2">
            <label class="text-sm font-medium text-[#1e88e5] text-right">Diskon Item</label>
            <input v-model.number="itemDetailForm.diskon" type="number" min="0" step="0.01" class="w-full px-3 py-1.5 rounded-lg border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white text-right font-mono">
          </div>
          <!-- Satuan -->
          <div class="grid grid-cols-[130px_1fr] items-center gap-2">
            <label class="text-sm font-medium text-[#1e88e5] text-right"><span class="text-red-500">*</span> Satuan</label>
            <input :value="itemDetailForm.satuan_kode" readonly class="w-full px-3 py-1.5 rounded-lg border border-slate-300 dark:border-dark-600 bg-slate-50 dark:bg-dark-900 text-sm font-semibold dark:text-white outline-none">
          </div>
          <!-- Catatan 1 -->
          <div class="grid grid-cols-[130px_1fr] items-center gap-2 col-span-2">
            <label class="text-sm font-medium text-slate-600 dark:text-slate-400 text-right">Catatan</label>
            <input v-model="itemDetailForm.catatan" type="text" class="w-full px-3 py-1.5 rounded-lg border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white">
          </div>
          <!-- Catatan 2 -->
          <div class="grid grid-cols-[130px_1fr] items-center gap-2 col-span-2">
            <label class="text-sm font-medium text-slate-600 dark:text-slate-400 text-right">Catatan 2</label>
            <input v-model="itemDetailForm.catatan2" type="text" class="w-full px-3 py-1.5 rounded-lg border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white">
          </div>
          <!-- Catatan 3 -->
          <div class="grid grid-cols-[130px_1fr] items-center gap-2 col-span-2">
            <label class="text-sm font-medium text-slate-600 dark:text-slate-400 text-right">Catatan 3</label>
            <input v-model="itemDetailForm.catatan3" type="text" class="w-full px-3 py-1.5 rounded-lg border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white">
          </div>
          <!-- Cost Center -->
          <div class="grid grid-cols-[130px_1fr] items-center gap-2">
            <label class="text-sm font-medium text-slate-600 dark:text-slate-400 text-right">Cost Center</label>
            <input v-model="itemDetailForm.cost_center" type="text" class="w-full px-3 py-1.5 rounded-lg border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white">
          </div>
          <!-- Proyek -->
          <div class="grid grid-cols-[130px_1fr] items-center gap-2">
            <label class="text-sm font-medium text-slate-600 dark:text-slate-400 text-right">Proyek</label>
            <input v-model="itemDetailForm.proyek" type="text" class="w-full px-3 py-1.5 rounded-lg border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white">
          </div>
        </div>
      </div>
    </div>


    <!-- ===== MODAL: Batch / Serial Input ===== -->
    <div v-if="showBatchModal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
      <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" @click="showBatchModal=false"></div>
      <div class="relative bg-white dark:bg-dark-800 rounded-2xl shadow-2xl w-full max-w-5xl z-10 flex flex-col max-h-[90vh]">
        <!-- Modal Header -->
        <div class="flex items-center justify-between px-5 py-3 border-b border-slate-100 dark:border-dark-700">
          <h4 class="font-bold text-sm text-slate-800 dark:text-white">Input Batch / Serial</h4>
          <button @click="showBatchModal=false"><X class="w-4 h-4 text-slate-400"/></button>
        </div>
        <!-- Generate bar -->
        <div class="px-5 py-3 border-b border-slate-100 dark:border-dark-700 flex flex-wrap items-center gap-3 text-sm">
          <label class="font-medium text-slate-600 dark:text-slate-400">Awalan</label>
          <input v-model="gen.prefix" type="text" class="w-24 px-2 py-1 border border-slate-300 dark:border-dark-600 rounded bg-transparent dark:text-white text-sm font-mono outline-none">
          <label class="font-medium text-slate-600 dark:text-slate-400">Jumlah Digit</label>
          <input v-model.number="gen.digits" type="number" min="1" max="10" class="w-16 px-2 py-1 border border-slate-300 dark:border-dark-600 rounded bg-transparent dark:text-white text-sm font-mono outline-none text-center">
          <label class="font-medium text-slate-600 dark:text-slate-400">No Awal</label>
          <input v-model.number="gen.startNo" type="number" min="1" class="w-20 px-2 py-1 border border-slate-300 dark:border-dark-600 rounded bg-transparent dark:text-white text-sm font-mono outline-none text-center">
          <button @click="generateSerials"
            class="px-4 py-1.5 bg-emerald-600 hover:bg-emerald-500 text-white text-sm font-semibold rounded-lg">Generate</button>
        </div>
        <div class="flex border-b border-slate-100 dark:border-dark-700 px-4">
          <button v-for="t in batchTabList" :key="t.id" @click="switchBatchTab(t.id)"
            class="px-5 py-2 text-sm font-semibold border-b-2 -mb-px capitalize transition-colors"
            :class="batchModalTab===t.id ? 'border-primary-600 text-primary-600' : 'border-transparent text-slate-500 dark:text-slate-400'">
            {{ t.label }}
            <span class="ml-1 text-xs opacity-70">({{ t.count }})</span>
          </button>
        </div>
        <div class="flex flex-1 overflow-hidden">
          <!-- Left: product list (filtered by active tab) -->
          <div class="w-56 border-r border-slate-100 dark:border-dark-700 overflow-y-auto flex-shrink-0">
            <div v-if="!tabFilteredItems.length" class="px-3 py-4 text-xs text-slate-400 text-center">
              Tidak ada produk {{ batchModalTab === 'serial' ? 'serial' : 'batch' }}
            </div>
            <div v-for="(item, idx) in tabFilteredItems" :key="idx"
              @click="selectedBatchItem = idx"
              class="px-3 py-2.5 cursor-pointer border-b border-slate-100 dark:border-dark-700 transition-colors"
              :class="selectedBatchItem === idx ? 'bg-primary-50 dark:bg-primary-900/20 text-primary-700 dark:text-primary-400' : 'hover:bg-slate-50 dark:hover:bg-dark-700/40 dark:text-slate-300'">
              <div class="text-xs font-mono font-semibold">{{ item.produk_kode }}</div>
              <div class="text-xs truncate mt-0.5 text-slate-500">{{ item.produk_nama }}</div>
              <div class="text-[10px] mt-0.5">
                <span class="text-slate-400">Qty: </span><span class="font-semibold">{{ item.qty_invoice }}</span>
                <span class="ml-1" :class="bsCount(item, batchModalTab) >= item.qty_invoice ? 'text-emerald-500' : 'text-amber-500'">
                  ({{ bsCount(item, batchModalTab) }} input)
                </span>
              </div>
            </div>
          </div>
          <!-- Right: entry table -->
          <div class="flex-1 flex flex-col overflow-hidden p-4">
            <template v-if="selectedBatchItem !== null && tabFilteredItems[selectedBatchItem]">
              <div class="text-xs text-slate-500 mb-3 p-3 bg-slate-50 dark:bg-dark-900 rounded-lg">
                <span class="font-semibold dark:text-white">{{ tabFilteredItems[selectedBatchItem].produk_nama }}</span>
                &nbsp;| Qty: <strong>{{ tabFilteredItems[selectedBatchItem].qty_invoice }}</strong>
              </div>
              <div class="flex-1 overflow-y-auto">
                <table class="w-full text-xs border-collapse">
                  <thead class="bg-slate-50 dark:bg-dark-900 text-slate-500 uppercase font-semibold">
                    <tr>
                      <th class="px-2 py-2 text-left">{{ batchModalTab === 'serial' ? 'No. Serial' : 'No. Batch' }}</th>
                      <th v-if="batchModalTab === 'batch'" class="px-2 py-2 text-right">Qty</th>
                      <th class="px-2 py-2">Tgl Produksi</th>
                      <th class="px-2 py-2">Tgl Expired</th>
                      <th class="px-2 py-2 w-8"></th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr v-for="(b, bi) in activeBatchEntries" :key="bi" class="border-b border-slate-100 dark:border-dark-700">
                      <td class="px-1 py-1">
                        <input v-model="b[batchModalTab === 'serial' ? 'serial_no' : 'batch_no']" type="text"
                          class="w-full px-2 py-1 border border-slate-300 dark:border-dark-600 rounded bg-transparent dark:text-white font-mono outline-none focus:ring-1 focus:ring-primary-500">
                      </td>
                      <td v-if="batchModalTab === 'batch'" class="px-1 py-1">
                        <input v-model.number="b.qty" type="number" min="0.01"
                          class="w-16 px-2 py-1 text-right border border-slate-300 dark:border-dark-600 rounded bg-transparent dark:text-white font-mono outline-none">
                      </td>
                      <td class="px-1 py-1"><input v-model="b.tgl_produksi" type="date" class="px-2 py-1 border border-slate-300 dark:border-dark-600 rounded bg-transparent dark:text-white text-xs outline-none"></td>
                      <td class="px-1 py-1"><input v-model="b.tgl_expired" type="date" class="px-2 py-1 border border-slate-300 dark:border-dark-600 rounded bg-transparent dark:text-white text-xs outline-none"></td>
                      <td class="px-1 py-1 text-center">
                        <button @click="removeEntry(bi)" class="text-red-400 hover:text-red-600"><X class="w-3.5 h-3.5"/></button>
                      </td>
                    </tr>
                  </tbody>
                </table>
                <button @click="addEntry"
                  class="mt-2 flex items-center gap-1 text-xs text-primary-600 hover:text-primary-500 font-semibold">
                  <Plus class="w-3.5 h-3.5"/> Tambah baris
                </button>
              </div>
            </template>
            <div v-else class="flex-1 flex items-center justify-center text-slate-400 text-sm">
              Pilih produk di kiri
            </div>
          </div>
        </div>
        <div class="px-5 py-3 border-t border-slate-100 dark:border-dark-700 flex justify-end gap-2">
          <button @click="showBatchModal=false" class="px-4 py-1.5 border border-slate-300 dark:border-dark-600 rounded-lg text-sm dark:text-white hover:bg-slate-50 dark:hover:bg-dark-700">Cancel</button>
          <button @click="applyBatchSerial" class="px-4 py-1.5 bg-primary-600 hover:bg-primary-500 text-white text-sm font-semibold rounded-lg">OK</button>
        </div>
      </div>
    </div>

  </div>
</template>

<script setup>
const { withApi } = useAppPath()
import { ref, computed, onMounted, onBeforeUnmount, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ArrowLeft, Save, FolderOpen, ChevronDown, Layers, RotateCcw, Trash2, X, Plus, PackageCheck } from 'lucide-vue-next'
import SearchableSelect from '~/components/SearchableSelect.vue'

const route  = useRoute()
const router = useRouter()
const isLocal = typeof window !== 'undefined' && window.location.hostname === 'localhost'
const port    = typeof window !== 'undefined' ? window.location.port : ''
const apiBase = (isLocal && port === '3000') ? 'http://localhost/Zynero_Vue/api-php' : withApi('')

const isEdit    = ref(false)
const submitting = ref(false)
const autoNomor  = ref(true)
const activeTab  = ref('detail')
const tabs = [
  { id: 'detail', label: 'Detail' },
  { id: 'batch',  label: 'Batch' },
  { id: 'serial', label: 'Serial' },
  { id: 'info',   label: 'Info' },
]

const today = new Date().toISOString().slice(0, 10)

const defaultForm = () => ({
  id: null, nomor_invoice: '', tgl_invoice: today, tgl_jatuh_tempo: today, supplier_id: null, supplier_nama: '',
  gudang_id: null, gudang_nama: '', uraian: '', uang: 'IDR', kurs: 1,
  subtotal: 0, diskon: 0, pajak: 0, total: 0,
  status: 'draft', catatan: '', branch_id: null, ref_gr_id: null, items: []
})

const form      = ref(defaultForm())
const gudangs   = ref([])
const suppliers = ref([])

// Ã¢â€â‚¬Ã¢â€â‚¬ PO Modal state Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬
const showPoMenu    = ref(false)
const showPoModal   = ref(null) // 'header' | 'detail' | null
const poSearch      = ref('')
const poList        = ref([])
const poDetailList  = ref([])
const poPage        = ref(1)
const poTotal       = ref(0)
const poTotalPages  = computed(() => Math.max(1, Math.ceil(poTotal.value / 20)))

const { user } = useCurrentBranch()
const canApprove = computed(() => {
  if (!user.value) return false
  const role = (user.value.role_name || user.value.role || '').toLowerCase()
  return ['admin', 'owner', 'manager', 'head_office', 'finance_manager'].includes(role)
})

const poDropRef = ref(null)
const closePoMenu = (e) => { if (poDropRef.value && !poDropRef.value.contains(e.target)) showPoMenu.value = false }

// Ã¢â€â‚¬Ã¢â€â‚¬ Item Detail Modal Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬
const showItemDetailModal = ref(false)
const editingItemIdx      = ref(-1)
const itemDetailForm      = ref({})

const openItemModal = (idx) => {
  editingItemIdx.value = idx
  // clone item so we can edit without writing directly
  itemDetailForm.value = JSON.parse(JSON.stringify(form.value.items[idx]))
  showItemDetailModal.value = true
}

const closeItemModal = () => {
  showItemDetailModal.value = false
  editingItemIdx.value = -1
}

const saveItemModal = () => {
  if (editingItemIdx.value >= 0) {
    if (itemDetailForm.value.qty_invoice > itemDetailForm.value.qty_sisa) {
      itemDetailForm.value.qty_invoice = itemDetailForm.value.qty_sisa
    }
    if (itemDetailForm.value.qty_invoice < 0) {
      itemDetailForm.value.qty_invoice = 0
    }
    Object.assign(form.value.items[editingItemIdx.value], itemDetailForm.value)
  }
  closeItemModal()
}

// Ã¢â€â‚¬Ã¢â€â‚¬ Batch/Serial state Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬
const showBatchModal   = ref(false)
const batchModalTab    = ref('serial')
const selectedBatchItem = ref(null)
const gen = ref({ prefix: 'SN', digits: 3, startNo: 1 })

// Ã¢â€â‚¬Ã¢â€â‚¬ Computed helpers Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬
const hasBatchSerial = computed(() => form.value.items.some(i => i.use_batch || i.use_serial))
const batchItems  = computed(() => form.value.items.filter(i => i.use_batch))
const serialItems = computed(() => form.value.items.filter(i => i.use_serial))
const totalQty    = computed(() => form.value.items.reduce((s, i) => s + (+i.qty_invoice || 0), 0))
const calcSubtotal = computed(() => {
  return form.value.items.reduce((sum, item) => {
    return sum + ((+item.qty_invoice || 0) * (+item.harga_satuan || 0)) - (+item.diskon || 0)
  }, 0)
})

const calcTotal = computed(() => {
  return Math.max(0, calcSubtotal.value - (+form.value.diskon || 0) + (+form.value.pajak || 0))
})

// Items yang ditampilkan di left panel modal sesuai tab aktif
const tabFilteredItems = computed(() =>
  batchModalTab.value === 'serial'
    ? form.value.items.filter(i => i.use_serial)
    : form.value.items.filter(i => i.use_batch)
)

// Tabs dengan count
const batchTabList = computed(() => [
  { id: 'serial', label: 'Serial', count: form.value.items.filter(i => i.use_serial).length },
  { id: 'batch',  label: 'Batch',  count: form.value.items.filter(i => i.use_batch).length  },
])

// Switch tab dan auto-select item pertama
const switchBatchTab = (tab) => {
  batchModalTab.value = tab
  selectedBatchItem.value = null
  // Auto-select first item of new tab
  const items = tab === 'serial'
    ? form.value.items.filter(i => i.use_serial)
    : form.value.items.filter(i => i.use_batch)
  if (items.length > 0) selectedBatchItem.value = 0
}

// Entries yang ditampilkan di right panel
const activeBatchEntries = computed(() => {
  if (selectedBatchItem.value === null) return []
  const item = tabFilteredItems.value[selectedBatchItem.value]
  if (!item) return []
  const type = batchModalTab.value
  return (item.batches || []).filter(b => b.type === type)
})

const activeBatchItemData = computed(() => {
  if (selectedBatchItem.value === null) return null
  return tabFilteredItems.value[selectedBatchItem.value] || null
})

const bsCount = (item, type) => {
  if (type === 'serial') return (item.batches || []).filter(b => b.type === 'serial').length
  return (item.batches || []).filter(b => b.type === 'batch').reduce((s, b) => s + (+b.qty || 0), 0)
}

// Ã¢â€â‚¬Ã¢â€â‚¬ Number format Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬
const fmt = (v) => (+v || 0).toLocaleString('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 2 })

const isExpiringSoon = (d) => {
  if (!d) return false
  return (new Date(d) - new Date()) < 90 * 86400000
}

// Ã¢â€â‚¬Ã¢â€â‚¬ Fetch masters Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬
const fetchMasters = async () => {
  try {
    let currentUser = null
    try { const s = localStorage.getItem('user_info') || sessionStorage.getItem('user_info'); if (s) currentUser = JSON.parse(s) } catch(e){}
    const [gRes, sRes, bRes] = await Promise.all([
      fetch(`${apiBase}/gudang.php`),
      fetch(`${apiBase}/kontak.php?type=supplier`).catch(() => ({ok:false})),
      fetch(`${apiBase}/branches.php${currentUser?.id ? '?user_id='+currentUser.id : ''}`).catch(() => ({ok:false}))
    ])
    if (gRes.ok) gudangs.value = await gRes.json()
    if (sRes.ok) {
      const raw = await sRes.json()
      suppliers.value = (Array.isArray(raw) ? raw : (raw.data || [])).map(s => ({ id: s.id, nama: s.nama || s.name || '' }))
    }
    if (bRes.ok) {
      const branches = await bRes.json()
      if (!isEdit.value && branches.length > 0) {
        const b = branches.find(x => x.id == currentUser?.branch_id) || branches[0]
        if (b) form.value.branch_id = b.id
      }
    }
  } catch(e) { console.error(e) }
}

// Saat supplier berubah, reset items
const onSupplierChange = (sup) => {
  if (!sup) return
  form.value.supplier_nama = sup.nama || ''
  // Reset items jika supplier berganti
  if (form.value.items.length > 0) {
    const confirmed = confirm('Ganti supplier akan menghapus item yang sudah ada. Lanjutkan?')
    if (!confirmed) {
      // Rollback
      const old = suppliers.value.find(s => s.id === form.value.supplier_id)
      form.value.supplier_nama = old?.nama || ''
      return
    }
    form.value.items = []
  }
}

// Ã¢â€â‚¬Ã¢â€â‚¬ Auto nomor Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬
const fetchAutoNomor = async () => {
  try {
    const params = form.value.branch_id ? `&branch_id=${form.value.branch_id}` : ''
    const res = await fetch(`${apiBase}/purchase_invoice.php?action=autonumber${params}`)
    if (res.ok) { const d = await res.json(); if (d?.nomor_invoice) form.value.nomor_invoice = d.nomor_invoice }
  } catch(e) { console.warn('Autonumber failed') }
}
const onAutoNomorChange = () => { if (autoNomor.value) fetchAutoNomor() }

// Ã¢â€â‚¬Ã¢â€â‚¬ PO Modal Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬
const openPoModal = async (type) => {
  showPoMenu.value = false
  showPoModal.value = type
  poSearch.value = ''; poPage.value = 1
  if (type === 'header') await fetchPoList()
  else await fetchPoDetail()
}

const fetchPoList = async () => {
  // Filter by selected supplier
  const suppParam = form.value.supplier_id ? `&supplier_id=${form.value.supplier_id}` : ''
  const res = await fetch(`${apiBase}/purchase_invoice.php?action=grn_list&search=${encodeURIComponent(poSearch.value)}&page=${poPage.value}${suppParam}`)
  if (res.ok) { const d = await res.json(); poList.value = d.data; poTotal.value = d.total }
}

const fetchPoDetail = async () => {
  const suppParam = form.value.supplier_id ? `&supplier_id=${form.value.supplier_id}` : ''
  const res = await fetch(`${apiBase}/purchase_invoice.php?action=grn_detail&search=${encodeURIComponent(poSearch.value)}&page=${poPage.value}${suppParam}`)
  if (res.ok) {
    const d = await res.json()
    poDetailList.value = (d.data || []).map(x => ({ ...x, _checked: false }))
    poTotal.value = d.total
  }
}

const selectPoHeader = async (po) => {
  // Load all outstanding items for this PO
  const res = await fetch(`${apiBase}/purchase_invoice.php?action=grn_detail&gr_id=${po.id}&page=1`)
  if (!res.ok) return
  const d = await res.json()
  applyItems(d.data || [], po)
  showPoModal.value = null
}

const applyItems = (items, poHeader = null) => {
  if (poHeader) {
    form.value.supplier_id   = poHeader.supplier_id
    form.value.supplier_nama = poHeader.supplier_nama
    form.value.ref_gr_id     = poHeader.id
    // Set gudang/tanggal di parent form berdasarkan header
    if (poHeader.gudang_id) form.value.gudang_id = poHeader.gudang_id
    if (poHeader.tgl_terima) form.value.tgl_invoice = poHeader.tgl_terima
  }
  // Alternatif jika poHeader null tapi ada detail terpilih
  if (!poHeader && items.length > 0) {
    form.value.ref_gr_id   = items[0].gr_id
    if (items[0].gudang_id) form.value.gudang_id = items[0].gudang_id
    if (items[0].tgl_terima) form.value.tgl_invoice = items[0].tgl_terima
  }
  for (const item of items) {
    const exists = form.value.items.find(i => i.gr_item_id === item.gr_item_id)
    if (exists) continue
    form.value.items.push({
      ref_gr_id: item.gr_id, gr_item_id: item.gr_item_id,
      nomor_invoice: item.nomor_gr, product_id: item.product_id,
      produk_kode: item.product_code, produk_nama: item.product_name,
      satuan_id: item.satuan_id, satuan_kode: item.satuan_kode,
      gudang_id: item.gudang_id || form.value.gudang_id, // include gudang ID
      gudang_nama: item.gudang_nama || '',
      tgl_invoice: item.tgl_terima || '',
      konversi: item.konversi || 1, qty_po: +item.qty_terima,
      qty_sisa: +item.qty_sisa, qty_invoice: +item.qty_sisa, // default to remaining
      harga_satuan: +item.harga_satuan || 0, diskon: 0, subtotal: (+item.qty_sisa) * (+item.harga_satuan || 0),
      use_batch: !!item.use_batch, use_serial: !!item.use_serial,
      catatan: '', catatan2: '', catatan3: '', cost_center: '', proyek: '',
      batches: []
    })
    if (!form.value.supplier_id && item.supplier_id) {
      form.value.supplier_id   = item.supplier_id
      form.value.supplier_nama = item.supplier_nama || ''
    }
  }
}

const applyPoDetail = () => {
  const checked = poDetailList.value.filter(x => x._checked)
  if (!checked.length) { showPoModal.value = null; return }
  const firstPo = { supplier_id: checked[0].supplier_id, supplier_nama: checked[0].supplier_nama }
  applyItems(checked, form.value.supplier_id ? null : firstPo)
  showPoModal.value = null
}

const toggleAllDetail = (e) => {
  poDetailList.value.forEach(x => x._checked = e.target.checked)
}

// Ã¢â€â‚¬Ã¢â€â‚¬ Validate qty Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬
const validateQty = (item) => {
  if (item.qty_invoice > item.qty_sisa) item.qty_invoice = item.qty_sisa
  if (item.qty_invoice < 0) item.qty_invoice = 0
}

// Ã¢â€â‚¬Ã¢â€â‚¬ Batch / Serial modal Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬
const addEntry = () => {
  if (selectedBatchItem.value === null) return
  const item = tabFilteredItems.value[selectedBatchItem.value]
  if (!item) return
  if (!item.batches) item.batches = []
  item.batches.push({ type: batchModalTab.value, batch_no: '', serial_no: '', qty: 1, tgl_produksi: '', tgl_expired: '' })
}

const removeEntry = (bi) => {
  if (selectedBatchItem.value === null) return
  const item = tabFilteredItems.value[selectedBatchItem.value]
  const type = batchModalTab.value
  const filtered = (item.batches || []).filter(b => b.type === type)
  const allIdx = item.batches.indexOf(filtered[bi])
  if (allIdx > -1) item.batches.splice(allIdx, 1)
}

const syncNextGeneratedNumber = async () => {
  if (batchModalTab.value !== 'serial') return

  const item = activeBatchItemData.value
  if (!item?.product_id) return

  try {
    const params = new URLSearchParams({
      action: 'next_number',
      product_id: String(item.product_id),
      type: 'serial',
      prefix: gen.value.prefix || ''
    })
    const res = await fetch(`${apiBase}/batch.php?${params.toString()}`)
    if (!res.ok) return

    const data = await res.json()
    const nextNumber = Number(data?.next_number || 1)
    gen.value.startNo = nextNumber > 0 ? nextNumber : 1
  } catch (error) {
    console.warn('Failed to sync next serial number', error)
  }
}

const generateSerials = () => {
  if (selectedBatchItem.value === null) return
  const item = tabFilteredItems.value[selectedBatchItem.value]
  if (!item) return
  const qty  = Math.ceil(item.qty_invoice)
  const type = batchModalTab.value
  if (!item.batches) item.batches = []
  // Remove existing of this type
  item.batches = item.batches.filter(b => b.type !== type)
  for (let i = 0; i < qty; i++) {
    const num = gen.value.startNo + i
    const no  = gen.value.prefix + String(num).padStart(gen.value.digits, '0')
    item.batches.push({ type, batch_no: type === 'batch' ? no : '', serial_no: type === 'serial' ? no : '', qty: 1, tgl_produksi: '', tgl_expired: '' })
  }
}

const openBatchModal = () => {
  // Auto-select tab: prefer serial if there are serial items, else batch
  const hasSerial = form.value.items.some(i => i.use_serial)
  const hasBatch  = form.value.items.some(i => i.use_batch)
  const startTab  = hasSerial ? 'serial' : (hasBatch ? 'batch' : 'serial')
  batchModalTab.value = startTab
  selectedBatchItem.value = null
  // Auto-select first item of the tab
  const items = startTab === 'serial'
    ? form.value.items.filter(i => i.use_serial)
    : form.value.items.filter(i => i.use_batch)
  if (items.length > 0) selectedBatchItem.value = 0
  showBatchModal.value = true
  syncNextGeneratedNumber()
}

const openBatchModalFromRow = (idx) => {
  const item = form.value.items[idx]
  if (!item || (!item.use_batch && !item.use_serial)) return
  
  // Tentukan tab dari tipe barang yang di click
  const type = item.use_batch ? 'batch' : 'serial'
  batchModalTab.value = type
  
  // Hitung index filtered list
  const filteredList = type === 'serial' 
    ? form.value.items.filter(i => i.use_serial) 
    : form.value.items.filter(i => i.use_batch)
    
  selectedBatchItem.value = filteredList.findIndex(i => i.product_id === item.product_id)
  if (selectedBatchItem.value === -1) selectedBatchItem.value = 0
  
  showBatchModal.value = true
  syncNextGeneratedNumber()
}

watch(() => batchModalTab.value, () => {
  syncNextGeneratedNumber()
})

watch(() => selectedBatchItem.value, () => {
  syncNextGeneratedNumber()
})

watch(() => gen.value.prefix, () => {
  syncNextGeneratedNumber()
})

const applyBatchSerial = () => { showBatchModal.value = false }

// Ã¢â€â‚¬Ã¢â€â‚¬ Submit Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬
const submitForm = async () => {
  if (!form.value.supplier_id) { alert('Supplier wajib dipilih (ambil dari PO)'); return }
  if (!form.value.gudang_id)   { alert('Gudang wajib dipilih'); return }
  if (!form.value.items.length){ alert('Minimal 1 item'); return }
  submitting.value = true
  const action = isEdit.value ? 'update' : 'create'
  try {
    const payload = { 
      ...form.value, 
      subtotal: calcSubtotal.value, 
      total: calcTotal.value, 
      auto_nomor: (!isEdit.value && autoNomor.value) ? 1 : 0 
    }
    const res = await fetch(`${apiBase}/purchase_invoice.php?action=${action}`, {
      method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(payload)
    })
    const d = await res.json()
    if (!res.ok) throw new Error(d.error || 'Gagal menyimpan')
    if (d.nomor_invoice) form.value.nomor_invoice = d.nomor_invoice
    alert('Berhasil: ' + d.message)
    router.push('/pembelian/invoice')
  } catch(e) { alert('Error: ' + e.message) } finally { submitting.value = false }
}

const resetForm = () => { form.value = defaultForm(); if (autoNomor.value) fetchAutoNomor() }

const onGudangChange = () => {}

// Ã¢â€â‚¬Ã¢â€â‚¬ Lifecycle Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬
onMounted(async () => {
  document.addEventListener('click', closePoMenu)
  await fetchMasters()
  if (route.query.id) {
    isEdit.value = true
    const res = await fetch(`${apiBase}/purchase_invoice.php?id=${route.query.id}`)
    if (res.ok) {
      const d = await res.json()
      if (d) { form.value = { ...defaultForm(), ...d, items: d.items || [] }; autoNomor.value = false }
    }
  } else {
    await fetchAutoNomor()
  }
})
onBeforeUnmount(() => document.removeEventListener('click', closePoMenu))
</script>
