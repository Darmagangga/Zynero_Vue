<template>
  <div class="p-6">
    <div class="flex justify-between items-center mb-6">
      <div>
        <h1 class="text-2xl font-bold text-gray-800">Branch Management</h1>
        <p class="text-sm text-gray-500">Manage your business locations and outlets.</p>
      </div>
      <button @click="openModal()" class="bg-primary-600 hover:bg-primary-700 text-white px-4 py-2 rounded-lg flex items-center gap-2 transition-colors">
        <Plus class="w-4 h-4" />
        New Branch
      </button>
    </div>

    <!-- Branches List -->
    <div class="bg-white rounded-xl shadow border border-gray-100 overflow-hidden">
      <table class="w-full text-left">
        <thead class="bg-gray-50 border-b border-gray-200">
          <tr>
            <th class="px-6 py-3 text-xs font-semibold text-gray-500 uppercase">Code</th>
            <th class="px-6 py-3 text-xs font-semibold text-gray-500 uppercase">Branch Name</th>
            <th class="px-6 py-3 text-xs font-semibold text-gray-500 uppercase">Address</th>
            <th class="px-6 py-3 text-xs font-semibold text-gray-500 uppercase">Phone</th>
            <th class="px-6 py-3 text-xs font-semibold text-gray-500 uppercase">Status</th>
            <th class="px-6 py-3 text-xs font-semibold text-gray-500 uppercase text-right">Actions</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
          <tr v-for="branch in branches" :key="branch.branch_id" class="hover:bg-gray-50 group transition-colors">
            <td class="px-6 py-4 font-mono text-xs font-bold text-primary-600">{{ branch.branch_code }}</td>
            <td class="px-6 py-4 font-medium text-gray-900">{{ branch.branch_name }}</td>
            <td class="px-6 py-4 text-gray-500 text-sm truncate max-w-xs">{{ branch.address || '-' }}</td>
            <td class="px-6 py-4 text-gray-500 text-sm">{{ branch.phone || '-' }}</td>
            <td class="px-6 py-4">
              <span v-if="branch.is_active" class="px-2 py-1 text-xs font-medium bg-green-100 text-green-700 rounded-full flex items-center w-fit gap-1">
                Active
              </span>
              <span v-else class="px-2 py-1 text-xs font-medium bg-gray-100 text-gray-500 rounded-full flex items-center w-fit gap-1">
                Inactive
              </span>
            </td>
            <td class="px-6 py-4 text-right">
              <button @click="editBranch(branch)" class="inline-flex p-1.5 text-slate-400 hover:text-primary-600 bg-white border border-slate-200 rounded shadow-sm hover:shadow transition-colors" title="Edit">
                  <Edit3 class="w-4 h-4" />
              </button>
              <button @click="deleteBranch(branch.branch_id)" class="ml-2 inline-flex p-1.5 text-slate-400 hover:text-red-500 bg-white border border-slate-200 rounded shadow-sm hover:shadow transition-colors" title="Delete">
                  <Trash2 class="w-4 h-4" />
              </button>
            </td>
          </tr>
          <tr v-if="branches.length === 0">
            <td colspan="6" class="px-6 py-12 text-center text-gray-500 flex flex-col items-center">
                <Building2 class="w-10 h-10 text-gray-300 mb-2" />
                No branches found. Create your first branch.
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Modal Form -->
    <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm p-4">
      <div class="bg-white rounded-xl shadow-xl w-full max-w-lg p-6 animate-fade-in-up">
        <div class="flex justify-between items-center mb-6">
            <h2 class="text-xl font-bold text-gray-800">{{ form.branch_id ? 'Edit Branch' : 'New Branch' }}</h2>
            <button @click="showModal = false" class="text-gray-400 hover:text-gray-600"><X class="w-5 h-5" /></button>
        </div>
        
        <form @submit.prevent="saveBranch" class="space-y-4">
          <div class="grid grid-cols-3 gap-4">
             <div class="col-span-1">
                <label class="block text-sm font-medium text-gray-700 mb-1">Code <span class="text-red-500">*</span></label>
                <input v-model="form.branch_code" type="text" placeholder="JKT01" class="w-full border border-gray-300 rounded-lg px-3 py-2.5 focus:ring-2 focus:ring-primary-500 focus:border-primary-500 outline-none uppercase font-mono text-sm" required maxlength="10" />
             </div>
             <div class="col-span-2">
                <label class="block text-sm font-medium text-gray-700 mb-1">Branch Name <span class="text-red-500">*</span></label>
                <input v-model="form.branch_name" type="text" placeholder="e.g. Jakarta Head Office" class="w-full border border-gray-300 rounded-lg px-3 py-2.5 focus:ring-2 focus:ring-primary-500 focus:border-primary-500 outline-none" required />
             </div>
          </div>

          <div>
             <label class="block text-sm font-medium text-gray-700 mb-1">Address</label>
             <textarea v-model="form.address" rows="2" class="w-full border border-gray-300 rounded-lg px-3 py-2.5 focus:ring-2 focus:ring-primary-500 outline-none"></textarea>
          </div>

          <div>
             <label class="block text-sm font-medium text-gray-700 mb-1">Phone</label>
             <input v-model="form.phone" type="text" placeholder="e.g. 021-12345678" class="w-full border border-gray-300 rounded-lg px-3 py-2.5 focus:ring-2 focus:ring-primary-500 outline-none" />
          </div>

          <div class="flex items-center gap-3 pt-2">
            <label class="relative inline-flex items-center cursor-pointer">
              <input type="checkbox" v-model="form.is_active" class="sr-only peer">
              <div class="w-11 h-6 bg-gray-200 peer-focus:outline-none peer-focus:ring-4 peer-focus:ring-primary-300 dark:peer-focus:ring-primary-800 rounded-full peer dark:bg-gray-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all dark:border-gray-600 peer-checked:bg-primary-600"></div>
              <span class="ml-3 text-sm font-medium text-gray-900 dark:text-gray-300">Active Status</span>
            </label>
          </div>

          <div class="flex justify-end gap-3 mt-8 pt-4 border-t border-gray-100">
            <button type="button" @click="showModal = false" class="px-5 py-2.5 text-gray-700 bg-white border border-gray-300 hover:bg-gray-50 rounded-lg font-medium transition-colors">Cancel</button>
            <button type="submit" class="px-5 py-2.5 bg-primary-600 hover:bg-primary-700 text-white rounded-lg flex items-center gap-2 font-medium shadow-lg shadow-primary-500/30 transition-all" :disabled="loading">
              <Loader2 v-if="loading" class="w-4 h-4 animate-spin" />
              {{ form.branch_id ? 'Update Branch' : 'Create Branch' }}
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { Plus, Edit3, Trash2, X, Building2, Loader2 } from 'lucide-vue-next'
import Swal from 'sweetalert2'

interface Branch {
  branch_id: number
  branch_code: string
  branch_name: string
  address: string
  phone: string
  is_active: boolean | number
}

const branches = ref<Branch[]>([])
const showModal = ref(false)
const loading = ref(false)

const form = ref<Partial<Branch>>({
  branch_id: undefined,
  branch_code: '',
  branch_name: '',
  address: '',
  phone: '',
  is_active: true
})

const fetchBranches = async () => {
    try {
        const isLocal = typeof window !== 'undefined' && window.location.hostname === 'localhost'
        const port = typeof window !== 'undefined' ? window.location.port : ''
        const apiBase = (isLocal && port === '3000') ? 'http://localhost/Zynero_Vue/api-php' : withApi('')

        const data = await $fetch<Branch[] | string>(`${apiBase}/settings_branches.php`)
        let parsed = typeof data === 'string' ? JSON.parse(data) : data
        branches.value = Array.isArray(parsed) ? parsed : (parsed || [])
    } catch (err: any) {
        console.error(err)
    }
}

const openModal = () => {
  form.value = { branch_id: undefined, branch_code: '', branch_name: '', address: '', phone: '', is_active: true }
  showModal.value = true
}

const editBranch = (b: Branch) => {
  form.value = { ...b, is_active: Boolean(b.is_active) }
  showModal.value = true
}

const saveBranch = async () => {
  loading.value = true
  try {
    const isLocal = typeof window !== 'undefined' && window.location.hostname === 'localhost'
    const port = typeof window !== 'undefined' ? window.location.port : ''
    const apiBase = (isLocal && port === '3000') ? 'http://localhost/Zynero_Vue/api-php' : withApi('')

    const method = form.value.branch_id ? 'PUT' : 'POST'
    await $fetch(`${apiBase}/settings_branches.php`, { method, body: form.value })
    showModal.value = false
    fetchBranches()
    Swal.fire({ title: 'Success', text: 'Branch saved successfully', icon: 'success', timer: 1500, showConfirmButton: false })
  } catch (error: any) {
    Swal.fire('Error', error.statusMessage || 'Failed to save branch', 'error')
  } finally {
    loading.value = false
  }
}

const deleteBranch = async (id: number) => {
    const result = await Swal.fire({
        title: 'Delete Branch?',
        text: "Are you sure? This cannot be undone.",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#ef4444',
        confirmButtonText: 'Yes, delete it!'
    })

    if (result.isConfirmed) {
        try {
            const isLocal = typeof window !== 'undefined' && window.location.hostname === 'localhost'
            const port = typeof window !== 'undefined' ? window.location.port : ''
            const apiBase = (isLocal && port === '3000') ? 'http://localhost/Zynero_Vue/api-php' : withApi('')

            await $fetch(`${apiBase}/settings_branches.php?id=` + id, { method: 'DELETE' })
            fetchBranches()
            Swal.fire('Deleted!', 'Branch has been removed.', 'success')
        } catch (err: any) {
            Swal.fire('Error', err.statusMessage || 'Failed to delete branch', 'error')
        }
    }
}

onMounted(() => {
    fetchBranches()
})
</script>
