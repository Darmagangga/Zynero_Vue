<template>
  <div class="space-y-4 animate-fade-in pb-10">
    <div class="flex items-center gap-3">
      <NuxtLink to="/penjualan/do" class="p-2 bg-white dark:bg-dark-800 rounded-lg shadow-sm border border-slate-200 dark:border-dark-700 hover:bg-slate-50 dark:hover:bg-dark-700 transition-colors">
        <ArrowLeft class="w-5 h-5 text-slate-600 dark:text-slate-300" />
      </NuxtLink>
      <div>
        <h2 class="text-xl font-bold text-slate-900 dark:text-white">Delivery Order (DO)</h2>
        <p class="text-xs text-slate-400">{{ isEdit ? `Edit: ${form.nomor_do}` : 'Buat DO Baru' }}</p>
      </div>
    </div>

    <!-- TOOLBAR -->
    <div class="bg-white dark:bg-dark-800 rounded-xl border border-slate-200 dark:border-dark-700 px-4 py-2 flex items-center gap-2">
      <button @click="submitForm" :disabled="submitting" class="flex items-center gap-1.5 px-4 py-1.5 bg-primary-600 hover:bg-primary-500 text-white text-sm font-bold rounded-lg shadow transition-all disabled:opacity-50">
        <span v-if="submitting" class="w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
        <CheckCircle v-else class="w-4 h-4" />
        Simpan
      </button>
      <button @click="openSoModal" class="flex items-center gap-1.5 px-4 py-1.5 border border-slate-300 dark:border-dark-600 text-slate-600 dark:text-slate-300 text-sm font-bold rounded-lg hover:bg-slate-50 dark:hover:bg-dark-700 transition-colors">
        <FileSearch class="w-4 h-4" /> Ambil SO
      </button>
      <button @click="resetForm" type="button" class="flex items-center gap-1.5 px-4 py-1.5 border border-slate-300 dark:border-dark-600 text-slate-600 dark:text-slate-300 text-sm font-bold rounded-lg hover:bg-slate-50 dark:hover:bg-dark-700 transition-colors">
        <RotateCcw class="w-4 h-4" /> Reset
      </button>
      
      <div class="flex-1"></div>
      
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

    <!-- HEADER FORM -->
    <div class="bg-white dark:bg-dark-800 rounded-xl border border-slate-200 dark:border-dark-700 p-5">
      <div class="grid grid-cols-1 md:grid-cols-2 gap-x-8 gap-y-3">
        <div class="space-y-3">
          <div class="grid grid-cols-[110px_1fr] items-center gap-2">
            <label class="text-sm font-medium text-slate-600 dark:text-slate-400 text-right"><span class="text-red-500">*</span> Pelanggan</label>
            <SearchableSelect v-model="form.customer_id" :options="customers" valueKey="id" :searchKeys="['kode','nama']" :formatFn="(o) => o ? `${o.kode} - ${o.nama}` : ''" placeholder="Pilih Pelanggan" />
          </div>
          <div class="grid grid-cols-[110px_1fr] items-center gap-2">
            <label class="text-sm font-medium text-slate-600 dark:text-slate-400 text-right"><span class="text-red-500">*</span> Uraian</label>
            <input v-model="form.uraian" type="text" placeholder="Delivery Order" class="w-full px-3 py-1.5 rounded-lg border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white transition-colors">
          </div>
          <div class="grid grid-cols-[110px_1fr] items-center gap-2">
            <label class="text-sm font-medium text-slate-600 dark:text-slate-400 text-right"><span class="text-red-500">*</span> Cabang</label>
            <SearchableSelect v-model="form.branch_id" :options="branches" valueKey="id" :searchKeys="['code','name']" :formatFn="(o) => o ? `${o.code} - ${o.name}` : ''" placeholder="Pilih Cabang" />
          </div>
          <div class="grid grid-cols-[110px_1fr] items-center gap-2">
            <label class="text-sm font-medium text-slate-600 dark:text-slate-400 text-right"><span class="text-red-500">*</span> Gudang</label>
            <SearchableSelect v-model="form.gudang_id" :options="gudangs" valueKey="id" :searchKeys="['gkode','gnama']" :formatFn="(o) => o ? `${o.gkode} - ${o.gnama}` : ''" placeholder="Pilih Gudang" />
          </div>
        </div>

        <div class="space-y-3">
          <div class="grid grid-cols-[110px_1fr] items-center gap-2">
            <label class="text-sm font-medium text-slate-600 dark:text-slate-400 text-right"><span class="text-red-500">*</span> Tanggal DO</label>
            <input v-model="form.tgl_do" type="date" class="w-full px-3 py-1.5 rounded-lg border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white transition-colors">
          </div>
          <div class="grid grid-cols-[110px_1fr] items-center gap-2">
            <label class="text-sm font-medium text-slate-600 dark:text-slate-400 text-right">Nomor DO</label>
            <div class="flex gap-2">
              <input v-model="form.nomor_do" type="text" :placeholder="autoNomor ? 'Auto' : 'No. DO...'" :readonly="autoNomor" class="flex-1 px-3 py-1.5 rounded-lg border border-slate-300 dark:border-dark-600 focus:ring-1 focus:ring-primary-500 outline-none text-sm font-mono transition-colors" :class="autoNomor ? 'bg-slate-100 dark:bg-dark-900 text-slate-400 cursor-not-allowed' : 'bg-transparent dark:text-white'">
            </div>
          </div>
          <div class="grid grid-cols-[110px_1fr] items-center gap-2">
             <label></label>
             <label class="flex items-center gap-2 cursor-pointer">
                <span class="text-sm text-slate-600 dark:text-slate-400">Auto</span>
                <input type="checkbox" v-model="autoNomor" @change="onAutoNomorChange" class="w-4 h-4 rounded border-slate-300 text-primary-600 focus:ring-primary-500">
             </label>
          </div>
          <div class="grid grid-cols-[110px_1fr] items-center gap-2">
            <label class="text-sm font-medium text-slate-600 dark:text-slate-400 text-right">Status DO</label>
            <select v-model="form.status" @change="handleStatusChange" :disabled="['completed', 'void'].includes(form.status)" class="w-full px-3 py-1.5 rounded-lg border border-slate-300 dark:border-dark-600 bg-white dark:bg-dark-900 focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white transition-colors disabled:opacity-60 disabled:bg-slate-50">
              <option value="draft">Draft</option>
              <option value="need_approve">Menunggu Approval</option>
              <option v-if="isEdit && form.status === 'need_approve'" value="approved">Approve Sekarang</option>
              <option v-if="isEdit && form.status === 'approved'" value="unapprove_action">Kembalikan ke Draft (Batal Approve)</option>
              <option v-if="['approved', 'completed', 'partial_dr', 'void'].includes(form.status)" :value="form.status">
                 {{ form.status === 'approved' ? 'Approved' : (form.status === 'completed' ? 'Completed' : (form.status === 'void' ? 'Void' : 'Partial DR')) }}
              </option>
            </select>
          </div>

        </div>
      </div>
    </div>

    <!-- TABS + TABLE -->
    <div class="bg-white dark:bg-dark-800 rounded-xl border border-slate-200 dark:border-dark-700">
      <!-- Tabs -->
      <div class="flex border-b border-slate-200 dark:border-dark-700 px-4">
        <button v-for="t in tabs" :key="t.id" @click="activeTab = t.id"
          class="px-5 py-3 text-sm font-bold border-b-2 -mb-px transition-colors flex items-center gap-2"
          :class="activeTab === t.id ? 'border-primary-600 text-primary-600' : 'border-transparent text-slate-500 hover:text-slate-700 dark:text-slate-400'">
          {{ t.label }}
          <span v-if="t.id === 'batch' && batchItems.length" class="px-1.5 py-0.5 text-[10px] bg-violet-100 text-violet-700 rounded-full">{{ batchItems.length }}</span>
          <span v-if="t.id === 'serial' && serialItems.length" class="px-1.5 py-0.5 text-[10px] bg-sky-100 text-sky-700 rounded-full">{{ serialItems.length }}</span>
        </button>
      </div>

      <!-- Tab DETAIL -->
      <div v-if="activeTab === 'detail'" class="p-4">
          <div class="flex items-center justify-between mb-3">
              <h3 class="font-bold text-slate-800 dark:text-white flex items-center gap-2">
                Daftar Barang Dikirim
                <span class="px-2 py-0.5 rounded-full bg-slate-100 dark:bg-dark-700 text-xs text-slate-500 font-medium">{{ form.items.length }}</span>
              </h3>
              <button v-if="!form.customer_id || !form.gudang_id" disabled class="px-3 py-1.5 text-slate-400 bg-slate-100 dark:bg-dark-700 rounded-lg text-sm font-semibold flex items-center gap-1 cursor-not-allowed">
                 <Plus class="w-4 h-4" /> Tambah Manual
                 <span class="ml-2 text-orange-500 text-xs font-normal">Pilih Pelanggan & Gudang dahulu</span>
              </button>
              <button v-else @click="openItemModal()" class="px-3 py-1.5 bg-primary-50 hover:bg-primary-100 dark:bg-primary-900/20 dark:hover:bg-primary-900/40 text-primary-600 dark:text-primary-400 rounded-lg text-sm font-semibold flex items-center gap-1 transition-colors">
                <Plus class="w-4 h-4" /> Tambah Manual
              </button>
          </div>
          <div class="overflow-x-auto border border-slate-200 dark:border-dark-700 rounded-lg">
            <table class="w-full text-sm text-left border-collapse">
              <thead class="bg-slate-50 dark:bg-dark-900 border-b border-slate-200 dark:border-dark-700 text-xs uppercase text-slate-500 font-semibold">
                <tr>
                  <th class="px-3 py-2 text-center w-10">No</th>
                  <th class="px-3 py-2 min-w-[200px]">Barang</th>
                  <th class="px-3 py-2 min-w-[150px]">Asal SO</th>
                  <th class="px-3 py-2 text-right">Qty Kirim</th>
                  <th class="px-3 py-2 text-center">Satuan</th>
                  <th class="px-3 py-2 text-center">Stok Sisa</th>
                  <th class="px-3 py-2 text-center">Batch/SN</th>
                  <th class="px-3 py-2 min-w-[150px]">Catatan</th>
                  <th class="px-3 py-2 text-center w-16">Aksi</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-slate-100 dark:divide-dark-700">
                <tr v-for="(item, i) in form.items" :key="i" class="hover:bg-slate-50 dark:hover:bg-dark-700/50 transition-colors">
                  <td class="px-3 py-2 text-center font-mono text-slate-400">{{ i+1 }}</td>
                  <td class="px-3 py-2">
                    <div class="font-bold text-slate-800 dark:text-white">{{ item.produk_nama || item.produk_kode }}</div>
                    <div class="flex items-center gap-2 mt-0.5">
                        <span class="text-xs text-slate-500">{{ item.produk_kode }}</span>
                    </div>
                  </td>
                  <td class="px-3 py-2">
                    <div v-if="item.so_nomor" class="flex flex-col gap-0.5">
                        <span class="text-xs font-semibold text-primary-600 dark:text-primary-400 font-mono">{{ item.so_nomor }}</span>
                        <span class="text-[10px] text-slate-400">ID Detail: #{{ item.so_item_id }}</span>
                    </div>
                    <span v-else class="text-slate-300">Ã¢â‚¬â€</span>
                  </td>
                  <td class="px-3 py-2 text-right">
                    <input v-model.number="item.qty_kirim" type="number" step="0.01" min="0" class="w-24 px-2 py-1 border border-slate-300 dark:border-dark-600 rounded bg-transparent dark:text-white text-right font-mono text-sm outline-none focus:ring-1 focus:ring-primary-500">
                  </td>
                  <td class="px-3 py-2 text-center text-slate-600 dark:text-slate-400">{{ item.satuan_kode || 'PCS' }}</td>
                  <td class="px-3 py-2 text-center font-mono text-slate-500">{{ fmt(item.stok_tersedia) }}</td>
                  <td class="px-3 py-2 text-center">
                    <button v-if="item.use_batch==1" @click="fetchAvailableBatchesAndOpen(item, i)" class="text-[10px] px-1.5 py-0.5 bg-violet-600 hover:bg-violet-700 text-white rounded font-semibold transition-colors">
                      PILIH BATCH
                    </button>
                    <button v-else-if="item.use_serial==1" @click="fetchAvailableBatchesAndOpen(item, i)" class="text-[10px] px-1.5 py-0.5 bg-sky-600 hover:bg-sky-700 text-white rounded font-semibold transition-colors">
                      PILIH SERIAL
                    </button>
                    <span v-else class="text-slate-300">Ã¢â‚¬â€</span>
                  </td>
                  <td class="px-3 py-2 text-slate-500 text-xs">
                    <input v-model="item.catatan" type="text" placeholder="Catatan" class="w-full px-2 py-1 border border-slate-200 dark:border-dark-700 bg-transparent rounded dark:text-white outline-none">
                  </td>
                  <td class="px-3 py-2 text-center">
                    <div class="flex items-center justify-center gap-1">
                      <button @click="removeItem(i)" class="text-red-500 hover:bg-red-50 dark:hover:bg-red-900/20 p-1.5 rounded-lg transition-colors"><Trash2 class="w-4 h-4" /></button>
                    </div>
                  </td>
                </tr>
                <tr v-if="form.items.length === 0">
                  <td colspan="8" class="px-4 py-8 text-center text-slate-400">Belum ada barang. Klik Tambah Manual atau Tarik dari SO.</td>
                </tr>
              </tbody>
            </table>
          </div>
      </div>

      <!-- Tab PENGIRIMAN -->
      <div v-if="activeTab === 'pengiriman'" class="p-6">
          <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
              <!-- Left side: Inputs -->
              <div class="flex flex-col gap-4">
                  <h3 class="font-bold text-slate-800 dark:text-white flex items-center gap-2 mb-2">
                     <Package class="w-5 h-5 text-primary-500" /> Informasi Kurir & Alamat
                  </h3>
                  
                  <div>
                      <label class="block text-sm font-medium text-slate-600 dark:text-slate-400 mb-1">Siapa yang mengirim / Kurir / Driver</label>
                      <input v-model="form.pengirim_nama" type="text" class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-dark-600 bg-white dark:bg-dark-900 focus:ring-2 focus:ring-primary-500 outline-none transition-colors dark:text-white" placeholder="Contoh: Budi (Armada Sendiri) / JNE">
                  </div>

                  <div class="relative relative-container-for-suggestions">
                      <label class="block text-sm font-medium text-slate-600 dark:text-slate-400 mb-1">Alamat Pengiriman (Otomatis Lengkap)</label>
                      <textarea v-model="form.alamat_pengiriman" @input="handleAddressInput" @focus="showSuggestions = true" rows="4" class="w-full px-3 py-2 rounded-lg border border-slate-300 dark:border-dark-600 bg-white dark:bg-dark-900 focus:ring-2 focus:ring-primary-500 outline-none transition-colors dark:text-white resize-none" placeholder="Masukkan sebagian alamat lalu tunggu saran pencarian... (contoh: Ubud, Bali)"></textarea>
                      
                      <!-- Suggestions Dropdown -->
                      <ul v-if="showSuggestions && addressSuggestions.length > 0" class="absolute z-[9999999] w-full mt-1 bg-white dark:bg-dark-800 border border-slate-200 dark:border-dark-700 rounded-lg shadow-xl max-h-56 overflow-y-auto">
                          <li v-for="(suggestion, i) in addressSuggestions" :key="i" @click="selectAddressSuggestion(suggestion)" class="px-3 py-2.5 text-sm text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-dark-700 cursor-pointer flex items-start gap-2 border-b border-slate-100 dark:border-dark-700 last:border-0 hover:text-primary-600 transition-colors">
                              <FileSearch class="w-4 h-4 mt-0.5 text-slate-400 shrink-0" />
                              <div class="flex flex-col">
                                 <span class="font-bold">{{ String(suggestion.display_name).split(',')[0] }}</span>
                                 <span class="text-xs text-slate-500">{{ String(suggestion.display_name).substring(String(suggestion.display_name).indexOf(',') + 1).trim() }}</span>
                              </div>
                          </li>
                      </ul>
                  </div>
              </div>

              <!-- Right side: Map -->
              <div class="flex flex-col gap-4">
                  <h3 class="font-bold text-slate-800 dark:text-white flex items-center gap-2 mb-2">
                     <FileSearch class="w-5 h-5 text-green-500" /> Lokasi Peta
                  </h3>
                  <div class="w-full h-full min-h-[350px] rounded-xl overflow-hidden border border-slate-200 dark:border-dark-700 shadow-sm relative">
                      <!-- Direction mode url -->
                      <iframe 
                          :src="mapUrl" 
                          width="100%" 
                          height="100%" 
                          style="border:0;" 
                          allowfullscreen="" 
                          loading="lazy" 
                          referrerpolicy="no-referrer-when-downgrade">
                      </iframe>
                      <div class="absolute bottom-3 left-3 right-3 bg-white/90 dark:bg-dark-900/90 backdrop-blur-sm p-3 rounded-lg border border-slate-200 dark:border-dark-700 shadow-lg text-xs flex items-center justify-between">
                          <div>
                              <div class="font-bold text-slate-800 dark:text-white">Estimasi Rute</div>
                              <div class="text-slate-500 max-w-[200px] truncate" :title="form.alamat_pengiriman || 'Pusat (Bung Tomo)'">Ke: {{ form.alamat_pengiriman || 'Pusat (Bung Tomo)' }}</div>
                          </div>
                      </div>
                  </div>
              </div>
          </div>
      </div>

      <!-- Tab BATCH -->
      <div v-if="activeTab === 'batch'" class="p-4">
        <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-dark-700">
          <table class="w-full text-sm border-collapse min-w-[700px]">
             <!-- Same setup as GRN -->
             <thead class="bg-slate-50 dark:bg-dark-900 text-xs text-slate-500 uppercase font-semibold border-b border-slate-200 dark:border-dark-700">
                <tr>
                   <th class="px-3 py-2">Barang</th>
                   <th class="px-3 py-2">No Batch</th>
                   <th class="px-3 py-2 text-right">Qty Out</th>
                   <th class="px-3 py-2">Tgl Expired</th>
                </tr>
             </thead>
             <tbody class="divide-y divide-slate-100 dark:divide-dark-700">
                <template v-for="item in batchItems" :key="item.idx">
                  <tr v-for="(b, bi) in item.batches" :key="bi" class="hover:bg-slate-50 dark:hover:bg-dark-700/40">
                     <td class="px-3 py-2 text-xs">
                        <div v-if="bi===0" class="font-bold dark:text-white">{{ item.produk_nama }}</div>
                        <div v-if="bi===0" class="text-slate-500">{{ item.produk_kode }}</div>
                     </td>
                     <td class="px-3 py-2 font-mono text-xs text-violet-700 dark:text-violet-400 font-semibold">{{ b.batch_no }}</td>
                     <td class="px-3 py-2 text-right font-mono text-xs font-bold">{{ b.qty_out }}</td>
                     <td class="px-3 py-2 text-xs text-slate-500">{{ b.tgl_expired || '-' }}</td>
                  </tr>
                </template>
                <tr v-if="!batchItems.length"><td colspan="4" class="py-10 text-center text-slate-400 text-sm">Belum ada data batch yang dipilih</td></tr>
             </tbody>
          </table>
        </div>
      </div>

      <!-- Tab SERIAL -->
      <div v-if="activeTab === 'serial'" class="p-4">
         <div class="overflow-x-auto rounded-xl border border-slate-200 dark:border-dark-700">
          <table class="w-full text-sm border-collapse min-w-[700px]">
             <thead class="bg-slate-50 dark:bg-dark-900 text-xs text-slate-500 uppercase font-semibold border-b border-slate-200 dark:border-dark-700">
                <tr>
                   <th class="px-3 py-2">Barang</th>
                   <th class="px-3 py-2">No Serial</th>
                   <th class="px-3 py-2 text-right">Qty Out</th>
                </tr>
             </thead>
             <tbody class="divide-y divide-slate-100 dark:divide-dark-700">
                <template v-for="item in serialItems" :key="item.idx">
                  <tr v-for="(b, bi) in item.batches" :key="bi" class="hover:bg-slate-50 dark:hover:bg-dark-700/40">
                     <td class="px-3 py-2 text-xs">
                        <div v-if="bi===0" class="font-bold dark:text-white">{{ item.produk_nama }}</div>
                        <div v-if="bi===0" class="text-slate-500">{{ item.produk_kode }}</div>
                     </td>
                     <td class="px-3 py-2 font-mono text-xs text-sky-700 dark:text-sky-400 font-semibold">{{ b.batch_no }}</td>
                     <td class="px-3 py-2 text-right font-mono text-xs font-bold">{{ b.qty_out }}</td>
                  </tr>
                </template>
                <tr v-if="!serialItems.length"><td colspan="3" class="py-10 text-center text-slate-400 text-sm">Belum ada data serial yang dipilih</td></tr>
             </tbody>
          </table>
        </div>
      </div>

    </div>

    <!-- ITEM MODAL (Tambah Manual) -->
    <div v-if="showItemModal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
      <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm" @click="closeItemModal"></div>
      <div class="relative bg-white dark:bg-dark-800 w-full max-w-2xl rounded-2xl shadow-xl border border-slate-200 dark:border-dark-700 max-h-[90vh] flex flex-col animate-scale-up">
        <div class="flex items-center justify-between p-4 border-b border-slate-100 dark:border-dark-700">
          <h3 class="font-bold text-lg flex items-center gap-2">
            <Package class="w-5 h-5 text-primary-500" /> Tambah Barang Manual
          </h3>
          <button @click="closeItemModal" class="text-slate-400 hover:text-slate-600 dark:hover:text-white p-1 rounded-lg hover:bg-slate-100 dark:hover:bg-dark-700 transition-colors">
            <X class="w-5 h-5" />
          </button>
        </div>
        <div class="p-5 overflow-y-auto space-y-4 flex-1">
          <!-- Barang -->
          <div class="grid grid-cols-[130px_1fr] items-center gap-2">
            <label class="text-sm font-medium text-slate-600 dark:text-slate-400 text-right"><span class="text-red-500">*</span> Barang</label>
            <SearchableSelect v-model="itemForm.product_id" :options="products" valueKey="id" :searchKeys="['kode','name']" :formatFn="(o) => o ? `${o.kode} - ${o.name}` : ''" placeholder="Pilih Barang..." @change="onProductChange" />
          </div>
          <!-- Stok Tersedia -->
          <div class="grid grid-cols-[130px_1fr] items-center gap-2">
             <label class="text-sm font-medium text-slate-600 dark:text-slate-400 text-right">Stok Gudang</label>
             <input :value="fmt(itemForm.stok_tersedia)" readonly class="w-full px-3 py-1.5 rounded-lg border border-slate-200 dark:border-dark-700 bg-slate-50 dark:bg-dark-900/50 text-sm font-mono text-slate-600 dark:text-slate-400 outline-none">
          </div>
          <!-- Satuan -->
          <div class="grid grid-cols-[130px_1fr] items-center gap-2">
            <label class="text-sm font-medium text-slate-600 dark:text-slate-400 text-right">Satuan</label>
            <div class="flex gap-2">
               <input :value="itemForm.satuan_kode || 'PCS'" readonly class="w-24 px-3 py-1.5 rounded-lg border border-slate-200 dark:border-dark-700 bg-slate-50 dark:bg-dark-900/50 text-sm text-center font-bold text-slate-600 dark:text-slate-400 outline-none">
               <span class="flex items-center text-xs text-slate-400">Konv: {{ itemForm.konversi || 1 }}</span>
            </div>
          </div>
          <!-- Qty Kirim -->
          <div class="grid grid-cols-[130px_1fr] items-center gap-2">
            <label class="text-sm font-medium text-slate-600 dark:text-slate-400 text-right"><span class="text-red-500">*</span> Qty Kirim</label>
            <input v-model.number="itemForm.qty_kirim" type="number" step="0.01" min="0" class="w-full px-3 py-1.5 rounded-lg border border-primary-300 dark:border-primary-700/50 bg-primary-50 dark:bg-primary-900/10 focus:ring-2 focus:ring-primary-500/50 outline-none text-base font-bold font-mono text-primary-700 dark:text-primary-400 text-right transition-all">
          </div>
          <!-- Catatan -->
          <div class="grid grid-cols-[130px_1fr] gap-2">
            <label class="text-sm font-medium text-slate-600 dark:text-slate-400 text-right mt-1.5">Catatan</label>
            <textarea v-model="itemForm.catatan" rows="2" class="w-full px-3 py-1.5 rounded-lg border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white"></textarea>
          </div>
        </div>
        
        <div class="flex items-center justify-end gap-2 p-4 border-t border-slate-100 dark:border-dark-700 bg-slate-50 dark:bg-dark-900/50 rounded-b-2xl">
          <button @click="closeItemModal" class="px-4 py-2 text-sm font-bold text-slate-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-dark-700 rounded-lg transition-colors">Batal</button>
          <button @click="saveItem" class="px-4 py-2 text-sm font-bold text-white bg-primary-600 hover:bg-primary-500 rounded-lg shadow transition-colors flex items-center gap-2">
            <CheckCircle class="w-4 h-4" /> Simpan Item
          </button>
        </div>
      </div>
    </div>

    <!-- SO PICKER MODAL -->
    <div v-if="showSoPicker" class="fixed inset-0 z-50 flex items-center justify-center p-4">
      <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm" @click="showSoPicker = false"></div>
      <div class="relative bg-white dark:bg-dark-800 w-full max-w-3xl rounded-2xl shadow-xl border border-slate-200 dark:border-dark-700 flex flex-col animate-scale-up overflow-hidden max-h-[85vh]">
        <div class="flex items-center justify-between p-4 bg-slate-50 dark:bg-dark-900 border-b border-slate-200 dark:border-dark-700">
          <h3 class="font-bold flex items-center gap-2 text-slate-800 dark:text-white"><FileSearch class="w-5 h-5 text-primary-500" /> Pilih Sales Order (SO)</h3>
          <button @click="showSoPicker = false" class="text-slate-400 hover:bg-slate-200 dark:hover:bg-dark-700 p-1 rounded-lg"><X class="w-5 h-5" /></button>
        </div>
        <div class="p-4 border-b border-slate-100 dark:border-dark-700 space-y-3">
           <div class="flex items-center gap-2">
               <button @click="soMode = 'transaksi'" :class="soMode === 'transaksi' ? 'bg-primary-600 text-white' : 'bg-slate-100 text-slate-500 dark:bg-dark-700 dark:text-slate-400'" class="px-4 py-1.5 rounded-lg text-sm font-bold transition-colors">Per Transaksi</button>
               <button @click="soMode = 'detail'" :class="soMode === 'detail' ? 'bg-primary-600 text-white' : 'bg-slate-100 text-slate-500 dark:bg-dark-700 dark:text-slate-400'" class="px-4 py-1.5 rounded-lg text-sm font-bold transition-colors">Per Detail Barang</button>
           </div>
           <div class="relative">
              <Search class="absolute left-3 top-2.5 w-4 h-4 text-slate-400" />
              <input v-model="soSearch" type="text" placeholder="Cari SO Number / Nama pelanggan / Barang..." class="w-full pl-9 pr-3 py-2 bg-slate-50 dark:bg-dark-900 border border-slate-200 dark:border-dark-700 rounded-lg text-sm outline-none focus:ring-1 focus:ring-primary-500">
           </div>
        </div>
        <div class="overflow-y-auto flex-1 p-2">
           <table v-if="soMode === 'transaksi'" class="w-full text-sm text-left">
              <thead class="text-xs uppercase text-slate-500 sticky top-0 bg-white dark:bg-dark-800 border-b dark:border-dark-700">
                 <tr>
                    <th class="py-2 px-3">No SO</th>
                    <th class="py-2 px-3">Tanggal</th>
                    <th class="py-2 px-3">Pelanggan</th>
                    <th class="py-2 px-3 text-center">Aksi</th>
                 </tr>
              </thead>
              <tbody class="divide-y divide-slate-100 dark:divide-dark-700">
                 <tr v-for="so in filteredSoList" :key="so.id" class="hover:bg-slate-50 dark:hover:bg-dark-700">
                    <td class="py-2 px-3 font-mono font-bold text-primary-600">{{ so.nomor_so }}</td>
                    <td class="py-2 px-3 whitespace-nowrap">{{ so.tgl_so }}</td>
                    <td class="py-2 px-3 font-medium">{{ so.customer_nama }}</td>
                    <td class="py-2 px-3 text-center">
                       <button @click="selectSo(so)" class="px-3 py-1 bg-primary-100 dark:bg-primary-900/30 text-primary-600 dark:text-primary-400 font-bold rounded hover:bg-primary-200 transition-colors text-xs">Tarik SO</button>
                    </td>
                 </tr>
                 <tr v-if="filteredSoList.length===0"><td colspan="4" class="text-center py-4 text-slate-400">Tidak ada SO yang siap dikirim.</td></tr>
              </tbody>
           </table>
           
           <div v-else class="flex flex-col h-full">
               <div class="overflow-y-auto flex-1">
                   <table class="w-full text-sm text-left">
                      <thead class="text-xs uppercase text-slate-500 sticky top-0 bg-white dark:bg-dark-800 border-b dark:border-dark-700">
                         <tr>
                            <th class="py-2 px-3 w-10 text-center">
                                <input type="checkbox" @change="toggleAllSoItems($event)" :checked="isAllSoItemsSelected" class="w-4 h-4 rounded border-slate-300 text-primary-600 focus:ring-primary-500 cursor-pointer">
                            </th>
                            <th class="py-2 px-3">No SO / Plg</th>
                            <th class="py-2 px-3">Barang</th>
                            <th class="py-2 px-3 text-right">Sisa Kirim</th>
                         </tr>
                      </thead>
                      <tbody class="divide-y divide-slate-100 dark:divide-dark-700">
                         <tr v-for="so in filteredSoItemList" :key="so.id" class="hover:bg-slate-50 dark:hover:bg-dark-700 cursor-pointer" @click="toggleSoItemSelection(so.id)">
                            <td class="py-2 px-3 text-center" @click.stop>
                                <input type="checkbox" :value="so.id" v-model="selectedSoItemIds" class="w-4 h-4 rounded border-slate-300 text-primary-600 focus:ring-primary-500 cursor-pointer">
                            </td>
                            <td class="py-2 px-3 font-mono font-bold text-primary-600">
                                {{ so.nomor_so }}<br/>
                                <span class="text-[10px] text-slate-400 font-sans font-normal">{{ so.customer_nama }}</span>
                            </td>
                            <td class="py-2 px-3 max-w-[200px] truncate">
                                <div class="font-bold whitespace-normal">{{ so.produk_nama }}</div>
                                <div class="text-[10px] text-slate-400">{{ so.produk_kode }}</div>
                            </td>
                            <td class="py-2 px-3 text-right font-mono font-bold">{{ parseFloat(so.qty_pesan||0) - parseFloat(so.qty_dikirim||0) }} <span class="text-[10px] text-slate-500">{{ so.satuan_kode }}</span></td>
                         </tr>
                         <tr v-if="filteredSoItemList.length===0"><td colspan="4" class="text-center py-4 text-slate-400">Tidak ada item SO siap kirim.</td></tr>
                      </tbody>
                   </table>
               </div>
               <div class="mt-2 pt-2 border-t border-slate-200 dark:border-dark-700 flex justify-between items-center">
                   <div class="text-sm font-bold text-slate-600 dark:text-slate-400">
                       Terpilih: <span class="text-primary-600">{{ selectedSoItemIds.length }}</span> item
                   </div>
                   <button @click="pullSelectedSoItems" :disabled="selectedSoItemIds.length === 0" class="px-4 py-2 bg-primary-600 hover:bg-primary-500 text-white font-bold rounded-lg shadow transition-colors disabled:opacity-50 disabled:cursor-not-allowed text-sm">
                       Tarik Terpilih
                   </button>
               </div>
           </div>
        </div>
      </div>
    </div>
    
    <!-- BATCH/SERIAL PICKER MODAL -->
    <div v-if="showBatchModal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
      <div class="absolute inset-0 bg-slate-900/50 backdrop-blur-sm" @click="showBatchModal = false"></div>
      <div class="relative bg-white dark:bg-dark-800 w-full max-w-4xl rounded-2xl shadow-xl border border-slate-200 dark:border-dark-700 flex flex-col animate-scale-up overflow-hidden max-h-[85vh]">
        <div class="flex items-center justify-between p-4 bg-slate-50 dark:bg-dark-900 border-b border-slate-200 dark:border-dark-700">
          <h3 class="font-bold flex items-center gap-2 text-slate-800 dark:text-white">
             <Layers class="w-5 h-5 text-violet-500" v-if="activeBatchItem?.use_batch==1" />
             <Barcode class="w-5 h-5 text-sky-500" v-else />
             Pilih {{ activeBatchItem?.use_batch==1 ? 'Batch' : 'Serial' }} untuk dikeluarkan
          </h3>
          <button @click="showBatchModal = false" class="text-slate-400 p-1 rounded-lg hover:bg-slate-200 dark:hover:bg-dark-700"><X class="w-5 h-5"/></button>
        </div>
        <div class="p-4 border-b border-slate-100 dark:border-dark-700 bg-slate-50 dark:bg-dark-900/50">
           <div class="flex items-center gap-4 text-sm">
              <div><span class="text-slate-500 block text-xs">Barang</span><span class="font-bold dark:text-white">{{ activeBatchItem?.produk_kode }} - {{ activeBatchItem?.produk_nama }}</span></div>
              <div><span class="text-slate-500 block text-xs">Target Qty Keluar</span><span class="font-bold text-primary-600 font-mono text-lg">{{ activeBatchItem?.qty_kirim }}</span></div>
              <div>
                 <span class="text-slate-500 block text-xs">Telah Terpilih</span>
                 <span class="font-bold font-mono text-lg" :class="totalSelectedBatchQty === activeBatchItem?.qty_kirim ? 'text-emerald-500' : 'text-orange-500'">{{ totalSelectedBatchQty }}</span>
              </div>
           </div>
        </div>
        <div class="overflow-y-auto flex-1 p-0">
           <table class="w-full text-sm text-left">
              <thead class="bg-slate-50 dark:bg-dark-900 text-xs text-slate-500 uppercase font-semibold sticky top-0 border-b border-slate-200 dark:border-dark-700">
                 <tr>
                    <th class="px-3 py-2">{{ activeBatchItem?.use_batch==1 ? 'No Batch' : 'No Serial' }}</th>
                    <th class="px-3 py-2 text-right">Stok di Gudang</th>
                    <th class="px-3 py-2">Tgl Expired</th>
                    <th class="px-3 py-2 text-right w-40">Keluarkan (Qty)</th>
                 </tr>
              </thead>
              <tbody class="divide-y divide-slate-100 dark:divide-dark-700">
                 <tr v-for="(b, idx) in availableBatches" :key="idx" class="hover:bg-slate-50 dark:hover:bg-dark-700">
                    <td class="px-3 py-2 font-mono font-bold" :class="activeBatchItem?.use_batch==1 ? 'text-violet-600' : 'text-sky-600'">{{ b.batch_no }}</td>
                    <td class="px-3 py-2 font-mono text-right font-bold text-slate-600 dark:text-slate-300">{{ b.qty_sisa }}</td>
                    <td class="px-3 py-2 text-slate-500">{{ b.tgl_expired || '-' }}</td>
                    <td class="px-3 py-2 text-right">
                       <input type="number" v-model.number="b.qty_out" min="0" :max="b.qty_sisa" class="w-full px-2 py-1 text-right border border-primary-300 dark:border-primary-700 rounded bg-primary-50 dark:bg-primary-900/10 text-primary-700 dark:text-primary-400 font-mono font-bold outline-none focus:ring-1 focus:ring-primary-500" placeholder="0">
                    </td>
                 </tr>
                 <tr v-if="!availableBatches.length"><td colspan="4" class="p-8 text-center text-slate-400">Tidak ada batch/serial tersedia.</td></tr>
              </tbody>
           </table>
        </div>
        <div class="p-4 border-t border-slate-100 dark:border-dark-700 flex justify-end gap-2 bg-slate-50 dark:bg-dark-900/50">
           <button @click="showBatchModal = false" class="px-4 py-2 font-bold text-slate-500">Batal</button>
           <button @click="applyBatchSelection" :disabled="totalSelectedBatchQty !== activeBatchItem?.qty_kirim" class="px-4 py-2 bg-primary-600 hover:bg-primary-500 text-white font-bold rounded-lg shadow disabled:opacity-50 disabled:cursor-not-allowed transition-colors">
              Terapkan Pilihan
           </button>
        </div>
      </div>
    </div>

  </div>
</template>

<script setup>
const { withApi } = useAppPath()
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import {
  ArrowLeft, CheckCircle, XCircle, Plus, Trash2, X, RotateCcw,
  Search, Package, FileSearch, Edit2, Layers, Barcode
} from 'lucide-vue-next'
import Swal from 'sweetalert2'

const route  = useRoute()
const router = useRouter()
const isEdit  = computed(() => !!route.query.id)
const submitting = ref(false)
const autoNomor = ref(true)

const tabs = [
  { id: 'detail', label: 'Detail Barang' },
  { id: 'pengiriman', label: 'Pengiriman' },
  { id: 'batch', label: 'Batch' },
  { id: 'serial', label: 'Serial' }
]
const activeTab = ref('detail')

const isLocal = typeof window !== 'undefined' && window.location.hostname === 'localhost'
const port = typeof window !== 'undefined' ? window.location.port : ''
const apiBase = (isLocal && port === '3000') ? 'http://localhost/Zynero_Vue/api-php' : withApi('')

const customers = ref([])
const branches  = ref([])
const gudangs   = ref([])
const products  = ref([])
const stockInfo = ref({})

const defaultForm = () => ({
  id: '',
  nomor_do: '',
  tgl_do: new Date().toISOString().slice(0, 10),
  customer_id: '',
  customer_nama: '',
  branch_id: '',
  gudang_id: '',
  uraian: 'Delivery Order',
  status: 'draft',
  catatan: '',
  alamat_pengiriman: '',
  pengirim_nama: '',
  ref_so_id: '',
  items: []
})
const form = ref(defaultForm())
const refSoNomor = ref('')

const mapUrl = computed(() => {
    const origin = "Jl. Bung Tomo No.27, Pemecutan Kaja, Kec. Denpasar Utara, Kota Denpasar, Bali"
    if (form.value.alamat_pengiriman && form.value.alamat_pengiriman.trim().length > 3) {
        // Output directions map (saddr to daddr)
        return `https://maps.google.com/maps?saddr=${encodeURIComponent(origin)}&daddr=${encodeURIComponent(form.value.alamat_pengiriman.trim())}&t=&z=12&ie=UTF8&iwloc=&output=embed`
    }
    // Output single location
    return `https://maps.google.com/maps?q=${encodeURIComponent(origin)}&t=&z=13&ie=UTF8&iwloc=&output=embed`
})

const addressSuggestions = ref([])
const showSuggestions = ref(false)
let addressTimeout = null

const handleAddressInput = () => {
    if (!form.value.alamat_pengiriman || form.value.alamat_pengiriman.trim().length < 5) {
        addressSuggestions.value = []
        return
    }
    clearTimeout(addressTimeout)
    addressTimeout = setTimeout(async () => {
        try {
            const res = await fetch(`https://nominatim.openstreetmap.org/search?format=json&q=${encodeURIComponent(form.value.alamat_pengiriman)}&limit=5&countrycodes=id`)
            if (res.ok) {
                const data = await res.json()
                addressSuggestions.value = data
                showSuggestions.value = true
            }
        } catch (e) {
            console.error("Geocoding error", e)
        }
    }, 800)
}

const selectAddressSuggestion = (suggestion) => {
    form.value.alamat_pengiriman = suggestion.display_name
    showSuggestions.value = false
}

const closeSuggestions = (e) => {
    if(!e.target.closest('.relative-container-for-suggestions')) {
        showSuggestions.value = false
    }
}

const soList = ref([])
const soItemList = ref([])
const showSoPicker = ref(false)
const soSearch = ref('')
const soMode = ref('transaksi')

// Computed per item format for Batch/Serial tabs
const batchItems = computed(() => {
  return form.value.items
    .map((item, idx) => ({ ...item, idx }))
    .filter(i => i.use_batch == 1 && i.batches && i.batches.length > 0)
    .map(i => ({ ...i, batches: i.batches.filter(b => b.qty_out > 0) }))
})

const serialItems = computed(() => {
  return form.value.items
    .map((item, idx) => ({ ...item, idx }))
    .filter(i => i.use_serial == 1 && i.batches && i.batches.length > 0)
    .map(i => ({ ...i, batches: i.batches.filter(b => b.qty_out > 0) }))
})

// -- Item Modal (Manual) --
const showItemModal = ref(false)
const itemForm = ref({})

// -- Batch Modal --
const showBatchModal = ref(false)
const availableBatches = ref([])
const activeBatchItemIndex = ref(-1)
const activeBatchItem = computed(() => form.value.items[activeBatchItemIndex.value] || null)

const totalSelectedBatchQty = computed(() => {
    return availableBatches.value.reduce((sum, b) => sum + (parseFloat(b.qty_out) || 0), 0)
})

const fmt = (v) => new Intl.NumberFormat('id-ID').format(v || 0)

const statusMap = {
  draft:        { label: 'Draft',        cls: 'bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-300' },
  need_approve: { label: 'Need Approve', cls: 'bg-amber-100 dark:bg-amber-900/30 text-amber-700 dark:text-amber-400' },
  approved:     { label: 'Approved',     cls: 'bg-emerald-100 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-400' },
  partial_dr:   { label: 'Partial DR',   cls: 'bg-sky-100 dark:bg-sky-900/30 text-sky-700 dark:text-sky-400' },
  completed:    { label: 'Completed',    cls: 'bg-blue-100 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400' },
  void:         { label: 'Void',         cls: 'bg-red-100 dark:bg-red-900/30 text-red-600 dark:text-red-400' },
}

const statusLabel = (s) => statusMap[s]?.label ?? s
const statusClass = (s) => statusMap[s]?.cls ?? ''

// -- SO Picker --
const filteredSoList = computed(() => {
  if (!soSearch.value) return soList.value
  const q = soSearch.value.toLowerCase()
  return soList.value.filter(s => (s.nomor_so||'').toLowerCase().includes(q) || (s.customer_nama||'').toLowerCase().includes(q))
})

const filteredSoItemList = computed(() => {
  if (!soSearch.value) return soItemList.value
  const q = soSearch.value.toLowerCase()
  return soItemList.value.filter(s => 
      (s.nomor_so||'').toLowerCase().includes(q) || 
      (s.customer_nama||'').toLowerCase().includes(q) ||
      (s.produk_nama||'').toLowerCase().includes(q) ||
      (s.produk_kode||'').toLowerCase().includes(q)
  )
})

const openSoModal = async () => {
    selectedSoItemIds.value = []
    try {
        const [res1, res2] = await Promise.all([
            fetch(`${apiBase}/delivery_order.php?action=so_list`),
            fetch(`${apiBase}/delivery_order.php?action=so_list_items`)
        ])
        if(res1.ok) soList.value = await res1.json()
        if(res2.ok) soItemList.value = await res2.json()
        showSoPicker.value = true
    } catch(e) {}
}

const selectSo = async (so) => {
    try {
        const res = await fetch(`${apiBase}/sales_order.php?id=${so.id}`)
        if(res.ok) {
            const data = await res.json()
            if(data) {
                form.value.customer_id = data.customer_id
                form.value.customer_nama = data.customer_nama
                form.value.branch_id = data.branch_id
                form.value.gudang_id = data.gudang_id
                form.value.ref_so_id = data.id
                refSoNomor.value = data.nomor_so
                
                // Map SO items to DO items
                form.value.items = (data.items || []).map(i => {
                    const prodInfo = products.value.find(p => p.id == i.product_id)
                    return {
                        so_item_id: i.id,
                        product_id: i.product_id,
                        produk_kode: i.produk_kode,
                        produk_nama: i.produk_nama,
                        satuan_id: i.satuan_id,
                        satuan_kode: i.satuan_kode,
                        so_nomor: data.nomor_so,
                        konversi: parseFloat(i.konversi || 1),
                        qty_kirim: parseFloat(i.qty_pesan || 0) - parseFloat(i.qty_dikirim || 0), // Remaining qty
                        stok_tersedia: 0,
                        use_batch: prodInfo?.is_batch ? 1 : 0,
                        use_serial: prodInfo?.is_serial ? 1 : 0,
                        catatan: i.catatan || '',
                        batches: []
                    }
                }).filter(i => i.qty_kirim > 0)
                console.log("Mapped DO items:", form.value.items);

                // Trigger stock fetch for items
                if(form.value.gudang_id) {
                    await fetchStockBalances(form.value.gudang_id)
                }
            }
        }
        showSoPicker.value = false
    } catch(e) {
        console.error("Error pulling SO:", e);
        Swal.fire('Error', 'Gagal menarik data SO: ' + e.message, 'error');
    }
}

const selectedSoItemIds = ref([])

const isAllSoItemsSelected = computed(() => {
    return filteredSoItemList.value.length > 0 && selectedSoItemIds.value.length === filteredSoItemList.value.length
})

const toggleAllSoItems = (e) => {
    if (e.target.checked) {
        selectedSoItemIds.value = filteredSoItemList.value.map(s => s.id)
    } else {
        selectedSoItemIds.value = []
    }
}

const toggleSoItemSelection = (id) => {
    const idx = selectedSoItemIds.value.indexOf(id)
    if (idx > -1) {
        selectedSoItemIds.value.splice(idx, 1)
    } else {
        selectedSoItemIds.value.push(id)
    }
}

const pullSelectedSoItems = async () => {
    if (selectedSoItemIds.value.length === 0) return

    const selectedItems = soItemList.value.filter(s => selectedSoItemIds.value.includes(s.id))
    const uniqueCustomerIds = [...new Set(selectedItems.map(i => i.customer_id))]
    if (uniqueCustomerIds.length > 1) {
        return Swal.fire('Oops', 'Mohon pilih detail barang dari pelanggan yang sama.', 'warning')
    }

    const uniqueSoIds = [...new Set(selectedItems.map(i => i.so_id))]
    try {
        let addedCount = 0
        let firstSoData = null
        const loadedSoRefs = new Set(refSoNomor.value ? refSoNomor.value.split(', ') : [])
        let currentRefSoId = form.value.ref_so_id // to be overridden if multiple

        if (form.value.ref_so_id && uniqueCustomerIds[0] != form.value.customer_id) {
            const r = await Swal.fire({ title: 'Ganti Pelanggan?', text: 'Item dari SO pelanggan sebelumnya akan dihapus dari grid', icon: 'warning', showCancelButton: true })
            if (!r.isConfirmed) return
            form.value.items = []
            loadedSoRefs.clear()
            currentRefSoId = ''
        }

        // Fetch each SO data
        for (const soId of uniqueSoIds) {
            const res = await fetch(`${apiBase}/sales_order.php?id=${soId}`)
            if (res.ok) {
                const data = await res.json()
                if (data) {
                    if (!firstSoData) firstSoData = data
                    loadedSoRefs.add(data.nomor_so)
                    currentRefSoId = data.id // just keep the last one or comma

                    selectedSoItemIds.value.forEach(reqItemId => {
                        const i = data.items.find(it => it.id == reqItemId)
                        if (i) {
                            const prodInfo = products.value.find(p => p.id == i.product_id)
                            const qty_kirim = parseFloat(i.qty_pesan || 0) - parseFloat(i.qty_dikirim || 0)
                            
                            if (qty_kirim > 0) {
                                const existingIdx = form.value.items.findIndex(existing => existing.so_item_id === i.id)
                                if (existingIdx === -1) {
                                    form.value.items.push({
                                        so_item_id: i.id,
                                        product_id: i.product_id,
                                        produk_kode: i.produk_kode,
                                        produk_nama: i.produk_nama,
                                        satuan_id: i.satuan_id,
                                        satuan_kode: i.satuan_kode,
                                        so_nomor: data.nomor_so,
                                        konversi: parseFloat(i.konversi || 1),
                                        qty_kirim,
                                        stok_tersedia: stockInfo.value[i.product_id] || 0,
                                        use_batch: prodInfo?.is_batch ? 1 : 0,
                                        use_serial: prodInfo?.is_serial ? 1 : 0,
                                        catatan: i.catatan || '',
                                        batches: []
                                    })
                                    addedCount++
                                }
                            }
                        }
                    })
                }
            }
        }

        if (firstSoData) {
            // Apply main header from the first matched SO if form is somewhat empty
            if (!form.value.customer_id || form.value.items.length === addedCount) {
                form.value.customer_id = firstSoData.customer_id
                form.value.customer_nama = firstSoData.customer_nama
                form.value.branch_id = firstSoData.branch_id
                form.value.gudang_id = firstSoData.gudang_id
            }
            form.value.ref_so_id = currentRefSoId
            refSoNomor.value = Array.from(loadedSoRefs).join(', ')
            
            if (addedCount > 0) {
                Swal.fire({icon: 'success', title: `${addedCount} item ditarik`, timer: 1200, showConfirmButton: false, toast: true, position: 'top-end' })
            } else {
                Swal.fire({ title: 'Info', text: 'Semua item yang Anda pilih sudah terdaftar di form DO.', icon: 'info', timer: 1500, showConfirmButton: false, toast: true, position: 'top-end'})
            }

            if(form.value.gudang_id) {
                await fetchStockBalances(form.value.gudang_id)
            }
        }
        
        showSoPicker.value = false
        selectedSoItemIds.value = [] // clear selection
    } catch(e) {
        console.error("Error pulling multiple SO Items:", e);
        Swal.fire('Error', 'Gagal menarik data detail SO: ' + e.message, 'error');
    }
}

const clearSoRef = () => {
    form.value.ref_so_id = ''
    refSoNomor.value = ''
}

// -- Stock Info --
const fetchStockBalances = async (gid) => {
  if(!gid) return
  try {
    const res = await fetch(`${apiBase}/stock.php?action=balances&gudang_id=${gid}`)
    if (res.ok) {
        const data = await res.json()
        const dict = {}
        data.forEach(d => { dict[d.product_id] = parseFloat(d.qty) || 0 })
        stockInfo.value = dict
    }
    // Update known items
    form.value.items.forEach(it => {
        it.stok_tersedia = stockInfo.value[it.product_id] || 0
    })
  } catch(e) {}
}

// -- Actions --
const onAutoNomorChange = async () => {
  if (autoNomor.value) {
      try {
        const res = await fetch(`${apiBase}/delivery_order.php?action=autonumber`)
        if(res.ok) {
            const d = await res.json()
            if(d.nomor_do) form.value.nomor_do = d.nomor_do
        }
      } catch(e) {}
  } else {
      if(!isEdit.value) form.value.nomor_do = ''
  }
}

// -- Manual Item --
const openItemModal = () => {
  itemForm.value = { 
      product_id: '', produk_kode: '', produk_nama: '', satuan_id: '', satuan_kode: 'PCS',
      konversi: 1, qty_kirim: 1, catatan: '', stok_tersedia: 0, so_item_id: null, use_batch: 0, use_serial: 0, batches: []
  }
  showItemModal.value = true
}

const closeItemModal = () => {
  showItemModal.value = false
}

const onProductChange = (prod) => {
  if (!prod) return
  itemForm.value.produk_kode = prod.kode
  itemForm.value.produk_nama = prod.name
  itemForm.value.satuan_id = prod.unit_id
  itemForm.value.satuan_kode = prod.unit_name || 'PCS'
  itemForm.value.konversi = 1
  itemForm.value.stok_tersedia = stockInfo.value[prod.id] || 0
  itemForm.value.use_batch = prod.is_batch || 0
  itemForm.value.use_serial = prod.is_serial || 0
}

const saveItem = () => {
  if (!itemForm.value.product_id || itemForm.value.qty_kirim <= 0) {
    return Swal.fire('Oops','Pilih barang dan Qty Kirim harus > 0','warning')
  }
  form.value.items.push({ ...itemForm.value })
  closeItemModal()
}

const removeItem = (idx) => {
  form.value.items.splice(idx, 1)
}

// -- Batch/Serial Extraction --
const fetchAvailableBatchesAndOpen = async (item, index) => {
    activeBatchItemIndex.value = index
    const fetchType = item.use_batch == 1 ? 'batch' : (item.use_serial == 1 ? 'serial' : '')
    if(!fetchType) return
    
    try {
        const res = await fetch(`${apiBase}/batch.php?action=available&product_id=${item.product_id}&gudang_id=${form.value.gudang_id}`)
        if(res.ok) {
            const data = await res.json()
            const filteredData = data.filter(d => fetchType === 'batch' ? d.type==='batch' : d.type==='serial')
            
            // Map with existing picks
            availableBatches.value = filteredData.map(b => {
                const existing = (item.batches || []).find(eb => eb.id === b.id)
                return {
                    ...b,
                    qty_out: existing ? existing.qty_out : ''
                }
            })
            showBatchModal.value = true
        }
    } catch(e) {}
}

const applyBatchSelection = () => {
    if(totalSelectedBatchQty.value !== activeBatchItem.value.qty_kirim) return
    const sel = availableBatches.value.filter(b => b.qty_out > 0)
    // Save to item
    form.value.items[activeBatchItemIndex.value].batches = sel.map(b => ({
        id: b.id, // batch_in_id
        batch_no: b.batch_no,
        qty_out: b.qty_out,
        tgl_expired: b.tgl_expired
    }))
    showBatchModal.value = false
}

// -- Save form --
const resetForm = () => {
  if (!isEdit.value) {
    form.value = defaultForm()
    if (autoNomor.value) onAutoNomorChange()
  }
}

const submitForm = async () => {
  if (!form.value.customer_id) return Swal.fire('Error', 'Pelanggan wajib dipilih', 'warning')
  if (!form.value.branch_id) return Swal.fire('Error', 'Cabang wajib dipilih', 'warning')
  if (!form.value.gudang_id) return Swal.fire('Error', 'Gudang wajib dipilih', 'warning')
  if (form.value.items.length === 0) return Swal.fire('Error', 'Barang belum ada', 'warning')
  if (!autoNomor.value && !form.value.nomor_do) return Swal.fire('Error', 'Nomor DO wajib diisi manual', 'warning')

  // Validation: Check if batch required but not satisfied
  for(const i of form.value.items) {
      // Cast qty_kirim to number for comparison
      const qtyKir = parseFloat(i.qty_kirim) || 0;
      if (i.use_batch == 1 || i.use_serial == 1) {
          const bSum = (i.batches || []).reduce((s,b)=> s + (parseFloat(b.qty_out) || 0), 0)
          if(bSum !== qtyKir) {
              return Swal.fire('Peringatan', `Item ${i.produk_kode} butuh batch/serial dikonfigurasi sepenuhnya. (Terkumpul: ${bSum}, Dibutuhkan: ${qtyKir})`, 'warning')
          }
      }
  }

  submitting.value = true
  try {
    const payload = { ...form.value, auto_nomor: autoNomor.value ? 1 : 0 }
    if(route.query.id) payload.id = route.query.id
    
    const action = isEdit.value ? 'update' : 'create'
    const res = await fetch(`${apiBase}/delivery_order.php?action=${action}`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    })
    const d = await res.json()
    if (!res.ok) throw new Error(d.error || 'Gagal menyimpan DO')
    
    Swal.fire({ icon: 'success', title: 'Berhasil!', timer: 1500, showConfirmButton: false })
    router.push('/penjualan/do')
  } catch(e) {
    Swal.fire('Error', e.message, 'error')
  } finally {
    submitting.value = false
  }
}

const approveForm = async () => {
  const r = await Swal.fire({ title: 'Approve DO?', icon: 'question', showCancelButton: true })
  if (!r.isConfirmed) return false
  const res = await fetch(`${apiBase}/delivery_order.php?action=approve`, {
    method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ id: form.value.id })
  })
  if (res.ok) {
      form.value.status = 'approved'
      Swal.fire({ icon: 'success', title: 'DO Approved!', timer: 1200, showConfirmButton: false })
      return true
  }
  return false
}

const handleStatusChange = async (e) => {
    if (e.target.value === 'approved') {
        const success = await approveForm();
        if (!success) {
            form.value.status = 'need_approve';
        }
    } else if (e.target.value === 'unapprove_action') {
        const success = await unapproveForm();
        if (!success) {
            form.value.status = 'approved';
        }
    }
}

const unapproveForm = async () => {
  const r = await Swal.fire({ title: 'Batalkan Approve?', text: 'Stok akan dikembalikan ke gudang dan status menjadi Draft.', icon: 'warning', showCancelButton: true })
  if (!r.isConfirmed) return false
  const res = await fetch(`${apiBase}/delivery_order.php?action=unapprove`, {
    method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ id: form.value.id })
  })
  if (res.ok) {
      form.value.status = 'draft'
      Swal.fire({ icon: 'success', title: 'Dikembalikan ke Draft!', timer: 1200, showConfirmButton: false })
      return true
  } else {
      const err = await res.json()
      Swal.fire('Error', err.error || 'Gagal mengembalikan ke Draft', 'error')
      return false
  }
}

const voidForm = async () => {
  const { value: reason } = await Swal.fire({ title: 'Alasan Void?', input: 'text', showCancelButton: true })
  if (reason === undefined) return
  const res = await fetch(`${apiBase}/delivery_order.php?action=void`, {
    method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify({ id: form.value.id, alasan: reason })
  })
  if (res.ok) {
      form.value.status = 'void'
      Swal.fire({ icon: 'success', title: 'DO Voided!', timer: 1200, showConfirmButton: false })
  }
}

onMounted(async () => {
    try {
        const [cRes, bRes, gRes, pRes] = await Promise.all([
            fetch(`${apiBase}/kontak.php`),
            fetch(`${apiBase}/branches.php`),
            fetch(`${apiBase}/gudang.php`),
            fetch(`${apiBase}/products.php`)
        ])
        
        if (cRes.ok) customers.value = (await cRes.json()).filter(c => c.tipe && c.tipe.toLowerCase().includes('customer'))
        if (gRes.ok) gudangs.value = await gRes.json()
        if (bRes && bRes.ok) branches.value = await bRes.json()
        if (pRes.ok) products.value = await pRes.json()

        if (route.query.id) {
            autoNomor.value = false
            const res = await fetch(`${apiBase}/delivery_order.php?id=${route.query.id}`)
            if(res.ok) {
                const data = await res.json()
                if(data) {
                    Object.assign(form.value, data)
                    if(data.gudang_id) fetchStockBalances(data.gudang_id)
                    refSoNomor.value = data.ref_so_nomor || ''
                }
            }
        } else {
             onAutoNomorChange()
        }
    } catch(e) {}

    document.addEventListener('click', closeSuggestions)
})

onUnmounted(() => {
    document.removeEventListener('click', closeSuggestions)
})
</script>
