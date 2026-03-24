<template>
  <div class="max-w-7xl mx-auto space-y-6 animate-fade-in">
    
    <!-- Page Header -->
    <div class="flex items-center justify-between">
      <div>
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white flex items-center gap-2">
          <Shield class="w-6 h-6 text-primary-600" /> Role & Permission Management
        </h1>
        <p class="text-slate-500 text-sm mt-1">Atur hak akses menu untuk setiap role pengguna.</p>
      </div>
      <button 
        @click="openModal()" 
        class="bg-primary-600 text-white px-4 py-2.5 rounded-xl font-semibold hover:bg-primary-500 transition-all shadow-lg shadow-primary-500/30 flex items-center gap-2 hover:scale-105 active:scale-95"
      >
        <Plus class="w-4 h-4" /> Tambah Role Baru
      </button>
    </div>

    <!-- Roles Grid -->
    <div v-if="roles.length" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
      <div 
        v-for="role in roles" 
        :key="role.id" 
        class="bg-white dark:bg-dark-800 rounded-2xl border border-slate-200 dark:border-dark-700 shadow-sm hover:shadow-lg transition-all duration-200 flex flex-col overflow-hidden group"
      >
        <!-- Card Header -->
        <div class="p-5 border-b border-slate-100 dark:border-dark-700 flex items-start justify-between">
          <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0"
              :class="roleColor(role.id)"
            >
              <Shield class="w-5 h-5" />
            </div>
            <div>
              <h3 class="font-bold text-slate-900 dark:text-white">{{ role.name }}</h3>
              <p class="text-xs text-slate-400 mt-0.5">{{ role.description || 'Tidak ada deskripsi' }}</p>
            </div>
          </div>
          <div class="flex gap-1 opacity-0 group-hover:opacity-100 transition-opacity">
            <button @click="openModal(role)" class="p-1.5 text-slate-400 hover:text-primary-600 hover:bg-primary-50 dark:hover:bg-primary-900/20 rounded-lg transition-colors">
              <Edit2 class="w-4 h-4" />
            </button>
            <button v-if="role.id !== 1" @click="deleteRole(role)" class="p-1.5 text-slate-400 hover:text-red-500 hover:bg-red-50 dark:hover:bg-red-900/20 rounded-lg transition-colors">
              <Trash2 class="w-4 h-4" />
            </button>
          </div>
        </div>

        <!-- Permission Summary by Group -->
        <div class="p-5 flex-1 space-y-3">
          <div 
            v-for="(items, groupName) in getGroupedRolePerms(role.permissions)"
            :key="groupName"
            class="flex items-start gap-2"
          >
            <div class="w-5 h-5 rounded flex items-center justify-center shrink-0 mt-0.5"
              :class="groupBadgeClass(groupName)"
            >
              <component :is="groupIcon(groupName)" class="w-3 h-3" />
            </div>
            <div class="flex-1 min-w-0">
              <span class="text-xs font-semibold text-slate-500 dark:text-slate-400">{{ groupName }}</span>
              <div class="flex flex-wrap gap-1 mt-1">
                <span 
                  v-for="perm in items.slice(0, 3)" 
                  :key="perm"
                  class="px-2 py-0.5 text-xs bg-slate-100 dark:bg-dark-700 text-slate-600 dark:text-slate-300 rounded-md"
                >
                  {{ shortLabel(perm) }}
                </span>
                <span v-if="items.length > 3" class="px-2 py-0.5 text-xs bg-slate-50 dark:bg-dark-900 text-slate-400 rounded-md">
                  +{{ items.length - 3 }}
                </span>
              </div>
            </div>
          </div>

          <div v-if="!countVisibleRolePermissions(role.permissions)" class="text-center py-4 text-sm text-slate-400">
            <Lock class="w-8 h-8 mx-auto mb-1 opacity-30" />
            Tidak ada akses
          </div>
        </div>

        <!-- Footer -->
        <div class="px-5 py-3 bg-slate-50 dark:bg-dark-900 border-t border-slate-100 dark:border-dark-700 flex items-center justify-between">
          <span class="text-xs text-slate-400">
            <span class="font-semibold text-slate-600 dark:text-slate-300">{{ countVisibleRolePermissions(role.permissions) }}</span> permission aktif
          </span>
          <button 
            @click="openModal(role)"
            class="text-xs font-semibold text-primary-600 hover:underline flex items-center gap-1"
          >
            Edit Akses <ChevronRight class="w-3 h-3" />
          </button>
        </div>
      </div>
    </div>

    <!-- Empty State -->
    <div v-else-if="!loading" class="text-center py-24 text-slate-400">
      <Shield class="w-16 h-16 mx-auto mb-4 opacity-20" />
      <p class="font-semibold">Belum ada role</p>
      <button @click="openModal()" class="mt-3 text-sm text-primary-600 font-semibold hover:underline">+ Tambah Role Pertama</button>
    </div>

    <!-- Loading -->
    <div v-else class="text-center py-20">
      <div class="w-8 h-8 border-4 border-primary-500 border-t-transparent rounded-full animate-spin mx-auto" />
    </div>


    <!-- Ã¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢Â
         MODAL EDIT ROLE
    Ã¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢ÂÃ¢â€¢Â -->
    <Teleport to="body">
    <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm animate-fade-in">
      <div class="bg-white dark:bg-dark-800 w-full max-w-4xl rounded-2xl shadow-2xl overflow-hidden flex flex-col" style="max-height: 92vh">
        
        <!-- Modal Header -->
        <div class="px-6 py-4 border-b border-slate-100 dark:border-dark-700 flex items-center justify-between bg-white dark:bg-dark-800 shrink-0">
          <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-xl bg-primary-50 text-primary-600 dark:bg-primary-900/20 flex items-center justify-center">
              <Shield class="w-5 h-5" />
            </div>
            <div>
              <h3 class="font-bold text-lg text-slate-900 dark:text-white">{{ isEdit ? `Edit Role: ${form.name}` : 'Buat Role Baru' }}</h3>
              <p class="text-xs text-slate-400">Centang permission yang diizinkan untuk role ini</p>
            </div>
          </div>
          <button @click="closeModal" class="p-2 text-slate-400 hover:text-slate-600 hover:bg-slate-100 dark:hover:bg-dark-700 rounded-lg transition-colors">
            <X class="w-5 h-5" />
          </button>
        </div>

        <!-- Scrollable Body -->
        <div class="flex-1 overflow-y-auto">
          <form @submit.prevent="submitRole" id="roleForm">
            
            <!-- Role Info -->
            <div class="p-6 border-b border-slate-100 dark:border-dark-700 bg-slate-50/50 dark:bg-dark-900/30">
              <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                  <label class="block text-sm font-semibold text-slate-700 dark:text-slate-200 mb-1.5">Nama Role <span class="text-red-500">*</span></label>
                  <input v-model="form.name" type="text" required 
                    class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-dark-600 bg-white dark:bg-dark-900 focus:ring-2 focus:ring-primary-500/20 focus:border-primary-500 outline-none transition-all text-sm"
                    placeholder="cth: Finance Staff, Kasir, Manager"
                  >
                </div>
                <div>
                  <label class="block text-sm font-semibold text-slate-700 dark:text-slate-200 mb-1.5">Deskripsi</label>
                  <input v-model="form.description" type="text" 
                    class="w-full px-4 py-2.5 rounded-xl border border-slate-300 dark:border-dark-600 bg-white dark:bg-dark-900 focus:ring-2 focus:ring-primary-500/20 focus:border-primary-500 outline-none transition-all text-sm"
                    placeholder="Deskripsi singkat role ini..."
                  >
                </div>
              </div>
            </div>

            <!-- Quick Stats Bar -->
            <div class="px-6 py-3 bg-primary-50 dark:bg-primary-900/10 border-b border-primary-100 dark:border-primary-800/20 flex items-center justify-between">
              <div class="flex items-center gap-2 text-sm text-primary-700 dark:text-primary-400">
                <CheckCircle2 class="w-4 h-4" />
                <span><strong>{{ form.permissions.length }}</strong> dari <strong>{{ allPermissions.length }}</strong> permission dipilih</span>
              </div>
              <div class="flex gap-2">
                <button type="button" @click="selectAll" class="text-xs px-3 py-1.5 bg-primary-600 text-white rounded-lg font-semibold hover:bg-primary-500 transition-colors">
                  Pilih Semua
                </button>
                <button type="button" @click="clearAll" class="text-xs px-3 py-1.5 bg-white dark:bg-dark-700 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-dark-600 rounded-lg font-semibold hover:bg-slate-50 transition-colors">
                  Hapus Semua
                </button>
              </div>
            </div>

            <!-- Permission Groups -->
            <div class="p-6 space-y-6">
              <div 
                v-for="(group, groupName) in groupedPermissions" 
                :key="groupName"
                class="rounded-2xl border border-slate-200 dark:border-dark-700 overflow-hidden"
              >
                <!-- Group Header -->
                <div 
                  class="flex items-center justify-between px-4 py-3 cursor-pointer select-none"
                  :class="groupHeaderClass(groupName)"
                  @click="toggleGroupCollapse(groupName)"
                >
                  <div class="flex items-center gap-3">
                    <div class="w-7 h-7 rounded-lg flex items-center justify-center" :class="groupIconBg(groupName)">
                      <component :is="groupIcon(groupName)" class="w-4 h-4" />
                    </div>
                    <span class="font-bold text-sm">{{ groupName }}</span>
                    <span class="px-2 py-0.5 text-xs rounded-full font-semibold" :class="groupCountBadge(groupName)">
                      {{ countGroupSelected(group) }}/{{ group.length }}
                    </span>
                  </div>
                  <div class="flex items-center gap-2">
                    <button 
                      type="button"
                      @click.stop="toggleGroup(group)"
                      class="text-xs px-3 py-1 rounded-lg font-semibold transition-colors"
                      :class="isGroupAllSelected(group) 
                        ? 'bg-primary-100 text-primary-700 dark:bg-primary-900/30 dark:text-primary-400 hover:bg-primary-200' 
                        : 'bg-white dark:bg-dark-700 text-slate-600 dark:text-slate-300 border border-slate-200 dark:border-dark-600 hover:bg-slate-50'"
                    >
                      {{ isGroupAllSelected(group) ? 'Ã¢Å“â€œ Semua Dipilih' : 'Pilih Semua' }}
                    </button>
                    <ChevronDown 
                      class="w-4 h-4 text-slate-400 transition-transform duration-200"
                      :class="collapsedGroups.includes(groupName) ? '' : 'rotate-180'"
                    />
                  </div>
                </div>

                <!-- Group Items -->
                <div v-show="!collapsedGroups.includes(groupName)" class="p-4 grid grid-cols-1 sm:grid-cols-2 gap-3">
                  <label 
                    v-for="perm in group" 
                    :key="perm.id"
                    class="flex items-start gap-3 p-3 rounded-xl border cursor-pointer transition-all duration-150 hover:border-primary-400"
                    :class="form.permissions.includes(perm.perm_key)
                      ? 'border-primary-400 bg-primary-50 dark:bg-primary-900/20 dark:border-primary-700'
                      : 'border-slate-200 dark:border-dark-600 hover:bg-slate-50 dark:hover:bg-dark-700/50'"
                  >
                    <div class="relative mt-0.5 shrink-0">
                      <input 
                        type="checkbox" 
                        :value="perm.perm_key" 
                        v-model="form.permissions"
                        class="sr-only"
                      >
                      <div 
                        class="w-5 h-5 rounded-md border-2 flex items-center justify-center transition-all"
                        :class="form.permissions.includes(perm.perm_key)
                          ? 'bg-primary-600 border-primary-600'
                          : 'border-slate-300 dark:border-dark-500 bg-white dark:bg-dark-800'"
                      >
                        <Check v-if="form.permissions.includes(perm.perm_key)" class="w-3 h-3 text-white" strokeWidth="3" />
                      </div>
                    </div>
                    <div class="flex-1 min-w-0">
                      <div class="font-semibold text-sm text-slate-900 dark:text-white leading-tight">{{ perm.label }}</div>
                      <div class="text-xs text-slate-400 mt-0.5 font-mono">{{ perm.perm_key }}</div>
                    </div>
                  </label>
                </div>
              </div>
            </div>

          </form>
        </div>

        <!-- Modal Footer -->
        <div class="p-5 border-t border-slate-100 dark:border-dark-700 bg-slate-50 dark:bg-dark-900 flex items-center justify-between shrink-0">
          <div class="text-sm text-slate-400">
            <span class="text-primary-600 font-bold">{{ form.permissions.length }}</span> permission dipilih
          </div>
          <div class="flex gap-3">
            <button type="button" @click="closeModal" class="px-5 py-2.5 text-slate-600 dark:text-slate-300 hover:bg-slate-200 dark:hover:bg-dark-700 rounded-xl font-semibold transition-colors text-sm">
              Batal
            </button>
            <button 
              type="submit" 
              form="roleForm" 
              :disabled="submitting"
              class="px-6 py-2.5 bg-primary-600 text-white rounded-xl font-bold hover:bg-primary-500 shadow-lg shadow-primary-500/30 transition-all flex items-center gap-2 disabled:opacity-50 text-sm hover:scale-105 active:scale-95"
            >
              <span v-if="submitting" class="w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
              <Save v-else class="w-4 h-4" />
              {{ isEdit ? 'Simpan Perubahan' : 'Buat Role' }}
            </button>
          </div>
        </div>

      </div>
    </div>
    </Teleport>

  </div>
</template>

<script setup>
const { withApi } = useAppPath()
import { ref, reactive, computed, onMounted } from 'vue'
import { 
  Plus, Edit2, Trash2, X, Shield, Check, ChevronRight, ChevronDown,
  CheckCircle2, Lock, Save,
  LayoutDashboard, ArrowLeftRight, BarChart3, Package,
  ShoppingCart, Receipt, Layers, Settings
} from 'lucide-vue-next'
import Swal from 'sweetalert2'

// Ã¢â€â‚¬Ã¢â€â‚¬ State Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬
const roles = ref([])
const allPermissions = ref([])
const showModal = ref(false)
const submitting = ref(false)
const isEdit = ref(false)
const loading = ref(true)
const collapsedGroups = ref([])  // track which groups are collapsed
const preservedHiddenPermissions = ref([])

const form = reactive({
  id: null, name: '', description: '', permissions: []
})

// Ã¢â€â‚¬Ã¢â€â‚¬ API Base Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬
const getApiBase = () => {
  if (typeof window === 'undefined') return withApi('')
  const isLocal = window.location.hostname === 'localhost'
  const port = window.location.port
  return (isLocal && port === '3000') ? 'http://localhost/Zynero_Vue/api-php' : withApi('')
}
const apiBase = getApiBase()

const VISIBLE_PERMISSION_DEFS = [
  { perm_key: 'menu_dashboard', label: 'Access Dashboard', perm_group: 'Main' },
  { perm_key: 'menu_pos', label: 'Access Point of Sale', perm_group: 'Finance' },
  { perm_key: 'menu_pos_history', label: 'Access HISTORY', perm_group: 'Finance' },
  { perm_key: 'menu_journal', label: 'Access Adjustment Journal', perm_group: 'Finance' },
  { perm_key: 'menu_ledger', label: 'Access General Ledger & Close Period', perm_group: 'Finance' },
  { perm_key: 'report_neraca', label: 'Access Neraca', perm_group: 'Report' },
  { perm_key: 'report_laba_rugi', label: 'Access Laba Rugi', perm_group: 'Report' },
  { perm_key: 'report_arus_kas', label: 'Access Arus Kas', perm_group: 'Report' },
  { perm_key: 'menu_products', label: 'Access Master Products', perm_group: 'Data Master' },
  { perm_key: 'menu_payments', label: 'Access Payment Methods', perm_group: 'Data Master' },
  { perm_key: 'menu_coa', label: 'Access Chart of Accounts', perm_group: 'Data Master' },
  { perm_key: 'menu_po', label: 'Access Order Pembelian (PO)', perm_group: 'Pembelian' },
  { perm_key: 'menu_penerimaan', label: 'Access Penerimaan Barang', perm_group: 'Pembelian' },
  { perm_key: 'menu_pi', label: 'Access Faktur Pembelian (PI)', perm_group: 'Pembelian' },
  { perm_key: 'menu_so', label: 'Access Sales Order (SO)', perm_group: 'Penjualan' },
  { perm_key: 'menu_do', label: 'Access Delivery Order (DO)', perm_group: 'Penjualan' },
  { perm_key: 'menu_dr', label: 'Access Delivery Report (DR)', perm_group: 'Penjualan' },
  { perm_key: 'menu_si', label: 'Access Sales Invoice (SI)', perm_group: 'Penjualan' },
  { perm_key: 'menu_mutasi', label: 'Access Mutasi & Saldo Stok', perm_group: 'Inventory' },
  { perm_key: 'menu_users', label: 'Access Users', perm_group: 'System' },
  { perm_key: 'menu_roles', label: 'Access Roles & Permissions', perm_group: 'System' },
  { perm_key: 'menu_settings', label: 'Access Settings', perm_group: 'System' },
]

const visiblePermissionMap = Object.fromEntries(
  VISIBLE_PERMISSION_DEFS.map((perm, index) => [perm.perm_key, { ...perm, sort_order: index }])
)

const isVisiblePermission = (permKey) => Boolean(visiblePermissionMap[permKey])
const getPermissionMeta = (permKey) => visiblePermissionMap[permKey]
const normalizePermission = (perm) => {
  const meta = getPermissionMeta(perm.perm_key)
  if (!meta) return null

  return {
    ...perm,
    label: meta.label,
    perm_group: meta.perm_group,
    sort_order: meta.sort_order
  }
}

// Ã¢â€â‚¬Ã¢â€â‚¬ Fetch Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬
const fetchData = async () => {
  loading.value = true
  try {
    const [resRoles, resPerms] = await Promise.all([
      fetch(`${apiBase}/roles.php?type=roles`),
      fetch(`${apiBase}/roles.php?type=permissions`)
    ])
    if (resRoles.ok) roles.value = await resRoles.json()
    if (resPerms.ok) {
      const permissions = await resPerms.json()
      allPermissions.value = permissions
        .map(normalizePermission)
        .filter(Boolean)
        .sort((a, b) => a.sort_order - b.sort_order)
    }
  } catch (e) {
    Swal.fire('Error', 'Gagal memuat data roles', 'error')
  } finally {
    loading.value = false
  }
}

// Ã¢â€â‚¬Ã¢â€â‚¬ Group by perm_group Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬
const groupedPermissions = computed(() => {
  const groups = {}
  allPermissions.value.forEach(p => {
    if (!groups[p.perm_group]) groups[p.perm_group] = []
    groups[p.perm_group].push(p)
  })

  Object.keys(groups).forEach(groupName => {
    groups[groupName].sort((a, b) => a.sort_order - b.sort_order)
  })

  return Object.fromEntries(
    Object.entries(groups).sort((a, b) => {
      const aIndex = GROUP_ORDER.indexOf(a[0])
      const bIndex = GROUP_ORDER.indexOf(b[0])
      return (aIndex === -1 ? 999 : aIndex) - (bIndex === -1 ? 999 : bIndex)
    })
  )
})

// Ã¢â€â‚¬Ã¢â€â‚¬ Group helpers Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬
const GROUP_ORDER = ['Main', 'Finance', 'Report', 'Data Master', 'Pembelian', 'Penjualan', 'Inventory', 'System']

const groupIcon = (name) => {
  const m = {
    'Main': LayoutDashboard,
    'Finance': ArrowLeftRight,
    'Report': BarChart3,
    'Data Master': Package,
    'Pembelian': ShoppingCart,
    'Penjualan': Receipt,
    'Inventory': Layers,
    'System': Settings,
  }
  return m[name] || Shield
}

const groupIconBg = (name) => {
  const m = {
    'Main':         'bg-blue-100 text-blue-600 dark:bg-blue-900/30 dark:text-blue-400',
    'Finance':      'bg-emerald-100 text-emerald-600 dark:bg-emerald-900/30 dark:text-emerald-400',
    'Report':       'bg-sky-100 text-sky-600 dark:bg-sky-900/30 dark:text-sky-400',
    'Data Master':  'bg-orange-100 text-orange-600 dark:bg-orange-900/30 dark:text-orange-400',
    'Pembelian':    'bg-amber-100 text-amber-600 dark:bg-amber-900/30 dark:text-amber-400',
    'Penjualan':    'bg-pink-100 text-pink-600 dark:bg-pink-900/30 dark:text-pink-400',
    'Inventory':    'bg-teal-100 text-teal-600 dark:bg-teal-900/30 dark:text-teal-400',
    'System':       'bg-slate-100 text-slate-600 dark:bg-slate-700 dark:text-slate-300',
  }
  return m[name] || 'bg-slate-100 text-slate-600'
}

const groupHeaderClass = (name) => {
  const m = {
    'Main':         'bg-blue-50 dark:bg-blue-900/10 text-blue-800 dark:text-blue-300',
    'Finance':      'bg-emerald-50 dark:bg-emerald-900/10 text-emerald-800 dark:text-emerald-300',
    'Report':       'bg-sky-50 dark:bg-sky-900/10 text-sky-800 dark:text-sky-300',
    'Data Master':  'bg-orange-50 dark:bg-orange-900/10 text-orange-800 dark:text-orange-300',
    'Pembelian':    'bg-amber-50 dark:bg-amber-900/10 text-amber-800 dark:text-amber-300',
    'Penjualan':    'bg-pink-50 dark:bg-pink-900/10 text-pink-800 dark:text-pink-300',
    'Inventory':    'bg-teal-50 dark:bg-teal-900/10 text-teal-800 dark:text-teal-300',
    'System':       'bg-slate-100 dark:bg-slate-800/50 text-slate-700 dark:text-slate-300',
  }
  return m[name] || 'bg-slate-50 text-slate-700'
}

const groupCountBadge = (name) => {
  const selected = countGroupSelected(groupedPermissions.value[name])
  const total = groupedPermissions.value[name]?.length || 0
  if (selected === 0) return 'bg-slate-100 text-slate-500 dark:bg-slate-700 dark:text-slate-400'
  if (selected === total) return 'bg-green-100 text-green-700 dark:bg-green-900/30 dark:text-green-400'
  return 'bg-primary-100 text-primary-700 dark:bg-primary-900/30 dark:text-primary-400'
}

const groupBadgeClass = (name) => groupIconBg(name)

const countGroupSelected = (group) => {
  if (!group) return 0
  return group.filter(p => form.permissions.includes(p.perm_key)).length
}

const isGroupAllSelected = (group) => {
  return group.every(p => form.permissions.includes(p.perm_key))
}

const toggleGroup = (group) => {
  if (isGroupAllSelected(group)) {
    // Remove all
    group.forEach(p => {
      const i = form.permissions.indexOf(p.perm_key)
      if (i > -1) form.permissions.splice(i, 1)
    })
  } else {
    // Add all missing
    group.forEach(p => {
      if (!form.permissions.includes(p.perm_key)) form.permissions.push(p.perm_key)
    })
  }
}

const toggleGroupCollapse = (groupName) => {
  const idx = collapsedGroups.value.indexOf(groupName)
  if (idx > -1) collapsedGroups.value.splice(idx, 1)
  else collapsedGroups.value.push(groupName)
}

const selectAll = () => {
  form.permissions = allPermissions.value.map(p => p.perm_key)
}
const clearAll = () => {
  form.permissions = []
}

// Ã¢â€â‚¬Ã¢â€â‚¬ Role card helpers Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬
const roleColors = [
  'bg-blue-100 text-blue-600',
  'bg-violet-100 text-violet-600',
  'bg-emerald-100 text-emerald-600',
  'bg-orange-100 text-orange-600',
  'bg-pink-100 text-pink-600',
  'bg-teal-100 text-teal-600',
]
const roleColor = (id) => roleColors[(id - 1) % roleColors.length]

const getGroupedRolePerms = (perms) => {
  const result = {}
  perms
    .filter(isVisiblePermission)
    .forEach(key => {
    const permData = allPermissions.value.find(p => p.perm_key === key) || getPermissionMeta(key)
    const group = permData?.perm_group || 'Other'
    if (!result[group]) result[group] = []
    result[group].push(key)
  })

  return Object.fromEntries(
    Object.entries(result).sort((a, b) => {
      const aIndex = GROUP_ORDER.indexOf(a[0])
      const bIndex = GROUP_ORDER.indexOf(b[0])
      return (aIndex === -1 ? 999 : aIndex) - (bIndex === -1 ? 999 : bIndex)
    })
  )
}

const shortLabel = (permKey) => {
  const p = allPermissions.value.find(x => x.perm_key === permKey) || getPermissionMeta(permKey)
  if (!p) return permKey
  // Shorten label
  return p.label.replace('Access ', '').replace('Management', 'Mgmt').substring(0, 18)
}

const countVisibleRolePermissions = (perms = []) => perms.filter(isVisiblePermission).length

// Ã¢â€â‚¬Ã¢â€â‚¬ CRUD Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬
const openModal = (role = null) => {
  collapsedGroups.value = []  // reset collapse
  if (role) {
    isEdit.value = true
    form.id = role.id
    form.name = role.name
    form.description = role.description
    preservedHiddenPermissions.value = role.permissions.filter(key => !isVisiblePermission(key))
    form.permissions = role.permissions.filter(isVisiblePermission)
  } else {
    isEdit.value = false
    form.id = null
    form.name = ''
    form.description = ''
    form.permissions = []
    preservedHiddenPermissions.value = []
  }
  showModal.value = true
}

const closeModal = () => {
  showModal.value = false
  preservedHiddenPermissions.value = []
}

const submitRole = async () => {
  if (!form.name.trim()) return Swal.fire('Error', 'Nama role wajib diisi', 'error')
  
  submitting.value = true
  const action = isEdit.value ? 'update' : 'create'
  try {
    const submittedPermissions = Array.from(new Set([
      ...form.permissions.filter(isVisiblePermission),
      ...preservedHiddenPermissions.value
    ]))

    const res = await fetch(`${apiBase}/roles.php?action=${action}`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        ...form,
        permissions: submittedPermissions
      })
    })
    const data = await res.json()
    if (!res.ok) throw new Error(data.error || 'Operasi gagal')

    await Swal.fire({ 
      icon: 'success', 
      title: isEdit.value ? 'Role Diperbarui!' : 'Role Dibuat!', 
      text: data.message, 
      timer: 1500, 
      showConfirmButton: false 
    })
    closeModal()
    fetchData()
  } catch (e) {
    Swal.fire('Error', e.message, 'error')
  } finally {
    submitting.value = false
  }
}

const deleteRole = async (role) => {
  const result = await Swal.fire({
    title: `Hapus Role "${role.name}"?`,
    html: `<p class="text-sm text-slate-500">Pengguna yang memiliki role ini akan kehilangan akses!</p>`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#ef4444',
    cancelButtonText: 'Batal',
    confirmButtonText: 'Ya, Hapus'
  })

  if (result.isConfirmed) {
    try {
      const res = await fetch(`${apiBase}/roles.php?action=delete`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ id: role.id })
      })
      const data = await res.json()
      if (!res.ok) throw new Error(data.error || 'Hapus gagal')
      Swal.fire({ icon: 'success', title: 'Dihapus', timer: 1200, showConfirmButton: false })
      fetchData()
    } catch (e) {
      Swal.fire('Error', e.message, 'error')
    }
  }
}

onMounted(fetchData)
</script>
