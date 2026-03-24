<template>
  <div class="space-y-4 animate-fade-in">

    <!-- Ã¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢Â PAGE HEADER Ã¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢Â -->
    <div class="flex items-center gap-3">
      <NuxtLink to="/pembelian/po" class="p-2 bg-white dark:bg-dark-800 rounded-lg shadow-sm border border-slate-200 dark:border-dark-700 hover:bg-slate-50 dark:hover:bg-dark-700 transition-colors">
        <ArrowLeft class="w-5 h-5 text-slate-600 dark:text-slate-300" />
      </NuxtLink>
      <div>
        <h2 class="text-xl font-bold text-slate-900 dark:text-white">Order Pembelian (PO)</h2>
        <p class="text-xs text-slate-400">{{ isEdit ? `Edit: ${form.nomor_po}` : 'Buat PO Baru' }}</p>
      </div>
    </div>

    <!-- Ã¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢Â TOOLBAR Ã¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢Â -->
    <div class="bg-white dark:bg-dark-800 rounded-xl border border-slate-200 dark:border-dark-700 px-4 py-2 flex items-center gap-2">
      <button @click="submitForm('save')" :disabled="submitting" class="flex items-center gap-1.5 px-4 py-1.5 bg-primary-600 hover:bg-primary-500 text-white text-sm font-bold rounded-lg shadow transition-all disabled:opacity-50">
        <span v-if="submitting" class="w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
        <CheckCircle v-else class="w-4 h-4" />
        Simpan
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
      <button v-if="isEdit && !['done','void'].includes(form.status)" @click="voidForm" class="flex items-center gap-1.5 px-4 py-1.5 bg-red-600 hover:bg-red-500 text-white text-sm font-bold rounded-lg shadow transition-all">
        <XCircle class="w-4 h-4" /> Void
      </button>
    </div>

    <!-- Ã¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢Â HEADER FORM Ã¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢Â -->
    <div class="bg-white dark:bg-dark-800 rounded-xl border border-slate-200 dark:border-dark-700 p-5">
      <div class="grid grid-cols-1 md:grid-cols-3 gap-x-8 gap-y-3">

        <!-- Kol 1 -->
        <div class="space-y-3">
          <!-- Supplier -->
          <div class="grid grid-cols-[110px_1fr] items-center gap-2">
            <label class="text-sm font-medium text-slate-600 dark:text-slate-400 text-right">
              <span class="text-red-500">*</span> Supplier
            </label>
            <SearchableSelect
              v-model="form.supplier_id"
              :options="suppliers"
              valueKey="id"
              :searchKeys="['kode','nama']"
              :formatFn="(o) => o ? `${o.kode} - ${o.nama}` : ''"
              placeholder="Pilih Supplier"
              @change="onSupplierChange"
            />
          </div>
          <!-- Uraian -->
          <div class="grid grid-cols-[110px_1fr] items-center gap-2">
            <label class="text-sm font-medium text-slate-600 dark:text-slate-400 text-right">Uraian</label>
            <input v-model="form.uraian" type="text" placeholder="Order Pembelian" class="w-full px-3 py-1.5 rounded-lg border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white">
          </div>
          <!-- Lokasi -->
          <div class="grid grid-cols-[110px_1fr] items-center gap-2">
            <label class="text-sm font-medium text-slate-600 dark:text-slate-400 text-right">Lokasi</label>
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
        </div>

        <!-- Kol 2 -->
        <div class="space-y-3">
          <!-- Tanggal -->
          <div class="grid grid-cols-[110px_1fr] items-center gap-2">
            <label class="text-sm font-medium text-slate-600 dark:text-slate-400 text-right">
              <span class="text-red-500">*</span> Tanggal
            </label>
            <input v-model="form.tgl_po" type="date" class="w-full px-3 py-1.5 rounded-lg border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white">
          </div>
          <!-- Uang -->
          <div class="grid grid-cols-[110px_1fr] items-center gap-2">
            <label class="text-sm font-medium text-slate-600 dark:text-slate-400 text-right">
              <span class="text-red-500">*</span> Uang
            </label>
            <div class="flex gap-2">
              <select v-model="form.uang" class="flex-1 px-3 py-1.5 rounded-lg border border-slate-300 dark:border-dark-600 bg-white dark:bg-dark-900 focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white">
                <option>IDR</option><option>USD</option><option>EUR</option><option>SGD</option>
              </select>
            </div>
          </div>
          <!-- No Transaksi -->
          <div class="grid grid-cols-[110px_1fr] items-center gap-2">
            <label class="text-sm font-medium text-slate-600 dark:text-slate-400 text-right">
              <span class="text-red-500">*</span> No Transaksi
            </label>
            <div class="flex gap-2">
              <input v-model="form.nomor_po" type="text" :placeholder="autoNomor ? '(Auto Ã¢â‚¬â€ di-generate saat simpan)' : 'No. Transaksi...'"
                :class="autoNomor ? 'bg-slate-100 dark:bg-dark-900 text-slate-400 dark:text-slate-500 cursor-not-allowed' : 'bg-transparent dark:text-white'"
                :readonly="autoNomor"
                class="flex-1 px-3 py-1.5 rounded-lg border border-slate-300 dark:border-dark-600 focus:ring-1 focus:ring-primary-500 outline-none text-sm font-mono transition-colors">
              <label class="flex items-center gap-1 text-xs text-slate-500 cursor-pointer whitespace-nowrap">
                <input type="checkbox" v-model="autoNomor" @change="onAutoNomorChange" class="w-4 h-4"> Auto
              </label>
            </div>
          </div>
          <!-- Tanggal Kirim -->
          <div class="grid grid-cols-[110px_1fr] items-center gap-2">
            <label class="text-sm font-medium text-slate-600 dark:text-slate-400 text-right">Tgl Kirim</label>
            <input v-model="form.tgl_kirim" type="date" class="w-full px-3 py-1.5 rounded-lg border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white">
          </div>
        </div>

        <!-- Kol 3 -->
        <div class="space-y-3">
          <!-- Status -->
          <div class="grid grid-cols-[110px_1fr] items-center gap-2">
            <label class="text-sm font-medium text-slate-600 dark:text-slate-400 text-right">
              <span class="text-red-500">*</span> Status
            </label>
            <select v-model="form.status" class="w-full px-3 py-1.5 rounded-lg border border-slate-300 dark:border-dark-600 bg-white dark:bg-dark-900 focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white">
              <option value="draft">Draft</option>
              <option value="need_approve">Need Approve</option>
            </select>
          </div>
          <!-- Kurs -->
          <div class="grid grid-cols-[110px_1fr] items-center gap-2">
            <label class="text-sm font-medium text-slate-600 dark:text-slate-400 text-right">Kurs</label>
            <input v-model.number="form.kurs" type="number" step="0.0001" min="0" class="w-full px-3 py-1.5 rounded-lg border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white text-right font-mono">
          </div>
          <!-- Termasuk Pajak -->
          <div class="grid grid-cols-[110px_1fr] items-center gap-2">
            <label class="text-sm font-medium text-slate-600 dark:text-slate-400 text-right">Termasuk Pajak</label>
            <label class="flex items-center gap-2 cursor-pointer">
              <input type="checkbox" v-model="form.termasuk_pajak" :true-value="1" :false-value="0" @change="recalcAll" class="w-4 h-4 rounded text-primary-600">
              <span class="text-xs text-slate-500">Harga sudah include pajak</span>
            </label>
          </div>
        </div>
      </div>
    </div>

    <!-- Ã¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢Â TABS Ã¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢Â -->
    <div class="bg-white dark:bg-dark-800 rounded-xl border border-slate-200 dark:border-dark-700 overflow-visible">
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
          <!-- Tambah Ã¢â‚¬â€ hanya aktif jika supplier sudah dipilih -->
          <div class="flex items-center gap-2">
            <button
              @click="openItemModal()"
              type="button"
              :disabled="!form.supplier_id"
              :title="!form.supplier_id ? 'Pilih Supplier terlebih dahulu' : 'Tambah item'"
              class="flex items-center gap-1.5 px-3 py-1.5 text-sm font-bold rounded-lg shadow transition-all"
              :class="form.supplier_id
                ? 'bg-emerald-600 hover:bg-emerald-500 text-white cursor-pointer'
                : 'bg-slate-200 dark:bg-dark-700 text-slate-400 dark:text-slate-500 cursor-not-allowed'"
            >
              <Plus class="w-4 h-4" /> Tambah
            </button>
            <!-- Hint jika belum pilih supplier -->
            <span v-if="!form.supplier_id" class="flex items-center gap-1 text-xs text-amber-600 dark:text-amber-400">
              <svg class="w-3.5 h-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M12 9v4m0 4h.01M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/></svg>
              Pilih Supplier dahulu
            </span>
          </div>
          <span class="text-xs text-slate-400">{{ form.items.length }} item</span>
        </div>

        <!-- Item table -->
        <div class="border border-slate-200 dark:border-dark-700 rounded-xl overflow-hidden">
          <div class="overflow-x-auto">
            <table class="w-full text-sm text-left border-collapse min-w-[1100px]">
              <thead class="bg-slate-50 dark:bg-dark-900 text-xs uppercase text-slate-500 font-semibold border-b border-slate-200 dark:border-dark-700">
                <tr>
                  <th class="px-3 py-2 w-10" nowrap>#</th>
                  <th class="px-3 py-2" nowrap>Kode Barang</th>
                  <th class="px-3 py-2" nowrap>Nama Barang</th>
                  <th class="px-3 py-2" nowrap>Tgl Kirim</th>
                  <th class="px-3 py-2 text-right" nowrap>Jumlah</th>
                  <th class="px-3 py-2" nowrap>Satuan</th>
                  <th class="px-3 py-2 text-right">Harga</th>
                  <th class="px-3 py-2 text-right">Diskon%</th>
                  <th class="px-3 py-2 text-right">Jml Diskon</th>
                  <th class="px-3 py-2 text-right">Sub Total</th>
                  <th class="px-3 py-2">Pajak</th>
                  <th class="px-3 py-2 text-right">Jml Pajak</th>
                  <th class="px-3 py-2 text-right">Total</th>
                  <th class="px-3 py-2">No PR</th>
                  <th class="px-3 py-2">Catatan</th>
                  <th class="px-3 py-2 text-center w-16">Aksi</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100 dark:divide-dark-700">
                <tr v-for="(item, idx) in form.items" :key="idx"
                  class="hover:bg-slate-50 dark:hover:bg-dark-700/50 cursor-pointer transition-colors"
                  @click="openItemModal(idx)">
                  <td class="px-3 py-2 text-slate-400 text-xs">{{ idx + 1 }}</td>
                  <td class="px-3 py-2 font-mono text-xs text-slate-600 dark:text-slate-400">{{ item.produk_kode }}</td>
                  <td class="px-3 py-2 font-medium text-slate-800 dark:text-white max-w-[180px] truncate">{{ item.produk_nama }}</td>
                  <td class="px-3 py-2 font-mono text-xs text-slate-500">{{ item.tgl_kirim || '-' }}</td>
                  <td class="px-3 py-2 text-right font-mono">{{ fmtQty(item.qty) }}</td>
                  <td class="px-3 py-2 text-slate-500 text-xs">{{ item.satuan_kode }}</td>
                  <td class="px-3 py-2 text-right font-mono">{{ fmt(item.harga_satuan) }}</td>
                  <td class="px-3 py-2 text-right font-mono text-slate-500">{{ fmtQty(item.diskon_persen) }}%</td>
                  <td class="px-3 py-2 text-right font-mono text-slate-500">{{ fmt(item.diskon_nominal) }}</td>
                  <td class="px-3 py-2 text-right font-mono">{{ fmt(item.subtotal) }}</td>
                  <td class="px-3 py-2 text-xs text-slate-500">{{ item.pajak_kode || '-' }}</td>
                  <td class="px-3 py-2 text-right font-mono text-slate-500">{{ fmt(item.jml_pajak) }}</td>
                  <td class="px-3 py-2 text-right font-mono font-bold text-slate-800 dark:text-white">{{ fmt(item.total) }}</td>
                  <td class="px-3 py-2 font-mono text-xs text-slate-400">{{ item.no_ref_pr || '-' }}</td>
                  <td class="px-3 py-2 text-xs text-slate-500 max-w-[120px] truncate">{{ item.catatan || '-' }}</td>
                  <td class="px-3 py-2 text-center" @click.stop>
                    <button @click="removeItem(idx)" class="p-1.5 text-red-500 hover:bg-red-50 dark:hover:bg-red-900/20 rounded-lg transition-colors">
                      <Trash2 class="w-3.5 h-3.5" />
                    </button>
                  </td>
                </tr>
                <tr v-if="form.items.length === 0">
                  <td colspan="16" class="px-6 py-10 text-center text-slate-400 text-sm">
                    Klik <strong>+ Tambah</strong> untuk menambahkan item barang
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <!-- Ã¢â€â‚¬Ã¢â€â‚¬ Footer Totals (compact table) Ã¢â€â‚¬Ã¢â€â‚¬ -->
        <div class="border border-slate-200 dark:border-dark-700 rounded-xl overflow-hidden">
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
              <!-- Hapus pilihan -->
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

      <!-- Ã¢â€â‚¬Ã¢â€â‚¬ TAB: INFO Ã¢â€â‚¬Ã¢â€â‚¬ -->
      <div v-if="activeTab === 'info'" class="p-5 space-y-4 max-w-4xl">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-3">
          <!-- Kol Kiri -->
          <div class="space-y-3">
            <div class="grid grid-cols-[140px_1fr] items-center gap-2">
              <label class="text-sm font-medium text-slate-600 dark:text-slate-400 text-right">Gudang</label>
              <SearchableSelect v-model="form.gudang_id" :options="gudangs" valueKey="id" :searchKeys="['gkode','gnama']" :formatFn="(o) => o ? `${o.gkode} - ${o.gnama}` : ''" placeholder="-- Pilih Gudang --" />
            </div>
            <div class="grid grid-cols-[140px_1fr] items-center gap-2">
              <label class="text-sm font-medium text-slate-600 dark:text-slate-400 text-right">No Ref</label>
              <input v-model="form.no_ref" type="text" class="w-full px-3 py-1.5 rounded-lg border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white">
            </div>
            <div class="grid grid-cols-[140px_1fr] items-center gap-2">
              <label class="text-sm font-medium text-slate-600 dark:text-slate-400 text-right">Tgl No Ref</label>
              <input v-model="form.tgl_no_ref" type="date" class="w-full px-3 py-1.5 rounded-lg border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white">
            </div>
            <div class="grid grid-cols-[140px_1fr] items-center gap-2">
              <label class="text-sm font-medium text-slate-600 dark:text-slate-400 text-right">Catatan</label>
              <input v-model="form.catatan" type="text" class="w-full px-3 py-1.5 rounded-lg border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white">
            </div>
            <div class="grid grid-cols-[140px_1fr] items-start gap-2">
              <label class="text-sm font-medium text-slate-600 dark:text-slate-400 text-right mt-1.5">Alamat Supplier</label>
              <textarea v-model="form.alamat_supplier" rows="3" class="w-full px-3 py-1.5 rounded-lg border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white resize-none"></textarea>
            </div>
          </div>
          <!-- Kol Kanan -->
          <div class="space-y-3">
            <div class="grid grid-cols-[140px_1fr] items-center gap-2">
              <label class="text-sm font-medium text-slate-600 dark:text-slate-400 text-right">Kontak Person</label>
              <input v-model="form.kontak_person" type="text" class="w-full px-3 py-1.5 rounded-lg border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white">
            </div>
            <div class="grid grid-cols-[140px_1fr] items-center gap-2">
              <label class="text-sm font-medium text-slate-600 dark:text-slate-400 text-right">Termin</label>
              <SearchableSelect v-model="form.termin_id" :options="termins" valueKey="id" :searchKeys="['kode','nama']" :formatFn="(o) => o ? `${o.kode} - ${o.nama}` : ''" placeholder="-- Pilih Termin --" @change="onTerminChange" />
            </div>
            <div class="grid grid-cols-[140px_1fr] items-center gap-2">
              <label class="text-sm font-medium text-slate-600 dark:text-slate-400 text-right">Tgl Jatuh Tempo</label>
              <input v-model="form.tgl_jatuh_tempo" type="date" class="w-full px-3 py-1.5 rounded-lg border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white">
            </div>
            <div class="grid grid-cols-[140px_1fr] items-start gap-2">
              <label class="text-sm font-medium text-slate-600 dark:text-slate-400 text-right mt-1.5">Alamat Kirim</label>
              <textarea v-model="form.alamat_kirim" rows="3" class="w-full px-3 py-1.5 rounded-lg border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white resize-none"></textarea>
            </div>
          </div>
        </div>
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
              :options="products"
              valueKey="id"
              :searchKeys="['code','name']"
              :formatFn="(o) => o ? `${o.code} - ${o.name}` : ''"
              placeholder="Cari Kode / Nama Barang..."
              @change="onProductChange"
            />
          </div>
          <!-- Tgl Kirim -->
          <div class="grid grid-cols-[130px_1fr] items-center gap-2">
            <label class="text-sm font-medium text-slate-600 dark:text-slate-400 text-right">Tgl Kirim</label>
            <input v-model="itemForm.tgl_kirim" type="date" class="w-full px-3 py-1.5 rounded-lg border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white">
          </div>
          <!-- Jumlah -->
          <div class="grid grid-cols-[130px_1fr] items-center gap-2">
            <label class="text-sm font-medium text-[#1e88e5] text-right"><span class="text-red-500">*</span> Jumlah</label>
            <input
              :value="focusedField === 'qty' ? (itemForm.qty || '') : fmtNum(itemForm.qty)"
              type="text" inputmode="decimal"
              @focus="focusedField = 'qty'"
              @blur="itemForm.qty = parseRaw($event.target.value); focusedField = ''; recalcItem()"
              @input="itemForm.qty = parseRaw($event.target.value); recalcItem()"
              class="w-full px-3 py-1.5 rounded-lg border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white text-right font-mono"
            >
          </div>
          <!-- Satuan -->
          <div class="grid grid-cols-[130px_1fr] items-center gap-2">
            <label class="text-sm font-medium text-[#1e88e5] text-right"><span class="text-red-500">*</span> Satuan</label>
            <SearchableSelect
              v-model="itemForm.satuan_id"
              :options="itemSatuans"
              valueKey="id"
              :searchKeys="['kode']"
              :formatFn="(o) => o ? o.kode : ''"
              placeholder="Pilih Satuan"
              @change="onSatuanChange"
            />
          </div>
          <!-- Harga -->
          <div class="grid grid-cols-[130px_1fr] items-center gap-2">
            <label class="text-sm font-medium text-[#1e88e5] text-right"><span class="text-red-500">*</span> Harga</label>
            <div class="space-y-1">
              <input
                :value="focusedField === 'harga' ? (itemForm.harga_satuan || '') : fmtNum(itemForm.harga_satuan)"
                type="text" inputmode="decimal"
                @focus="focusedField = 'harga'"
                @blur="itemForm.harga_satuan = parseRaw($event.target.value); focusedField = ''; recalcItem()"
                @input="itemForm.harga_satuan = parseRaw($event.target.value); recalcItem()"
                class="w-full px-3 py-1.5 rounded-lg border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white text-right font-mono"
              >
              <!-- Price source badge -->
              <div v-if="itemForm.price_source" class="flex justify-end">
                <span v-if="itemForm.price_source === 'contact_price'"
                  class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-400">
                  <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                  Harga Supplier
                </span>
                <span v-else
                  class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-xs font-semibold bg-slate-100 dark:bg-dark-700 text-slate-500 dark:text-slate-400">
                  <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12" y2="16"/></svg>
                  Harga Master
                </span>
              </div>
            </div>
          </div>
          <!-- Diskon % | Diskon nominal Ã¢â‚¬â€ bidirectional -->
          <div class="grid grid-cols-[130px_1fr] items-center gap-2">
            <label class="text-sm font-medium text-slate-600 dark:text-slate-400 text-right">Diskon %</label>
            <input
              :value="focusedField === 'dp' ? (itemForm.diskon_persen || '') : fmtPct(itemForm.diskon_persen)"
              type="text" inputmode="decimal"
              @focus="focusedField = 'dp'"
              @blur="itemForm.diskon_persen = parseRaw($event.target.value); focusedField = ''; onDiskonPersenInput()"
              @input="itemForm.diskon_persen = parseRaw($event.target.value); onDiskonPersenInput()"
              class="w-full px-3 py-1.5 rounded-lg border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white text-right font-mono"
            >
          </div>
          <div class="grid grid-cols-[130px_1fr] items-center gap-2">
            <label class="text-sm font-medium text-slate-600 dark:text-slate-400 text-right">Diskon</label>
            <input
              :value="focusedField === 'dn' ? (itemForm.diskon_nominal || '') : fmtNum(itemForm.diskon_nominal)"
              type="text" inputmode="decimal"
              @focus="focusedField = 'dn'"
              @blur="onDiskonNominalBlur(parseRaw($event.target.value)); focusedField = ''"
              @input="onDiskonNominalBlur(parseRaw($event.target.value))"
              class="w-full px-3 py-1.5 rounded-lg border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white text-right font-mono"
            >
          </div>
          <!-- Pajak -->
          <div class="grid grid-cols-[130px_1fr] items-center gap-2">
            <label class="text-sm font-medium text-slate-600 dark:text-slate-400 text-right">Pajak</label>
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
          <div class="grid grid-cols-[130px_1fr] items-center gap-2 col-span-2">
            <label class="text-sm font-medium text-slate-600 dark:text-slate-400 text-right">Sub Total</label>
            <input :value="fmt(itemForm.subtotal)" readonly class="w-full px-3 py-1.5 rounded-lg border border-slate-200 dark:border-dark-700 bg-slate-50 dark:bg-dark-900 text-sm font-mono font-bold text-slate-800 dark:text-white outline-none text-right">
          </div>
          <!-- Total -->
          <div class="grid grid-cols-[130px_1fr] items-center gap-2 col-span-2">
            <label class="text-sm font-bold text-primary-600 dark:text-primary-400 text-right">Total</label>
            <input :value="fmt(itemForm.total)" readonly class="w-full px-3 py-1.5 rounded-xl border-2 border-primary-400 bg-primary-50 dark:bg-primary-900/20 text-sm font-bold font-mono text-primary-700 dark:text-primary-400 outline-none text-right">
          </div>
          <!-- Catatan -->
          <div class="grid grid-cols-[130px_1fr] items-center gap-2 col-span-2">
            <label class="text-sm font-medium text-slate-600 dark:text-slate-400 text-right">Catatan</label>
            <input v-model="itemForm.catatan" type="text" class="w-full px-3 py-1.5 rounded-lg border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white">
          </div>
          <!-- Cost Center + Proyek -->
          <div class="grid grid-cols-[130px_1fr] items-center gap-2">
            <label class="text-sm font-medium text-slate-600 dark:text-slate-400 text-right">Cost Center</label>
            <input v-model="itemForm.cost_center" type="text" class="w-full px-3 py-1.5 rounded-lg border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white">
          </div>
          <div class="grid grid-cols-[130px_1fr] items-center gap-2">
            <label class="text-sm font-medium text-slate-600 dark:text-slate-400 text-right">Proyek</label>
            <input v-model="itemForm.proyek" type="text" class="w-full px-3 py-1.5 rounded-lg border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white">
          </div>
        </div>
      </div>
    </div>

  </div>
</template>

<script setup>
const { withApi } = useAppPath()
import { ref, computed, onMounted, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import {
  ArrowLeft, CheckCircle, XCircle, Plus, Trash2, X, RotateCcw
} from 'lucide-vue-next'
import Swal from 'sweetalert2'

const route  = useRoute()
const router = useRouter()
const isEdit  = ref(false)
const submitting = ref(false)

const isLocal = typeof window !== 'undefined' && window.location.hostname === 'localhost'
const port = typeof window !== 'undefined' ? window.location.port : ''
const apiBase = (isLocal && port === '3000') ? 'http://localhost/Zynero_Vue/api-php' : withApi('')

// Ã¢â€â‚¬Ã¢â€â‚¬ Master lists Ã¢â€â‚¬Ã¢â€â‚¬
const suppliers = ref([])
const branches  = ref([])
const gudangs   = ref([])
const termins   = ref([])
const pajakList = ref([])
const products  = ref([])
const coaList   = ref([])

// Ã¢â€â‚¬Ã¢â€â‚¬ COA Picker state Ã¢â€â‚¬Ã¢â€â‚¬
const showCoaPicker = ref(false)
const coaSearch     = ref('')
const filteredCoa   = computed(() => {
  if (!coaSearch.value) return coaList.value
  const q = coaSearch.value.toLowerCase()
  return coaList.value.filter(c =>
    (c.code && String(c.code).toLowerCase().includes(q)) ||
    (c.name && c.name.toLowerCase().includes(q))
  )
})

// Ã¢â€â‚¬Ã¢â€â‚¬ Tabs Ã¢â€â‚¬Ã¢â€â‚¬
const tabs = [
  { id: 'detail', label: 'Detail' },
  { id: 'info',   label: 'Info' },
]
const activeTab = ref('detail')

// Ã¢â€â‚¬Ã¢â€â‚¬ Auto-number Ã¢â€â‚¬Ã¢â€â‚¬
const autoNomor = ref(true)

// Ã¢â€â‚¬Ã¢â€â‚¬ Status helpers Ã¢â€â‚¬Ã¢â€â‚¬
const statusMap = {
  draft:        { label: 'Draft',        cls: 'bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-300' },
  need_approve: { label: 'Need Approve', cls: 'bg-amber-100 dark:bg-amber-900/30 text-amber-700 dark:text-amber-400' },
  approved:     { label: 'Approved',     cls: 'bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400' },
  partial:      { label: 'Partial',      cls: 'bg-violet-100 dark:bg-violet-900/30 text-violet-700' },
  done:         { label: 'Done',         cls: 'bg-emerald-100 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-400' },
  void:         { label: 'Void',         cls: 'bg-red-100 dark:bg-red-900/30 text-red-600 dark:text-red-400' },
}
const statusLabel = (s) => statusMap[s]?.label ?? s
const statusClass = (s) => statusMap[s]?.cls ?? ''

// Ã¢â€â‚¬Ã¢â€â‚¬ Form state Ã¢â€â‚¬Ã¢â€â‚¬
const today = new Date().toISOString().slice(0, 10)
const defaultForm = () => ({
  id: null,
  nomor_po: '',
  tgl_po: today,
  tgl_kirim: today,
  supplier_id: null,
  uraian: '',
  branch_id: null,
  uang: 'IDR',
  kurs: 1,
  status: 'need_approve',
  termasuk_pajak: 0,
  diskon_persen: 0,
  diskon_nominal: 0,
  biaya_lain_persen: 0,
  biaya_lain_nominal: 0,
  biaya_lain_coa_id: null,
  biaya_lain_coa_nama: '',
  pajak_id: null,
  subtotal: 0,
  total_diskon: 0,
  total_biaya_lain: 0,
  total_pajak: 0,
  total_transaksi: 0,
  // Info tab
  gudang_id: null,
  kontak_person: '',
  no_ref: '',
  tgl_no_ref: today,
  termin_id: null,
  tgl_jatuh_tempo: today,
  catatan: '',
  alamat_supplier: '',
  alamat_kirim: '',
  items: []
})

const form = ref(defaultForm())

// Ã¢â€â‚¬Ã¢â€â‚¬ Item Modal Ã¢â€â‚¬Ã¢â€â‚¬
const showItemModal = ref(false)
const editingItemIdx = ref(null)
const itemSatuans = ref([])

const defaultItemForm = () => ({
  product_id: null,
  produk_kode: '',
  produk_nama: '',
  satuan_id: null,
  satuan_kode: '',
  konversi: 1,
  tgl_kirim: form.value.tgl_kirim || today,
  qty: 0,
  harga_satuan: 0,
  diskon_persen: 0,
  diskon_nominal: 0,
  subtotal: 0,
  pajak_id: null,
  pajak_kode: '',
  pajak_persen: 0,
  jml_pajak: 0,
  total: 0,
  no_ref_pr: '',
  catatan: '',
  cost_center: '',
  proyek: ''
})
const itemForm = ref(defaultItemForm())

// Ã¢â€â‚¬Ã¢â€â‚¬ Formatters Ã¢â€â‚¬Ã¢â€â‚¬
const fmt    = (v) => new Intl.NumberFormat('id-ID', { minimumFractionDigits: 2 }).format(v ?? 0)
const fmtQty = (v) => new Intl.NumberFormat('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 4 }).format(v ?? 0)

// Number input helpers (focus/blur formatting)
const focusedField = ref('')
const fmtNum = (v) => new Intl.NumberFormat('id-ID', { minimumFractionDigits: 0, maximumFractionDigits: 4 }).format(v ?? 0)
const fmtPct = (v) => {
  const n = parseFloat(v) || 0
  return n === 0 ? '0' : String(n)
}
const parseRaw = (v) => {
  if (v === '' || v === null || v === undefined) return 0
  // Remove dots (thousand sep in id-ID), replace comma decimal
  const cleaned = String(v).replace(/\./g, '').replace(',', '.')
  return parseFloat(cleaned) || 0
}

// Ã¢â€â‚¬Ã¢â€â‚¬ Harga base (exclude pajak if inkl) Ã¢â€â‚¬Ã¢â€â‚¬
const getHargaBase = () => {
  const harga  = parseFloat(itemForm.value.harga_satuan) || 0
  const taxPct = parseFloat(itemForm.value.pajak_persen) || 0
  const inkl   = form.value.termasuk_pajak
  if (inkl && taxPct > 0) return harga / (1 + taxPct / 100)
  return harga
}

// Ã¢â€â‚¬Ã¢â€â‚¬ Recalculate item Ã¢â€â‚¬Ã¢â€â‚¬
const recalcItem = () => {
  const qty    = parseFloat(itemForm.value.qty) || 0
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

// Ã¢â€â‚¬Ã¢â€â‚¬ Diskon bidirectional handlers Ã¢â€â‚¬Ã¢â€â‚¬
const onDiskonPersenInput = () => {
  // persen Ã¢â€ â€™ nominal (normal path via recalcItem)
  recalcItem()
}

const onDiskonNominalBlur = (nominal) => {
  // nominal Ã¢â€ â€™ persen back-calculation
  itemForm.value.diskon_nominal = nominal
  const qty   = parseFloat(itemForm.value.qty) || 0
  const gross = qty * getHargaBase()
  if (gross > 0) {
    itemForm.value.diskon_persen = parseFloat(((nominal / gross) * 100).toFixed(6))
  } else {
    itemForm.value.diskon_persen = 0
  }
  // Recalc subtotal & totals (but preserve diskon values we just set)
  const taxPct   = parseFloat(itemForm.value.pajak_persen) || 0
  const inkl     = form.value.termasuk_pajak
  const subtotal = gross - nominal
  itemForm.value.subtotal  = subtotal
  const jmlPajak = subtotal * taxPct / 100
  itemForm.value.jml_pajak = jmlPajak
  itemForm.value.total     = subtotal + (inkl ? 0 : jmlPajak)
}

// Ã¢â€â‚¬Ã¢â€â‚¬ Recalculate all (footer totals) Ã¢â€â‚¬Ã¢â€â‚¬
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

// Ã¢â€â‚¬Ã¢â€â‚¬ Product changed in modal Ã¢â€â‚¬Ã¢â€â‚¬
const onProductChange = async (prod) => {
  if (!prod) return
  itemForm.value.produk_kode = prod.code
  itemForm.value.produk_nama = prod.name

  // Default ke harga master dulu
  let hargaFinal   = parseFloat(prod.price) || 0
  let diskonFinal  = 0
  let priceSource  = 'master'

  // Cek apakah ada harga khusus per-supplier (pos_contact_prices)
  if (form.value.supplier_id && prod.id) {
    try {
      const res = await fetch(
        `${apiBase}/kontak.php?action=price&contact_id=${form.value.supplier_id}&product_id=${prod.id}`
      )
      if (res.ok) {
        const d = await res.json()
        if (d.found) {
          hargaFinal  = d.harga
          diskonFinal = d.diskon_persen || 0
          priceSource = 'contact_price'
        }
      }
    } catch(e) { /* silent */ }
  }

  itemForm.value.harga_satuan   = hargaFinal
  itemForm.value.diskon_persen  = diskonFinal
  itemForm.value.price_source   = priceSource   // untuk badge indicator

  // Load satuan options for this product
  itemSatuans.value = []
  const baseSat = { id: prod.satuan, kode: prod.satuan_kode || prod.satuan }
  itemSatuans.value.push(baseSat)
  itemForm.value.satuan_id   = baseSat.id
  itemForm.value.satuan_kode = baseSat.kode
  itemForm.value.konversi    = 1

  try {
    const res = await fetch(`${apiBase}/products.php?id=${prod.id}`)
    if (res.ok) {
      const p = await res.json()
      if (p?.units?.length) {
        itemSatuans.value = [
          { id: p.satuan, kode: p.satuan_kode },
          ...p.units.map(u => ({ id: u.satuan_id, kode: u.skode, konversi: u.konversi }))
        ]
      }
    }
  } catch(e) {}

  recalcItem()
}

const onSatuanChange = (sat) => {
  if (!sat) return
  itemForm.value.satuan_kode = sat.kode
  itemForm.value.konversi    = parseFloat(sat.konversi) || 1
  recalcItem()
}

const onPajakChange = (p) => {
  if (!p) { itemForm.value.pajak_persen = 0; itemForm.value.pajak_kode = '' }
  else    { itemForm.value.pajak_persen = parseFloat(p.nilai) || 0; itemForm.value.pajak_kode = p.kode }
  recalcItem()
}

// Ã¢â€â‚¬Ã¢â€â‚¬ Open/close item modal Ã¢â€â‚¬Ã¢â€â‚¬
const openItemModal = (idx = null) => {
  editingItemIdx.value = idx
  itemSatuans.value = []
  if (idx !== null) {
    itemForm.value = { ...form.value.items[idx] }
    // load satuans for this product
    onProductChange(products.value.find(p => p.id == itemForm.value.product_id))
  } else {
    itemForm.value = defaultItemForm()
  }
  showItemModal.value = true
}

const closeItemModal = () => { showItemModal.value = false }

const saveItemModal = () => {
  if (!itemForm.value.product_id) {
    Swal.fire('Perhatian', 'Pilih barang terlebih dahulu!', 'warning')
    return
  }
  if (editingItemIdx.value !== null) {
    form.value.items[editingItemIdx.value] = { ...itemForm.value }
  } else {
    form.value.items.push({ ...itemForm.value })
  }
  recalcAll()
  closeItemModal()
}

const removeItem = (idx) => {
  form.value.items.splice(idx, 1)
  recalcAll()
}

// Ã¢â€â‚¬Ã¢â€â‚¬ Supplier selected Ã¢â€ â€™ auto-fill Ã¢â€â‚¬Ã¢â€â‚¬
const onSupplierChange = (sup) => {
  if (!sup) return
  if (!form.value.alamat_supplier) form.value.alamat_supplier = sup.bill_alamat || ''
  if (sup.buy_termin && !form.value.termin_id) form.value.termin_id = sup.buy_termin
}

// Ã¢â€â‚¬Ã¢â€â‚¬ Branch changed Ã¢â€ â€™ refresh autonumber Ã¢â€â‚¬Ã¢â€â‚¬
const onBranchChange = async () => {
  if (autoNomor.value && !isEdit.value) await fetchAutoNomor()
}

const onAutoNomorChange = async () => {
  if (autoNomor.value) await fetchAutoNomor()
}

// Ã¢â€â‚¬Ã¢â€â‚¬ Termin Ã¢â€ â€™ auto-fill jatuh tempo Ã¢â€â‚¬Ã¢â€â‚¬
const onTerminChange = (t) => {
  if (!t) return
  const days = parseInt(t.jatuh_tempo) || 0
  const d = new Date(form.value.tgl_po)
  d.setDate(d.getDate() + days)
  form.value.tgl_jatuh_tempo = d.toISOString().slice(0, 10)
}

// Ã¢â€â‚¬Ã¢â€â‚¬ Fetch autonumber (preview saja, nomor final di-generate server) Ã¢â€â‚¬Ã¢â€â‚¬
const fetchAutoNomor = async () => {
  try {
    const params = form.value.branch_id ? `&branch_id=${form.value.branch_id}` : ''
    const res = await fetch(`${apiBase}/purchase_order.php?action=autonumber${params}`)
    if (res.ok) {
      const d = await res.json()
      if (d?.nomor_po) {
        form.value.nomor_po = d.nomor_po
      }
    }
  } catch(e) {
    // Gagal fetch preview Ã¢â‚¬â€ tidak masalah, nomor akan di-generate server saat simpan
    console.warn('Autonumber preview failed, will generate server-side on save')
  }
}

// Ã¢â€â‚¬Ã¢â€â‚¬ Submit Ã¢â€â‚¬Ã¢â€â‚¬
const submitForm = async () => {
  if (!form.value.supplier_id) {
    Swal.fire('Perhatian', 'Supplier wajib dipilih!', 'warning')
    return
  }
  // Jika nomor kosong & auto-nomor aktif, server yg generate (atomic)
  // Jika manual, wajib diisi
  if (!autoNomor.value && !form.value.nomor_po?.trim()) {
    Swal.fire('Perhatian', 'Nomor PO wajib diisi!', 'warning')
    return
  }
  submitting.value = true
  const action = isEdit.value ? 'update' : 'create'
  try {
    const payload = {
      ...form.value,
      // Server akan generate nomor atomically jika auto_nomor=1
      auto_nomor: (!isEdit.value && autoNomor.value) ? 1 : 0
    }
    const res = await fetch(`${apiBase}/purchase_order.php?action=${action}`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    })
    const d = await res.json()
    if (!res.ok) throw new Error(d.error || 'Gagal menyimpan')
    // Update nomor PO yang di-generate server (jika auto_nomor)
    if (d.nomor_po) form.value.nomor_po = d.nomor_po
    Swal.fire({ icon: 'success', title: 'Berhasil!', text: d.message, timer: 1500, showConfirmButton: false })
    router.push('/pembelian/po')
  } catch(e) {
    Swal.fire('Error', e.message, 'error')
  } finally {
    submitting.value = false
  }
}

// Ã¢â€â‚¬Ã¢â€â‚¬ Approve Ã¢â€â‚¬Ã¢â€â‚¬
const approveForm = async () => {
  const r = await Swal.fire({ title: 'Approve PO ini?', icon: 'question', showCancelButton: true, cancelButtonText: 'Batal', confirmButtonText: 'Approve' })
  if (!r.isConfirmed) return
  const res = await fetch(`${apiBase}/purchase_order.php?action=approve`, {
    method: 'POST', headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ id: form.value.id })
  })
  const d = await res.json()
  if (!res.ok) return Swal.fire('Gagal', d.error, 'error')
  form.value.status = 'approved'
  Swal.fire({ icon: 'success', title: 'PO Diapprove!', timer: 1200, showConfirmButton: false })
}

// Ã¢â€â‚¬Ã¢â€â‚¬ Void Ã¢â€â‚¬Ã¢â€â‚¬
const voidForm = async () => {
  const { value: reason } = await Swal.fire({ title: 'Alasan Void?', input: 'text', inputPlaceholder: 'Masukkan alasan...', showCancelButton: true, cancelButtonText: 'Batal' })
  if (reason === undefined) return
  const res = await fetch(`${apiBase}/purchase_order.php?action=void`, {
    method: 'POST', headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ id: form.value.id, alasan: reason })
  })
  const d = await res.json()
  if (!res.ok) return Swal.fire('Gagal', d.error, 'error')
  form.value.status = 'void'
  Swal.fire({ icon: 'success', title: 'PO Di-void!', timer: 1200, showConfirmButton: false })
}

// Ã¢â€â‚¬Ã¢â€â‚¬ Reset Ã¢â€â‚¬Ã¢â€â‚¬
const resetForm = () => {
  if (!isEdit.value) {
    form.value = defaultForm()
    if (autoNomor.value) fetchAutoNomor()
  } else {
    Swal.fire('Perhatian', 'Reset hanya tersedia untuk PO baru. Untuk membatalkan, gunakan tombol Void.', 'info')
  }
}

// Ã¢â€â‚¬Ã¢â€â‚¬ Load data Ã¢â€â‚¬Ã¢â€â‚¬
const fetchMasters = async () => {
  // Ambil user dari localStorage untuk filter branch
  let currentUser = null
  try {
    const stored = localStorage.getItem('user') || sessionStorage.getItem('user')
    if (stored) currentUser = JSON.parse(stored)
  } catch(e) {}

  try {
    const branchParam = currentUser?.id ? `?user_id=${currentUser.id}` : ''
    const [sRes, gRes, tRes, pRes, prodRes, bRes, coaRes] = await Promise.all([
      fetch(`${apiBase}/kontak.php`),
      fetch(`${apiBase}/gudang.php`),
      fetch(`${apiBase}/termin.php`),
      fetch(`${apiBase}/pajak.php`),
      fetch(`${apiBase}/products.php`),
      fetch(`${apiBase}/branches.php${branchParam}`),
      fetch(`${apiBase}/category_product.php?action=coa`).catch(() => ({ ok: false }))
    ])
    if (sRes.ok) {
      const all = await sRes.json()
      suppliers.value = all.filter(c => ['supplier','both'].includes((c.tipe||'').toLowerCase()))
    }
    if (gRes.ok) gudangs.value   = await gRes.json()
    if (tRes.ok) termins.value   = (await tRes.json()).map(t => ({ ...t, id: t.id, kode: t.kode, nama: t.nama, jatuh_tempo: t.jatuh_tempo }))
    if (pRes.ok) pajakList.value = (await pRes.json()).map(p => ({ ...p, id: p.id, kode: p.kode, nama: p.nama, nilai: p.nilai }))
    if (prodRes.ok) products.value = (await prodRes.json()).map(p => ({ ...p, id: p.id }))
    if (bRes.ok) {
      branches.value = await bRes.json()
      // Auto-set branch dari user yang login (jika belum diset atau PO baru)
      if (!isEdit.value && branches.value.length > 0) {
        // Cari branch user atau gunakan yang pertama
        const userBranchId = currentUser?.branch_id
        const matchBranch = branches.value.find(b => b.id == userBranchId) || branches.value[0]
        if (matchBranch && !form.value.branch_id) {
          form.value.branch_id = matchBranch.id
        }
      }
    }
    if (coaRes.ok) {
      const coas = await coaRes.json()
      // Normalize: coa.php bisa punya account_number/account_name atau code/name
      coaList.value = (Array.isArray(coas) ? coas : (coas.data || [])).map(c => ({
        id:   c.id,
        code: c.account_number || c.code || c.kode || '',
        name: c.account_name   || c.name || c.nama || '',
      })).filter(c => c.code)
    }
  } catch(e) { console.error(e) }
}

const loadPO = async (id) => {
  const res = await fetch(`${apiBase}/purchase_order.php?id=${id}`)
  if (!res.ok) return
  const d = await res.json()
  if (d) {
    form.value = { ...defaultForm(), ...d, items: d.items || [] }
    autoNomor.value = false
  }
}

onMounted(async () => {
  await fetchMasters()
  if (route.query.id) {
    isEdit.value = true
    await loadPO(route.query.id)
  } else {
    // Autonumber setelah branch sudah di-set dari fetchMasters
    await fetchAutoNomor()
  }
})
</script>
