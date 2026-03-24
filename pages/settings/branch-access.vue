<template>
  <div class="max-w-4xl mx-auto space-y-6 animate-fade-in p-6">
    
    <div class="flex items-center justify-between">
      <div>
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white">User Branch Access</h1>
        <p class="text-slate-500 text-sm mt-1">Assign additional branches to users (e.g. Area Managers).</p>
      </div>
      <NuxtLink to="/settings" class="text-sm font-medium text-primary-600 hover:text-primary-700 hover:underline">
        Back to Settings
      </NuxtLink>
    </div>

    <!-- Main Card -->
    <div class="bg-white dark:bg-dark-800 rounded-xl border border-slate-200 dark:border-dark-700 shadow-sm p-6 space-y-6">
      
      <!-- User Selection -->
      <div class="space-y-2">
        <label class="block text-sm font-medium text-slate-700 dark:text-slate-200">Select User</label>
        <div class="relative">
            <select v-model="selectedUser" class="w-full px-4 py-2.5 rounded-lg border border-slate-300 dark:border-dark-600 bg-slate-50 dark:bg-dark-900 focus:ring-2 focus:ring-primary-500/20 focus:border-primary-500 outline-none transition-all appearance-none cursor-pointer">
                <option :value="null" disabled>-- Choose a User --</option>
                <option v-for="u in users" :key="u.id" :value="u">
                    {{ u.username }} ({{ u.full_name || 'No Name' }}) - {{ u.role_name || 'User' }}
                </option>
            </select>
            <div class="absolute inset-y-0 right-0 flex items-center px-3 pointer-events-none text-slate-500">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" /></svg>
            </div>
        </div>
        <p v-if="selectedUser && selectedUser.access_all_branches" class="text-xs text-amber-600 bg-amber-50 p-2 rounded border border-amber-100 mt-2 flex items-center gap-2">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
            This user has <b>"Access All Branches"</b> permission. They can see everything by default.
        </p>
      </div>

      <!-- Branch Selection -->
      <div v-if="selectedUser" class="space-y-4 pt-4 border-t border-slate-100 dark:border-dark-700">
        <div class="flex justify-between items-center">
            <h3 class="text-lg font-semibold text-slate-900 dark:text-white">Assigned Branches</h3>
            <span class="text-xs text-slate-500">{{ selectedBranchIds.length }} selected</span>
        </div>
        
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
            <div 
                v-for="b in branches" 
                :key="b.branch_id"
                @click="toggleBranch(b.branch_id)"
                class="relative flex items-start p-3 rounded-lg border cursor-pointer transition-all hover:bg-slate-50 dark:hover:bg-dark-700"
                :class="selectedBranchIds.includes(b.branch_id) 
                    ? 'border-primary-500 bg-primary-50/50 dark:bg-primary-900/10 ring-1 ring-primary-500' 
                    : 'border-slate-200 dark:border-dark-600'"
            >
                <div class="flex items-center h-5">
                    <input 
                        type="checkbox" 
                        :checked="selectedBranchIds.includes(b.branch_id)"
                        class="h-4 w-4 text-primary-600 border-slate-300 rounded focus:ring-primary-500 pointer-events-none"
                    >
                </div>
                <div class="ml-3 text-sm">
                    <label class="font-medium text-slate-900 dark:text-white cursor-pointer select-none">{{ b.branch_name }}</label>
                    <p class="text-slate-500 text-xs">{{ b.branch_code || 'No Code' }}</p>
                    <span v-if="selectedUser.branch_id === b.branch_id" class="inline-flex items-center px-2 py-0.5 rounded text-[10px] font-medium bg-blue-100 text-blue-800 mt-1">
                        Primary Branch
                    </span>
                </div>
            </div>
        </div>

        <div class="flex justify-end pt-4">
            <button 
                @click="saveAccess" 
                :disabled="saving"
                class="px-6 py-2 bg-primary-600 text-white font-bold rounded-lg shadow-lg hover:bg-primary-500 hover:scale-105 active:scale-95 transition-all disabled:opacity-50 disabled:cursor-not-allowed flex items-center gap-2"
            >
                <span v-if="saving" class="w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
                Save Changes
            </button>
        </div>
      </div>

    </div>
  </div>
</template>

<script setup>
const { withApi } = useAppPath()
import { ref, watch, onMounted } from 'vue'
import Swal from 'sweetalert2'

const users = ref([])
const branches = ref([])
const selectedUser = ref(null)
const selectedBranchIds = ref([])
const saving = ref(false)

// Fetch Users and Branches
const fetchData = async () => {
    try {
        const isLocal = window.location.hostname === 'localhost'
        const port = window.location.port
        const apiBase = (isLocal && port === '3000') ? 'http://localhost/Zynero_Vue/api-php' : withApi('')

        const [uRes, bRes] = await Promise.all([
            fetch(`${apiBase}/users.php`).then(r => r.json()),
            $fetch(`${apiBase}/settings_branches.php`)
        ])
        const userList = uRes.data || uRes || []
        // Map user_id to id for consistency if needed, or just use user_id
        users.value = userList.map(u => ({ ...u, id: u.user_id || u.id })) 
        let parsedBranches = typeof bRes === 'string' ? JSON.parse(bRes) : bRes
        branches.value = Array.isArray(parsedBranches) ? parsedBranches : (parsedBranches || [])
    } catch (e) {
        console.error('Failed to load data', e)
    }
}

// Fetch Access for Selected User
watch(selectedUser, async (newUser) => {
    if (!newUser) {
        selectedBranchIds.value = []
        return
    }

    // Always include primary branch visually, but let's fetch stored access
    try {
        const isLocal = window.location.hostname === 'localhost'
        const port = window.location.port
        const apiBase = (isLocal && port === '3000') ? 'http://localhost/Zynero_Vue/api-php' : withApi('')

        const assigned = await $fetch(`${apiBase}/settings_user_branches.php?user_id=${newUser.id}`)
        let parsedAssigned = typeof assigned === 'string' ? JSON.parse(assigned) : assigned
        // Set selected IDs. Always ensure primary branch is selected if we want enforce it, 
        // or just let it be managed. Usually Primary is automatic.
        // Let's combine assigned + primary for display, but distinct logic for saving.
        const ids = new Set(Array.isArray(parsedAssigned) ? parsedAssigned : [])
        if (newUser.branch_id) ids.add(newUser.branch_id)
        selectedBranchIds.value = Array.from(ids)
    } catch (e) {
        console.error(e)
        selectedBranchIds.value = []
    }
})

const toggleBranch = (id) => {
    if (selectedBranchIds.value.includes(id)) {
        // Prevent removing primary branch? Maybe optional.
        if (selectedUser.value.branch_id === id) {
            // Optional: warn or allow removing if user changes primary?
            // For now, let's allow toggling but visually show it's primary.
        }
        selectedBranchIds.value = selectedBranchIds.value.filter(x => x !== id)
    } else {
        selectedBranchIds.value.push(id)
    }
}

const saveAccess = async () => {
    if (!selectedUser.value) return
    saving.value = true
    try {
        const isLocal = window.location.hostname === 'localhost'
        const port = window.location.port
        const apiBase = (isLocal && port === '3000') ? 'http://localhost/Zynero_Vue/api-php' : withApi('')

        await $fetch(`${apiBase}/settings_user_branches.php`, {
            method: 'POST',
            body: {
                user_id: selectedUser.value.id,
                branch_ids: selectedBranchIds.value
            }
        })
        Swal.fire('Success', 'User branch access updated!', 'success')
    } catch (e) {
        Swal.fire('Error', e.message || 'Failed to save', 'error')
    } finally {
        saving.value = false
    }
}

onMounted(() => {
    fetchData()
})
</script>
