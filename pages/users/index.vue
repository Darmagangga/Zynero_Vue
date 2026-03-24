<template>
  <div class="max-w-6xl mx-auto space-y-6 animate-fade-in">
    
    <!-- Header -->
    <div class="flex items-center justify-between">
      <div>
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white">User Management</h1>
        <p class="text-slate-500 text-sm mt-1">Manage system users and their roles.</p>
      </div>
      <button 
        @click="openModal()" 
        class="bg-primary-600 text-white px-4 py-2 rounded-lg font-medium hover:bg-primary-500 transition-colors flex items-center gap-2"
      >
        <Plus class="w-4 h-4" /> Add User
      </button>
    </div>

    <!-- Users Table -->
    <div class="bg-white dark:bg-dark-800 rounded-xl border border-slate-200 dark:border-dark-700 shadow-sm overflow-hidden">
      <table class="w-full text-sm text-left">
        <thead class="bg-slate-50 dark:bg-dark-900 border-b border-slate-200 dark:border-dark-700 text-slate-500 font-semibold uppercase tracking-wider">
          <tr>
            <th class="px-6 py-4">User</th>
            <th class="px-6 py-4">Role</th>
            <th class="px-6 py-4">Status</th>
            <th class="px-6 py-4">Last Login</th>
            <th class="px-6 py-4 text-right">Actions</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-slate-100 dark:divide-dark-700">
          <tr v-for="user in users" :key="user.user_id" class="hover:bg-slate-50 dark:hover:bg-dark-700/50 transition-colors">
            <!-- User Info -->
            <td class="px-6 py-4">
              <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-slate-100 dark:bg-dark-700 flex items-center justify-center text-slate-500 font-bold overflow-hidden">
                    <img :src="`https://ui-avatars.com/api/?name=${user.full_name}&background=random`" alt="Avatar">
                </div>
                <div>
                  <div class="font-bold text-slate-900 dark:text-white">{{ user.full_name }}</div>
                  <div class="text-xs text-slate-500">@{{ user.username }}</div>
                </div>
              </div>
            </td>
            
            <!-- Role -->
            <td class="px-6 py-4">
              <span class="px-2.5 py-1 rounded-full text-xs font-bold uppercase tracking-wide border"
                :class="{
                  'bg-purple-50 text-purple-700 border-purple-200': user.role === 'admin',
                  'bg-blue-50 text-blue-700 border-blue-200': user.role === 'manager',
                  'bg-slate-50 text-slate-600 border-slate-200': user.role === 'staff'
                }"
              >
                {{ user.role }}
              </span>
            </td>

            <!-- Status -->
            <td class="px-6 py-4">
               <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-medium"
                :class="user.is_active == 1 ? 'bg-green-50 text-green-700' : 'bg-red-50 text-red-700'"
              >
                <span class="w-1.5 h-1.5 rounded-full" :class="user.is_active == 1 ? 'bg-green-500' : 'bg-red-500'"></span>
                {{ user.is_active == 1 ? 'Active' : 'Inactive' }}
              </span>
            </td>

            <!-- Last Login -->
            <td class="px-6 py-4 text-slate-500 font-mono text-xs">
              {{ formatDate(user.last_login) }}
            </td>

            <!-- Actions -->
            <td class="px-6 py-4 text-right">
              <div class="flex items-center justify-end">
                <button @click="openModal(user)" class="inline-flex p-1.5 text-slate-400 hover:text-primary-600 bg-white dark:bg-dark-800 border border-slate-200 dark:border-dark-700 rounded shadow-sm hover:shadow transition-colors" title="Edit">
                  <Edit3 class="w-4 h-4" />
                </button>
                <button 
                  v-if="user.username !== 'admin'" 
                  @click="deleteUser(user)" 
                  class="ml-2 inline-flex p-1.5 text-slate-400 hover:text-red-500 bg-white dark:bg-dark-800 border border-slate-200 dark:border-dark-700 rounded shadow-sm hover:shadow transition-colors" 
                  title="Delete"
                >
                  <Trash2 class="w-4 h-4" />
                </button>
              </div>
            </td>
          </tr>
        </tbody>
      </table>

      <!-- Empty State -->
      <div v-if="users.length === 0 && !loading" class="p-12 text-center text-slate-500">
        No users found.
      </div>
    </div>

    <!-- MODAL FORM -->
    <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50 backdrop-blur-sm animate-fade-in">
      <div class="bg-white dark:bg-dark-800 w-full max-w-lg rounded-2xl shadow-2xl overflow-hidden animate-scale-in">
        
        <!-- Modal Header -->
        <div class="px-6 py-4 border-b border-slate-100 dark:border-dark-700 flex justify-between items-center bg-slate-50 dark:bg-dark-900">
          <h3 class="font-bold text-lg text-slate-900 dark:text-white">{{ isEdit ? 'Edit User' : 'New User' }}</h3>
          <button @click="closeModal" class="text-slate-400 hover:text-slate-600 transition-colors">
            <X class="w-5 h-5" />
          </button>
        </div>

        <!-- Modal Body -->
        <form @submit.prevent="submitUser" class="p-6 space-y-4">
          
          <div>
            <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Full Name</label>
            <input v-model="form.full_name" type="text" required class="w-full px-4 py-2 rounded-lg border border-slate-300 dark:border-dark-600 bg-white dark:bg-dark-900 focus:ring-2 focus:ring-primary-500 outline-none" placeholder="John Doe">
          </div>

          <div class="grid grid-cols-2 gap-4">
            <div>
              <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Username</label>
              <input v-model="form.username" type="text" required :disabled="isEdit" class="w-full px-4 py-2 rounded-lg border border-slate-300 dark:border-dark-600 bg-white dark:bg-dark-900 focus:ring-2 focus:ring-primary-500 outline-none disabled:bg-slate-100 disabled:text-slate-500" placeholder="johndoe">
            </div>
            <div>
              <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">Role</label>
              <select v-model="form.role" class="w-full px-4 py-2 rounded-lg border border-slate-300 dark:border-dark-600 bg-white dark:bg-dark-900 focus:ring-2 focus:ring-primary-500 outline-none">
                <option v-for="role in roles" :key="role.id" :value="role.name ? role.name.toLowerCase() : role.name">
                  {{ role.name }}
                </option>
              </select>
            </div>
          </div>
          
          <div class="col-span-2 space-y-3">
            <div class="flex items-center justify-between">
                <label class="block text-sm font-medium text-slate-700 dark:text-slate-300">Allowed Branches</label>
                <label class="flex items-center gap-2 cursor-pointer">
                    <input v-model="form.access_all_branches" type="checkbox" @change="handleAccessAllChange" class="w-4 h-4 text-primary-600 rounded">
                    <span class="text-xs font-bold text-primary-600 uppercase tracking-wide">Access All</span>
                </label>
            </div>
            
            <div class="border rounded-lg p-3 bg-slate-50 dark:bg-dark-900 border-slate-200 dark:border-dark-600">
                <div class="grid grid-cols-2 gap-2 max-h-48 overflow-y-auto scrollbar-thin">
                    <label v-for="b in branches" :key="b.branch_id" class="flex items-center gap-2 cursor-pointer p-1.5 rounded hover:bg-slate-200 dark:hover:bg-dark-700 transition" :class="{'opacity-75 cursor-not-allowed': form.access_all_branches}">
                        <input 
                            type="checkbox" 
                            :value="b.branch_id" 
                            :checked="form.associated_branches.includes(b.branch_id) || form.access_all_branches"
                            @change="toggleAssociatedBranch(b.branch_id)"
                            :disabled="form.access_all_branches"
                            class="rounded text-primary-600 focus:ring-primary-500 border-slate-300 dark:border-dark-500"
                        >
                        <span class="text-sm text-slate-700 dark:text-slate-300">{{ b.branch_name }}</span>
                    </label>
                </div>
            </div>
          </div>

          <div>
            <label class="block text-sm font-medium text-slate-700 dark:text-slate-300 mb-1">
              {{ isEdit ? 'Change Password (Leave blank to keep)' : 'Password' }}
            </label>
            <input v-model="form.password" type="password" :required="!isEdit" class="w-full px-4 py-2 rounded-lg border border-slate-300 dark:border-dark-600 bg-white dark:bg-dark-900 focus:ring-2 focus:ring-primary-500 outline-none" placeholder="Ã¢â‚¬Â¢Ã¢â‚¬Â¢Ã¢â‚¬Â¢Ã¢â‚¬Â¢Ã¢â‚¬Â¢Ã¢â‚¬Â¢Ã¢â‚¬Â¢Ã¢â‚¬Â¢">
          </div>

          <div v-if="isEdit" class="flex items-center gap-2 mt-2">
            <input v-model="form.is_active" type="checkbox" id="activeCheck" class="w-4 h-4 text-primary-600 border-slate-300 rounded focus:ring-primary-500">
            <label for="activeCheck" class="text-sm text-slate-700 dark:text-slate-300 select-none">Active User Account</label>
          </div>

          <!-- Modal Footer -->
          <div class="pt-4 flex justify-end gap-3 mt-4 border-t border-slate-100 dark:border-dark-700">
            <button type="button" @click="closeModal" class="px-4 py-2 text-slate-500 hover:bg-slate-100 rounded-lg font-medium transition-colors">Cancel</button>
            <button type="submit" :disabled="submitting" class="px-6 py-2 bg-primary-600 text-white rounded-lg font-bold hover:bg-primary-500 shadow-lg shadow-primary-500/30 transition-all flex items-center gap-2">
               <span v-if="submitting" class="w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
               {{ isEdit ? 'Update User' : 'Create User' }}
            </button>
          </div>

        </form>
      </div>
    </div>

  </div>
</template>

<script setup>
const { withApi } = useAppPath()
import { ref, reactive, onMounted } from 'vue'
import { Plus, Edit3, Trash2, X } from 'lucide-vue-next'
import Swal from 'sweetalert2'

const users = ref([])
const branches = ref([])
const roles = ref([])
const loading = ref(false)
const showModal = ref(false)
const submitting = ref(false)
const isEdit = ref(false)

const form = reactive({
  user_id: null,
  full_name: '',
  username: '',
  role: 'staff',
  password: '',
  is_active: true,
  branch_id: 1,
  access_all_branches: false
})

// API Base URL
const getApiBase = () => {
  const isLocal = window.location.hostname === 'localhost'
  const port = window.location.port
  return (isLocal && port === '3000') ? 'http://localhost/Zynero_Vue/api-php' : withApi('')
}
const apiBase = getApiBase()

const fetchUsers = async () => {
  loading.value = true
  try {
    const res = await fetch(`${apiBase}/users.php`)
    if (res.ok) {
      users.value = await res.json()
    }
  } catch (e) {
    console.error('Fetch error', e)
    Swal.fire('Error', 'Failed to load users', 'error')
  } finally {
    loading.value = false
  }
}

const fetchRoles = async () => {
  try {
    const res = await fetch(`${apiBase}/roles.php`)
    if (res.ok) {
        roles.value = await res.json()
    }
  } catch (e) {
    console.error('Fetch roles error', e)
  }
}

const handleAccessAllChange = () => {
    if (form.access_all_branches) {
        // Select All
        form.associated_branches = branches.value.map(b => b.branch_id)
    } else {
        // Deselect All (or keep previous? usually deselect ensures explicit action)
        form.associated_branches = []
    }
}

const openModal = async (user = null) => {
  if (user) {
    isEdit.value = true
    form.user_id = user.user_id
    form.full_name = user.full_name
    form.username = user.username
    form.role = user.role
    form.password = '' // Don't show password
    form.is_active = user.is_active == 1
    // form.branch_id = user.branch_id // We don't show this anymore, handled implicitly
    form.access_all_branches = user.access_all_branches == 1
    form.associated_branches = []

    // Fetch fresh user data to include associated branches
    try {
        const res = await fetch(`${apiBase}/users.php?id=${user.user_id}`)
        if (res.ok) {
            const freshData = await res.json()
            const associated = freshData.associated_branches ? freshData.associated_branches.map(Number) : []
            // Combine Primary Branch + Associated
            const combined = new Set(associated)
            if (freshData.branch_id) combined.add(Number(freshData.branch_id))
            
            form.associated_branches = Array.from(combined)

            // If access all is true, visually select all even if DB associated is empty
            if (form.access_all_branches) {
                if(branches.value.length === 0) await fetchBranches()
                form.associated_branches = branches.value.map(b => b.branch_id)
            }
        }
    } catch (e) {
        console.error('Failed to fetch user details', e)
    }

  } else {
    isEdit.value = false
    form.user_id = null
    form.full_name = ''
    form.username = ''
    form.role = 'staff'
    form.password = ''
    form.is_active = true
    // form.branch_id = ...
    form.access_all_branches = false
    form.associated_branches = []
  }
  showModal.value = true
}

const toggleAssociatedBranch = (branchId) => {
    if (form.associated_branches.includes(branchId)) {
        form.associated_branches = form.associated_branches.filter(id => id !== branchId)
    } else {
        form.associated_branches.push(branchId)
    }
}

const closeModal = () => {
  showModal.value = false
}

  const fetchBranches = async () => {
    try {
        const res = await $fetch(`${apiBase}/settings_branches.php`)
        let parsed = typeof res === 'string' ? JSON.parse(res) : res
        branches.value = Array.isArray(parsed) ? parsed : (parsed || [])
    } catch (e) { console.error('Failed to load branches') }
  }

  const submitUser = async () => {
  submitting.value = true
  const action = isEdit.value ? 'update' : 'create'
  
  try {
    const payload = { ...form }
    
    // Auto-assign Primary Branch (required by DB)
    // Use the first selected branch, or default to 1 if empty
    if (payload.associated_branches && payload.associated_branches.length > 0) {
        payload.branch_id = payload.associated_branches[0]
    } else {
        // Fallback: If access all, use first available branch in system? 
        // Or default 1. Let's use 1 safely.
        payload.branch_id = 1
    }

    // Fix boolean for checkbox
    if(isEdit.value) payload.is_active = form.is_active ? 1 : 0
    // Access All
    payload.access_all_branches = form.access_all_branches ? 1 : 0
    
    // If Creating, default active
    if(!isEdit.value) payload.is_active = 1

    const res = await fetch(`${apiBase}/users.php?action=${action}`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    })
    
    const data = await res.json()
    
    if (!res.ok) throw new Error(data.error || 'Operation failed')
    
    Swal.fire({
      icon: 'success',
      title: 'Success',
      text: data.message,
      timer: 1500,
      showConfirmButton: false
    })
    
    closeModal()
    fetchUsers()
    
  } catch (e) {
    Swal.fire('Error', e.message, 'error')
  } finally {
    submitting.value = false
  }
}

const deleteUser = async (user) => {
  const result = await Swal.fire({
    title: 'Delete User?',
    text: `Are you sure you want to delete ${user.username}?`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#ef4444',
    confirmButtonText: 'Yes, delete it'
  })
  
  if (result.isConfirmed) {
    try {
      const res = await fetch(`${apiBase}/users.php?action=delete`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ user_id: user.user_id })
      })
      
      const data = await res.json()
      if (!res.ok) throw new Error(data.error || 'Delete failed')
      
      Swal.fire('Deleted', 'User removed successfully', 'success')
      fetchUsers()
      
    } catch (e) {
      Swal.fire('Error', e.message, 'error')
    }
  }
}

const formatDate = (dateStr) => {
  if (!dateStr) return 'Never'
  return new Date(dateStr).toLocaleString('id-ID', {
    day: 'numeric', month: 'short', hour: '2-digit', minute: '2-digit'
  })
}

onMounted(() => {
  fetchUsers()
  fetchBranches()
  fetchRoles()
})
</script>
