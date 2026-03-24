<template>
  <div class="max-w-[1600px] mx-auto space-y-6 animate-fade-in">
    
    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
      <div>
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white">{{ t('pos_history.title') }}</h1>
        <p class="text-slate-500 text-sm mt-1">{{ t('pos_history.subtitle') }}</p>
      </div>
     
    </div>

    <!-- Summary Cards -->
    <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
        <div class="bg-white dark:bg-dark-800 p-6 rounded-xl border border-slate-200 dark:border-dark-700 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-sm font-medium text-slate-500">{{ t('pos_history.gross_revenue') }}</p>
                <h3 class="text-2xl font-bold text-green-600 mt-1">{{ formatCurrency(totalIn) }}</h3>
            </div>
            <div class="p-3 bg-green-100 text-green-600 rounded-lg">
                <ArrowDownLeft class="w-6 h-6" />
            </div>
        </div>
        <div class="bg-white dark:bg-dark-800 p-6 rounded-xl border border-slate-200 dark:border-dark-700 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-sm font-medium text-slate-500">{{ t('pos_history.total_expense') }}</p>
                <h3 class="text-2xl font-bold text-red-600 mt-1">{{ formatCurrency(totalOut) }}</h3>
            </div>
            <div class="p-3 bg-red-100 text-red-600 rounded-lg">
                <ArrowUpRight class="w-6 h-6" />
            </div>
        </div>
        <div class="bg-white dark:bg-dark-800 p-6 rounded-xl border border-slate-200 dark:border-dark-700 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-sm font-medium text-slate-500">{{ t('pos_history.net_balance') }}</p>
                <h3 class="text-2xl font-bold text-slate-900 dark:text-white mt-1">{{ formatCurrency(totalIn - totalOut) }}</h3>
            </div>
            <div class="p-3 bg-blue-100 text-blue-600 rounded-lg">
                <Banknote class="w-6 h-6" />
            </div>
        </div>
        <div class="bg-white dark:bg-dark-800 p-6 rounded-xl border border-slate-200 dark:border-dark-700 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-sm font-medium text-slate-500">{{ t('pos_history.transaction_count') }}</p>
                <h3 class="text-2xl font-bold text-slate-900 dark:text-white mt-1">{{ filteredTransactions.length }}</h3>
            </div>
            <div class="p-3 bg-slate-100 text-slate-600 rounded-lg">
                <Receipt class="w-6 h-6" />
            </div>
        </div>
    </div>

    <!-- Filters & Search -->
    <div class="bg-white dark:bg-dark-800 rounded-xl border border-slate-200 dark:border-dark-700 p-4 shadow-sm flex flex-col md:flex-row gap-4 justify-between items-center">
      
      <!-- Search -->
      <div class="relative w-full md:w-72">
        <Search class="absolute left-3 top-2.5 w-4 h-4 text-slate-400" />
        <input 
          v-model="search" 
          type="text" 
          :placeholder="t('pos_history.search_placeholder')" 
          class="w-full pl-10 pr-4 py-2 rounded-lg border border-slate-200 dark:border-dark-600 bg-slate-50 dark:bg-dark-900 focus:outline-none focus:ring-2 focus:ring-primary-500/20 focus:border-primary-500 transition-all text-sm"
        >
      </div>



      <!-- Date Filters -->
      <div class="flex flex-col sm:flex-row gap-2 w-full md:w-auto">
        <input v-model="startDate" type="date" class="px-4 py-2 text-xs rounded-lg border border-slate-200 dark:border-dark-600 bg-slate-50 dark:bg-dark-900 focus:outline-none focus:ring-2 focus:ring-primary-500/20 focus:border-primary-500 transition-all" :title="t('pos_history.start_date')">
        <input v-model="endDate" type="date" class="px-4 py-2 text-xs rounded-lg border border-slate-200 dark:border-dark-600 bg-slate-50 dark:bg-dark-900 focus:outline-none focus:ring-2 focus:ring-primary-500/20 focus:border-primary-500 transition-all" :title="t('pos_history.end_date')">
        <button
          type="button"
          @click="resetAllFilters"
          class="px-4 py-2 text-xs font-semibold rounded-lg border border-slate-200 dark:border-dark-600 text-slate-600 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-dark-900 transition-colors"
        >
          {{ t('pos_history.reset_filter') }}
        </button>
      </div>

    </div>

    <!-- Data Table -->
    <div class="bg-white dark:bg-dark-800 rounded-xl border border-slate-200 dark:border-dark-700 shadow-sm overflow-visible">
      <div class="overflow-x-auto overflow-y-visible">
        <table class="w-full text-sm text-left">
          <thead class="bg-slate-50 dark:bg-dark-900 text-slate-500 uppercase font-semibold text-xs border-b border-slate-200 dark:border-dark-700 select-none">
            <tr>
              <th @click="setSort('created_at')" class="px-6 py-4 w-32 cursor-pointer hover:bg-slate-100 dark:hover:bg-dark-800 transition-colors" >
                  <div class="flex items-center gap-1">
                      {{ t('pos_history.date') }}
                      <ArrowUp v-if="sortKey === 'created_at' && sortOrder === 'asc'" class="w-3 h-3" />
                      <ArrowDown v-if="sortKey === 'created_at' && sortOrder === 'desc'" class="w-3 h-3" />
                  </div>
              </th>
              <th @click="setSort('invoice_no')" class="px-6 py-4 w-40 cursor-pointer hover:bg-slate-100 dark:hover:bg-dark-800 transition-colors">
                   <div class="flex items-center gap-1">
                      {{ t('pos_history.invoice_number') }}
                      <ArrowUp v-if="sortKey === 'invoice_no' && sortOrder === 'asc'" class="w-3 h-3" />
                      <ArrowDown v-if="sortKey === 'invoice_no' && sortOrder === 'desc'" class="w-3 h-3" />
                  </div>
              </th>
              <th @click="setSort('customer_name')" class="px-6 py-4 cursor-pointer hover:bg-slate-100 dark:hover:bg-dark-800 transition-colors">
                   <div class="flex items-center gap-1">
                      {{ t('common.customer') }}
                      <ArrowUp v-if="sortKey === 'customer_name' && sortOrder === 'asc'" class="w-3 h-3" />
                      <ArrowDown v-if="sortKey === 'customer_name' && sortOrder === 'desc'" class="w-3 h-3" />
                  </div>
              </th>

              <th class="px-6 py-4 text-center relative">
                  <div class="flex items-center justify-center gap-2">
                      <span>{{ t('pos_history.type') }}</span>
                      <button :ref="setFilterButtonRef('type')" type="button" @click.stop="toggleHeaderFilter('type')" class="rounded p-1 hover:bg-slate-200 dark:hover:bg-dark-700">
                          <Filter class="w-3.5 h-3.5" />
                      </button>
                  </div>
              </th>
              <th class="px-6 py-4 text-center relative">
                  <div class="flex items-center justify-center gap-2">
                      <span>{{ t('pos_history.status') }}</span>
                      <button :ref="setFilterButtonRef('status')" type="button" @click.stop="toggleHeaderFilter('status')" class="rounded p-1 hover:bg-slate-200 dark:hover:bg-dark-700">
                          <Filter class="w-3.5 h-3.5" />
                      </button>
                  </div>
              </th>
              <th class="px-6 py-4 text-center relative">
                  <div class="flex items-center justify-center gap-2">
                      <span>{{ t('pos_history.payment_method') }}</span>
                      <button :ref="setFilterButtonRef('payment')" type="button" @click.stop="toggleHeaderFilter('payment')" class="rounded p-1 hover:bg-slate-200 dark:hover:bg-dark-700">
                          <Filter class="w-3.5 h-3.5" />
                      </button>
                  </div>
              </th>
              <th @click="setSort('total_amount')" class="px-6 py-4 text-right cursor-pointer hover:bg-slate-100 dark:hover:bg-dark-800 transition-colors">
                   <div class="flex items-center justify-end gap-1">
                      {{ t('pos_history.total_amount') }}
                      <ArrowUp v-if="sortKey === 'total_amount' && sortOrder === 'asc'" class="w-3 h-3" />
                      <ArrowDown v-if="sortKey === 'total_amount' && sortOrder === 'desc'" class="w-3 h-3" />
                  </div>
              </th>
              <th class="px-6 py-4 w-20"></th>
            </tr>
          </thead>
          <tbody class="divide-y divide-slate-100 dark:divide-dark-700">
            <template v-if="loading">
              <tr v-for="i in 5" :key="i">
                <td class="px-6 py-4"><div class="h-4 bg-slate-200 dark:bg-dark-700 rounded w-20 animate-pulse"></div></td>
                <td class="px-6 py-4"><div class="h-4 bg-slate-200 dark:bg-dark-700 rounded w-24 animate-pulse"></div></td>
                <td class="px-6 py-4"><div class="h-4 bg-slate-200 dark:bg-dark-700 rounded w-32 animate-pulse"></div></td>

                <td class="px-6 py-4"><div class="h-4 bg-slate-200 dark:bg-dark-700 rounded w-24 animate-pulse"></div></td>
                <td class="px-6 py-4"><div class="h-4 bg-slate-200 dark:bg-dark-700 rounded w-20 ml-auto animate-pulse"></div></td>
                <td></td>
              </tr>
            </template>
            
            <template v-else-if="filteredTransactions.length > 0">
              <tr v-for="item in paginatedTransactions" :key="item.id" class="hover:bg-slate-50 dark:hover:bg-dark-750 transition-colors group">
                <!-- Date -->
                <td class="px-6 py-4 font-mono text-slate-600 dark:text-slate-400 whitespace-nowrap">
                  {{ formatDate(item.created_at) }}
                </td>
                
                <!-- Invoice -->
                <td class="px-6 py-4 font-medium text-slate-900 dark:text-white whitespace-nowrap">
                  <span :class="item.status === 'void' ? 'line-through opacity-60 text-slate-500' : ''">{{ item.invoice_no }}</span>
                  <span v-if="item.status === 'void'" class="ml-2 inline-flex font-bold text-[10px] text-red-500 bg-red-50 px-1.5 rounded uppercase tracking-wider">VOID</span>
                </td>

                <!-- Customer -->
                <td class="px-6 py-4 text-slate-700 dark:text-slate-300 whitespace-nowrap">
                  <div>{{ item.customer_name || t('pos_history.customer_fallback') }}</div>
                  <div v-if="item.status === 'void' && item.void_reason" class="mt-1 text-xs text-red-600 dark:text-red-400 whitespace-normal">
                    Alasan void: {{ item.void_reason }}
                  </div>
                </td>



                <!-- Type Badge -->
                <td class="px-6 py-4 text-center whitespace-nowrap">
                  <span 
                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-bold border uppercase shadow-sm"
                    :class="item.transaction_type === 'out' 
                      ? 'bg-red-50 text-red-700 border-red-100 dark:bg-red-900/20 dark:text-red-400 dark:border-red-900/30' 
                      : 'bg-green-50 text-green-700 border-green-100 dark:bg-green-900/20 dark:text-green-400 dark:border-green-900/30'"
                  >
                    <ArrowUpRight v-if="item.transaction_type === 'out'" class="w-3 h-3" />
                    <ArrowDownLeft v-else class="w-3 h-3" />
                    {{ item.transaction_type === 'out' ? t('pos_history.expense') : t('pos_history.revenue') }}
                  </span>
                </td>

                <!-- Status -->
                <td class="px-6 py-4 text-center whitespace-nowrap">
                  <span
                    class="inline-flex items-center rounded-full px-2.5 py-1 text-[10px] font-bold uppercase"
                    :class="item.status === 'void'
                      ? 'bg-red-50 text-red-600 dark:bg-red-900/20 dark:text-red-400'
                      : 'bg-green-50 text-green-600 dark:bg-green-900/20 dark:text-green-400'"
                  >
                    {{ item.status === 'void' ? 'Void' : t('pos_history.posted') }}
                  </span>
                </td>

                <!-- Payment Method -->
                <td class="px-6 py-4 whitespace-nowrap">
                   <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-blue-50 text-blue-700 dark:bg-blue-900/20 dark:text-blue-400">
                      {{ getPaymentMethodLabel(item) }}
                   </span>
                </td>

                <td class="px-6 py-4 text-right font-mono font-bold whitespace-nowrap"
                    :class="[
                        item.status === 'void' ? 'text-slate-400 dark:text-slate-500 line-through' : '',
                        item.transaction_type === 'out' && item.status !== 'void' ? 'text-red-600 animate-pulse' : (item.status !== 'void' ? 'text-slate-900 dark:text-white' : '')
                    ]"
                >
                  {{ item.transaction_type === 'out' ? '-' : '' }}{{ formatCurrency(item.total_amount) }}
                </td>

                <!-- Action -->
                <td class="px-6 py-4 text-right opacity-0 group-hover:opacity-100 transition-opacity whitespace-nowrap flex gap-2 justify-end">
                  <button 
                    @click="viewDetails(item)"
                    class="p-2 text-primary-600 hover:bg-primary-50 rounded-lg transition-colors"
                    :title="t('pos_history.view_details')"
                  >
                    <Eye class="w-4 h-4" />
                  </button>
                  <button 
                    v-if="item.status !== 'void'"
                    @click="item.source_type === 'expense_entry' ? confirmVoidExpenseEntry(item.id) : confirmVoidPos(item.id)"
                    class="p-2 text-red-500 hover:bg-red-50 rounded-lg transition-colors"
                    :title="item.source_type === 'expense_entry' ? 'Batalkan (Void) Expense Entry Ini' : 'Batalkan (Void) Transaksi POS Ini'"
                  >
                    <XCircle class="w-4 h-4" />
                  </button>
                </td>
              </tr>
            </template>

            <tr v-else>
              <td colspan="8" class="px-6 py-12 text-center text-slate-500 dark:text-slate-400">
                <div class="flex flex-col items-center justify-center gap-2">
                  <FileX class="w-8 h-8 opacity-50" />
                  <p>{{ t('pos_history.no_records') }}</p>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
        <!-- Pagination Controls -->
        <div class="px-6 py-4 border-t border-slate-200 dark:border-dark-700 flex flex-col sm:flex-row items-center justify-between gap-4">
            <div class="flex items-center gap-2 text-sm text-slate-500 dark:text-slate-400">
                <span>{{ t('pos_history.show') }}</span>
                <select v-model="pageSize" class="border border-slate-300 dark:border-dark-600 rounded px-2 py-1 bg-white dark:bg-dark-800 outline-none focus:ring-1 focus:ring-primary-500">
                    <option :value="5">5</option>
                    <option :value="10">10</option>
                    <option :value="20">20</option>
                    <option :value="50">50</option>
                    <option :value="100">100</option>
                </select>
                <span>{{ t('pos_history.entries') }}</span>
                <span class="ml-2">
                    Showing {{ filteredTransactions.length ? ((currentPage - 1) * pageSize) + 1 : 0 }} to {{ Math.min(currentPage * pageSize, filteredTransactions.length) }} of {{ filteredTransactions.length }} entries
                </span>
            </div>

            <div class="flex items-center gap-2">
                <button 
                    @click="currentPage > 1 && currentPage--" 
                    :disabled="currentPage === 1"
                    class="px-3 py-1 text-sm rounded border border-slate-300 dark:border-dark-600 hover:bg-slate-50 dark:hover:bg-dark-700 disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
                >
                    {{ t('pos_history.previous') }}
                </button>
                
                <div class="flex gap-1">
                    <button 
                        v-for="page in visiblePages" 
                        :key="page"
                        @click="currentPage = page"
                        class="px-3 py-1 text-sm rounded border transition-colors"
                        :class="currentPage === page ? 'bg-primary-600 text-white border-primary-600' : 'border-slate-300 dark:border-dark-600 hover:bg-slate-50 dark:hover:bg-dark-700'"
                    >
                        {{ page }}
                    </button>
                </div>

                <button 
                    @click="currentPage < totalPages && currentPage++" 
                    :disabled="currentPage === totalPages"
                    class="px-3 py-1 text-sm rounded border border-slate-300 dark:border-dark-600 hover:bg-slate-50 dark:hover:bg-dark-700 disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
                >
                    {{ t('pos_history.next') }}
                </button>
            </div>
        </div>
    </div>

    <!-- Details Modal -->
    <div v-if="showDetails" class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4">
        <div class="bg-white dark:bg-dark-800 rounded-2xl shadow-2xl w-full max-w-2xl overflow-hidden flex flex-col max-h-[90vh]">
            <!-- Modal Header -->
            <div class="px-6 py-4 border-b border-slate-100 dark:border-dark-700 flex items-center justify-between bg-slate-50 dark:bg-dark-900">
                <div>
                    <h2 class="text-xl font-bold text-slate-900 dark:text-white flex items-center gap-2">
                        {{ selectedOrder?.invoice_no }}
                        <span 
                            class="inline-flex font-bold text-[9px] px-2 py-0.5 rounded uppercase tracking-wider border shadow-sm"
                            :class="selectedOrder?.transaction_type === 'out' ? 'bg-red-50 text-red-600 border-red-100' : 'bg-green-50 text-green-600 border-green-100'"
                        >
                            {{ selectedOrder?.transaction_type === 'out' ? t('pos_history.expense') : t('pos_history.revenue') }}
                        </span>
                        <span v-if="selectedOrder?.status === 'void'" class="inline-flex font-bold text-[9px] text-red-500 bg-red-100 px-2 py-0.5 rounded uppercase tracking-wider">VOID</span>
                    </h2>
                    <p class="text-xs text-slate-500">{{ formatDate(selectedOrder?.created_at) }} Ã¢â‚¬Â¢ Cashier: {{ selectedOrder?.cashier_name || 'Admin' }}</p>
                </div>
                <button @click="showDetails = false" class="p-2 text-slate-400 hover:text-slate-600 hover:bg-slate-200 rounded-full transition-all">
                    <X class="w-5 h-5" />
                </button>
            </div>

            <!-- Modal Content -->
            <div class="flex-1 overflow-y-auto p-6 space-y-6">
                <div class="inline-flex rounded-xl border border-slate-200 bg-slate-100 p-1 dark:border-dark-700 dark:bg-dark-900">
                    <button
                        type="button"
                        @click="activeDetailTab = 'detail'"
                        class="rounded-lg px-4 py-2 text-sm font-semibold transition-colors"
                        :class="activeDetailTab === 'detail' ? 'bg-white text-slate-900 shadow-sm dark:bg-dark-800 dark:text-white' : 'text-slate-500'"
                    >
                        Detail
                    </button>
                    <button
                        type="button"
                        @click="openJournalTab"
                        class="rounded-lg px-4 py-2 text-sm font-semibold transition-colors"
                        :class="activeDetailTab === 'journal' ? 'bg-white text-slate-900 shadow-sm dark:bg-dark-800 dark:text-white' : 'text-slate-500'"
                    >
                        {{ t('pos_history.journal_voucher') }}
                    </button>
                </div>

                <template v-if="activeDetailTab === 'detail'">
                <!-- Items Table -->
                <div>
                    <h4 class="text-xs font-bold text-slate-400 uppercase tracking-wider mb-3">
                      {{ selectedOrder?.source_type === 'expense_entry' ? 'Expense Details' : 'Items Purchased' }}
                    </h4>
                    <div v-if="detailsLoading" class="rounded-xl border border-slate-100 bg-slate-50 p-6 text-sm text-slate-500 dark:border-dark-700 dark:bg-dark-900">
                        {{ t('pos_history.loading_details') }}
                    </div>
                    <table v-else class="w-full text-sm">
                        <thead class="text-slate-500 border-b">
                            <tr>
                                <th class="py-2 text-left">{{ selectedOrder?.source_type === 'expense_entry' ? 'COA / Description' : 'Item' }}</th>
                                <th class="py-2 text-center w-20">{{ selectedOrder?.source_type === 'expense_entry' ? '' : 'Qty' }}</th>
                                <th class="py-2 text-right">{{ selectedOrder?.source_type === 'expense_entry' ? '' : 'Price' }}</th>
                                <th class="py-2 text-right">{{ selectedOrder?.source_type === 'expense_entry' ? 'Amount' : 'Subtotal' }}</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y">
                            <tr v-for="i in orderItems" :key="i.id">
                                <td class="py-3 font-medium">
                                  {{ selectedOrder?.source_type === 'expense_entry' ? (i.coa_name || i.description) : i.product_name }}
                                  <div v-if="selectedOrder?.source_type === 'expense_entry' && i.description && i.coa_name !== i.description" class="text-xs font-normal text-slate-500">
                                    {{ i.description }}
                                  </div>
                                  <div v-if="selectedOrder?.source_type !== 'expense_entry' && i.serial_numbers?.length" class="mt-1 text-xs font-normal text-sky-600 dark:text-sky-400">
                                    Serial: {{ i.serial_numbers.join(', ') }}
                                  </div>
                                </td>
                                <td class="py-3 text-center">{{ selectedOrder?.source_type === 'expense_entry' ? '-' : i.quantity }}</td>
                                <td class="py-3 text-right font-mono">{{ selectedOrder?.source_type === 'expense_entry' ? '-' : formatCurrency(i.price) }}</td>
                                <td class="py-3 text-right font-mono font-bold">{{ formatCurrency(selectedOrder?.source_type === 'expense_entry' ? i.amount : i.subtotal) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Financial Breakdown -->
                <div class="bg-slate-50 dark:bg-dark-900 rounded-xl p-4 space-y-2 text-sm border border-slate-100 dark:border-dark-700">
                    <div v-if="selectedOrder?.status === 'void' && selectedOrder?.void_reason" class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700 dark:border-red-900/40 dark:bg-red-900/10 dark:text-red-300">
                        Alasan void: {{ selectedOrder?.void_reason }}
                    </div>
                    <div class="flex justify-between text-slate-600">
                        <span>Subtotal</span>
                        <span class="font-mono">{{ formatCurrency(selectedOrder?.source_type === 'expense_entry' ? selectedOrder?.total_amount : selectedOrder?.subtotal_amount) }}</span>
                    </div>
                    <div v-if="selectedOrder?.tax_amount > 0" class="flex justify-between text-slate-500">
                        <span class="flex items-center gap-1">
                            Pajak ({{ parseFloat(selectedOrder?.tax_rate) }}%)
                            <span class="text-[10px] bg-amber-100 text-amber-700 px-1.5 py-0.5 rounded font-bold uppercase">{{ selectedOrder?.tax_type }}</span>
                        </span>
                        <span class="font-mono text-amber-600">+{{ formatCurrency(selectedOrder?.tax_amount) }}</span>
                    </div>
                    <div class="flex justify-between text-lg font-extrabold text-slate-900 dark:text-white pt-2 border-t mt-2">
                        <span>{{ selectedOrder?.transaction_type === 'out' ? 'Total Expense' : 'Total Paid' }}</span>
                        <span class="text-primary-600">{{ formatCurrency(selectedOrder?.total_amount) }}</span>
                    </div>
                </div>

                <!-- Cash Details (if any) -->
                <div v-if="selectedOrder?.source_type !== 'expense_entry' && selectedOrder?.cash_paid > 0" class="grid grid-cols-2 gap-4">
                    <div class="p-3 bg-blue-50 dark:bg-blue-900/10 rounded-xl border border-blue-100 dark:border-blue-900/30">
                        <p class="text-[10px] font-bold text-blue-600 uppercase">Amount Paid</p>
                        <p class="text-lg font-mono font-bold">{{ formatCurrency(selectedOrder?.cash_paid) }}</p>
                    </div>
                    <div class="p-3 bg-emerald-50 dark:bg-emerald-900/10 rounded-xl border border-emerald-100 dark:border-emerald-900/30">
                        <p class="text-[10px] font-bold text-emerald-600 uppercase">Change</p>
                        <p class="text-lg font-mono font-bold text-emerald-600">{{ formatCurrency(selectedOrder?.cash_change) }}</p>
                    </div>
                </div>

                <!-- Customer Info -->
                <div class="flex items-center gap-3 text-sm text-slate-500 border-t pt-4">
                    <User class="w-4 h-4" />
                    <span>{{ t('common.customer') }}: <b>{{ selectedOrder?.customer_name || t('pos_history.customer_fallback') }}</b></span>
                    <span class="mx-2">Ã¢â‚¬Â¢</span>
                    <CreditCard class="w-4 h-4" />
                    <span>Method: <b>{{ getPaymentMethodLabel(selectedOrder) }}</b></span>
                </div>
                </template>

                <template v-else>
                    <div class="rounded-xl border border-slate-100 bg-slate-50 p-4 dark:border-dark-700 dark:bg-dark-900">
                        <div class="grid gap-3 text-sm text-slate-600 dark:text-slate-300 sm:grid-cols-2">
                            <div>
                                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Journal Number</p>
                                <p class="mt-1 font-semibold text-slate-900 dark:text-white">{{ journalData?.journal_number || journalReferenceNumber || '-' }}</p>
                            </div>
                            <div>
                                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Journal Date</p>
                                <p class="mt-1 font-semibold text-slate-900 dark:text-white">{{ journalData?.journal_date || '-' }}</p>
                            </div>
                            <div class="sm:col-span-2">
                                <p class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Description</p>
                                <p class="mt-1 text-slate-700 dark:text-slate-300">{{ journalData?.description || '-' }}</p>
                            </div>
                        </div>
                    </div>

                    <div v-if="journalLoading" class="rounded-xl border border-slate-100 bg-slate-50 p-6 text-sm text-slate-500 dark:border-dark-700 dark:bg-dark-900">
                        Loading journal voucher...
                    </div>
                    <div v-else-if="journalError" class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-600 dark:border-red-900/40 dark:bg-red-900/10 dark:text-red-400">
                        {{ journalError }}
                    </div>
                    <div v-else class="overflow-hidden rounded-xl border border-slate-100 dark:border-dark-700">
                        <table class="w-full text-sm">
                            <thead class="bg-slate-50 text-slate-500 dark:bg-dark-900">
                                <tr>
                                    <th class="px-4 py-3 text-left font-semibold">Account</th>
                                    <th class="px-4 py-3 text-right font-semibold">Debit</th>
                                    <th class="px-4 py-3 text-right font-semibold">Credit</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 bg-white dark:divide-dark-700 dark:bg-dark-800">
                                <tr v-for="(line, index) in journalLines" :key="line.line_id || index">
                                    <td class="px-4 py-3">
                                        <div class="font-semibold text-slate-900 dark:text-white">{{ line.coa_code }} - {{ line.coa_name }}</div>
                                        <div v-if="line.description" class="text-xs text-slate-500">{{ line.description }}</div>
                                    </td>
                                    <td class="px-4 py-3 text-right font-mono text-blue-600">{{ Number(line.debit) ? formatCurrency(line.debit) : '-' }}</td>
                                    <td class="px-4 py-3 text-right font-mono text-emerald-600">{{ Number(line.credit) ? formatCurrency(line.credit) : '-' }}</td>
                                </tr>
                                <tr v-if="!journalLines.length">
                                    <td colspan="3" class="px-4 py-6 text-center text-slate-500">Tidak ada line journal.</td>
                                </tr>
                            </tbody>
                            <tfoot class="bg-slate-50 dark:bg-dark-900">
                                <tr>
                                    <td class="px-4 py-3 text-right font-bold text-slate-700 dark:text-slate-200">Total</td>
                                    <td class="px-4 py-3 text-right font-mono font-bold text-blue-600">{{ formatCurrency(journalData?.total_debit || 0) }}</td>
                                    <td class="px-4 py-3 text-right font-mono font-bold text-emerald-600">{{ formatCurrency(journalData?.total_credit || 0) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </template>
            </div>

            <!-- Modal Footer -->
            <div class="px-6 py-4 bg-slate-50 dark:bg-dark-900 border-t border-slate-100 dark:border-dark-700 flex justify-end gap-3">
                <button @click="showDetails = false" class="px-6 py-2 bg-white dark:bg-dark-800 text-slate-700 border border-slate-200 dark:border-dark-600 font-bold rounded-xl hover:bg-slate-50">Close</button>
            </div>
        </div>
    </div>

    <Teleport to="body">
      <div
        v-if="openHeaderFilter"
        ref="headerFilterPanel"
        :style="filterPanelStyle"
        class="fixed z-[99999] rounded-xl border border-slate-200 bg-white p-3 text-left normal-case shadow-xl dark:border-dark-700 dark:bg-dark-800"
      >
        <template v-if="openHeaderFilter === 'type'">
          <p class="mb-2 text-[11px] font-bold uppercase tracking-wider text-slate-400">Filter Type</p>
          <label v-for="option in typeFilterOptions" :key="option.value" class="flex items-center gap-2 rounded-lg px-2 py-2 text-sm text-slate-600 hover:bg-slate-50 dark:text-slate-300 dark:hover:bg-dark-700">
            <input :checked="selectedTypes.includes(option.value)" type="checkbox" class="rounded border-slate-300 text-primary-600 focus:ring-primary-500" @change="toggleTypeFilter(option.value)">
            <span>{{ option.label }}</span>
          </label>
          <button type="button" class="mt-2 text-xs font-semibold text-primary-600" @click="resetTypeFilter">Reset</button>
        </template>

        <template v-else-if="openHeaderFilter === 'status'">
          <p class="mb-2 text-[11px] font-bold uppercase tracking-wider text-slate-400">Filter Status</p>
          <label v-for="option in statusFilterOptions" :key="option.value" class="flex items-center gap-2 rounded-lg px-2 py-2 text-sm text-slate-600 hover:bg-slate-50 dark:text-slate-300 dark:hover:bg-dark-700">
            <input :checked="selectedStatuses.includes(option.value)" type="checkbox" class="rounded border-slate-300 text-primary-600 focus:ring-primary-500" @change="toggleStatusFilter(option.value)">
            <span>{{ option.label }}</span>
          </label>
          <button type="button" class="mt-2 text-xs font-semibold text-primary-600" @click="resetStatusFilter">Reset</button>
        </template>

        <template v-else-if="openHeaderFilter === 'payment'">
          <p class="mb-2 text-[11px] font-bold uppercase tracking-wider text-slate-400">Filter Payment</p>
          <label v-for="option in paymentMethodOptions" :key="option.value" class="flex items-center gap-2 rounded-lg px-2 py-2 text-sm text-slate-600 hover:bg-slate-50 dark:text-slate-300 dark:hover:bg-dark-700">
            <input :checked="selectedPaymentMethods.includes(option.value)" type="checkbox" class="rounded border-slate-300 text-primary-600 focus:ring-primary-500" @change="togglePaymentMethodFilter(option.value)">
            <span>{{ option.label }}</span>
          </label>
          <p v-if="!paymentMethodOptions.length" class="px-2 py-2 text-sm text-slate-400">Belum ada data master pembayaran.</p>
          <button type="button" class="mt-2 text-xs font-semibold text-primary-600" @click="resetPaymentMethodFilter">Reset</button>
        </template>
      </div>
    </Teleport>

  </div>
</template>

<script setup>
const { withApi } = useAppPath()
import { ref, watch, computed, onMounted, onBeforeUnmount, nextTick } from 'vue'
import { Search, FileX, ShoppingCart, Banknote, Receipt, ArrowUp, ArrowDown, Eye, X, User, CreditCard, XCircle, ArrowDownLeft, ArrowUpRight, Filter } from 'lucide-vue-next'
import { useDebounceFn } from '@vueuse/core'
import Swal from 'sweetalert2'
const { locale, t } = useLocale()

const transactions = ref([])
const loading = ref(true)
const search = ref('')
const today = new Date().toLocaleDateString('sv-SE', { timeZone: 'Asia/Makassar' })
const startDate = ref(today)
const endDate = ref(today)
const currentPage = ref(1)
const pageSize = ref(10)
const sortKey = ref('created_at')
const sortOrder = ref('desc')
const openHeaderFilter = ref(null)
const selectedTypes = ref(['in', 'out'])
const selectedStatuses = ref(['posted', 'void'])
const paymentMethods = ref([])
const selectedPaymentMethods = ref([])
const hasInitializedPaymentMethodFilter = ref(false)
const headerFilterPanel = ref(null)
const filterPanelStyle = ref({})
const filterButtonRefs = ref({})

const showDetails = ref(false)
const selectedOrder = ref(null)
const orderItems = ref([])
const detailsLoading = ref(false)
const activeDetailTab = ref('detail')
const journalLoading = ref(false)
const journalError = ref('')
const journalData = ref(null)
const journalLines = ref([])

const typeFilterOptions = [
    { label: 'Revenue', value: 'in' },
    { label: 'Expense', value: 'out' }
]

const statusFilterOptions = [
    { label: t('pos_history.posted'), value: 'posted' },
    { label: 'Void', value: 'void' }
]

const getPaymentMethodLabel = (item) => {
    const rawLabel = String(item?.payment_method_name || '').trim()

    if (rawLabel) return rawLabel
    if (item?.source_type === 'expense_entry') return 'Cash Account'

    return 'Cash'
}

const paymentMethodOptions = computed(() => {
    const masterOptions = paymentMethods.value
        .filter(method => Number(method.is_active ?? 1) === 1)
        .map(method => ({
            label: method.name,
            value: method.name
        }))

    const transactionOptions = transactions.value
        .map(item => getPaymentMethodLabel(item))
        .filter(Boolean)
        .map(name => ({
            label: name,
            value: name
        }))

    const merged = [...masterOptions, ...transactionOptions]
    const unique = new Map()

    for (const option of merged) {
        if (!unique.has(option.value)) {
            unique.set(option.value, option)
        }
    }

    return Array.from(unique.values()).sort((a, b) => a.label.localeCompare(b.label))
})

const { branchId, initBranch, setBranch } = useCurrentBranch()

const filterBranch = computed({
  get: () => branchId.value,
  set: (val) => setBranch(val)
})

const parseLocalDateTime = (value) => {
    if (!value) return null

    if (/^\d{4}-\d{2}-\d{2}$/.test(String(value))) {
        return new Date(`${value}T00:00:00`)
    }

    return new Date(value)
}

const formatCurrency = (val) => new Intl.NumberFormat(locale.value === 'en' ? 'en-US' : 'id-ID', { style: 'currency', currency: 'IDR', minimumFractionDigits: 0 }).format(val)
const formatDate = (date) => {
    const parsedDate = parseLocalDateTime(date)
    if (!parsedDate || Number.isNaN(parsedDate.getTime())) return '-'

    return parsedDate.toLocaleDateString('id-ID', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    })
}
const journalReferenceNumber = computed(() => selectedOrder.value?.invoice_no || selectedOrder.value?.transaction_number || '')

const totalIn = computed(() => {
    return filteredTransactions.value
        .filter(i => i.transaction_type !== 'out' && i.status !== 'void')
        .reduce((sum, item) => sum + Number(item.total_amount || 0), 0)
})

const totalOut = computed(() => {
    return filteredTransactions.value
        .filter(i => i.transaction_type === 'out' && i.status !== 'void')
        .reduce((sum, item) => sum + Number(item.total_amount || 0), 0)
})

const filteredTransactions = computed(() => {
    return transactions.value.filter((item) => {
        const normalizedStatus = item.status === 'void' ? 'void' : 'posted'
        const normalizedPaymentMethod = getPaymentMethodLabel(item)
        const matchesPaymentMethod = !selectedPaymentMethods.value.length
            || selectedPaymentMethods.value.includes(normalizedPaymentMethod)

        return selectedTypes.value.includes(item.transaction_type)
            && selectedStatuses.value.includes(normalizedStatus)
            && matchesPaymentMethod
    })
})

const sortedTransactions = computed(() => {
    let data = [...filteredTransactions.value]
    if (sortKey.value) {
        data.sort((a, b) => {
            let valA = a[sortKey.value]
            let valB = b[sortKey.value]
            
            // Handle number sorting
            if (sortKey.value === 'total_amount') {
                valA = Number(valA)
                valB = Number(valB)
            }
            // Handle date string sorting
            if (sortKey.value === 'created_at') {
                valA = parseLocalDateTime(valA)?.getTime?.() || 0
                valB = parseLocalDateTime(valB)?.getTime?.() || 0
            }

            if (valA < valB) return sortOrder.value === 'asc' ? -1 : 1
            if (valA > valB) return sortOrder.value === 'asc' ? 1 : -1
            
            // Secondary sort by ID if Primary Sort is equal
            return b.id - a.id
        })
    }
    return data
})

const paginatedTransactions = computed(() => {
    const start = (currentPage.value - 1) * pageSize.value
    const end = start + pageSize.value
    return sortedTransactions.value.slice(start, end)
})

const totalPages = computed(() => Math.max(1, Math.ceil(filteredTransactions.value.length / pageSize.value)))

const visiblePages = computed(() => {
    let pages = []
    let startPage = Math.max(1, currentPage.value - 2)
    let endPage = Math.min(totalPages.value, startPage + 4)
    
    if (endPage - startPage < 4) {
        startPage = Math.max(1, endPage - 4)
    }
    
    for (let i = startPage; i <= endPage; i++) {
        pages.push(i)
    }
    return pages
})

const setFilterButtonRef = (filterName) => (el) => {
    if (el) {
        filterButtonRefs.value[filterName] = el
    }
}

const updateFilterPanelPosition = () => {
    if (!openHeaderFilter.value) return

    const button = filterButtonRefs.value[openHeaderFilter.value]
    if (!button) return

    const rect = button.getBoundingClientRect()
    const panelWidth = openHeaderFilter.value === 'payment' ? 224 : 192
    const left = Math.max(12, Math.min(window.innerWidth - panelWidth - 12, rect.right - panelWidth))

    filterPanelStyle.value = {
        top: `${rect.bottom + 8}px`,
        left: `${left}px`,
        width: `${panelWidth}px`
    }
}

const toggleHeaderFilter = (filterName) => {
    openHeaderFilter.value = openHeaderFilter.value === filterName ? null : filterName
    if (openHeaderFilter.value) {
        nextTick(updateFilterPanelPosition)
    }
}

const handleViewportChange = () => {
    if (openHeaderFilter.value) {
        updateFilterPanelPosition()
    }
}

const handleDocumentClick = (event) => {
    if (!openHeaderFilter.value) return

    const activeButton = filterButtonRefs.value[openHeaderFilter.value]
    const clickedInsideButton = activeButton?.contains(event.target)
    const clickedInsidePanel = headerFilterPanel.value?.contains(event.target)

    if (!clickedInsideButton && !clickedInsidePanel) {
        openHeaderFilter.value = null
    }
}

const toggleTypeFilter = (value) => {
    selectedTypes.value = selectedTypes.value.includes(value)
        ? selectedTypes.value.filter(item => item !== value)
        : [...selectedTypes.value, value]
    currentPage.value = 1
}

const toggleStatusFilter = (value) => {
    selectedStatuses.value = selectedStatuses.value.includes(value)
        ? selectedStatuses.value.filter(item => item !== value)
        : [...selectedStatuses.value, value]
    currentPage.value = 1
}

const resetTypeFilter = () => {
    selectedTypes.value = typeFilterOptions.map(option => option.value)
    currentPage.value = 1
}

const resetStatusFilter = () => {
    selectedStatuses.value = statusFilterOptions.map(option => option.value)
    currentPage.value = 1
}

const togglePaymentMethodFilter = (value) => {
    selectedPaymentMethods.value = selectedPaymentMethods.value.includes(value)
        ? selectedPaymentMethods.value.filter(item => item !== value)
        : [...selectedPaymentMethods.value, value]
    currentPage.value = 1
}

const resetPaymentMethodFilter = () => {
    selectedPaymentMethods.value = paymentMethodOptions.value.map(option => option.value)
    currentPage.value = 1
}

const resetAllFilters = () => {
    search.value = ''
    startDate.value = today
    endDate.value = today
    selectedTypes.value = typeFilterOptions.map(option => option.value)
    selectedStatuses.value = statusFilterOptions.map(option => option.value)
    selectedPaymentMethods.value = paymentMethodOptions.value.map(option => option.value)
    sortKey.value = 'created_at'
    sortOrder.value = 'desc'
    currentPage.value = 1
    pageSize.value = 10
    openHeaderFilter.value = null
}

const setSort = (key) => {
    if (sortKey.value === key) {
        sortOrder.value = sortOrder.value === 'asc' ? 'desc' : 'asc'
    } else {
        sortKey.value = key
        sortOrder.value = 'asc' // Default to asc for new column, or desc? Usually desc for date/amount is better default but asc is standard.
    }
}

const fetchHistory = async () => {
  loading.value = true
  try {
    const isLocal = window.location.hostname === 'localhost'
    const port = window.location.port
    const apiBase = (isLocal && port === '3000') ? 'http://localhost/Zynero_Vue/api-php' : withApi('')
    
    // Build Query
    const params = new URLSearchParams({
        start_date: startDate.value,
        end_date: endDate.value,
        search: search.value
    })
    
    if (branchId.value) {
        params.append('branch_id', branchId.value)
    }

    const res = await fetch(`${apiBase}/pos_history.php?${params.toString()}`)
    const result = await res.json()
    
    if (result.status === 'success') {
        transactions.value = result.data
        openHeaderFilter.value = null
    } else {
        transactions.value = []
    }
  } catch (e) {
    console.error(e)
  } finally {
    loading.value = false
  }
}

const fetchPaymentMethods = async () => {
    try {
        const isLocal = window.location.hostname === 'localhost'
        const port = window.location.port
        const apiBase = (isLocal && port === '3000') ? 'http://localhost/Zynero_Vue/api-php' : withApi('')

        const res = await fetch(`${apiBase}/payment_methods.php`)
        const result = await res.json()
        paymentMethods.value = Array.isArray(result) ? result : []
    } catch (e) {
        paymentMethods.value = []
        console.error(e)
    }
}

const viewDetails = async (order) => {
    selectedOrder.value = order
    showDetails.value = true
    activeDetailTab.value = 'detail'
    orderItems.value = []
    detailsLoading.value = true
    journalLoading.value = false
    journalError.value = ''
    journalData.value = null
    journalLines.value = []
    
    try {
        const isLocal = window.location.hostname === 'localhost'
        const port = window.location.port
        const apiBase = (isLocal && port === '3000') ? 'http://localhost/Zynero_Vue/api-php' : withApi('')
        
        if (order.source_type === 'expense_entry') {
            const res = await fetch(`${apiBase}/finance_cash_transaction_detail.php?id=${order.id}`)
            const result = await res.json()
            if (!result.error) {
                orderItems.value = result.lines || []
                selectedOrder.value = {
                    ...selectedOrder.value,
                    ...result,
                    source_type: 'expense_entry',
                    created_at: result.transaction_date,
                    customer_name: selectedOrder.value?.customer_name || 'Expense Entry',
                    payment_method_name: result.cash_account_name || selectedOrder.value?.payment_method_name
                }
            }
        } else {
            const res = await fetch(`${apiBase}/pos_order_details.php?order_id=${order.id}`)
            const result = await res.json()
            if (result.status === 'success') {
                orderItems.value = result.items
                selectedOrder.value = { ...result.order, source_type: 'pos' }
            }
        }
    } catch (e) {
        console.error(e)
    } finally {
        detailsLoading.value = false
    }
}

const fetchJournalVoucher = async () => {
    if (!journalReferenceNumber.value) {
        journalError.value = t('pos_history.journal_unavailable')
        return
    }

    journalLoading.value = true
    journalError.value = ''

    try {
        const isLocal = window.location.hostname === 'localhost'
        const port = window.location.port
        const apiBase = (isLocal && port === '3000') ? 'http://localhost/Zynero_Vue/api-php' : withApi('')

        const res = await fetch(`${apiBase}/finance_journal_by_no.php?no=${encodeURIComponent(journalReferenceNumber.value)}`)
        const result = await res.json()

        if (!res.ok || result.error) {
            throw new Error(result.error || t('pos_history.journal_not_found'))
        }

        journalData.value = result
        journalLines.value = result.lines || []
    } catch (e) {
        journalData.value = null
        journalLines.value = []
        journalError.value = e.message || t('pos_history.journal_load_failed')
    } finally {
        journalLoading.value = false
    }
}

const openJournalTab = async () => {
    activeDetailTab.value = 'journal'
    if (!journalData.value && !journalLoading.value) {
        await fetchJournalVoucher()
    }
}

const confirmVoidExpenseEntry = async (cashId) => {
  const result = await Swal.fire({
    title: t('pos_history.void_expense_title'),
    text: t('pos_history.void_expense_text'),
    icon: 'warning',
    input: 'textarea',
    inputPlaceholder: 'Masukkan alasan void di sini...',
    inputAttributes: {
      'aria-label': 'Masukkan alasan void'
    },
    showCancelButton: true,
    confirmButtonColor: '#ef4444',
    cancelButtonColor: '#64748b',
    confirmButtonText: t('pos_history.void_expense_confirm'),
    preConfirm: (reason) => {
      if (!reason) {
        Swal.showValidationMessage('Alasan harus diisi untuk melakukan void')
      }
      return reason
    }
  })

  if (result.isConfirmed) {
    try {
      const isLocal = typeof window !== 'undefined' && window.location.hostname === 'localhost'
      const port = typeof window !== 'undefined' ? window.location.port : ''
      const apiBase = (isLocal && port === '3000') ? 'http://localhost/Zynero_Vue/api-php' : withApi('')

      Swal.fire({ title: t('pos_history.processing'), allowOutsideClick: false, didOpen: () => Swal.showLoading() })

      const res = await $fetch(`${apiBase}/finance_cash_transaction.php`, {
        method: 'DELETE',
        body: { cash_id: cashId, reason: result.value }
      })

      const parsed = typeof res === 'string' ? JSON.parse(res) : res
      if (parsed.error) throw new Error(parsed.error)

      await Swal.fire(t('pos_history.void_expense_success_title'), t('pos_history.void_expense_success_text'), 'success')
      if (selectedOrder.value?.id === cashId && selectedOrder.value?.source_type === 'expense_entry') {
        showDetails.value = false
      }
      fetchHistory()
    } catch (e) {
      Swal.fire(t('pos.error_title'), e.message || t('pos_history.void_expense_failed'), 'error')
    }
  }
}

const confirmVoidPos = async (orderId) => {
  const result = await Swal.fire({
    title: t('pos_history.void_pos_title'),
    text: t('pos_history.void_pos_text'),
    icon: 'warning',
    input: 'textarea',
    inputPlaceholder: 'Masukkan alasan void di sini...',
    inputAttributes: {
      'aria-label': 'Masukkan alasan void'
    },
    showCancelButton: true,
    confirmButtonColor: '#ef4444',
    cancelButtonColor: '#64748b',
    confirmButtonText: t('pos_history.void_pos_confirm'),
    preConfirm: (reason) => {
      if (!reason) {
        Swal.showValidationMessage('Alasan harus diisi untuk melakukan void')
      }
      return reason
    }
  })

  if (result.isConfirmed) {
    try {
      const isLocal = typeof window !== 'undefined' && window.location.hostname === 'localhost'
      const port = typeof window !== 'undefined' ? window.location.port : ''
      const apiBase = (isLocal && port === '3000') ? 'http://localhost/Zynero_Vue/api-php' : withApi('')

      Swal.fire({ title: t('pos_history.processing'), allowOutsideClick: false, didOpen: () => Swal.showLoading() })

      const res = await fetch(`${apiBase}/pos.php?action=void`, {
        method: 'POST',
        body: JSON.stringify({ order_id: orderId, reason: result.value }) // API uses json_decode
      })

      const parsed = await res.json()
      if (parsed.error) throw new Error(parsed.error)

      await Swal.fire(t('pos_history.void_expense_success_title'), t('pos_history.void_pos_success_text'), 'success')
      fetchHistory() // Refresh list
    } catch (e) {
      Swal.fire(t('pos.error_title'), e.message || t('pos_history.void_failed'), 'error')
    }
  }
}

// Watchers
watch([startDate, endDate, branchId], () => fetchHistory())
watch([filteredTransactions, pageSize], () => {
    if (currentPage.value > totalPages.value) {
        currentPage.value = totalPages.value
    }
})
watch(paymentMethodOptions, (options) => {
    const optionValues = options.map(option => option.value)

    if (!hasInitializedPaymentMethodFilter.value) {
        selectedPaymentMethods.value = optionValues
        hasInitializedPaymentMethodFilter.value = true
        return
    }

    const previousSelected = selectedPaymentMethods.value
    const hadAllSelected = previousSelected.length > 0 && previousSelected.every(value => optionValues.includes(value) || !paymentMethodOptions.value.find(option => option.value === value))

    if (hadAllSelected) {
        selectedPaymentMethods.value = optionValues
        return
    }

    selectedPaymentMethods.value = previousSelected.filter(value => optionValues.includes(value))
})

const debouncedSearch = useDebounceFn(() => {
  fetchHistory()
}, 500)

watch(search, debouncedSearch)

onMounted(() => {
    document.addEventListener('click', handleDocumentClick, true)
    window.addEventListener('resize', handleViewportChange)
    window.addEventListener('scroll', handleViewportChange, true)
    initBranch()
    fetchPaymentMethods()
    fetchHistory()
})

onBeforeUnmount(() => {
    document.removeEventListener('click', handleDocumentClick, true)
    window.removeEventListener('resize', handleViewportChange)
    window.removeEventListener('scroll', handleViewportChange, true)
})
</script>




