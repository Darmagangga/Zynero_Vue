<template>
  <div class="min-h-screen bg-slate-50 dark:bg-dark-900 font-sans text-slate-900 dark:text-slate-100 transition-colors duration-300">
    
    <!-- Mobile Sidebar Backdrop -->
    <div v-if="isSidebarOpen" @click="isSidebarOpen = false" class="fixed inset-0 z-40 bg-slate-900/50 backdrop-blur-sm lg:hidden transition-opacity"></div>

    <!-- Sidebar -->
    <aside 
      class="fixed top-0 left-0 z-50 h-screen bg-white dark:bg-dark-800 border-r border-slate-200 dark:border-dark-700 transform transition-all duration-300 ease-in-out lg:translate-x-0 flex flex-col"
      :class="[
        isSidebarOpen ? 'translate-x-0' : '-translate-x-full',
        isSidebarCollapsed ? 'w-20' : 'w-72'
      ]"
    >
      <!-- Logo -->
      <div class="h-16 flex items-center border-b border-slate-100 dark:border-dark-700 overflow-hidden whitespace-nowrap"
        :class="isSidebarCollapsed ? 'justify-center px-0' : 'px-6'"
      >
        <div class="flex items-center gap-2 transition-all duration-300">
          <div v-if="appSettings.company_logo" class="w-10 h-10 shrink-0 flex items-center justify-center">
            <img :src="withBase(`/uploads/logo/${appSettings.company_logo}`)" class="h-10 w-auto object-contain" />
          </div>
          <div v-else class="w-8 h-8 rounded-lg bg-primary-600 text-white flex items-center justify-center shrink-0">
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" class="w-5 h-5">
              <path d="M11.644 1.59a.75.75 0 01.712 0l9.75 5.25a.75.75 0 010 1.32l-9.75 5.25a.75.75 0 01-.712 0l-9.75-5.25a.75.75 0 010-1.32l9.75-5.25z" />
              <path d="M3.265 10.602l7.668 4.129a2.25 2.25 0 002.134 0l7.668-4.13 1.37.739a.75.75 0 010 1.32l-9.75 5.25a.75.75 0 01-.71 0l-9.75-5.25a.75.75 0 010-1.32l1.37-.738z" />
            </svg>
          </div>
          <span 
            class="text-2xl font-bold tracking-tight bg-gradient-to-r from-primary-600 to-indigo-600 bg-clip-text text-transparent origin-left transition-all duration-300"
            :class="isSidebarCollapsed ? 'opacity-0 w-0 scale-0' : 'opacity-100 w-auto scale-100'"
          >
            {{ appSettings.company_name }}
          </span>
        </div>
      </div>

      <!-- Navigation -->
      <nav class="flex-1 overflow-y-auto py-6 space-y-1" :class="isSidebarCollapsed ? 'px-2' : 'px-4'">
        
        <div class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2 transition-all duration-300 whitespace-nowrap overflow-hidden"
             :class="isSidebarCollapsed ? 'opacity-0 h-0 text-[0px]' : 'px-2 opacity-100'"
        >
          {{ t('nav.main_menu') }}
        </div>
        
        <NuxtLink v-if="hasPermission('menu_dashboard')" to="/" class="flex items-center gap-3 py-2.5 rounded-lg text-sm font-medium transition-colors hover:bg-slate-100 dark:hover:bg-dark-700 min-w-0" 
          :class="isSidebarCollapsed ? 'justify-center px-0' : 'px-3'"
          active-class="bg-primary-50 text-primary-600 dark:bg-primary-900/20 dark:text-primary-400"
        >
          <LayoutDashboard class="w-5 h-5 shrink-0" />
          <span class="whitespace-nowrap transition-all duration-300 origin-left" 
            :class="isSidebarCollapsed ? 'opacity-0 w-0 overflow-hidden' : 'opacity-100 w-auto'"
          >{{ t('nav.dashboard') }}</span>
        </NuxtLink>


        <!-- Finance Group -->
        <div v-if="hasPermission('menu_journal') || hasPermission('menu_ledger') || hasPermission('menu_pos') || hasPermission('menu_pos_history')">
            <div class="my-4 border-t border-slate-100 dark:border-dark-700"></div>
            <div class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2 transition-all duration-300 whitespace-nowrap overflow-hidden"
                 :class="isSidebarCollapsed ? 'opacity-0 h-0 text-[0px]' : 'px-2 opacity-100'"
            >
              {{ t('nav.finance') }}
            </div>
        </div>

        
        <NuxtLink v-if="hasPermission('menu_pos')" to="/pos" class="flex items-center gap-3 py-2.5 rounded-lg text-sm font-medium transition-colors hover:bg-slate-100 dark:hover:bg-dark-700 min-w-0"
           :class="isSidebarCollapsed ? 'justify-center px-0' : 'px-3'"
           active-class="bg-primary-50 text-primary-600 dark:bg-primary-900/20 dark:text-primary-400"
        >
          <ShoppingBag class="w-5 h-5 shrink-0" />
          <span class="whitespace-nowrap transition-all duration-300 origin-left" 
            :class="isSidebarCollapsed ? 'opacity-0 w-0 overflow-hidden' : 'opacity-100 w-auto'"
          >{{ t('nav.pos') }}</span>
        </NuxtLink>

         <NuxtLink v-if="hasPermission('menu_pos')" to="/pos/expense-entry" class="flex items-center gap-3 py-2.5 rounded-lg text-sm font-medium transition-colors hover:bg-slate-100 dark:hover:bg-dark-700 min-w-0"
           :class="isSidebarCollapsed ? 'justify-center px-0' : 'px-3'"
           active-class="bg-primary-50 text-red-600 dark:bg-primary-900/20 dark:text-red-400"
        >
          <TrendingDown class="w-5 h-5 shrink-0 text-red-500" />
          <span class="whitespace-nowrap transition-all duration-300 origin-left" 
            :class="isSidebarCollapsed ? 'opacity-0 w-0 overflow-hidden' : 'opacity-100 w-auto'"
          >{{ t('nav.expense_entry') }}</span>
        </NuxtLink>
   
        <NuxtLink v-if="hasPermission('menu_pos_history')" to="/pos/history" class="flex items-center gap-3 py-2.5 rounded-lg text-sm font-medium transition-colors hover:bg-slate-100 dark:hover:bg-dark-700 min-w-0"
           :class="isSidebarCollapsed ? 'justify-center px-0' : 'px-3'"
           active-class="bg-primary-50 text-primary-600 dark:bg-primary-900/20 dark:text-primary-400">
          <History class="w-5 h-5 shrink-0" />
          <span class="whitespace-nowrap transition-all duration-300 origin-left" 
            :class="isSidebarCollapsed ? 'opacity-0 w-0 overflow-hidden' : 'opacity-100 w-auto'"
          >{{ t('nav.history') }}</span>
        </NuxtLink>

        <NuxtLink v-if="hasPermission('menu_journal')" to="/finance/journal" class="flex items-center gap-3 py-2.5 rounded-lg text-sm font-medium transition-colors hover:bg-slate-100 dark:hover:bg-dark-700 min-w-0"
           :class="isSidebarCollapsed ? 'justify-center px-0' : 'px-3'"
           active-class="bg-primary-50 text-primary-600 dark:bg-primary-900/20 dark:text-primary-400"
        >
          <FileText class="w-5 h-5 shrink-0" />
          <span class="whitespace-nowrap transition-all duration-300 origin-left" 
            :class="isSidebarCollapsed ? 'opacity-0 w-0 overflow-hidden' : 'opacity-100 w-auto'"
          >{{ t('nav.adjustment_journal') }}</span>
        </NuxtLink>

        <NuxtLink v-if="hasPermission('menu_journal')" to="/finance/opening-balance" class="flex items-center gap-3 py-2.5 rounded-lg text-sm font-medium transition-colors hover:bg-slate-100 dark:hover:bg-dark-700 min-w-0"
           :class="isSidebarCollapsed ? 'justify-center px-0' : 'px-3'"
           active-class="bg-primary-50 text-blue-600 dark:bg-primary-900/20 dark:text-blue-400"
        >
          <Scale class="w-5 h-5 shrink-0 text-blue-500" />
          <span class="whitespace-nowrap transition-all duration-300 origin-left" 
           :class="isSidebarCollapsed ? 'opacity-0 w-0 overflow-hidden' : 'opacity-100 w-auto'"
           >{{ t('nav.opening_balance_coa') }}</span>
        </NuxtLink>

       

        

        <!-- Report Group -->
        <div v-if="hasPermission('menu_reports') || hasPermission('menu_ledger')">
            <div class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2 mt-4 transition-all duration-300 whitespace-nowrap overflow-hidden"
                 :class="isSidebarCollapsed ? 'opacity-0 h-0 text-[0px]' : 'px-2 opacity-100'"
            >
              {{ t('nav.report') }}
            </div>
        </div>
        
        <NuxtLink v-if="hasPermission('report_neraca')" to="/finance/reports/neraca" class="flex items-center gap-3 py-2.5 rounded-lg text-sm font-medium transition-colors hover:bg-slate-100 dark:hover:bg-dark-700 min-w-0"
           :class="isSidebarCollapsed ? 'justify-center px-0' : 'px-3'"
           active-class="bg-primary-50 text-primary-600 dark:bg-primary-900/20 dark:text-primary-400"
        >
          <BarChart3 class="w-5 h-5 shrink-0" />
          <span class="whitespace-nowrap transition-all duration-300 origin-left" 
            :class="isSidebarCollapsed ? 'opacity-0 w-0 overflow-hidden' : 'opacity-100 w-auto'"
          >{{ t('nav.balance_sheet') }}</span>
        </NuxtLink>

        <NuxtLink v-if="hasPermission('report_laba_rugi')" to="/finance/reports/laba-rugi" class="flex items-center gap-3 py-2.5 rounded-lg text-sm font-medium transition-colors hover:bg-slate-100 dark:hover:bg-dark-700 min-w-0"
           :class="isSidebarCollapsed ? 'justify-center px-0' : 'px-3'"
           active-class="bg-primary-50 text-primary-600 dark:bg-primary-900/20 dark:text-primary-400"
        >
          <TrendingUp class="w-5 h-5 shrink-0" />
          <span class="whitespace-nowrap transition-all duration-300 origin-left" 
            :class="isSidebarCollapsed ? 'opacity-0 w-0 overflow-hidden' : 'opacity-100 w-auto'"
          >{{ t('nav.profit_loss') }}</span>
        </NuxtLink>

        <NuxtLink v-if="hasPermission('report_arus_kas')" to="/finance/reports/arus-kas" class="flex items-center gap-3 py-2.5 rounded-lg text-sm font-medium transition-colors hover:bg-slate-100 dark:hover:bg-dark-700 min-w-0"
           :class="isSidebarCollapsed ? 'justify-center px-0' : 'px-3'"
           active-class="bg-primary-50 text-primary-600 dark:bg-primary-900/20 dark:text-primary-400"
        >
          <ArrowLeftRight class="w-5 h-5 shrink-0" />
          <span class="whitespace-nowrap transition-all duration-300 origin-left" 
            :class="isSidebarCollapsed ? 'opacity-0 w-0 overflow-hidden' : 'opacity-100 w-auto'"
          >{{ t('nav.cash_flow') }}</span>
        </NuxtLink>

        <NuxtLink v-if="hasPermission('menu_ledger')" to="/finance/ledger" class="flex items-center gap-3 py-2.5 rounded-lg text-sm font-medium transition-colors hover:bg-slate-100 dark:hover:bg-dark-700 min-w-0"
           :class="isSidebarCollapsed ? 'justify-center px-0' : 'px-3'"
           active-class="bg-primary-50 text-primary-600 dark:bg-primary-900/20 dark:text-primary-400"
        >
          <BookOpen class="w-5 h-5 shrink-0" />
          <span class="whitespace-nowrap transition-all duration-300 origin-left" 
            :class="isSidebarCollapsed ? 'opacity-0 w-0 overflow-hidden' : 'opacity-100 w-auto'"
          >{{ t('nav.general_ledger') }}</span>
        </NuxtLink>

        <!-- Tool: Close Period -->
        <NuxtLink v-if="hasPermission('menu_ledger')" to="/finance/tools/period" class="flex items-center gap-3 py-2.5 rounded-lg text-sm font-medium transition-colors hover:bg-slate-100 dark:hover:bg-dark-700 min-w-0"
           :class="isSidebarCollapsed ? 'justify-center px-0' : 'px-3'"
           active-class="bg-primary-50 text-primary-600 dark:bg-primary-900/20 dark:text-primary-400"
        >
          <Calendar class="w-5 h-5 shrink-0" />
          <span class="whitespace-nowrap transition-all duration-300 origin-left" 
            :class="isSidebarCollapsed ? 'opacity-0 w-0 overflow-hidden' : 'opacity-100 w-auto'"
          >{{ t('nav.close_period') }}</span>
        </NuxtLink>

        <!-- Master Data -->
        <div v-if="hasPermission('menu_branches') || hasPermission('menu_products') || hasPermission('menu_payments') || hasPermission('menu_coa')">
            <div class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2 mt-4 transition-all duration-300 whitespace-nowrap overflow-hidden"
                 :class="isSidebarCollapsed ? 'opacity-0 h-0 text-[0px]' : 'px-2 opacity-100'"
            >
              {{ t('nav.master_data') }}
            </div>
        </div>

<!-- Branches Hidden For Now
        <NuxtLink v-if="hasPermission('menu_branches')" to="/settings/branches" class="flex items-center gap-3 py-2.5 rounded-lg text-sm font-medium transition-colors hover:bg-slate-100 dark:hover:bg-dark-700 min-w-0"
           :class="isSidebarCollapsed ? 'justify-center px-0' : 'px-3'"
           active-class="bg-primary-50 text-primary-600 dark:bg-primary-900/20 dark:text-primary-400"
        >
          <Building2 class="w-5 h-5 shrink-0" />
          <span class="whitespace-nowrap transition-all duration-300 origin-left" 
            :class="isSidebarCollapsed ? 'opacity-0 w-0 overflow-hidden' : 'opacity-100 w-auto'"
          >Branches</span>
        </NuxtLink>
        -->
        
        <NuxtLink v-if="hasPermission('menu_products')" to="/master/products" class="flex items-center gap-3 py-2.5 rounded-lg text-sm font-medium transition-colors hover:bg-slate-100 dark:hover:bg-dark-700 min-w-0"
           :class="isSidebarCollapsed ? 'justify-center px-0' : 'px-3'"
           active-class="bg-primary-50 text-primary-600 dark:bg-primary-900/20 dark:text-primary-400"
        >
          <Package class="w-5 h-5 shrink-0" />
          <span class="whitespace-nowrap transition-all duration-300 origin-left" 
            :class="isSidebarCollapsed ? 'opacity-0 w-0 overflow-hidden' : 'opacity-100 w-auto'"
          >{{ t('nav.master_products') }}</span>
        </NuxtLink>

<!-- Hidden Master Data Items
        <NuxtLink v-if="hasPermission('menu_products')" to="/master/categories" class="flex items-center gap-3 py-2.5 rounded-lg text-sm font-medium transition-colors hover:bg-slate-100 dark:hover:bg-dark-700 min-w-0"
           :class="isSidebarCollapsed ? 'justify-center px-0' : 'px-3'"
           active-class="bg-primary-50 text-primary-600 dark:bg-primary-900/20 dark:text-primary-400"
        >
          <FolderTree class="w-5 h-5 shrink-0" />
          <span class="whitespace-nowrap transition-all duration-300 origin-left" 
            :class="isSidebarCollapsed ? 'opacity-0 w-0 overflow-hidden' : 'opacity-100 w-auto'"
          >Categories Product</span>
        </NuxtLink>

        <NuxtLink v-if="hasPermission('menu_products')" to="/master/satuan" class="flex items-center gap-3 py-2.5 rounded-lg text-sm font-medium transition-colors hover:bg-slate-100 dark:hover:bg-dark-700 min-w-0"
           :class="isSidebarCollapsed ? 'justify-center px-0' : 'px-3'"
           active-class="bg-primary-50 text-primary-600 dark:bg-primary-900/20 dark:text-primary-400"
        >
          <Boxes class="w-5 h-5 shrink-0" />
          <span class="whitespace-nowrap transition-all duration-300 origin-left" 
            :class="isSidebarCollapsed ? 'opacity-0 w-0 overflow-hidden' : 'opacity-100 w-auto'"
          >Master Satuan</span>
        </NuxtLink>

        <NuxtLink v-if="hasPermission('menu_products')" to="/master/termin" class="flex items-center gap-3 py-2.5 rounded-lg text-sm font-medium transition-colors hover:bg-slate-100 dark:hover:bg-dark-700 min-w-0"
           :class="isSidebarCollapsed ? 'justify-center px-0' : 'px-3'"
           active-class="bg-primary-50 text-primary-600 dark:bg-primary-900/20 dark:text-primary-400"
        >
          <Clock class="w-5 h-5 shrink-0" />
          <span class="whitespace-nowrap transition-all duration-300 origin-left" 
            :class="isSidebarCollapsed ? 'opacity-0 w-0 overflow-hidden' : 'opacity-100 w-auto'"
          >Master Termin</span>
        </NuxtLink>

        <NuxtLink v-if="hasPermission('menu_products')" to="/master/pajak" class="flex items-center gap-3 py-2.5 rounded-lg text-sm font-medium transition-colors hover:bg-slate-100 dark:hover:bg-dark-700 min-w-0"
           :class="isSidebarCollapsed ? 'justify-center px-0' : 'px-3'"
           active-class="bg-primary-50 text-primary-600 dark:bg-primary-900/20 dark:text-primary-400"
        >
          <Percent class="w-5 h-5 shrink-0" />
          <span class="whitespace-nowrap transition-all duration-300 origin-left" 
            :class="isSidebarCollapsed ? 'opacity-0 w-0 overflow-hidden' : 'opacity-100 w-auto'"
          >Master Pajak</span>
        </NuxtLink>

        <NuxtLink v-if="hasPermission('menu_products')" to="/master/gudang" class="flex items-center gap-3 py-2.5 rounded-lg text-sm font-medium transition-colors hover:bg-slate-100 dark:hover:bg-dark-700 min-w-0"
           :class="isSidebarCollapsed ? 'justify-center px-0' : 'px-3'"
           active-class="bg-primary-50 text-primary-600 dark:bg-primary-900/20 dark:text-primary-400"
        >
          <Warehouse class="w-5 h-5 shrink-0" />
          <span class="whitespace-nowrap transition-all duration-300 origin-left" 
            :class="isSidebarCollapsed ? 'opacity-0 w-0 overflow-hidden' : 'opacity-100 w-auto'"
          >Master Gudang</span>
        </NuxtLink>

        <NuxtLink v-if="hasPermission('menu_products')" to="/master/kontak" class="flex items-center gap-3 py-2.5 rounded-lg text-sm font-medium transition-colors hover:bg-slate-100 dark:hover:bg-dark-700 min-w-0"
           :class="isSidebarCollapsed ? 'justify-center px-0' : 'px-3'"
           active-class="bg-primary-50 text-primary-600 dark:bg-primary-900/20 dark:text-primary-400"
        >
          <Users class="w-5 h-5 shrink-0" />
          <span class="whitespace-nowrap transition-all duration-300 origin-left" 
            :class="isSidebarCollapsed ? 'opacity-0 w-0 overflow-hidden' : 'opacity-100 w-auto'"
          >Master Kontak</span>
        </NuxtLink>
        -->

        <NuxtLink v-if="hasPermission('menu_payments')" to="/master/payment-methods" class="flex items-center gap-3 py-2.5 rounded-lg text-sm font-medium transition-colors hover:bg-slate-100 dark:hover:bg-dark-700 min-w-0"
           :class="isSidebarCollapsed ? 'justify-center px-0' : 'px-3'"
           active-class="bg-primary-50 text-primary-600 dark:bg-primary-900/20 dark:text-primary-400"
        >
          <CreditCard class="w-5 h-5 shrink-0" />
          <span class="whitespace-nowrap transition-all duration-300 origin-left" 
            :class="isSidebarCollapsed ? 'opacity-0 w-0 overflow-hidden' : 'opacity-100 w-auto'"
          >{{ t('nav.payment_methods') }}</span>
        </NuxtLink>

        <NuxtLink v-if="hasPermission('menu_coa')" to="/finance/coa" class="flex items-center gap-3 py-2.5 rounded-lg text-sm font-medium transition-colors hover:bg-slate-100 dark:hover:bg-dark-700 min-w-0"
           :class="isSidebarCollapsed ? 'justify-center px-0' : 'px-3'"
           active-class="bg-primary-50 text-primary-600 dark:bg-primary-900/20 dark:text-primary-400"
        >
          <BookCopy class="w-5 h-5 shrink-0" />
          <span class="whitespace-nowrap transition-all duration-300 origin-left" 
            :class="isSidebarCollapsed ? 'opacity-0 w-0 overflow-hidden' : 'opacity-100 w-auto'"
          >{{ t('nav.chart_of_accounts') }}</span>
        </NuxtLink>

        <!-- PEMBELIAN Group -->
        <div v-if="hasPermission('menu_po') || hasPermission('menu_penerimaan') || hasPermission('menu_pi')">
          <div class="my-4 border-t border-slate-100 dark:border-dark-700"></div>
          <div class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2 transition-all duration-300 whitespace-nowrap overflow-hidden"
               :class="isSidebarCollapsed ? 'opacity-0 h-0 text-[0px]' : 'px-2 opacity-100'"
          >
            {{ t('nav.purchase') }}
          </div>
        </div>

        <NuxtLink v-if="hasPermission('menu_po')" to="/pembelian/po" class="flex items-center gap-3 py-2.5 rounded-lg text-sm font-medium transition-colors hover:bg-slate-100 dark:hover:bg-dark-700 min-w-0"
           :class="isSidebarCollapsed ? 'justify-center px-0' : 'px-3'"
           active-class="bg-primary-50 text-primary-600 dark:bg-primary-900/20 dark:text-primary-400"
        >
          <ShoppingCart class="w-5 h-5 shrink-0" />
          <span class="whitespace-nowrap transition-all duration-300 origin-left"
            :class="isSidebarCollapsed ? 'opacity-0 w-0 overflow-hidden' : 'opacity-100 w-auto'"
          >{{ t('nav.purchase_order') }}</span>
        </NuxtLink>

        <NuxtLink v-if="hasPermission('menu_penerimaan')" to="/pembelian/penerimaan" class="flex items-center gap-3 py-2.5 rounded-lg text-sm font-medium transition-colors hover:bg-slate-100 dark:hover:bg-dark-700 min-w-0"
           :class="isSidebarCollapsed ? 'justify-center px-0' : 'px-3'"
           active-class="bg-primary-50 text-primary-600 dark:bg-primary-900/20 dark:text-primary-400"
        >
          <PackageCheck class="w-5 h-5 shrink-0" />
          <span class="whitespace-nowrap transition-all duration-300 origin-left"
            :class="isSidebarCollapsed ? 'opacity-0 w-0 overflow-hidden' : 'opacity-100 w-auto'"
          >{{ t('nav.goods_receipt') }}</span>
        </NuxtLink>

        <NuxtLink v-if="hasPermission('menu_pi')" to="/pembelian/invoice" class="flex items-center gap-3 py-2.5 rounded-lg text-sm font-medium transition-colors hover:bg-slate-100 dark:hover:bg-dark-700 min-w-0"
           :class="isSidebarCollapsed ? 'justify-center px-0' : 'px-3'"
           active-class="bg-primary-50 text-primary-600 dark:bg-primary-900/20 dark:text-primary-400"
        >
          <Receipt class="w-5 h-5 shrink-0" />
          <span class="whitespace-nowrap transition-all duration-300 origin-left"
            :class="isSidebarCollapsed ? 'opacity-0 w-0 overflow-hidden' : 'opacity-100 w-auto'"
          >{{ t('nav.purchase_invoice') }}</span>
        </NuxtLink>

        <!-- PENJUALAN Group -->
        <div v-if="hasPermission('menu_so') || hasPermission('menu_do') || hasPermission('menu_dr') || hasPermission('menu_si')">
          <div class="my-4 border-t border-slate-100 dark:border-dark-700"></div>
          <div class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2 transition-all duration-300 whitespace-nowrap overflow-hidden"
               :class="isSidebarCollapsed ? 'opacity-0 h-0 text-[0px]' : 'px-2 opacity-100'"
          >
            {{ t('nav.sales') }}
          </div>
        </div>

        <NuxtLink v-if="hasPermission('menu_so')" to="/penjualan/so" class="flex items-center gap-3 py-2.5 rounded-lg text-sm font-medium transition-colors hover:bg-slate-100 dark:hover:bg-dark-700 min-w-0"
           :class="isSidebarCollapsed ? 'justify-center px-0' : 'px-3'"
           active-class="bg-primary-50 text-primary-600 dark:bg-primary-900/20 dark:text-primary-400"
        >
          <ShoppingCart class="w-5 h-5 shrink-0" />
          <span class="whitespace-nowrap transition-all duration-300 origin-left"
            :class="isSidebarCollapsed ? 'opacity-0 w-0 overflow-hidden' : 'opacity-100 w-auto'"
          >{{ t('nav.sales_order') }}</span>
        </NuxtLink>

        <NuxtLink v-if="hasPermission('menu_do')" to="/penjualan/do" class="flex items-center gap-3 py-2.5 rounded-lg text-sm font-medium transition-colors hover:bg-slate-100 dark:hover:bg-dark-700 min-w-0"
           :class="isSidebarCollapsed ? 'justify-center px-0' : 'px-3'"
           active-class="bg-primary-50 text-primary-600 dark:bg-primary-900/20 dark:text-primary-400"
        >
          <Truck class="w-5 h-5 shrink-0" />
          <span class="whitespace-nowrap transition-all duration-300 origin-left"
            :class="isSidebarCollapsed ? 'opacity-0 w-0 overflow-hidden' : 'opacity-100 w-auto'"
          >{{ t('nav.delivery_order') }}</span>
        </NuxtLink>

        <NuxtLink v-if="hasPermission('menu_dr')" to="/penjualan/dr" class="flex items-center gap-3 py-2.5 rounded-lg text-sm font-medium transition-colors hover:bg-slate-100 dark:hover:bg-dark-700 min-w-0"
           :class="isSidebarCollapsed ? 'justify-center px-0' : 'px-3'"
           active-class="bg-primary-50 text-primary-600 dark:bg-primary-900/20 dark:text-primary-400"
        >
          <PackageCheck class="w-5 h-5 shrink-0" />
          <span class="whitespace-nowrap transition-all duration-300 origin-left"
            :class="isSidebarCollapsed ? 'opacity-0 w-0 overflow-hidden' : 'opacity-100 w-auto'"
          >{{ t('nav.delivery_report') }}</span>
        </NuxtLink>

        <NuxtLink v-if="hasPermission('menu_si')" to="/penjualan/invoice" class="flex items-center gap-3 py-2.5 rounded-lg text-sm font-medium transition-colors hover:bg-slate-100 dark:hover:bg-dark-700 min-w-0"
           :class="isSidebarCollapsed ? 'justify-center px-0' : 'px-3'"
           active-class="bg-primary-50 text-primary-600 dark:bg-primary-900/20 dark:text-primary-400"
        >
          <FileText class="w-5 h-5 shrink-0" />
          <span class="whitespace-nowrap transition-all duration-300 origin-left"
            :class="isSidebarCollapsed ? 'opacity-0 w-0 overflow-hidden' : 'opacity-100 w-auto'"
          >{{ t('nav.sales_invoice') }}</span>
        </NuxtLink>


        <!-- INVENTORY Group -->
        <div v-if="hasPermission('menu_mutasi')">
          <div class="my-4 border-t border-slate-100 dark:border-dark-700"></div>
          <div class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2 transition-all duration-300 whitespace-nowrap overflow-hidden"
               :class="isSidebarCollapsed ? 'opacity-0 h-0 text-[0px]' : 'px-2 opacity-100'"
          >
            {{ t('nav.inventory') }}
          </div>
        </div>

        <!-- Mutasi Stok -->
        <NuxtLink v-if="hasPermission('menu_mutasi')" to="/inventory/mutasi" class="flex items-center gap-3 py-2.5 rounded-lg text-sm font-medium transition-colors hover:bg-slate-100 dark:hover:bg-dark-700 min-w-0"
           :class="isSidebarCollapsed ? 'justify-center px-0' : 'px-3'"
           active-class="bg-primary-50 text-primary-600 dark:bg-primary-900/20 dark:text-primary-400"
        >
          <ArrowLeftRight class="w-5 h-5 shrink-0" />
          <span class="whitespace-nowrap transition-all duration-300 origin-left" 
            :class="isSidebarCollapsed ? 'opacity-0 w-0 overflow-hidden' : 'opacity-100 w-auto'"
          >{{ t('nav.stock_mutation') }}</span>
        </NuxtLink>

        <!-- Saldo Stok -->
        <NuxtLink v-if="hasPermission('menu_mutasi')" to="/inventory/mutasi?view=saldo" class="flex items-center gap-3 py-2.5 rounded-lg text-sm font-medium transition-colors hover:bg-slate-100 dark:hover:bg-dark-700 min-w-0"
           :class="isSidebarCollapsed ? 'justify-center px-0' : 'px-3'"
           active-class="bg-primary-50 text-primary-600 dark:bg-primary-900/20 dark:text-primary-400"
        >
          <Layers class="w-5 h-5 shrink-0" />
          <span class="whitespace-nowrap transition-all duration-300 origin-left" 
            :class="isSidebarCollapsed ? 'opacity-0 w-0 overflow-hidden' : 'opacity-100 w-auto'"
          >{{ t('nav.stock_balance') }}</span>
        </NuxtLink>

        <!-- SYSTEM Group -->
        <div v-if="hasPermission('menu_users') || hasPermission('menu_roles') || hasPermission('menu_settings')">
            <div class="my-4 border-t border-slate-100 dark:border-dark-700"></div>
            <div class="text-xs font-semibold text-slate-400 uppercase tracking-wider mb-2 transition-all duration-300 whitespace-nowrap overflow-hidden"
                 :class="isSidebarCollapsed ? 'opacity-0 h-0 text-[0px]' : 'px-2 opacity-100'"
            >
              {{ t('nav.system') }}
            </div>
        </div>

        <NuxtLink v-if="hasPermission('menu_users')" to="/users" class="flex items-center gap-3 py-2.5 rounded-lg text-sm font-medium transition-colors hover:bg-slate-100 dark:hover:bg-dark-700 min-w-0"
           :class="isSidebarCollapsed ? 'justify-center px-0' : 'px-3'"
           active-class="bg-primary-50 text-primary-600 dark:bg-primary-900/20 dark:text-primary-400"
        >
          <Users class="w-5 h-5 shrink-0" />
          <span class="whitespace-nowrap transition-all duration-300 origin-left" 
            :class="isSidebarCollapsed ? 'opacity-0 w-0 overflow-hidden' : 'opacity-100 w-auto'"
          >{{ t('nav.users') }}</span>
        </NuxtLink>

        <NuxtLink v-if="hasPermission('menu_roles')" to="/settings/roles" class="flex items-center gap-3 py-2.5 rounded-lg text-sm font-medium transition-colors hover:bg-slate-100 dark:hover:bg-dark-700 min-w-0"
           :class="isSidebarCollapsed ? 'justify-center px-0' : 'px-3'"
           active-class="bg-primary-50 text-primary-600 dark:bg-primary-900/20 dark:text-primary-400"
        >
          <Shield class="w-5 h-5 shrink-0" />
          <span class="whitespace-nowrap transition-all duration-300 origin-left" 
            :class="isSidebarCollapsed ? 'opacity-0 w-0 overflow-hidden' : 'opacity-100 w-auto'"
          >{{ t('nav.roles_permissions') }}</span>
        </NuxtLink>

        <NuxtLink v-if="hasPermission('menu_settings')" to="/settings" class="flex items-center gap-3 py-2.5 rounded-lg text-sm font-medium transition-colors hover:bg-slate-100 dark:hover:bg-dark-700 min-w-0"
           :class="isSidebarCollapsed ? 'justify-center px-0' : 'px-3'"
           active-class="bg-primary-50 text-primary-600 dark:bg-primary-900/20 dark:text-primary-400"
        >
          <Settings class="w-5 h-5 shrink-0" />
          <span class="whitespace-nowrap transition-all duration-300 origin-left" 
            :class="isSidebarCollapsed ? 'opacity-0 w-0 overflow-hidden' : 'opacity-100 w-auto'"
          >{{ t('nav.settings') }}</span>
        </NuxtLink>



      </nav>

      <!-- User Profile at Bottom -->
      <div class="p-4 border-t border-slate-100 dark:border-dark-700">
        <div class="flex items-center gap-3 w-full p-2 rounded-lg transition-colors text-left min-w-0"
          :class="isSidebarCollapsed ? 'justify-center' : ''"
        >
          <img :src="`https://ui-avatars.com/api/?name=${user.name}&background=0ea5e9&color=fff`" alt="User" class="w-10 h-10 rounded-full border-2 border-slate-100 dark:border-dark-600 shrink-0 mx-auto">
          <div class="flex-1 min-w-0 transition-opacity duration-300" :class="isSidebarCollapsed ? 'opacity-0 w-0 hidden' : 'opacity-100'">
            <p class="text-sm font-medium truncate">{{ user.name }}</p>
            <p class="text-xs text-slate-500 truncate capitalize">{{ user.email }}</p>
          </div>
          <button 
            @click="handleLogout()"
            class="text-slate-400 hover:text-red-500 transition-colors p-1"
            :class="isSidebarCollapsed ? 'hidden' : 'block'" 
            :title="t('layout.logout')"
          >
            <LogOut class="w-4 h-4 shrink-0" />
          </button>
        </div>
      </div>
    </aside>

    <!-- Main Content Wrapper -->
    <div class="min-h-screen flex flex-col transition-all duration-300"
      :class="isSidebarCollapsed ? 'lg:ml-20' : 'lg:ml-72'"
    >
      
      <!-- Top Header -->
      <header class="sticky top-0 z-30 h-16 bg-white/80 dark:bg-dark-800/80 backdrop-blur-md border-b border-slate-200 dark:border-dark-700 px-4 sm:px-6 lg:px-8 flex items-center justify-between">
        
        <!-- Left: Sidebar Toggles & Breadcrumb -->
        <div class="flex items-center gap-4">
          
          <!-- Mobile Toggle -->
          <button @click="isSidebarOpen = true" class="lg:hidden p-2 text-slate-500 hover:bg-slate-100 rounded-lg">
            <Menu class="w-6 h-6" />
          </button>
          
          <!-- Desktop Collapse Toggle -->
          <button @click="isSidebarCollapsed = !isSidebarCollapsed" class="hidden lg:flex p-2 text-slate-500 hover:text-primary-600 hover:bg-primary-50 rounded-lg transition-colors">
            <PanelLeftClose v-if="!isSidebarCollapsed" class="w-6 h-6" />
            <PanelLeftOpen v-else class="w-6 h-6" />
          </button>

          <nav class="hidden sm:flex items-center text-sm font-medium text-slate-500">
            <span>{{ breadcrumbParent }}</span>
            <span v-if="breadcrumbCurrent" class="mx-2 text-slate-300">/</span>
            <span v-if="breadcrumbCurrent" class="text-primary-600">{{ breadcrumbCurrent }}</span>
          </nav>
        </div>

        <!-- Right: Actions -->
        <div class="flex items-center gap-3 sm:gap-4">
          
          <!-- Clock -->
          <div class="hidden md:flex items-center gap-2 px-3 py-1.5 text-sm font-mono font-medium text-slate-600 dark:text-slate-300 bg-slate-50 dark:bg-dark-700/50 border border-slate-200 dark:border-dark-700 rounded-lg shadow-sm">
             <span class="w-2 h-2 rounded-full bg-green-500 animate-pulse"></span>
             {{ currentTime }}
          </div>

          <!-- Branch Switcher -->
          <div v-if="branches.length > 0" class="relative group">
             <button class="flex items-center gap-2 px-3 py-1.5 text-sm font-medium text-slate-600 dark:text-slate-300 bg-slate-100 dark:bg-dark-700 rounded-lg hover:bg-slate-200 transition-colors">
                <Building2 class="w-4 h-4 text-primary-600" />
                <span class="max-w-[100px] truncate hidden sm:inline">{{ currentBranchName }}</span>
                <ChevronDown v-if="accessAll" class="w-3 h-3 text-slate-400" />
             </button>
             
             <!-- Dropdown -->
             <div v-if="accessAll" class="absolute right-0 top-full mt-2 w-48 bg-white dark:bg-dark-800 rounded-xl shadow-xl border border-slate-100 dark:border-dark-700 p-1 hidden group-hover:block animate-fade-in-up z-50">
                <div class="text-xs font-semibold text-slate-400 px-3 py-2 uppercase tracking-wider">{{ t('layout.switch_branch') }}</div>
                <button 
                  v-for="b in branches" 
                  :key="b.branch_id"
                  @click="switchBranch(b)"
                  class="w-full text-left px-3 py-2 text-sm rounded-lg hover:bg-primary-50 dark:hover:bg-primary-900/20 hover:text-primary-600 transition-colors flex items-center justify-between"
                  :class="b.branch_id == branchId ? 'bg-primary-50 text-primary-600' : 'text-slate-600 dark:text-slate-300'"
                >
                  <span class="truncate">{{ b.branch_name }}</span>
                  <Check v-if="b.branch_id == branchId" class="w-3 h-3" />
                </button>
             </div>
          </div>

           <!-- Dark Mode Toggle -->
           <button 
             @click="toggleTheme" 
             class="p-2 text-slate-400 hover:text-yellow-500 hover:bg-slate-100 dark:hover:bg-dark-700 dark:hover:text-yellow-400 rounded-full transition-all"
             :title="t('layout.toggle_theme')"
           >
             <Sun v-if="isDark" class="w-5 h-5" />
             <Moon v-else class="w-5 h-5" />
           </button>

           <div class="flex items-center gap-1 rounded-full border border-slate-200 bg-white p-1 text-xs font-bold dark:border-dark-700 dark:bg-dark-800">
             <span class="px-2 text-slate-400">{{ t('layout.language') }}</span>
             <button
               v-for="option in localeOptions"
               :key="option.code"
               type="button"
               @click="setLocale(option.code)"
               class="rounded-full px-2.5 py-1 transition-colors"
               :class="locale === option.code ? 'bg-primary-600 text-white' : 'text-slate-500 hover:bg-slate-100 dark:hover:bg-dark-700'"
             >
               {{ option.label }}
             </button>
           </div>

        </div>
      </header>

      <!-- Main Page Content -->
      <main class="flex-1 p-4 sm:p-6 lg:p-8">
        <slot />
      </main>

    </div>

  </div>
</template>

<script setup>
import { computed, ref, onMounted, onUnmounted } from 'vue'
const { withApi, withBase } = useAppPath()
import Swal from 'sweetalert2'
import { 
  LayoutDashboard, 
  FolderKanban, 
  CheckSquare, 
  MessageSquare, 
  Calendar, 
  Settings, 
  Menu, 
  ChevronUp,
  Sun,
  Moon,
  PanelLeftClose,
  PanelLeftOpen,
  BookCopy,
  Package,
  ArrowDownLeft, 
  ArrowUpRight,
  FileText,
  BarChart3,
  ArrowLeftRight,
  BookOpen,
  LogOut,
  Shield,
  ShoppingBag,
  TrendingDown,
  TrendingUp,
  CreditCard,
  Building2,
  ChevronDown,
  Check,
  History,
  FolderTree,
  Boxes,
  Warehouse,
  Clock,
  Scale,
  Users,
  Percent,
  Layers,
  PackageCheck,
  ShoppingCart,
  Receipt,
  Truck
} from 'lucide-vue-next'
const { locale, setLocale, t, localeOptions } = useLocale()

const { branchId, accessAll, initBranch, setBranch } = useCurrentBranch()
const branches = ref([])
const IDLE_LOGOUT_MS = 3 * 60 * 60 * 1000
const ACTIVITY_EVENTS = ['click', 'keydown', 'mousemove', 'scroll', 'touchstart']
let idleLogoutTimer = null
let isLoggingOut = false
const getStoredAuthItem = (key) => {
  if (!import.meta.client) return null
  return sessionStorage.getItem(key) || localStorage.getItem(key)
}

// Clock Logic
const currentTime = ref('')
let clockInterval = null

const updateTime = () => {
    const now = new Date()
    // Force WITA (Asia/Makassar)
    const timeString = now.toLocaleTimeString('en-GB', { 
        hour: '2-digit', 
        minute: '2-digit', 
        second: '2-digit', 
        timeZone: 'Asia/Makassar' 
    })
    currentTime.value = timeString + ' WITA'
}

onMounted(() => {
    updateTime()
    clockInterval = setInterval(updateTime, 1000)
    registerActivityListeners()
    resetIdleTimer()
})

onUnmounted(() => {
    if (clockInterval) clearInterval(clockInterval)
    if (idleLogoutTimer) clearTimeout(idleLogoutTimer)
    unregisterActivityListeners()
})
// End Clock Logic

const currentBranchName = computed(() => {
  if (!branches.value.length) return t('common.branch')
  if (branchId.value === null && accessAll.value) return t('common.all_branches')
  const b = branches.value.find(x => x.branch_id == branchId.value)
  return b ? b.branch_name : t('common.select_branch')
})

const fetchBranches = async () => {
    try {
        let userId = null
        if (import.meta.client) {
             const storedUser = getStoredAuthItem('user_info')
             if (storedUser) {
                 const u = JSON.parse(storedUser)
                 userId = u.id || u.user_id
             }
        }

        const isLocal = typeof window !== 'undefined' && window.location.hostname === 'localhost'
        const port = typeof window !== 'undefined' ? window.location.port : ''
        const apiBase = (isLocal && port === '3000') ? 'http://localhost/Zynero_Vue/api-php' : withApi('')

        const data = await $fetch(`${apiBase}/settings_branches.php`, {
            query: { user_id: userId }
        })
        branches.value = typeof data === 'string' ? JSON.parse(data) : (data || [])
    } catch (err) {
        console.error(err)
    }
}
const switchBranch = (b) => {
    setBranch(b.branch_id)
    // Optional: reload page or emit event if deep watching isn't enough
    window.location.reload() 
}

const isSidebarOpen = ref(false)
const isSidebarCollapsed = ref(false)
const isDark = ref(false)
const user = ref({ name: 'Guest', email: '' })
const permissions = ref([])
const router = useRouter()
const route = useRoute()

const routeLabelMap = {
  '/': { parent: 'nav.dashboard', current: 'layout.overview' },
  '/pos': { parent: 'nav.finance', current: 'nav.pos' },
  '/pos/expense-entry': { parent: 'nav.finance', current: 'nav.expense_entry' },
  '/pos/history': { parent: 'nav.finance', current: 'nav.history' },
  '/finance/journal': { parent: 'nav.finance', current: 'nav.adjustment_journal' },
  '/finance/opening-balance': { parent: 'nav.finance', current: 'nav.opening_balance_coa' },
  '/finance/reports/neraca': { parent: 'nav.report', current: 'nav.balance_sheet' },
  '/finance/reports/laba-rugi': { parent: 'nav.report', current: 'nav.profit_loss' },
  '/finance/reports/arus-kas': { parent: 'nav.report', current: 'nav.cash_flow' },
  '/finance/ledger': { parent: 'nav.report', current: 'nav.general_ledger' },
  '/finance/tools/period': { parent: 'nav.report', current: 'nav.close_period' },
  '/master/products': { parent: 'nav.master_data', current: 'nav.master_products' },
  '/master/payment-methods': { parent: 'nav.master_data', current: 'nav.payment_methods' },
  '/finance/coa': { parent: 'nav.master_data', current: 'nav.chart_of_accounts' },
  '/pembelian/po': { parent: 'nav.purchase', current: 'nav.purchase_order' },
  '/pembelian/penerimaan': { parent: 'nav.purchase', current: 'nav.goods_receipt' },
  '/pembelian/invoice': { parent: 'nav.purchase', current: 'nav.purchase_invoice' },
  '/penjualan/so': { parent: 'nav.sales', current: 'nav.sales_order' },
  '/penjualan/do': { parent: 'nav.sales', current: 'nav.delivery_order' },
  '/penjualan/dr': { parent: 'nav.sales', current: 'nav.delivery_report' },
  '/penjualan/invoice': { parent: 'nav.sales', current: 'nav.sales_invoice' },
  '/inventory/mutasi': { parent: 'nav.inventory', current: 'nav.stock_mutation' },
  '/users': { parent: 'nav.system', current: 'nav.users' },
  '/settings/roles': { parent: 'nav.system', current: 'nav.roles_permissions' },
  '/settings': { parent: 'nav.system', current: 'nav.settings' }
}

const toTitleCase = (value) => value
  .split('-')
  .filter(Boolean)
  .map(part => part.charAt(0).toUpperCase() + part.slice(1))
  .join(' ')

const currentRouteLabels = computed(() => {
  const pathname = route.path

  if (routeLabelMap[pathname]) {
    return routeLabelMap[pathname]
  }

  const segments = pathname.split('/').filter(Boolean)
  if (!segments.length) {
    return { parent: 'nav.dashboard', current: 'layout.overview' }
  }

  if (segments.length === 1) {
    return { parent: toTitleCase(segments[0]), current: '' }
  }

  return {
    parent: toTitleCase(segments[segments.length - 2]),
    current: toTitleCase(segments[segments.length - 1])
  }
})

const translateRouteLabel = (value) => value.includes('.') ? t(value) : value
const breadcrumbParent = computed(() => translateRouteLabel(currentRouteLabels.value.parent))
const breadcrumbCurrent = computed(() => translateRouteLabel(currentRouteLabels.value.current))



// GLOBAL STATE: Shared with Settings Page
const appSettings = useState('app_settings', () => ({ company_name: 'Zynero', company_logo: null }))

const hasPermission = (key) => {
  const role = (user.value.role || '').toLowerCase()
  const username = (user.value.username || '').toLowerCase()

  // 1. Admin Bypass
  if (role === 'admin' || username === 'admin') return true
  
  // 2. Strict Check from State
  if (!permissions.value || !permissions.value.length) return false
  
  // 3. Normal Check
  return permissions.value.includes(key)
}

import { applyTheme } from '~/utils/themes'

// Load User Data
onMounted(async () => {
  // Init Branch State
  initBranch()
  
  // If access all, fetch branches list
  // Actually fine to fetch always so we can show name even if not switching
  fetchBranches()
  // Theme Logic from LocalStorage first (Critical for UX)
  const storedTheme = localStorage.getItem('theme_color')
  if (storedTheme) applyTheme(storedTheme)
  else applyTheme('ocean') // Default

  // Dark Mode
  if (localStorage.theme === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
    isDark.value = true
    document.documentElement.classList.add('dark')
  } else {
    isDark.value = false
    document.documentElement.classList.remove('dark')
  }

  // User Logic
  const storedUser = getStoredAuthItem('user_info')
  if (storedUser) {
    try {
      const u = JSON.parse(storedUser)
      user.value = {
        name: u.full_name || u.username,
        email: u.username,
        role: u.role,        // Added role
        username: u.username, // Added username for check
        id: u.id || u.user_id
      }
      
      // Fetch FRESH Permissions from DB (Dynamic & Real-time)
      // This fixes the issue where login might have failed to load perms, or perms changed in DB
      const apiBase = (window.location.hostname === 'localhost' && window.location.port === '3000') ? 'http://localhost/Zynero_Vue/api-php' : withApi('')
      
      try {
          // If valid user ID, fetch perms
          if (user.value.id) {
              const resPerms = await fetch(`${apiBase}/get_user_permissions.php?user_id=${user.value.id}`)
              if (resPerms.ok) {
                  const newPerms = await resPerms.json()
                  if (Array.isArray(newPerms) && newPerms.length > 0) {
                      permissions.value = newPerms
                      // Update LocalStorage for persistence
                      sessionStorage.setItem('permissions', JSON.stringify(newPerms))
                      // console.log('Permissions refreshed dynamically:', newPerms)
                  }
              }
          }
      } catch (e) {
          console.error('Failed to refresh permissions', e)
      }

      // Fallback to stored perms if fetch failed or returned empty (and stored exists)
      if (!permissions.value.length) {
          const storedPerms = getStoredAuthItem('permissions')
          if (storedPerms) {
             permissions.value = JSON.parse(storedPerms)
          }
      }

    } catch (e) {
      console.error('Invalid user data', e)
    }
  }

  // Fetch Company Settings
  try {
    const isLocal = window.location.hostname === 'localhost'
    const port = window.location.port
    const apiBase = (isLocal && port === '3000') ? 'http://localhost/Zynero_Vue/api-php' : withApi('')
    
    const res = await fetch(`${apiBase}/settings.php`)
    if (res.ok) {
      const settings = await res.json()
      if (settings.company_name) {
        // Update Global State
        appSettings.value.company_name = settings.company_name
        appSettings.value.primary_color = settings.primary_color
        appSettings.value.company_logo = settings.company_logo
        
        // Apply Theme from DB (Priority over LocalStorage if different)
        if (settings.primary_color) {
            applyTheme(settings.primary_color)
        }
      }
    }
  } catch (e) {
    console.warn('Failed to load company settings', e)
  }
})

const toggleTheme = () => {
  isDark.value = !isDark.value
  if (isDark.value) {
    document.documentElement.classList.add('dark')
    localStorage.theme = 'dark'
  } else {
    document.documentElement.classList.remove('dark')
    localStorage.theme = 'light'
  }
}

const clearAuthSession = () => {
  sessionStorage.removeItem('auth_token')
  sessionStorage.removeItem('user_info')
  sessionStorage.removeItem('permissions')
  localStorage.removeItem('auth_token')
  localStorage.removeItem('user_info')
  localStorage.removeItem('permissions') // Clear perms too
}

const resetIdleTimer = () => {
  if (!import.meta.client || isLoggingOut) return
  if (idleLogoutTimer) clearTimeout(idleLogoutTimer)
  idleLogoutTimer = window.setTimeout(() => {
    handleLogout(true)
  }, IDLE_LOGOUT_MS)
}

const registerActivityListeners = () => {
  if (!import.meta.client) return
  ACTIVITY_EVENTS.forEach((eventName) => {
    window.addEventListener(eventName, resetIdleTimer, true)
  })
}

const unregisterActivityListeners = () => {
  if (!import.meta.client) return
  ACTIVITY_EVENTS.forEach((eventName) => {
    window.removeEventListener(eventName, resetIdleTimer, true)
  })
}

const handleLogout = async (isAutoLogout = false) => {
  const shouldShowSessionExpired = isAutoLogout === true

  if (isLoggingOut) return
  isLoggingOut = true
  if (idleLogoutTimer) {
    clearTimeout(idleLogoutTimer)
    idleLogoutTimer = null
  }
  unregisterActivityListeners()
  clearAuthSession()

  if (shouldShowSessionExpired && import.meta.client) {
    await Swal.fire({
      icon: 'info',
      title: t('layout.session_expired_title'),
      text: t('layout.session_expired_text'),
      confirmButtonColor: '#3b82f6'
    })
  }

  await router.push('/login')
}
</script>

<style scoped>
/* Custom Scrollbar for Sidebar */
nav::-webkit-scrollbar {
  width: 4px;
}
nav::-webkit-scrollbar-track {
  background: transparent;
}
nav::-webkit-scrollbar-thumb {
  background-color: #cbd5e1;
  border-radius: 20px;
}
</style>

