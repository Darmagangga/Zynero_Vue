<template>
  <div class="space-y-6 animate-fade-in max-w-5xl mx-auto">
    <!-- Header -->
    <div class="flex items-center justify-between border-b border-slate-200 dark:border-dark-700 pb-4">
      <div class="flex items-center gap-3">
        <NuxtLink to="/master/kontak" class="p-2 hover:bg-slate-100 dark:hover:bg-dark-700 rounded-lg transition-colors">
          <ArrowLeft class="w-5 h-5 text-slate-500" />
        </NuxtLink>
        <div>
          <h1 class="text-2xl font-bold text-slate-900 dark:text-white flex items-center gap-2">
            <Users class="w-6 h-6 text-primary-600" />
            {{ isEdit ? 'Edit Kontak' : 'Tambah Kontak Baru' }}
          </h1>
          <p class="text-slate-500 text-sm mt-1">Lengkapi form di bawah untuk {{ isEdit ? 'mengubah' : 'menambahkan' }} data relasi.</p>
        </div>
      </div>
      <div class="flex items-center gap-2">
         <button type="button" @click="submitForm" :disabled="submitting || loading" class="px-5 py-2 font-bold text-white bg-primary-600 hover:bg-primary-500 rounded shadow flex items-center gap-2 transition-all">
            <span v-if="submitting" class="w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
            <Save class="w-4 h-4" v-else /> Simpan
        </button>
      </div>
    </div>
    
    <div v-if="loading" class="py-20 flex justify-center text-primary-500">
        <span class="w-8 h-8 border-4 border-primary-500 border-t-transparent rounded-full animate-spin"></span>
    </div>

    <!-- MAIN FORM -->
    <div v-else class="space-y-6">
        <!-- TOP HEADER CARD (Kategori, Kode, Nama, Aktif) -->
        <div class="bg-white dark:bg-dark-800 rounded-lg shadow-sm border border-slate-200 dark:border-dark-700 p-6 space-y-4">
             <div class="grid grid-cols-1 md:grid-cols-2 gap-x-12 gap-y-4">
                 <!-- Left: Kategori, Kode -->
                 <div class="space-y-4">
                    <div class="grid grid-cols-[100px_1fr] items-center gap-4">
                        <label class="text-sm font-semibold text-slate-700 dark:text-slate-300">Kategori</label>
                        <select v-model="form.tipe" class="w-full px-4 py-2 rounded border border-slate-300 dark:border-dark-600 bg-white dark:bg-dark-900 focus:ring-1 focus:ring-primary-500 outline-none">
                            <option value="Customer">Customer</option>
                            <option value="Supplier">Supplier</option>
                            <option value="Karyawan">Karyawan</option>
                            <option value="Lainnya">Lainnya</option>
                        </select>
                    </div>
                    <div class="grid grid-cols-[100px_1fr] items-center gap-4">
                        <label class="text-sm font-semibold text-slate-700 dark:text-slate-300"><span class="text-red-500">*</span> Kode</label>
                        <input v-model="form.kode" type="text" class="w-full px-4 py-2 rounded border border-slate-300 dark:border-dark-600 bg-white dark:bg-dark-900 focus:ring-1 focus:ring-primary-500 outline-none uppercase font-mono">
                    </div>
                      <div class="grid grid-cols-[100px_1fr] items-center gap-4">
                        <label class="text-sm font-semibold text-slate-700 dark:text-slate-300"><span class="text-red-500">*</span> Nama</label>
                        <input v-model="form.nama" type="text" class="w-full px-4 py-2 rounded border border-slate-300 dark:border-dark-600 bg-white dark:bg-dark-900 focus:ring-1 focus:ring-primary-500 outline-none">
                    </div>
                    <div class="grid grid-cols-[100px_1fr] items-center gap-4">
                        <label class="text-sm font-semibold text-slate-700 dark:text-slate-300">No. HP</label>
                        <input v-model="form.no_hp" type="text" class="w-full px-4 py-2 rounded border border-slate-300 dark:border-dark-600 bg-white dark:bg-dark-900 focus:ring-1 focus:ring-primary-500 outline-none">
                    </div>
                 </div>

                 <!-- Right: Aktif, Nama, HP -->
                 <div class="space-y-4">
                    <div class="grid grid-cols-[100px_1fr] items-center gap-4">
                        <div class="col-start-2 flex items-center gap-2">
                            <input type="checkbox" id="is_active" v-model="form.is_active" :true-value="1" :false-value="0" class="w-4 h-4 text-primary-600 rounded">
                            <label for="is_active" class="text-sm font-semibold text-slate-700 dark:text-slate-300 cursor-pointer">Aktif</label>
                        </div>
                    </div>
                  
                 </div>
             </div>
        </div>

        <!-- TAB NAVIGATION -->
        <div class="bg-white dark:bg-dark-800 rounded-lg shadow-sm border border-slate-200 dark:border-dark-700 overflow-hidden flex flex-col h-full min-h-[500px]">
            <div class="flex overflow-x-auto border-b border-slate-200 dark:border-dark-700 bg-slate-50 dark:bg-dark-800 scrollbar-hide shrink-0">
                <button v-for="tab in tabs" :key="tab.id" @click.prevent="activeTab = tab.id"
                    :class="['px-6 py-3.5 text-sm font-semibold tracking-wide whitespace-nowrap outline-none transition-all duration-300 select-none relative', 
                    activeTab === tab.id ? 'text-primary-600 bg-white dark:bg-dark-900' : 'text-slate-500 hover:text-slate-700 dark:text-slate-400 dark:hover:text-slate-200 hover:bg-slate-100 dark:hover:bg-dark-700/50']">
                    {{ tab.label }}
                    <div v-if="activeTab === tab.id" class="absolute bottom-0 left-0 w-full h-0.5 bg-primary-600"></div>
                </button>
            </div>
            
            <!-- TAB CONTENTS -->
            <div class="p-6 bg-white dark:bg-dark-900 flex-1 overflow-auto">
                
                <!-- TAB 1: INFORMASI -->
                <div v-show="activeTab === 'informasi'" class="animate-fade-in grid grid-cols-1 md:grid-cols-2 gap-x-12 gap-y-4">
                    
                    <div class="space-y-4">
                       <!-- Left fields -->
                       <div class="grid grid-cols-[130px_1fr] items-center gap-4">
                          <label class="text-sm font-medium text-slate-700 dark:text-slate-300">Cabang</label>
                          <SearchableSelect v-model="form.branch_id" :options="branches" valueKey="branch_id" :searchKeys="['branch_name']" :formatFn="(opt) => opt ? opt.branch_name : ''" placeholder="-- Pilih Cabang --" class="w-full" />
                       </div>
                        <div class="grid grid-cols-[130px_1fr] items-center gap-4">
                          <label class="text-sm font-medium text-slate-700 dark:text-slate-300">Gudang</label>
                          <SearchableSelect v-model="form.gudang_id" :options="gudangs" valueKey="id" :searchKeys="['gnama', 'gkode']" :formatFn="(opt) => opt ? opt.gnama : ''" placeholder="-- Pilih Gudang --" class="w-full" />
                       </div>
                       <div class="grid grid-cols-[130px_1fr] items-center gap-4">
                          <label class="text-sm font-medium text-slate-700 dark:text-slate-300">Sub Divisi</label>
                          <input v-model="form.sub_divisi" type="text" class="w-full px-3 py-1.5 rounded border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm">
                       </div>
                       <div class="grid grid-cols-[130px_1fr] items-center gap-4">
                          <label class="text-sm font-medium text-slate-700 dark:text-slate-300">Kategori Supplier</label>
                          <input v-model="form.kategori_supplier" type="text" class="w-full px-3 py-1.5 rounded border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm">
                       </div>
                       <div class="grid grid-cols-[130px_1fr] items-center gap-4">
                          <label class="text-sm font-medium text-slate-700 dark:text-slate-300">Kategori Salesman</label>
                          <input v-model="form.kategori_salesman" type="text" class="w-full px-3 py-1.5 rounded border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm">
                       </div>
                       <div class="grid grid-cols-[130px_1fr] items-center gap-4">
                          <label class="text-sm font-medium text-slate-700 dark:text-slate-300">Kontak Person</label>
                          <input v-model="form.kontak_person" type="text" class="w-full px-3 py-1.5 rounded border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm">
                       </div>
                       <div class="grid grid-cols-[130px_1fr] items-center gap-4">
                          <div class="col-start-2 flex items-center gap-2">
                              <input type="checkbox" id="termin_global" v-model="form.termin_global" :true-value="1" :false-value="0" class="w-4 h-4 rounded">
                              <label for="termin_global" class="text-sm text-slate-700 dark:text-slate-300 cursor-pointer">Termin Global</label>
                          </div>
                       </div>
                    </div>

                    <div class="space-y-4">
                       <!-- Right fields -->
                       <div class="grid grid-cols-[130px_1fr] items-center gap-4">
                          <label class="text-sm font-medium text-slate-700 dark:text-slate-300">Lokasi</label>
                          <input v-model="form.lokasi" type="text" class="w-full px-3 py-1.5 rounded border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm">
                       </div>
                        <div class="grid grid-cols-[130px_1fr] items-center gap-4">
                          <label class="text-sm font-medium text-slate-700 dark:text-slate-300">Divisi</label>
                          <input v-model="form.divisi" type="text" class="w-full px-3 py-1.5 rounded border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm">
                       </div>
                       <div class="grid grid-cols-[130px_1fr] items-center gap-4">
                          <label class="text-sm font-medium text-slate-700 dark:text-slate-300">Kategori Customer</label>
                          <input v-model="form.kategori_customer" type="text" class="w-full px-3 py-1.5 rounded border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm">
                       </div>
                       <div class="grid grid-cols-[130px_1fr] items-center gap-4">
                          <label class="text-sm font-medium text-slate-700 dark:text-slate-300">Salesman</label>
                          <input v-model="form.salesman" type="text" class="w-full px-3 py-1.5 rounded border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm">
                       </div>
                       <div class="grid grid-cols-[130px_1fr] items-center gap-4">
                          <label class="text-sm font-medium text-slate-700 dark:text-slate-300">Area</label>
                          <input v-model="form.area" type="text" class="w-full px-3 py-1.5 rounded border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm">
                       </div>
                    </div>
                </div>

                <!-- TAB 2: ALAMAT -->
                <div v-show="activeTab === 'alamat'" class="animate-fade-in space-y-8">
                    <!-- ALAMAT TAGIHAN -->
                    <div>
                        <h4 class="text-sm font-bold text-amber-600 mb-4 border-b border-amber-200 dark:border-amber-900/40 pb-2">Alamat Tagihan</h4>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-x-12 gap-y-4">
                            <div class="space-y-4">
                                <div class="grid grid-cols-[100px_1fr] items-start gap-4">
                                    <label class="text-sm font-medium text-slate-700 dark:text-slate-300 mt-2">Alamat</label>
                                    <textarea v-model="form.bill_alamat" rows="2" class="w-full px-3 py-1.5 rounded border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white resize-none"></textarea>
                                </div>
                                <div class="grid grid-cols-[100px_1fr] items-center gap-4">
                                    <label class="text-sm font-medium text-slate-700 dark:text-slate-300">Kota</label>
                                    <input v-model="form.bill_kota" type="text" class="w-full px-3 py-1.5 rounded border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white">
                                </div>
                                <div class="grid grid-cols-[100px_1fr] items-center gap-4">
                                    <label class="text-sm font-medium text-slate-700 dark:text-slate-300">Kode Pos</label>
                                    <input v-model="form.bill_kodepos" type="text" class="w-full px-3 py-1.5 rounded border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white">
                                </div>
                                 <div class="grid grid-cols-[100px_1fr] items-center gap-4">
                                    <label class="text-sm font-medium text-slate-700 dark:text-slate-300">Email</label>
                                    <input v-model="form.bill_email" type="email" class="w-full px-3 py-1.5 rounded border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white">
                                </div>
                                <div class="grid grid-cols-[100px_1fr] items-center gap-4">
                                    <label class="text-sm font-medium text-slate-700 dark:text-slate-300">Telepon 1</label>
                                    <input v-model="form.bill_telp1" type="text" class="w-full px-3 py-1.5 rounded border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white">
                                </div>
                                <div class="grid grid-cols-[100px_1fr] items-center gap-4">
                                    <label class="text-sm font-medium text-slate-700 dark:text-slate-300">No Izin Persh.</label>
                                    <input v-model="form.bill_no_izin" type="text" class="w-full px-3 py-1.5 rounded border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white">
                                </div>
                                <div class="grid grid-cols-[100px_1fr] items-center gap-4">
                                    <label class="text-sm font-medium text-slate-700 dark:text-slate-300">No. Sertifikasi</label>
                                    <input v-model="form.bill_no_sertifikasi" type="text" class="w-full px-3 py-1.5 rounded border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white">
                                </div>
                            </div>

                            <div class="space-y-4">
                                <div class="grid grid-cols-[100px_1fr] items-center gap-4">
                                    <label class="text-sm font-medium text-slate-700 dark:text-slate-300">Propinsi</label>
                                    <input v-model="form.bill_propinsi" type="text" class="w-full px-3 py-1.5 rounded border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white">
                                </div>
                                <div class="grid grid-cols-[100px_1fr] items-center gap-4">
                                    <label class="text-sm font-medium text-slate-700 dark:text-slate-300">Kontak</label>
                                    <input v-model="form.bill_kontak" type="text" class="w-full px-3 py-1.5 rounded border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white">
                                </div>
                                <div class="grid grid-cols-[100px_1fr] items-center gap-4">
                                    <label class="text-sm font-medium text-slate-700 dark:text-slate-300">Negara</label>
                                    <input v-model="form.bill_negara" type="text" class="w-full px-3 py-1.5 rounded border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white">
                                </div>
                                <div class="grid grid-cols-[100px_1fr] items-center gap-4">
                                    <label class="text-sm font-medium text-slate-700 dark:text-slate-300">Telepon 2</label>
                                    <input v-model="form.bill_telp2" type="text" class="w-full px-3 py-1.5 rounded border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white">
                                </div>
                                <div class="grid grid-cols-[100px_1fr] items-center gap-4">
                                    <label class="text-sm font-medium text-slate-700 dark:text-slate-300">Fax</label>
                                    <input v-model="form.bill_fax" type="text" class="w-full px-3 py-1.5 rounded border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- ALAMAT KIRIM -->
                    <div>
                        <h4 class="text-sm font-bold text-amber-600 mb-4 border-b border-amber-200 dark:border-amber-900/40 pb-2">Alamat Kirim</h4>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-x-12 gap-y-4">
                            <div class="space-y-4">
                                <div class="grid grid-cols-[100px_1fr] items-start gap-4">
                                    <label class="text-sm font-medium text-slate-700 dark:text-slate-300 mt-2">Alamat</label>
                                    <textarea v-model="form.ship_alamat" rows="2" class="w-full px-3 py-1.5 rounded border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white resize-none"></textarea>
                                </div>
                                <div class="grid grid-cols-[100px_1fr] items-center gap-4">
                                    <label class="text-sm font-medium text-slate-700 dark:text-slate-300">Kota</label>
                                    <input v-model="form.ship_kota" type="text" class="w-full px-3 py-1.5 rounded border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white">
                                </div>
                            </div>

                            <div class="space-y-4">
                                <div class="grid grid-cols-[100px_1fr] items-center gap-4">
                                    <label class="text-sm font-medium text-slate-700 dark:text-slate-300">Propinsi</label>
                                    <input v-model="form.ship_propinsi" type="text" class="w-full px-3 py-1.5 rounded border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white">
                                </div>
                                <div class="grid grid-cols-[100px_1fr] items-center gap-4">
                                    <label class="text-sm font-medium text-slate-700 dark:text-slate-300">Negara</label>
                                    <input v-model="form.ship_negara" type="text" class="w-full px-3 py-1.5 rounded border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- TAB 3: TRANSAKSI -->
                <div v-show="activeTab === 'transaksi'" class="animate-fade-in space-y-8">
                    <!-- Pembelian -->
                    <div>
                        <h4 class="text-sm font-bold text-amber-600 mb-4 border-b border-amber-200 dark:border-amber-900/40 pb-2 flex justify-between">
                            <span>Pembelian (Supplier)</span>
                        </h4>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-x-12 gap-y-4">
                            <div class="space-y-4">
                                <div class="grid grid-cols-[120px_1fr] items-center gap-4">
                                    <label class="text-sm font-medium text-slate-700 dark:text-slate-300">Termin</label>
                                    <input v-model="form.buy_termin" type="text" class="w-full px-3 py-1.5 rounded border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white">
                                </div>
                                <div class="grid grid-cols-[120px_1fr] items-center gap-4">
                                    <label class="text-sm font-medium text-slate-700 dark:text-slate-300">Pajak</label>
                                    <input v-model="form.buy_pajak" type="text" class="w-full px-3 py-1.5 rounded border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white">
                                </div>
                                <div class="grid grid-cols-[120px_1fr] items-center gap-4">
                                    <label class="text-sm font-medium text-slate-700 dark:text-slate-300">Bag. Pembelian</label>
                                    <input v-model="form.buy_bag_pembelian" type="text" class="w-full px-3 py-1.5 rounded border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white">
                                </div>
                            </div>
                            <div class="space-y-4">
                                <div class="grid grid-cols-[120px_1fr] items-center gap-4">
                                    <label class="text-sm font-medium text-slate-700 dark:text-slate-300">Batas Hutang</label>
                                    <input v-model="form.buy_batas_hutang" type="number" class="w-full px-3 py-1.5 rounded border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white text-right">
                                </div>
                                <div class="grid grid-cols-[120px_1fr] items-center gap-4">
                                    <label class="text-sm font-medium text-slate-700 dark:text-slate-300">Rek. Hutang</label>
                                    <SearchableSelect v-model="form.buy_rek_hutang" :options="coas" valueKey="id" :searchKeys="['code', 'name']" :formatFn="(opt) => opt ? opt.code + ' - ' + opt.name : ''" placeholder="-- COA --" class="w-full text-sm" />
                                </div>
                                <div class="grid grid-cols-[120px_1fr] items-center gap-4">
                                    <div class="col-start-2 flex items-center gap-6">
                                        <label class="flex items-center gap-2 cursor-pointer">
                                            <input type="checkbox" v-model="form.buy_edit_user_lain" :true-value="1" :false-value="0" class="w-3.5 h-3.5 rounded"> <span class="text-sm text-slate-700 dark:text-slate-300">Edit User Lain</span>
                                        </label>
                                        <label class="flex items-center gap-2 cursor-pointer">
                                            <input type="checkbox" v-model="form.buy_konsinyasi" :true-value="1" :false-value="0" class="w-3.5 h-3.5 rounded"> <span class="text-sm text-slate-700 dark:text-slate-300">Konsinyasi</span>
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Penjualan -->
                    <div>
                        <h4 class="text-sm font-bold text-amber-600 mb-4 border-b border-amber-200 dark:border-amber-900/40 pb-2">Penjualan (Customer)</h4>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-x-12 gap-y-4">
                            <div class="space-y-4">
                                <div class="grid grid-cols-[120px_1fr] items-center gap-4">
                                    <label class="text-sm font-medium text-slate-700 dark:text-slate-300">Termin</label>
                                    <input v-model="form.sell_termin" type="text" class="w-full px-3 py-1.5 rounded border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white">
                                </div>
                                <div class="grid grid-cols-[120px_1fr] items-center gap-4">
                                    <label class="text-sm font-medium text-slate-700 dark:text-slate-300">Pajak</label>
                                    <input v-model="form.sell_pajak" type="text" class="w-full px-3 py-1.5 rounded border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white">
                                </div>
                                <div class="grid grid-cols-[120px_1fr] items-center gap-4">
                                    <label class="text-sm font-medium text-slate-700 dark:text-slate-300">Bag. Penjualan</label>
                                    <input v-model="form.sell_bag_penjualan" type="text" class="w-full px-3 py-1.5 rounded border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white">
                                </div>
                                <div class="grid grid-cols-[120px_1fr] items-center gap-4">
                                    <label class="text-sm font-medium text-slate-700 dark:text-slate-300">Komisi</label>
                                    <input v-model="form.sell_komisi" type="number" class="w-full px-3 py-1.5 rounded border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white text-right">
                                </div>
                            </div>
                            <div class="space-y-4">
                                <div class="grid grid-cols-[120px_1fr] items-center gap-4">
                                    <label class="text-sm font-medium text-slate-700 dark:text-slate-300">Batas Piutang</label>
                                    <input v-model="form.sell_batas_piutang" type="number" class="w-full px-3 py-1.5 rounded border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white text-right">
                                </div>
                                <div class="grid grid-cols-[120px_1fr] items-center gap-4">
                                    <label class="text-sm font-medium text-slate-700 dark:text-slate-300">Rek. Piutang</label>
                                    <SearchableSelect v-model="form.sell_rek_piutang" :options="coas" valueKey="id" :searchKeys="['code', 'name']" :formatFn="(opt) => opt ? opt.code + ' - ' + opt.name : ''" placeholder="-- COA --" class="w-full text-sm" />
                                </div>
                                <div class="grid grid-cols-[120px_1fr] items-center gap-4">
                                    <label class="text-sm font-medium text-slate-700 dark:text-slate-300">Tingkat Harga Jual</label>
                                    <input v-model="form.sell_tingkat_harga" type="number" class="w-full px-3 py-1.5 rounded border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white text-right">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- TAB 4: HARGA -->
                <div v-show="activeTab === 'harga'" class="animate-fade-in space-y-4">
                    <div class="flex items-center gap-4 mb-2">
                         <button @click="openPriceModal" type="button" class="bg-emerald-500 hover:bg-emerald-600 text-white px-3 py-1.5 rounded text-sm font-bold flex items-center gap-1 shadow-sm"><Plus class="w-4 h-4"/> Tambah Item Spesial</button>
                    </div>
                    <div class="border border-slate-200 dark:border-dark-700 rounded-lg overflow-x-auto">
                        <table class="w-full text-sm text-left">
                            <thead class="bg-slate-50 dark:bg-dark-800 border-b border-slate-200 text-slate-600 font-semibold">
                                <tr>
                                    <th class="px-3 py-2 w-64">Nama Barang</th>
                                    <th class="px-3 py-2 w-24 text-center">Satuan</th>
                                    <th class="px-3 py-2 w-32 text-right">Harga Spesial (Rp)</th>
                                    <th class="px-3 py-2 w-24 text-right">Diskon %</th>
                                    <th class="px-3 py-2 w-32">Berlaku Dari</th>
                                    <th class="px-3 py-2 w-32">Berlaku Sampai</th>
                                    <th class="px-3 py-2 w-20 text-center">Hapus</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr v-for="(row, idx) in form.prices" :key="idx" class="bg-white dark:bg-dark-900 group">
                                    <td class="px-3 py-2 text-slate-700 dark:text-slate-300">
                                        {{ getProductName(row.product_id) }}
                                    </td>
                                    <td class="px-3 py-2 text-slate-500 text-center font-mono">
                                         {{ getSatuanProd(row.product_id) }}
                                    </td>
                                    <td class="px-3 py-2 text-slate-700 dark:text-slate-300 text-right">
                                        {{ Number(row.harga).toLocaleString('id-ID') }}
                                    </td>
                                    <td class="px-3 py-2 text-slate-700 dark:text-slate-300 text-right">
                                        {{ row.diskon_percent }}
                                    </td>
                                    <td class="px-3 py-2 text-slate-700 dark:text-slate-300">
                                        {{ row.berlaku_dari || '-' }}
                                    </td>
                                     <td class="px-3 py-2 text-slate-700 dark:text-slate-300">
                                        {{ row.berlaku_sampai || '-' }}
                                    </td>
                                    <td class="px-3 py-2 text-center whitespace-nowrap">
                                        <div class="flex items-center justify-center gap-1">
                                            <button @click="editPriceRow(idx)" class="text-blue-500 hover:bg-blue-50 dark:hover:bg-blue-900/20 p-1.5 rounded transition-colors" title="Edit baris"><Edit2 class="w-4 h-4"/></button>
                                            <button @click="removePriceRow(idx)" class="text-red-500 hover:bg-red-50 dark:hover:bg-red-900/20 p-1.5 rounded transition-colors" title="Hapus baris"><X class="w-4 h-4"/></button>
                                        </div>
                                    </td>
                                </tr>
                                <tr v-if="form.prices.length === 0">
                                    <td colspan="7" class="px-4 py-8 text-center text-slate-400 text-xs">Belum ada pengaturan harga spesial. Klik tambah.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- TAB 5: LAIN-LAIN -->
                <div v-show="activeTab === 'lain'" class="animate-fade-in grid grid-cols-1 md:grid-cols-2 gap-x-12 gap-y-4">
                    <div class="space-y-4">
                        <div class="grid grid-cols-[130px_1fr] items-center gap-4">
                            <label class="text-sm font-medium text-slate-700 dark:text-slate-300">Tanggal Kontrak</label>
                            <input v-model="form.tgl_kontrak" type="date" class="w-full px-3 py-1.5 rounded border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white">
                        </div>
                        <div class="grid grid-cols-[130px_1fr] items-center gap-4">
                            <label class="text-sm font-medium text-slate-700 dark:text-slate-300">Bank</label>
                            <input v-model="form.bank" type="text" class="w-full px-3 py-1.5 rounded border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white">
                        </div>
                        <div class="grid grid-cols-[130px_1fr] items-center gap-4">
                            <label class="text-sm font-medium text-slate-700 dark:text-slate-300">Jenis Kelamin</label>
                            <div class="flex gap-4 items-center">
                                <label class="flex items-center gap-1.5 text-sm cursor-pointer dark:text-slate-300"><input type="radio" v-model="form.jenis_kelamin" value="Laki-laki" class="w-3.5 h-3.5" name="jk"> Laki-laki</label>
                                <label class="flex items-center gap-1.5 text-sm cursor-pointer dark:text-slate-300"><input type="radio" v-model="form.jenis_kelamin" value="Perempuan" class="w-3.5 h-3.5" name="jk"> Perempuan</label>
                            </div>
                        </div>
                        <div class="grid grid-cols-[130px_1fr] items-center gap-4">
                            <label class="text-sm font-medium text-slate-700 dark:text-slate-300">PKP</label>
                            <input type="checkbox" v-model="form.is_pkp" :true-value="1" :false-value="0" class="w-4 h-4 rounded ml-0">
                        </div>
                        <div class="grid grid-cols-[130px_1fr] items-start gap-4">
                            <label class="text-sm font-medium text-slate-700 dark:text-slate-300 mt-2">Catatan</label>
                            <textarea v-model="form.catatan" rows="3" class="w-full px-3 py-1.5 rounded border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white resize-none"></textarea>
                        </div>
                        <div class="grid grid-cols-[130px_1fr] items-center gap-4">
                            <label class="text-sm font-medium text-slate-700 dark:text-slate-300">Perusahaan</label>
                            <input v-model="form.perusahaan" type="text" class="w-full px-3 py-1.5 rounded border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white">
                        </div>
                    </div>
                    <div class="space-y-4">
                        <div class="grid grid-cols-[130px_1fr] items-center gap-4">
                            <label class="text-sm font-medium text-slate-700 dark:text-slate-300">NPWP</label>
                            <input v-model="form.npwp" type="text" class="w-full px-3 py-1.5 rounded border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white">
                        </div>
                        <div class="grid grid-cols-[130px_1fr] items-center gap-4">
                            <label class="text-sm font-medium text-slate-700 dark:text-slate-300">Tanggal Lahir</label>
                            <input v-model="form.tgl_lahir" type="date" class="w-full px-3 py-1.5 rounded border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white">
                        </div>
                        <div class="grid grid-cols-[130px_1fr] items-center gap-4">
                            <label class="text-sm font-medium text-slate-700 dark:text-slate-300">Komisi Penjualan</label>
                            <input v-model="form.komisi_penjualan" type="number" class="w-full px-3 py-1.5 rounded border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white text-right">
                        </div>
                        <div class="grid grid-cols-[130px_1fr] items-center gap-4">
                            <label class="text-sm font-medium text-slate-700 dark:text-slate-300">Tanggal Nikah</label>
                            <input v-model="form.tgl_nikah" type="date" class="w-full px-3 py-1.5 rounded border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white">
                        </div>
                         <div class="grid grid-cols-[130px_1fr] items-center gap-4">
                            <label class="text-sm font-medium text-slate-700 dark:text-slate-300">K. Kontak ER</label>
                            <input v-model="form.kontak_er" type="text" class="w-full px-3 py-1.5 rounded border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white">
                        </div>
                    </div>
                </div>

            </div>
        </div>
        
        <!-- PRICE MODAL -->
        <div v-if="showPriceModal" class="fixed inset-0 z-[100] flex items-center justify-center bg-slate-900/50 backdrop-blur-sm animate-fade-in p-4 xl:pl-64">
            <div class="bg-white dark:bg-dark-800 rounded-xl shadow-2xl w-full max-w-2xl overflow-hidden border border-slate-100 dark:border-dark-700" @click.stop>
                <!-- Modal Header -->
                <div class="flex items-center justify-between px-6 py-4 border-b border-slate-100 dark:border-dark-700 bg-[#1e88e5]">
                    <h3 class="font-bold text-white text-lg">Harga Khusus</h3>
                    <button @click="closePriceModal" class="text-white/80 hover:text-white transition-colors" title="Tutup">
                        <X class="w-6 h-6"/>
                    </button>
                </div>
                <!-- Modal Toolbar -->
                <div class="px-6 py-3 border-b border-slate-100 dark:border-dark-700 bg-slate-50 dark:bg-dark-900 flex">
                    <button @click="savePriceForm" class="bg-white dark:bg-dark-800 border border-slate-200 dark:border-dark-600 hover:bg-slate-50 dark:hover:bg-dark-700 text-slate-700 dark:text-slate-300 px-4 py-1.5 rounded text-sm font-semibold flex items-center gap-2 shadow-sm transition-colors">
                        Simpan <CheckCircle class="w-4 h-4 text-primary-500"/>
                    </button>
                </div>

                <!-- Modal Body -->
                <div class="p-6 space-y-5">
                     <div class="grid grid-cols-[100px_1fr] items-center gap-4">
                        <label class="text-sm font-medium text-slate-700 dark:text-slate-300 text-right">Nama</label>
                        <SearchableSelect v-model="activePriceForm.product_id" :options="products" valueKey="id" :searchKeys="['name', 'code']" :formatFn="(opt) => opt ? opt.code + ' - ' + opt.name : ''" placeholder="Cari barang..." class="w-full text-sm" />
                    </div>
                    <div class="grid grid-cols-[100px_1fr] items-center gap-4">
                        <label class="text-sm font-medium text-slate-700 dark:text-slate-300 text-right">Satuan</label>
                        <input :value="getSatuanProd(activePriceForm.product_id)" type="text" readonly class="w-full px-3 py-1.5 rounded border border-slate-300 dark:border-dark-600 bg-slate-100 dark:bg-dark-900 focus:outline-none text-sm dark:text-slate-400 font-mono">
                    </div>
                     <div class="grid grid-cols-[100px_1fr_100px_1fr] items-center gap-4">
                        <label class="text-sm font-medium text-slate-700 dark:text-slate-300 text-right">Harga</label>
                        <input v-model.number="activePriceForm.harga" type="number" class="w-full px-3 py-1.5 rounded border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white text-right">
                        
                        <label class="text-sm font-medium text-slate-700 dark:text-slate-300 text-right">Diskon %</label>
                        <input v-model.number="activePriceForm.diskon_percent" type="number" step="0.01" class="w-full px-3 py-1.5 rounded border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white text-right">
                    </div>
                    <div class="grid grid-cols-[100px_1fr_100px_1fr] items-center gap-4">
                        <label class="text-sm font-medium text-slate-700 dark:text-slate-300 text-right">Berlaku dari</label>
                        <input v-model="activePriceForm.berlaku_dari" type="date" class="w-full px-3 py-1.5 rounded border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white">

                        <label class="text-sm font-medium text-slate-700 dark:text-slate-300 text-right">Berlaku sampai</label>
                        <input v-model="activePriceForm.berlaku_sampai" type="date" class="w-full px-3 py-1.5 rounded border border-slate-300 dark:border-dark-600 bg-transparent focus:ring-1 focus:ring-primary-500 outline-none text-sm dark:text-white">
                    </div>
                </div>
            </div>
        </div>
        
    </div>
  </div>
</template>

<script setup>
const { withApi } = useAppPath()
import { ref, onMounted, computed } from 'vue'
import { Plus, X, Save, Users, ArrowLeft, Edit2, CheckCircle } from 'lucide-vue-next'
import Swal from 'sweetalert2'
import { useRoute, useRouter } from 'vue-router'

const route = useRoute()
const router = useRouter()

const coas = ref([])
const branches = ref([])
const gudangs = ref([])
const products = ref([])
const satuans = ref([])

const loading = ref(true)
const isEdit = ref(false)
const submitting = ref(false)

// Determine API Base
const isLocal = typeof window !== 'undefined' && window.location.hostname === 'localhost'
const port = typeof window !== 'undefined' ? window.location.port : ''
const apiBase = (isLocal && port === '3000') ? 'http://localhost/Zynero_Vue/api-php' : withApi('')

const tabs = [
    { id: 'informasi', label: 'Informasi' },
    { id: 'alamat', label: 'Alamat' },
    { id: 'transaksi', label: 'Transaksi' },
    { id: 'harga', label: 'Harga Khusus' },
    { id: 'lain', label: 'Lain-lain' }
]
const activeTab = ref('informasi')

const form = ref({
    id: null,
    tipe: 'Customer',
    kode: '',
    nama: '',
    no_hp: '',
    is_active: 1,
    branch_id: null,
    gudang_id: null,
    lokasi: '',
    sub_divisi: '',
    divisi: '',
    kategori_supplier: '',
    kategori_customer: '',
    kategori_salesman: '',
    salesman: '',
    kontak_person: '',
    area: '',
    termin_global: 0,
    bill_alamat: '', bill_kota: '', bill_kodepos: '', bill_email: '', bill_telp1: '', bill_no_izin: '', bill_no_sertifikasi: '', bill_propinsi: '', bill_kontak: '', bill_negara: '', bill_telp2: '', bill_fax: '',
    ship_alamat: '', ship_kota: '', ship_propinsi: '', ship_negara: '',
    buy_termin: '', buy_pajak: '', buy_bag_pembelian: '', buy_batas_hutang: 0, buy_rek_hutang: null, buy_edit_user_lain: 0, buy_konsinyasi: 0,
    sell_termin: '', sell_pajak: '', sell_bag_penjualan: '', sell_komisi: 0, sell_batas_piutang: 0, sell_rek_piutang: null, sell_tingkat_harga: 0,
    tgl_kontrak: '', bank: '', jenis_kelamin: '', is_pkp: 0, catatan: '', perusahaan: '', npwp: '', tgl_lahir: '', komisi_penjualan: 0, tgl_nikah: '', kontak_er: '',
    prices: []
})

const getSatuanProd = (prodId) => {
    if(!prodId) return '-'
    const p = products.value.find(x => x.id == prodId)
    if (!p) return '-'
    // Try to look up by satuan_kode (a string kode like 'PCS') in satuans list
    if (p.satuan_kode) {
        const sat = satuans.value.find(s => s.skode === p.satuan_kode)
        if (sat) return sat.skode + (sat.snama ? ' - ' + sat.snama : '')
        return p.satuan_kode
    }
    // Fallback: if satuan is a numeric ID, look up by sid
    if (p.satuan) {
        const sat = satuans.value.find(s => s.sid == p.satuan || s.skode == p.satuan)
        if (sat) return sat.skode + (sat.snama ? ' - ' + sat.snama : '')
        return p.satuan
    }
    return '-'
}

const getProductName = (prodId) => {
    if(!prodId) return '-'
    const p = products.value.find(x => x.id == prodId)
    return p ? (p.code + ' - ' + p.name) : '-'
}

const showPriceModal = ref(false)
const editingPriceIndex = ref(-1)
const activePriceForm = ref({
    product_id: null,
    harga: 0,
    diskon_percent: 0,
    berlaku_dari: '',
    berlaku_sampai: ''
})

const openPriceModal = () => {
    editingPriceIndex.value = -1
    activePriceForm.value = { product_id: null, harga: 0, diskon_percent: 0, berlaku_dari: '', berlaku_sampai: '' }
    showPriceModal.value = true
}

const editPriceRow = (idx) => {
    editingPriceIndex.value = idx
    activePriceForm.value = { ...form.value.prices[idx] }
    showPriceModal.value = true
}

const closePriceModal = () => {
    showPriceModal.value = false
}

const savePriceForm = () => {
    if (!activePriceForm.value.product_id) {
        Swal.fire('Perhatian', 'Produk wajib dipilih!', 'warning')
        return
    }
    
    if (editingPriceIndex.value > -1) {
        form.value.prices[editingPriceIndex.value] = { ...activePriceForm.value }
    } else {
        form.value.prices.push({ ...activePriceForm.value })
    }
    closePriceModal()
}

const removePriceRow = (idx) => {
    form.value.prices.splice(idx, 1)
}

const fetchData = async () => {
    loading.value = true
    try {
        const [coaRes, brRes, gRes, pRes, satRes] = await Promise.all([
            fetch(`${apiBase}/category_product.php?action=coa`), 
            $fetch(`${apiBase}/settings_branches.php`),
            fetch(`${apiBase}/gudang.php`),
            fetch(`${apiBase}/products.php`),
            fetch(`${apiBase}/satuan.php`)
        ])
        
        const fullCoa = await coaRes.json()
        coas.value = fullCoa || []
        let parsedBr = typeof brRes === 'string' ? JSON.parse(brRes) : brRes
        branches.value = Array.isArray(parsedBr) ? parsedBr : (parsedBr || [])
        gudangs.value = await gRes.json()
        products.value = await pRes.json()
        satuans.value = await satRes.json()

        // Fetch contact if editing
        const id = route.query.id
        if (id) {
            isEdit.value = true
            const res = await fetch(`${apiBase}/kontak.php?id=${id}`)
            if (res.ok) {
                const data = await res.json()
                if (data) {
                    form.value = { ...data, prices: data.prices || [] }
                }
            }
        }
        
    } catch (error) {
        console.error('Error fetching data:', error)
        Swal.fire('Error', 'Gagal memuat data pendukung', 'error')
    } finally {
        loading.value = false
    }
}

const submitForm = async () => {
    if (!form.value.kode || !form.value.nama) {
        Swal.fire('Peringatan', 'Kode dan Nama wajib diisi!', 'warning')
        return
    }
    
    submitting.value = true
    try {
        const response = await fetch(`${apiBase}/kontak.php` + (isEdit.value ? '?action=update' : '?action=create'), {
            method: isEdit.value ? 'PUT' : 'POST',
            body: JSON.stringify(form.value)
        })
        
        const result = await response.json()
        if (!response.ok) throw new Error(result.error || 'Terjadi kesalahan')

        Swal.fire({ icon: 'success', title: 'Berhasil!', text: result.message, showConfirmButton: false, timer: 1500 })
        router.push('/master/kontak')
    } catch (error) {
        Swal.fire({ icon: 'error', title: 'Gagal', text: error.message })
    } finally {
        submitting.value = false
    }
}

onMounted(() => {
    fetchData()
})
</script>
