<template>
  <div class="space-y-4 animate-fade-in pb-10">
    <!-- Ã¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢Â PAGE HEADER Ã¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢Â -->
    <div class="flex items-center gap-3">
      <NuxtLink to="/penjualan/so" class="p-2 bg-white dark:bg-dark-800 rounded-lg shadow-sm border border-slate-200 dark:border-dark-700 hover:bg-slate-50 dark:hover:bg-dark-700 transition-colors">
        <ArrowLeft class="w-5 h-5 text-slate-600 dark:text-slate-300" />
      </NuxtLink>
      <div>
        <h2 class="text-xl font-bold text-slate-900 dark:text-white">Order Penjualan (SO)</h2>
        <p class="text-xs text-slate-400">{{ isEdit ? `Edit: ${form.nomor_so}` : 'Buat SO Baru' }}</p>
      </div>
    </div>

    <!-- Ã¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢Â TOOLBAR Ã¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢Â -->
    <div class="bg-white dark:bg-dark-800 rounded-xl border border-slate-200 dark:border-dark-700 px-4 py-2 flex items-center gap-2">
      <button @click="submitForm('save')" :disabled="submitting" class="flex items-center gap-1.5 px-4 py-1.5 bg-primary-600 hover:bg-primary-500 text-white text-sm font-bold rounded-lg shadow transition-all disabled:opacity-50">
        <span v-if="submitting" class="w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
        <CheckCircle v-else class="w-4 h-4" />
        Simpan
      </button>
      <button class="flex items-center gap-1.5 px-4 py-1.5 border border-slate-300 dark:border-dark-600 text-slate-600 dark:text-slate-300 text-sm font-bold rounded-lg hover:bg-slate-50 dark:hover:bg-dark-700 transition-colors">
        <FileSignature class="w-4 h-4" /> Ambil SQ
      </button>
      <button @click="resetForm" type="button" class="flex items-center gap-1.5 px-4 py-1.5 border border-slate-300 dark:border-dark-600 text-slate-600 dark:text-slate-300 text-sm font-bold rounded-lg hover:bg-slate-50 dark:hover:bg-dark-700 transition-colors">
        <RotateCcw class="w-4 h-4" /> Reset
      </button>
      
      <div class="flex-1"></div>
      
      <!-- Status badge -->
      <span class="px-3 py-1 rounded-full text-xs font-bold" :class="statusClass(form.status)">
        {{ statusLabel(form.status) }}
      </span>
      <button v-if="isEdit && form.status === 'need_approve'" @click="approveForm" class="flex items-center gap-1.5 px-4 py-1.5 bg-emerald-600 hover:bg-emerald-500 text-white text-sm font-bold rounded-lg shadow transition-all">
        <CheckCircle class="w-4 h-4" /> Approve
      </button>
      <button v-if="isEdit && !['completed','void'].includes(form.status)" @click="voidForm" class="flex items-center gap-1.5 px-4 py-1.5 bg-red-600 hover:bg-red-500 text-white text-sm font-bold rounded-lg shadow transition-all">
        <XCircle class="w-4 h-4" /> Void
      </button>
    </div>

    <!-- Ã¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢Â HEADER FORM Ã¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢Â -->
    <div class="bg-white dark:bg-dark-800 rounded-xl border border-slate-200 dark:border-dark-700 p-5">
      <div class="grid grid-cols-1 md:grid-cols-3 gap-x-8 gap-y-3">

        <!-- Kolom 1 -->
        <div class="space-y-3">
          <!-- Pelanggan -->
          <div class="grid grid-cols-[110px_1fr] items-center gap-2">
            <label class="text-sm font-medium text-slate-600 dark:text-slate-400 text-right">
              <span class="text-red-500">*</span> Pelanggan
            </label>
            <SearchableSelect
              v-model="form.customer_id"
              :options="customers"
              valueKey="id"
              :searchKeys="['kode','nama']"
              :formatFn="(o) => o ? `${o.kode} - ${o.nama}` : ''"
              placeholder="Pilih Pelanggan"
              @change="(c) => { form.customer_nama = c ? `${c.kode} - ${c.nama}` : '' }"
            />
          </div>
          
          <!-- Salesman -->
          <div class="grid grid-cols-[110px_1fr] items-center gap-2">
            <label class="text-sm font-medium text-slate-600 dark:text-slate-400 text-right">Salesman</label>
            <div class="flex-1 px-3 py-1.5 min-h-[34px] rounded-lg border border-slate-300 dark:border-dark-600 bg-white dark:bg-dark-900 cursor-pointer flex justify-between items-center group transition-colors hover:border-primary-500">
              <span class="text-slate-400 text-sm">Pilih Salesman...</span>
              <Search class="w-4 h-4 text-slate-400 group-hover:text-primary-500 transition-colors" />
            </div>
          </div>

          <!-- Uraian -->
          <div class="grid grid-cols-[110px_1fr] items-center gap-2">
            <label class="text-sm font-medium text-slate-600 dark:text-slate-400 text-right">
              <span class="text-red-500">*</span> Uraian
            </label>
            <input v-model="form.uraian" type="text" placeholder="Sales Order (SO)" class="w-full px-3 py-1.5 rounded-lg border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white transition-colors">
          </div>

          <!-- Lokasi/Cabang -->
          <div class="grid grid-cols-[110px_1fr] items-center gap-2">
            <label class="text-sm font-medium text-slate-600 dark:text-slate-400 text-right">
              <span class="text-red-500">*</span> Lokasi
            </label>
            <SearchableSelect
              v-model="form.branch_id"
              :options="branches"
              valueKey="id"
              :searchKeys="['code','name']"
              :formatFn="(o) => o ? `${o.code} - ${o.name}` : ''"
              placeholder="-- Pilih Cabang --"
              @change="onBranchChange"
            />
          </div>
          
          <!-- Gudang -->
          <div class="grid grid-cols-[110px_1fr] items-center gap-2">
            <label class="text-sm font-medium text-slate-600 dark:text-slate-400 text-right">
              <span class="text-red-500">*</span> Gudang
            </label>
            <SearchableSelect
              v-model="form.gudang_id"
              :options="gudangs"
              valueKey="id"
              :searchKeys="['gkode','gnama']"
              :formatFn="(o) => o ? `${o.gkode} - ${o.gnama}` : ''"
              placeholder="-- Pilih Gudang --"
              @change="onGudangChange"
            />
          </div>
        </div>

        <!-- Kolom 2 -->
        <div class="space-y-3">
          <!-- Tanggal -->
          <div class="grid grid-cols-[110px_1fr] items-center gap-2">
            <label class="text-sm font-medium text-slate-600 dark:text-slate-400 text-right">
              <span class="text-red-500">*</span> Tanggal
            </label>
            <input v-model="form.tgl_so" type="date" class="w-full px-3 py-1.5 rounded-lg border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white transition-colors">
          </div>
          
          <!-- No Transaksi -->
          <div class="grid grid-cols-[110px_1fr] items-center gap-2">
            <label class="text-sm font-medium text-slate-600 dark:text-slate-400 text-right">
              No Transaksi
            </label>
            <div class="flex gap-2">
              <input v-model="form.nomor_so" type="text" :placeholder="autoNomor ? 'Auto' : 'No. SO...'"
                :class="autoNomor ? 'bg-slate-100 dark:bg-dark-900 text-slate-400 dark:text-slate-500 cursor-not-allowed' : 'bg-transparent dark:text-white'"
                :readonly="autoNomor"
                class="flex-1 px-3 py-1.5 rounded-lg border border-slate-300 dark:border-dark-600 focus:ring-1 focus:ring-primary-500 outline-none text-sm font-mono transition-colors">
            </div>
          </div>

          <!-- Uang -->
          <div class="grid grid-cols-[110px_1fr] items-center gap-2">
            <label class="text-sm font-medium text-slate-600 dark:text-slate-400 text-right">
              <span class="text-red-500">*</span> Uang
            </label>
            <div class="flex gap-2 relative">
              <select v-model="form.uang" class="flex-1 px-3 py-1.5 pr-8 appearance-none rounded-lg border border-slate-300 dark:border-dark-600 bg-white dark:bg-dark-900 focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white transition-colors">
                <option>IDR</option><option>USD</option>
              </select>
              <ChevronDown class="absolute right-3 top-2.5 w-4 h-4 text-slate-400 pointer-events-none" />
            </div>
          </div>
          
          <!-- Termasuk Pajak -->
          <div class="grid grid-cols-[110px_1fr] items-center gap-2">
            <label class="text-sm font-medium text-slate-600 dark:text-slate-400 text-right"></label>
            <label class="flex items-center gap-2 cursor-pointer mt-1">
              <input type="checkbox" v-model="form.termasuk_pajak" :true-value="1" :false-value="0" @change="recalcAll" class="w-4 h-4 rounded border-slate-300 text-primary-600 focus:ring-primary-500">
              <span class="text-sm text-slate-600 dark:text-slate-400">Termasuk Pajak</span>
            </label>
          </div>
        </div>

        <!-- Kolom 3 -->
        <div class="space-y-3">
          <!-- Status -->
          <div class="grid grid-cols-[110px_1fr] items-center gap-2">
            <label class="text-sm font-medium text-slate-600 dark:text-slate-400 text-right">
              <span class="text-red-500">*</span> Status
            </label>
            <div class="flex gap-2 relative">
                <select v-model="form.status" class="w-full px-3 py-1.5 pr-8 appearance-none rounded-lg border border-slate-300 dark:border-dark-600 bg-white dark:bg-dark-900 focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white transition-colors">
                <option value="draft">Draft</option>
                <option value="approved">Approved</option>
                </select>
                <ChevronDown class="absolute right-3 top-2.5 w-4 h-4 text-slate-400 pointer-events-none" />
            </div>
          </div>

          <!-- Auto Checkbox (Under Status in UI mock) -->
          <div class="grid grid-cols-[110px_1fr] items-center gap-2">
             <label class="text-sm font-medium text-slate-600 dark:text-slate-400 text-right"></label>
             <label class="flex items-center gap-2 cursor-pointer">
                <span class="text-sm text-slate-600 dark:text-slate-400">Auto</span>
                <input type="checkbox" v-model="autoNomor" class="w-4 h-4 rounded border-slate-300 text-primary-600 focus:ring-primary-500">
             </label>
          </div>

          <!-- Kurs -->
          <div class="grid grid-cols-[110px_1fr] items-center gap-2">
            <label class="text-sm font-medium text-slate-600 dark:text-slate-400 text-right">
              <span class="text-red-500">*</span> Kurs
            </label>
            <input v-model.number="form.kurs" type="number" step="0.0001" min="0" class="w-full px-3 py-1.5 rounded-lg border border-slate-300 dark:border-dark-600 bg-slate-100 dark:bg-dark-900/50 focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white text-right font-mono transition-colors">
          </div>

          <!-- Total Piutang Summary -->
           <div class="grid grid-cols-[110px_1fr] items-center gap-2 mt-2">
            <label class="text-sm font-medium text-slate-600 dark:text-slate-400 text-right">Total Piutang</label>
            <div class="w-full px-3 py-1.5 rounded-lg border border-slate-200 dark:border-dark-700 bg-slate-100 dark:bg-dark-900 text-sm dark:text-white text-right font-mono font-bold">
                {{ fmt(totalSemua) }}
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- Ã¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢Â TABS Ã¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢Â -->
    <div class="bg-white dark:bg-dark-800 rounded-xl border border-slate-200 dark:border-dark-700 overflow-visible shadow-sm">
      <!-- Tab Nav -->
      <div class="border-b border-slate-200 dark:border-dark-700 px-4 flex">
        <button v-for="t in tabs" :key="t.id" @click="activeTab = t.id"
          class="px-5 py-3 text-sm font-bold border-b-2 -mb-px transition-colors"
          :class="activeTab === t.id ? 'border-primary-600 text-primary-600' : 'border-transparent text-slate-500 hover:text-slate-700 dark:text-slate-400'">
          {{ t.label }}
        </button>
      </div>

      <!-- Ã¢â€â‚¬Ã¢â€â‚¬ TAB: DETAIL Ã¢â€â‚¬Ã¢â€â‚¬ -->
      <div v-if="activeTab === 'detail'" class="p-4 space-y-4">
        <div class="flex items-center justify-between">
          <div class="flex items-center gap-2">
            <button
              @click="openItemModal()"
              type="button"
              :disabled="!form.customer_id || !form.gudang_id"
              :title="(!form.customer_id || !form.gudang_id) ? 'Pilih Pelanggan dan Gudang terlebih dahulu' : 'Tambah item'"
              class="flex items-center gap-1.5 px-3 py-1.5 text-sm font-bold rounded-lg shadow transition-all"
              :class="(form.customer_id && form.gudang_id)
                ? 'bg-emerald-600 hover:bg-emerald-500 text-white cursor-pointer'
                : 'bg-slate-200 dark:bg-dark-700 text-slate-400 dark:text-slate-500 cursor-not-allowed'"
            >
              <PlusCircle class="w-4 h-4" /> Tambah
            </button>
            <span v-if="!form.customer_id || !form.gudang_id" class="flex items-center gap-1 text-xs text-amber-600 dark:text-amber-400">
              <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M12 9v4m0 4h.01M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/></svg>
              Pilih Pelanggan & Gudang dahulu
            </span>
          </div>
          <span class="text-xs text-slate-400">{{ form.items.length }} item</span>
        </div>

        <!-- Item table -->
        <div class="border border-slate-200 dark:border-dark-700 rounded-xl overflow-hidden">
          <div class="overflow-x-auto">
            <table class="w-full text-sm text-left border-collapse min-w-[1100px]">
              <thead class="bg-slate-50 dark:bg-dark-900 text-xs text-blue-600 dark:text-blue-400 font-semibold border-b border-slate-200 dark:border-dark-700">
                <tr>
                  <th class="px-3 py-2 w-10 text-center" nowrap>Aksi</th>
                  <th class="px-3 py-2" nowrap>Kode Barang</th>
                  <th class="px-3 py-2" nowrap>Nama Barang</th>
                  <th class="px-3 py-2 text-right" nowrap>Jumlah Satuan</th>
                  <th class="px-3 py-2 text-right">Harga</th>
                  <th class="px-3 py-2 text-right">Diskon</th>
                  <th class="px-3 py-2 text-right">Jml Diskon</th>
                  <th class="px-3 py-2 text-right">Sub Total</th>
                  <th class="px-3 py-2">Pajak</th>
                  <th class="px-3 py-2 text-right">Jml Pajak</th>
                  <th class="px-3 py-2 text-right">Total</th>
                  <th class="px-3 py-2" nowrap>Tgl Kirim</th>
                  <th class="px-3 py-2">Catatan</th>
                  <th class="px-3 py-2">Cost Center</th>
                  <th class="px-3 py-2">Proyek</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100 dark:divide-dark-700">
                <tr v-for="(item, idx) in form.items" :key="idx"
                  class="hover:bg-slate-50 dark:hover:bg-dark-700/50 cursor-pointer transition-colors group"
                  @click="openItemModal(idx)">
                  <td class="px-3 py-2 text-center" @click.stop>
                    <button @click="removeItem(idx)" class="p-1.5 text-red-500 hover:bg-red-50 dark:hover:bg-red-900/20 rounded-lg transition-colors opacity-0 group-hover:opacity-100">
                      <Trash2 class="w-3.5 h-3.5" />
                    </button>
                  </td>
                  <td class="px-3 py-2 font-mono text-xs text-slate-600 dark:text-slate-400">{{ item.produk_kode }}</td>
                  <td class="px-3 py-2 font-medium text-slate-800 dark:text-white max-w-[180px] truncate">{{ item.produk_nama }}</td>
                  <td class="px-3 py-2 text-right font-mono">
                    {{ fmtQty(item.qty_pesan) }} <span class="text-[10px] text-slate-400 ml-1">{{ item.satuan_kode }}</span>
                  </td>
                  <td class="px-3 py-2 text-right font-mono">{{ fmt(item.harga_satuan) }}</td>
                  <td class="px-3 py-2 text-right font-mono text-slate-500">{{ fmtQty(item.diskon_persen) }}</td>
                  <td class="px-3 py-2 text-right font-mono text-slate-500">{{ fmt(item.diskon_nominal) }}</td>
                  <td class="px-3 py-2 text-right font-mono">{{ fmt(item.subtotal) }}</td>
                  <td class="px-3 py-2 text-xs text-slate-500" nowrap>{{ item.pajak_kode || '-' }}</td>
                  <td class="px-3 py-2 text-right font-mono text-slate-500">{{ fmt(item.jml_pajak) }}</td>
                  <td class="px-3 py-2 text-right font-mono font-bold text-slate-800 dark:text-white">{{ fmt(item.total) }}</td>
                  <td class="px-3 py-2 font-mono text-xs text-slate-500">{{ item.tgl_kirim || form.tgl_so }}</td>
                  <td class="px-3 py-2 text-xs text-slate-500 max-w-[120px] truncate">{{ item.catatan || '' }}</td>
                  <td class="px-3 py-2 text-xs text-slate-500">{{ item.cost_center || '' }}</td>
                  <td class="px-3 py-2 text-xs text-slate-500">{{ item.proyek || '' }}</td>
                </tr>
                <tr v-if="form.items.length === 0">
                  <td colspan="15" class="px-6 py-20 text-center text-slate-400 text-sm">
                    <div class="w-full flex justify-center text-slate-200 dark:text-slate-700 mb-2">
                        <ShoppingCart class="w-12 h-12" />
                    </div>
                    Klik <strong>+ Tambah</strong> untuk menambahkan item barang
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Ã¢â€â‚¬Ã¢â€â‚¬ Footer Totals (compact table) Ã¢â€â‚¬Ã¢â€â‚¬ -->
        <div class="border border-slate-200 dark:border-dark-700 rounded-xl overflow-hidden mt-4">
          <table class="w-full text-sm border-collapse">
            <tbody>
              <!-- Row 1: Total | Diskon (%) | Jml Diskon -->
              <tr class="border-b border-slate-100 dark:border-dark-700">
                <td class="px-3 py-2 text-right font-medium text-slate-600 dark:text-slate-400 bg-slate-50 dark:bg-dark-900 border-r border-slate-200 dark:border-dark-700 whitespace-nowrap w-[110px]">Total</td>
                <td class="px-2 py-1.5 border-r border-slate-200 dark:border-dark-700">
                  <input :value="fmt(form.subtotal)" readonly class="w-full px-2 py-1 text-right bg-transparent font-mono text-slate-700 dark:text-slate-300 outline-none text-sm">
                </td>
                <td class="px-3 py-2 text-right font-medium text-slate-600 dark:text-slate-400 bg-slate-50 dark:bg-dark-900 border-r border-l border-slate-200 dark:border-dark-700 whitespace-nowrap w-[90px]">Diskon (%)</td>
                <td class="px-2 py-1.5 border-r border-slate-200 dark:border-dark-700 w-[100px]">
                  <input :value="focusedField==='footer_dp'?(form.diskon_persen||''):fmtPct(form.diskon_persen)"
                    type="text" inputmode="decimal" placeholder="0"
                    @focus="focusedField='footer_dp'" @blur="form.diskon_persen=parseRaw($event.target.value);focusedField='';recalcAll()" @input="form.diskon_persen=parseRaw($event.target.value);recalcAll()"
                    class="w-full px-2 py-1 text-right font-mono outline-none bg-white dark:bg-dark-800 border border-slate-300 dark:border-dark-600 rounded focus:ring-1 focus:ring-primary-500 text-sm dark:text-white">
                </td>
                <td class="px-3 py-2 text-right font-medium text-slate-600 dark:text-slate-400 bg-slate-50 dark:bg-dark-900 border-r border-l border-slate-200 dark:border-dark-700 whitespace-nowrap w-[90px]">Jml Diskon</td>
                <td class="px-2 py-1.5">
                  <input :value="focusedField==='footer_dn'?(form.diskon_nominal||''):fmtNum(form.diskon_nominal)"
                    type="text" inputmode="decimal" placeholder="0"
                    @focus="focusedField='footer_dn'" @blur="onFooterDiskonNominalBlur(parseRaw($event.target.value));focusedField=''" @input="onFooterDiskonNominalBlur(parseRaw($event.target.value))"
                    class="w-full px-2 py-1 text-right font-mono outline-none bg-white dark:bg-dark-800 border border-slate-300 dark:border-dark-600 rounded focus:ring-1 focus:ring-primary-500 text-sm dark:text-white">
                </td>
              </tr>
              <!-- Row 2: Biaya Lain (%) | Jml Biaya + COA Q | Total Pajak -->
              <tr class="border-b border-slate-100 dark:border-dark-700">
                <td class="px-3 py-2 text-right font-medium text-slate-600 dark:text-slate-400 bg-slate-50 dark:bg-dark-900 border-r border-slate-200 dark:border-dark-700 whitespace-nowrap">Biaya Lain (%)</td>
                <td class="px-2 py-1.5 border-r border-slate-200 dark:border-dark-700">
                  <input :value="focusedField==='bl_pct'?(form.biaya_lain_persen||''):fmtPct(form.biaya_lain_persen)"
                    type="text" inputmode="decimal" placeholder="0"
                    @focus="focusedField='bl_pct'" @blur="form.biaya_lain_persen=parseRaw($event.target.value);focusedField='';recalcAll()" @input="form.biaya_lain_persen=parseRaw($event.target.value);recalcAll()"
                    class="w-full px-2 py-1 text-right font-mono outline-none bg-white dark:bg-dark-800 border border-slate-300 dark:border-dark-600 rounded focus:ring-1 focus:ring-primary-500 text-sm dark:text-white">
                </td>
                <td class="px-3 py-2 text-right font-medium text-slate-600 dark:text-slate-400 bg-slate-50 dark:bg-dark-900 border-r border-l border-slate-200 dark:border-dark-700 whitespace-nowrap">Jml Biaya</td>
                <td class="px-2 py-1.5 border-r border-slate-200 dark:border-dark-700">
                  <div class="flex items-center gap-1">
                    <input :value="focusedField==='bl_nom'?(form.biaya_lain_nominal||''):fmtNum(form.biaya_lain_nominal)"
                      type="text" inputmode="decimal" placeholder="0"
                      @focus="focusedField='bl_nom'" @blur="onBiayaLainNominalBlur(parseRaw($event.target.value));focusedField=''" @input="onBiayaLainNominalBlur(parseRaw($event.target.value))"
                      class="flex-1 px-2 py-1 text-right font-mono outline-none bg-white dark:bg-dark-800 border border-slate-300 dark:border-dark-600 rounded focus:ring-1 focus:ring-primary-500 text-sm dark:text-white">
                    <button type="button" @click="showCoaPicker=true"
                      :title="form.biaya_lain_coa_nama||'Pilih COA'"
                      class="flex items-center justify-center w-7 h-7 rounded border text-xs shrink-0 transition-colors"
                      :class="form.biaya_lain_coa_id?'border-primary-400 text-primary-600 dark:text-primary-400 bg-primary-50 dark:bg-primary-900/20':'border-slate-300 dark:border-dark-600 text-slate-400 hover:bg-slate-100 dark:hover:bg-dark-700'">
                      <svg class="w-3.5 h-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                    </button>
                  </div>
                  <div v-if="form.biaya_lain_coa_nama" class="text-[10px] text-primary-500 mt-0.5 text-right truncate">{{ form.biaya_lain_coa_nama }}</div>
                </td>
                <td class="px-3 py-2 text-right font-medium text-slate-600 dark:text-slate-400 bg-slate-50 dark:bg-dark-900 border-r border-l border-slate-200 dark:border-dark-700 whitespace-nowrap">Total Pajak</td>
                <td class="px-2 py-1.5">
                  <input :value="fmt(form.total_pajak)" readonly class="w-full px-2 py-1 text-right bg-transparent font-mono text-slate-700 dark:text-slate-300 outline-none text-sm">
                </td>
              </tr>
              <!-- Row 3: Total Transaksi -->
              <tr class="bg-emerald-50/70 dark:bg-emerald-900/10">
                <td class="px-3 py-2.5 text-right font-bold text-emerald-700 dark:text-emerald-400 border-r border-emerald-200 dark:border-emerald-800/40 whitespace-nowrap">Total Transaksi</td>
                <td colspan="5" class="px-3 py-2">
                  <input :value="fmt(form.total_transaksi)" readonly class="w-full px-2 py-1 text-right font-bold font-mono text-emerald-700 dark:text-emerald-400 bg-transparent outline-none text-base">
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- COA PICKER MINI MODAL -->
      <div v-if="showCoaPicker" class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm" @click="showCoaPicker = false"></div>
        <div class="relative bg-white dark:bg-dark-800 rounded-xl shadow-2xl w-full max-w-lg z-10">
          <div class="flex items-center justify-between px-5 py-3 border-b border-slate-100 dark:border-dark-700">
            <h4 class="font-bold text-slate-800 dark:text-white text-sm">Pilih COA Ã¢â‚¬â€ Biaya Lain</h4>
            <button @click="showCoaPicker = false" class="text-slate-400 hover:text-slate-600">
              <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
          </div>
          <div class="p-4 space-y-3">
            <input v-model="coaSearch" type="text" placeholder="Cari kode / nama akun..."
              class="w-full px-3 py-2 text-sm rounded-lg border border-slate-300 dark:border-dark-600 bg-transparent outline-none focus:ring-2 focus:ring-primary-500 dark:text-white">
            <ul class="max-h-56 overflow-y-auto divide-y divide-slate-100 dark:divide-dark-700 rounded-lg border border-slate-200 dark:border-dark-700">
              <li @click="form.biaya_lain_coa_id = null; form.biaya_lain_coa_nama = ''; showCoaPicker = false"
                class="px-3 py-2 text-xs text-slate-400 cursor-pointer hover:bg-slate-50 dark:hover:bg-dark-700 italic">
                Ã¢â‚¬â€ Tidak ada COA Ã¢â‚¬â€
              </li>
              <li v-for="c in filteredCoa" :key="c.id"
                @click="form.biaya_lain_coa_id = c.id; form.biaya_lain_coa_nama = `${c.code} ${c.name}`; showCoaPicker = false"
                class="flex items-center justify-between px-3 py-2 cursor-pointer hover:bg-primary-50 dark:hover:bg-primary-900/20 text-sm transition-colors"
                :class="form.biaya_lain_coa_id == c.id ? 'bg-primary-50 dark:bg-primary-900/30 text-primary-700 dark:text-primary-300 font-semibold' : 'text-slate-700 dark:text-slate-300'"
              >
                <span class="font-mono text-xs mr-2 text-slate-400">{{ c.code }}</span>
                <span class="flex-1">{{ c.name }}</span>
                <svg v-if="form.biaya_lain_coa_id == c.id" class="w-4 h-4 shrink-0 text-primary-500" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
              </li>
              <li v-if="filteredCoa.length === 0" class="px-3 py-6 text-center text-slate-400 text-xs">Tidak ditemukan</li>
            </ul>
          </div>
        </div>
      </div>
      
      <!-- Ã¢â€â‚¬Ã¢â€â‚¬ TAB: LAINNYA Ã¢â€â‚¬Ã¢â€â‚¬ -->
      <div v-if="activeTab !== 'detail'" class="p-8 text-center text-slate-400 italic bg-white dark:bg-dark-800">
          Form Tab {{ activeTab }} akan ditambahkan berikutnya.
      </div>

    </div>

    <!-- Ã¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢Â -->
    <!-- MODAL: DETAIL TRANSAKSI (tambah/edit item) -->
    <!-- Ã¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢Â -->
    <div v-if="showItemModal" class="fixed inset-0 z-50 flex justify-center items-center p-4">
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
          <!-- Kode Barang -->
          <div class="grid grid-cols-[130px_1fr] items-center gap-2 min-w-0">
            <label class="text-sm font-medium text-[#1e88e5] text-right"><span class="text-red-500">*</span> Kode Barang</label>
            <SearchableSelect
              v-model="itemForm.product_id"
              :options="productsWithStock"
              valueKey="id"
              :searchKeys="['code','name']"
              :formatFn="(o) => o ? `${o.code} - ${o.name}` : ''"
              placeholder="Cari Kode / Nama Barang..."
              @change="onProductChange"
            >
              <template #option="{ option }">
                <div class="flex items-center justify-between w-full min-w-0 pr-1">
                  <span class="truncate text-slate-800 dark:text-slate-200" :title="`${option.code} - ${option.name}`">{{ option.code }} - {{ option.name }}</span>
                  <span class="text-xs shrink-0 font-mono ml-2 font-medium" :class="option.stok > 0 ? 'text-emerald-600 dark:text-emerald-400' : 'text-red-500'">
                    {{ fmtQty(option.stok) }}
                  </span>
                </div>
              </template>
            </SearchableSelect>
          </div>
          <!-- Jumlah -->
          <div class="grid grid-cols-[130px_1fr] items-center gap-2">
            <label class="text-sm font-medium text-[#1e88e5] text-right"><span class="text-red-500">*</span> Jumlah</label>
            <input
              :value="focusedField === 'qty' ? (itemForm.qty_pesan || '') : fmtNum(itemForm.qty_pesan)"
              type="text" inputmode="decimal"
              @focus="focusedField = 'qty'"
              @blur="itemForm.qty_pesan = parseRaw($event.target.value); focusedField = ''; recalcItem()"
              @input="itemForm.qty_pesan = parseRaw($event.target.value); recalcItem()"
              class="w-full px-3 py-1.5 rounded-lg border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white text-right font-mono"
            >
          </div>
          <!-- Satuan (Readonly/Disabled for now based on product) -->
          <div class="grid grid-cols-[130px_1fr] items-center gap-2">
            <label class="text-sm font-medium text-[#1e88e5] text-right"><span class="text-red-500">*</span> Satuan</label>
            <input v-model="itemForm.satuan_kode" disabled type="text" class="w-full px-3 py-1.5 rounded-lg border border-slate-300 dark:border-dark-600 bg-slate-50 dark:bg-dark-900/50 text-slate-500 outline-none text-sm font-mono cursor-not-allowed">
          </div>
          <!-- Harga -->
          <div class="grid grid-cols-[130px_1fr] items-center gap-2">
            <label class="text-sm font-medium text-[#1e88e5] text-right"><span class="text-red-500">*</span> Harga</label>
            <input
              :value="focusedField === 'harga' ? (itemForm.harga_satuan || '') : fmtNum(itemForm.harga_satuan)"
              type="text" inputmode="decimal"
              @focus="focusedField = 'harga'"
              @blur="itemForm.harga_satuan = parseRaw($event.target.value); focusedField = ''; recalcItem()"
              @input="itemForm.harga_satuan = parseRaw($event.target.value); recalcItem()"
              class="w-full px-3 py-1.5 rounded-lg border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white text-right font-mono"
            >
          </div>
          <!-- Diskon % -->
          <div class="grid grid-cols-[130px_1fr] items-center gap-2">
            <label class="text-sm font-medium text-slate-600 dark:text-slate-400 text-right">Diskon %</label>
            <input
              :value="focusedField === 'dp' ? (itemForm.diskon_persen || '') : fmtPct(itemForm.diskon_persen)"
              type="text" inputmode="decimal"
              @focus="focusedField = 'dp'"
              @blur="itemForm.diskon_persen = parseRaw($event.target.value); focusedField = ''; recalcItem()"
              @input="itemForm.diskon_persen = parseRaw($event.target.value); recalcItem()"
              class="w-full px-3 py-1.5 rounded-lg border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white text-right font-mono"
            >
          </div>
          <!-- Diskon Nominal -->
          <div class="grid grid-cols-[130px_1fr] items-center gap-2">
            <label class="text-sm font-medium text-slate-600 dark:text-slate-400 text-right">Jml Diskon</label>
            <input
              :value="focusedField === 'dn' ? (itemForm.diskon_nominal || '') : fmtNum(itemForm.diskon_nominal)"
              type="text" inputmode="decimal"
              @focus="focusedField = 'dn'"
              @blur="onDiskonNominalBlur(parseRaw($event.target.value)); focusedField = ''"
              @input="onDiskonNominalBlur(parseRaw($event.target.value))"
              class="w-full px-3 py-1.5 rounded-lg border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white text-right font-mono"
            >
          </div>
          <!-- Pajak ID Selector -->
          <div class="grid grid-cols-[130px_1fr] items-center gap-2">
            <label class="text-sm font-medium text-[#1e88e5] text-right">Pajak</label>
            <SearchableSelect
              v-model="itemForm.pajak_id"
              :options="pajakList"
              valueKey="id"
              :searchKeys="['kode','nama']"
              :formatFn="(o) => o ? `${o.kode} - ${o.nama} (${o.nilai}%)` : ''"
              placeholder="-- Pilih Pajak --"
              @change="onPajakChange"
            />
          </div>

          <!-- Sub Total -->
          <div class="grid grid-cols-[130px_1fr] items-center gap-2">
            <label class="text-sm font-medium text-slate-600 dark:text-slate-400 text-right">Sub Total</label>
            <input :value="fmt(itemForm.subtotal)" readonly class="w-full px-3 py-1.5 rounded-lg border border-slate-200 dark:border-dark-700 bg-slate-50 dark:bg-dark-900 text-sm font-mono font-bold text-slate-800 dark:text-white outline-none text-right">
          </div>
          
          <!-- Total -->
          <div class="grid grid-cols-[130px_1fr] items-center gap-2">
            <label class="text-sm font-medium text-slate-600 dark:text-slate-400 text-right">Total</label>
            <input :value="fmt(itemForm.total)" readonly class="w-full px-3 py-1.5 rounded-xl border border-primary-200 bg-primary-50 text-sm font-mono font-bold text-primary-700 outline-none text-right">
          </div>

          <!-- Catatan -->
          <div class="grid grid-cols-[130px_1fr] items-center gap-2">
            <label class="text-sm font-medium text-slate-600 dark:text-slate-400 text-right">Catatan</label>
            <input v-model="itemForm.catatan" type="text" class="w-full px-3 py-1.5 rounded-lg border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white">
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
const { withApi } = useAppPath()
import { ref, computed, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { ArrowLeft, Save, ShoppingCart, Search, ChevronDown, CheckCircle, RotateCcw, FileSignature, XCircle, PlusCircle, Trash2, X } from 'lucide-vue-next'
import Swal from 'sweetalert2'

// You might not need exact path depending on Nuxt auto imports, but just in case:
import SearchableSelect from '@/components/SearchableSelect.vue'

const router = useRouter()
const route = useRoute()
const isEdit = computed(() => !!route.query.id)
const autoNomor = ref(true)
const submitting = ref(false)

const isLocal = typeof window !== 'undefined' && window.location.hostname === 'localhost'
const port = typeof window !== 'undefined' ? window.location.port : ''
const apiBase = (isLocal && port === '3000') ? 'http://localhost/Zynero_Vue/api-php' : withApi('')

const customers = ref([])
const branches = ref([])
const gudangs = ref([])
const pajakList = ref([])
const coaList   = ref([])

const form = ref({
    nomor_so: '', tgl_so: new Date().toISOString().slice(0, 10),
    customer_id: null, customer_nama: '', branch_id: null, gudang_id: null, 
    uraian: 'Sales Order (SO)', uang: 'IDR', kurs: 1.00, termasuk_pajak: 0,
    status: 'approved', catatan: '', items: [],
    diskon_persen: 0, diskon_nominal: 0,
    biaya_lain_persen: 0, biaya_lain_nominal: 0,
    biaya_lain_coa_id: null, biaya_lain_coa_nama: '',
    subtotal: 0, total_pajak: 0, total_transaksi: 0,
})

const products = ref([])
const balancesDict = ref({})
const showItemModal = ref(false)
const showCoaPicker = ref(false)
const coaSearch = ref('')
const editItemIndex = ref(-1)
const focusedField  = ref('')

const filteredCoa = computed(() => {
  if (!coaSearch.value) return coaList.value
  const q = coaSearch.value.toLowerCase()
  return coaList.value.filter(c =>
    (c.code && String(c.code).toLowerCase().includes(q)) ||
    (c.name && c.name.toLowerCase().includes(q))
  )
})

const onPajakChange = (pj) => {
  if (pj) {
    itemForm.value.pajak_id = pj.id
    itemForm.value.pajak_kode = pj.kode
    itemForm.value.pajak_persen = parseFloat(pj.nilai) || 0
  } else {
    itemForm.value.pajak_id = null
    itemForm.value.pajak_kode = ''
    itemForm.value.pajak_persen = 0
  }
  recalcItem()
}


const defaultItemForm = () => ({
  product_id: null,
  produk_kode: '',
  produk_nama: '',
  satuan_id: null,
  satuan_kode: '',
  qty_pesan: 1,
  harga_satuan: 0,
  diskon_persen: 0,
  diskon_nominal: 0,
  subtotal: 0,
  pajak_id: null,
  pajak_kode: '',
  pajak_persen: 0,
  jml_pajak: 0,
  total: 0,
  catatan: '',
  tgl_kirim: form.value?.tgl_so || new Date().toISOString().slice(0, 10),
  cost_center: '',
  proyek: ''
})
const itemForm = ref(defaultItemForm())

const productsWithStock = computed(() => {
    return products.value.map(p => ({
        ...p,
        stok: balancesDict.value[p.id] || 0
    }))
})

// Update balances on gudang change
const onGudangChange = async () => {
    if (!form.value.gudang_id) {
        balancesDict.value = {}
        return
    }
    try {
        const res = await fetch(`${apiBase}/stock.php?action=balances&gudang_id=${form.value.gudang_id}`)
        if(res.ok) {
            const data = await res.json()
            const dict = {}
            data.forEach(d => dict[d.product_id] = parseFloat(d.qty) || 0)
            balancesDict.value = dict
        }
    } catch(e) { console.error(e) }
}

const onBranchChange = (br) => {
    if (br && gudangs.value.length > 0) {
        const defaultGudang = gudangs.value.find(g => g.branch_id == br.id)
        if (defaultGudang) {
            form.value.gudang_id = defaultGudang.id
            onGudangChange()
        }
    }
}

const loadData = async (id) => {
    try {
        const res = await fetch(`${apiBase}/sales_order.php?id=${id}`)
        if (res.ok) {
            const data = await res.json()
            if (data) Object.assign(form.value, data)
            autoNomor.value = false
        }
    } catch(e) { console.error(e) }
}

onMounted(async () => {
    let currentUser = null
    try {
        const stored = localStorage.getItem('user') || sessionStorage.getItem('user')
        if (stored) currentUser = JSON.parse(stored)
    } catch(e) {}

    const branchParam = currentUser?.id ? `?user_id=${currentUser.id}` : ''

    try {
        const [cRes, bRes, gRes, pRes, pxRes, cxRes] = await Promise.all([
            fetch(`${apiBase}/kontak.php`),
            fetch(`${apiBase}/branches.php${branchParam}`).catch(() => ({ok:false})),
            fetch(`${apiBase}/gudang.php`),
            fetch(`${apiBase}/products.php`),
            fetch(`${apiBase}/pajak.php`),
            fetch(`${apiBase}/category_product.php?action=coa`).catch(() => ({ ok: false }))
        ])
        
        if (cRes.ok) {
            const data = await cRes.json()
            customers.value = data.filter(c => c.tipe && c.tipe.toLowerCase().includes('customer'))
        }
        if (gRes.ok) {
            gudangs.value = await gRes.json()
        }
        if (bRes && bRes.ok) {
            branches.value = await bRes.json()
            if (!route.query.id && currentUser?.branch_id && !form.value.branch_id) {
                const b = branches.value.find(x => x.id == currentUser.branch_id)
                if (b) {
                    form.value.branch_id = b.id
                    onBranchChange(b)
                }
            }
        }
        if (pRes.ok) products.value = await pRes.json()
        if (pxRes.ok) pajakList.value = await pxRes.json()
        if (cxRes && cxRes.ok) coaList.value = await cxRes.json()

        if (route.query.id) {
            await loadData(route.query.id)
        }
    } catch(e) { console.error(e) }
})

const tabs = [
    { id: 'detail', label: 'Detail' },
    { id: 'info', label: 'Info' },
    { id: 'pengiriman', label: 'Pengiriman' },
    { id: 'custom', label: 'Custom' }
]
const activeTab = ref('detail')

const subTotalItems = computed(() => {
    return form.value.items.reduce((acc, obj) => acc + (Number(obj.subtotal) || 0), 0)
})

const totalPajak = computed(() => {
    return subTotalItems.value * 0.11
})

const totalSemua = computed(() => {
    return form.value.total_transaksi || 0
})

const recalcAll = () => {
  let subtotal   = 0
  let totalPajak = 0
  form.value.items.forEach(item => {
    subtotal   += parseFloat(item.subtotal)  || 0
    totalPajak += parseFloat(item.jml_pajak) || 0
  })

  form.value.subtotal    = subtotal
  form.value.total_pajak = totalPajak

  // Diskon (persen Ã¢â€ â€™ nominal)
  const diskon = subtotal * (parseFloat(form.value.diskon_persen) || 0) / 100
  form.value.diskon_nominal = diskon

  // Biaya lain (persen Ã¢â€ â€™ nominal), applied to subtotal after diskon
  const base = subtotal - diskon + (form.value.termasuk_pajak ? 0 : totalPajak)
  const biayaLain = base * (parseFloat(form.value.biaya_lain_persen) || 0) / 100
  form.value.biaya_lain_nominal = parseFloat(biayaLain.toFixed(2))

  form.value.total_transaksi = subtotal
    + (form.value.termasuk_pajak ? 0 : totalPajak)
    - diskon
    + form.value.biaya_lain_nominal
}

// Footer Diskon nominal Ã¢â€ â€™ persen back-calc
const onFooterDiskonNominalBlur = (nominal) => {
  const subtotal = parseFloat(form.value.subtotal) || 0
  form.value.diskon_nominal = nominal
  form.value.diskon_persen  = subtotal > 0 ? parseFloat(((nominal / subtotal) * 100).toFixed(6)) : 0
  // recompute biaya and total manually
  const totalPajak = parseFloat(form.value.total_pajak) || 0
  const base     = subtotal - nominal + (form.value.termasuk_pajak ? 0 : totalPajak)
  const biayaLain = base * (parseFloat(form.value.biaya_lain_persen) || 0) / 100
  form.value.biaya_lain_nominal = parseFloat(biayaLain.toFixed(2))
  form.value.total_transaksi    = subtotal + (form.value.termasuk_pajak ? 0 : totalPajak) - nominal + form.value.biaya_lain_nominal
}

// Biaya lain nominal Ã¢â€ â€™ persen back-calc
const onBiayaLainNominalBlur = (nominal) => {
  const subtotal   = parseFloat(form.value.subtotal) || 0
  const totalPajak = parseFloat(form.value.total_pajak) || 0
  const diskon     = parseFloat(form.value.diskon_nominal) || 0
  const base       = subtotal - diskon + (form.value.termasuk_pajak ? 0 : totalPajak)
  form.value.biaya_lain_nominal = nominal
  form.value.biaya_lain_persen  = base > 0 ? parseFloat(((nominal / base) * 100).toFixed(6)) : 0
  form.value.total_transaksi    = subtotal + (form.value.termasuk_pajak ? 0 : totalPajak) - diskon + nominal
}

const statusMap = {
  draft:        { label: 'Draft',        cls: 'bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-300' },
  need_approve: { label: 'Need Approve', cls: 'bg-amber-100 dark:bg-amber-900/30 text-amber-700 dark:text-amber-400' },
  approved:     { label: 'Approved',     cls: 'bg-emerald-100 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-400' },
  void:         { label: 'Void',         cls: 'bg-red-100 dark:bg-red-900/30 text-red-600 dark:text-red-400' },
}

const statusLabel = (s) => statusMap[s]?.label ?? s
const statusClass = (s) => statusMap[s]?.cls ?? ''

const resetForm = () => {
    form.value.items = []
    form.value.customer_nama = ''
}
const submitForm = async () => {
  if (!form.value.customer_id) return Swal.fire('Oops', 'Pilih Pelanggan terlebih dahulu', 'warning')
  if (!form.value.gudang_id) return Swal.fire('Oops', 'Pilih Gudang terlebih dahulu', 'warning')
  if (!form.value.items.length) return Swal.fire('Oops', 'Tambahkan minimal 1 barang', 'warning')
  
  if (autoNomor.value) {
    form.value.nomor_so = ''
  } else {
    if (!form.value.nomor_so) return Swal.fire('Oops', 'Nomor SO tidak boleh kosong (atau centang Auto)', 'warning')
  }

  submitting.value = true
  try {
    const payload = JSON.parse(JSON.stringify(form.value))
    payload.auto_nomor = autoNomor.value
    
    // Add branch_id mapping
    const bId = branches.value.find(b => b.id == form.value.branch_id)?.id || 1
    payload.branch_id = bId
    
    // clean items calculation before sending
    payload.items = payload.items.map(it => {
        return {
            ...it,
            konversi: 1, // temporary since konversi is not mapped yet fully
        }
    })
    
    if (route.query.id) {
        payload.id = route.query.id
    }
    const action = route.query.id ? 'update' : 'create'
    const res = await fetch(`${apiBase}/sales_order.php?action=${action}`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    })
    const data = await res.json()
    if (!res.ok) throw new Error(data.error || 'Server error')
    
    await Swal.fire({ title: 'Berhasil', text: `Sales Order berhasil disimpan (No: ${data.nomor_so})`, icon: 'success', timer: 1500, showConfirmButton: false })
    router.push('/penjualan/so')
  } catch (err) {
    Swal.fire('Error', err.message, 'error')
  } finally {
    submitting.value = false
  }
}
const removeItem = (idx) => { form.value.items.splice(idx, 1) }

const fmt = (v) => new Intl.NumberFormat('id-ID', { minimumFractionDigits: 2 }).format(v || 0)
const fmtNum = (v) => new Intl.NumberFormat('id-ID', { minimumFractionDigits: 2 }).format(v || 0)
const fmtPct = (v) => new Intl.NumberFormat('id-ID', { minimumFractionDigits: 2 }).format(v || 0)
const fmtQty = (v) => new Intl.NumberFormat('id-ID', { minimumFractionDigits: 2, maximumFractionDigits: 4 }).format(v || 0)

const parseRaw = (v) => {
  if (v === undefined || v === null || v === '') return 0
  const clean = v.toString().replace(/\./g, '').replace(/,/g, '.')
  return parseFloat(clean) || 0
}

const openItemModal = (idx = -1) => {
  editItemIndex.value = idx
  if (idx >= 0) {
    itemForm.value = JSON.parse(JSON.stringify(form.value.items[idx]))
  } else {
    itemForm.value = defaultItemForm()
  }
  showItemModal.value = true
}

const closeItemModal = () => {
  showItemModal.value = false
}

const onProductChange = (prod) => {
  if (!prod) return
  itemForm.value.produk_kode = prod.code
  itemForm.value.produk_nama = prod.name
  itemForm.value.satuan_id = prod.satuan
  itemForm.value.satuan_kode = prod.satuan_kode || 'PCS'
  itemForm.value.harga_satuan = parseFloat(prod.price) || 0
  recalcItem()
}

const getHargaBase = () => {
  const harga  = parseFloat(itemForm.value.harga_satuan) || 0
  const taxPct = parseFloat(itemForm.value.pajak_persen) || 0
  const inkl   = form.value.termasuk_pajak
  if (inkl && taxPct > 0) return harga / (1 + taxPct / 100)
  return harga
}

const recalcItem = () => {
  const qty    = parseFloat(itemForm.value.qty_pesan) || 0
  const dp     = parseFloat(itemForm.value.diskon_persen) || 0
  const taxPct = parseFloat(itemForm.value.pajak_persen) || 0
  const inkl   = form.value.termasuk_pajak

  const hargaBase = getHargaBase()
  const gross     = qty * hargaBase
  const diskon    = gross * dp / 100

  itemForm.value.diskon_nominal = diskon
  const subtotal = gross - diskon
  itemForm.value.subtotal = subtotal

  const jmlPajak = subtotal * taxPct / 100
  itemForm.value.jml_pajak = jmlPajak
  itemForm.value.total = subtotal + (inkl ? 0 : jmlPajak)
}

const onDiskonNominalBlur = (nominal) => {
  itemForm.value.diskon_nominal = nominal
  const qty   = parseFloat(itemForm.value.qty_pesan) || 0
  const gross = qty * getHargaBase()
  
  if (gross > 0) {
    itemForm.value.diskon_persen = parseFloat(((nominal / gross) * 100).toFixed(6))
  } else {
    itemForm.value.diskon_persen = 0
  }
  
  const taxPct   = parseFloat(itemForm.value.pajak_persen) || 0
  const inkl     = form.value.termasuk_pajak
  const subtotal = gross - nominal
  itemForm.value.subtotal  = subtotal
  const jmlPajak = subtotal * taxPct / 100
  itemForm.value.jml_pajak = jmlPajak
  itemForm.value.total     = subtotal + (inkl ? 0 : jmlPajak)
}

const saveItemModal = () => {
  if (!itemForm.value.product_id) return Swal.fire('Oops', 'Pilih barang terlebih dahulu', 'warning')
  if (!itemForm.value.qty_pesan || itemForm.value.qty_pesan <= 0) return Swal.fire('Oops', 'Jumlah barang tidak valid', 'warning')
  
  if (editItemIndex.value >= 0) {
    form.value.items[editItemIndex.value] = JSON.parse(JSON.stringify(itemForm.value))
  } else {
    form.value.items.push(JSON.parse(JSON.stringify(itemForm.value)))
  }
  recalcAll()
  closeItemModal()
}

</script>
