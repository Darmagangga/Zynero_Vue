<template>
  <div class="space-y-6 animate-fade-in">
    <!-- Header -->
    <div class="flex items-center justify-between">
      <div>
        <h1 class="text-2xl font-bold text-slate-900 dark:text-white">Payment Methods</h1>
        <p class="text-slate-500 text-sm mt-1">Manage POS payment methods and link them to Cash/Bank accounts.</p>
      </div>
      <button @click="openModal()" class="bg-emerald-600 hover:bg-emerald-500 text-white px-4 py-2 rounded-lg font-bold flex items-center gap-2 shadow-lg shadow-emerald-500/30 transition-all">
        <Plus class="w-5 h-5" /> Add Method
      </button>
    </div>

    <!-- Table -->
    <div class="bg-white dark:bg-dark-800 rounded-xl shadow-sm border border-slate-200 dark:border-dark-700 overflow-hidden">
        <table class="w-full text-left">
            <thead>
                <tr class="bg-slate-50 dark:bg-dark-900 border-b border-slate-200 dark:border-dark-700 text-xs uppercase text-slate-500 font-semibold">
                    <th class="px-6 py-4">Method Name</th>
                    <th class="px-6 py-4">Linked Account (COA)</th>
                    <th class="px-6 py-4 text-center">Status</th>
                    <th class="px-6 py-4 text-center">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100 dark:divide-dark-700">
                <tr v-if="loading" v-for="i in 3" :key="i" class="animate-pulse">
                    <td class="px-6 py-4"><div class="h-4 bg-slate-200 dark:bg-dark-700 rounded w-32"></div></td>
                    <td class="px-6 py-4"><div class="h-4 bg-slate-200 dark:bg-dark-700 rounded w-48"></div></td>
                    <td class="px-6 py-4"></td>
                    <td class="px-6 py-4"></td>
                </tr>
                <tr v-else v-for="method in methods" :key="method.id" class="hover:bg-slate-50 dark:hover:bg-dark-700/50 transition-colors">
                    <td class="px-6 py-4 font-medium text-slate-900 dark:text-white">{{ method.name }}</td>
                    <td class="px-6 py-4">
                        <div v-if="method.coa_name" class="flex items-center gap-2">
                            <span class="text-xs font-mono bg-slate-100 dark:bg-dark-900 px-1.5 py-0.5 rounded text-slate-600">{{ method.coa_code }}</span>
                            <span class="text-sm dark:text-slate-300">{{ method.coa_name }}</span>
                        </div>
                        <span v-else class="text-slate-400 italic text-xs">No account linked</span>
                    </td>
                    <td class="px-6 py-4 text-center">
                        <span v-if="method.is_active" class="text-xs font-bold px-2 py-1 rounded-full bg-emerald-50 text-emerald-600 dark:bg-emerald-900/20">Active</span>
                        <span v-else class="text-xs font-bold px-2 py-1 rounded-full bg-slate-100 text-slate-500">Inactive</span>
                    </td>
                    <td class="px-6 py-4 text-center">
                        <div class="flex justify-center gap-2">
                            <button @click="openModal(method)" class="p-1.5 text-blue-500 hover:bg-blue-50 rounded-lg"><Edit2 class="w-4 h-4"/></button>
                            <button @click="deleteMethod(method.id)" class="p-1.5 text-red-500 hover:bg-red-50 rounded-lg"><Trash2 class="w-4 h-4"/></button>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    <!-- Modal -->
    <div v-if="showModal" class="fixed inset-0 z-50 flex items-center justify-center p-4">
        <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" @click="closeModal"></div>
        <div class="bg-white dark:bg-dark-800 rounded-xl shadow-2xl w-full max-w-md z-10 animate-slide-up">
            <div class="px-6 py-4 border-b border-slate-100 dark:border-dark-700 flex justify-between items-center">
                <h3 class="font-bold text-slate-800 dark:text-white">{{ isEdit ? 'Edit Payment Method' : 'New Payment Method' }}</h3>
                <button @click="closeModal" class="text-slate-400 hover:text-red-500"><X class="w-5 h-5"/></button>
            </div>
            <form @submit.prevent="submitForm" class="p-6 space-y-4">
                <div>
                    <label class="block text-sm font-semibold mb-1">Method Name</label>
                    <input v-model="form.name" type="text" required class="w-full px-4 py-2 rounded-lg border dark:border-dark-600 dark:bg-dark-900 outline-none focus:ring-2 focus:ring-emerald-500/20" placeholder="e.g. Bank Transfer">
                </div>
                <div>
                    <label class="block text-sm font-semibold mb-1">CASH/BANK Account (COA)</label>
                    <select v-model="form.coa_id" class="w-full px-4 py-2 rounded-lg border dark:border-dark-600 dark:bg-dark-900 outline-none focus:ring-2 focus:ring-emerald-500/20">
                        <option :value="null">-- Select Account --</option>
                        <option v-for="acc in coaAccounts" :key="acc.id" :value="acc.id">
                            {{ acc.code }} - {{ acc.name }}
                        </option>
                    </select>
                </div>
                <div v-if="isEdit" class="flex items-center gap-2">
                    <input type="checkbox" v-model="form.is_active" :true-value="1" :false-value="0" class="w-4 h-4 text-emerald-600">
                    <label class="text-sm font-medium">Active Method</label>
                </div>
                <div class="flex justify-end gap-3 mt-6">
                    <button type="button" @click="closeModal" class="px-4 py-2 text-slate-500">Cancel</button>
                    <button type="submit" class="px-6 py-2 bg-emerald-600 text-white font-bold rounded-lg hover:bg-emerald-500">Save</button>
                </div>
            </form>
        </div>
    </div>
  </div>
</template>

<script setup>
const { withApi } = useAppPath()
import { ref, onMounted } from 'vue'
import { Plus, Edit2, Trash2, X } from 'lucide-vue-next'
import Swal from 'sweetalert2'

const methods = ref([])
const coaAccounts = ref([])
const loading = ref(false)
const showModal = ref(false)
const isEdit = ref(false)
const form = ref({ id: null, name: '', coa_id: null, is_active: 1 })

const isLocal = typeof window !== 'undefined' && window.location.hostname === 'localhost'
const apiBase = (isLocal && window.location.port === '3000') ? 'http://localhost/Zynero_Vue/api-php' : withApi('')

const fetchData = async () => {
    loading.value = true
    try {
        const res = await fetch(`${apiBase}/payment_methods.php`)
        methods.value = await res.json()
        const resCoa = await fetch(`${apiBase}/payment_methods.php?action=coa`)
        coaAccounts.value = await resCoa.json()
    } catch (e) {
        console.error(e)
    } finally {
        loading.value = false
    }
}

const openModal = (method = null) => {
    isEdit.value = !!method
    form.value = method ? { ...method } : { id: null, name: '', coa_id: null, is_active: 1 }
    showModal.value = true
}

const closeModal = () => showModal.value = false

const submitForm = async () => {
    const action = isEdit.value ? 'update' : 'create'
    try {
        const res = await fetch(`${apiBase}/payment_methods.php?action=${action}`, {
            method: 'POST',
            body: JSON.stringify(form.value)
        })
        if (res.ok) {
            Swal.fire({ icon: 'success', title: 'Saved!', timer: 1000, showConfirmButton: false })
            fetchData()
            closeModal()
        }
    } catch (e) {
        Swal.fire('Error', e.message, 'error')
    }
}

const deleteMethod = (id) => {
    Swal.fire({ title: 'Delete?', text: 'Are you sure?', icon: 'warning', showCancelButton: true }).then(async (r) => {
        if (r.isConfirmed) {
            await fetch(`${apiBase}/payment_methods.php?id=${id}`, { method: 'DELETE' })
            fetchData()
        }
    })
}

onMounted(fetchData)
</script>
