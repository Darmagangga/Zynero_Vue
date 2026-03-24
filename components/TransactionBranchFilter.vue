<template>
  <div class="relative w-full min-w-[200px]">
    <div v-if="loading" class="h-10 w-full bg-slate-100 dark:bg-dark-800 rounded-lg animate-pulse border border-slate-200 dark:border-dark-700"></div>
    
    <div v-else class="relative group">
      <!-- Icon -->
      <Building2 class="absolute left-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 z-10 pointer-events-none group-hover:text-primary-500 transition-colors" />
      
      <!-- Interactive Dropdown (For Access ALL) -->
      <select 
        v-if="canSelect"
        v-model="proxyValue" 
        class="w-full pl-10 pr-10 py-2.5 appearance-none rounded-xl border border-slate-200 dark:border-dark-600 bg-white dark:bg-dark-900 focus:outline-none focus:ring-2 focus:ring-primary-500/20 focus:border-primary-500 text-sm font-medium text-slate-700 dark:text-slate-300 transition-all cursor-pointer shadow-sm hover:border-primary-400"
      >
        <option :value="null">All Branches</option>
        <option disabled>Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬Ã¢â€â‚¬</option>
        <option v-for="b in branches" :key="b.branch_id" :value="b.branch_id">
          {{ b.branch_name }}
        </option>
      </select>

      <!-- Read-Only Display (For Restricted User) -->
      <div 
        v-else 
        class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-slate-200 dark:border-dark-600 bg-slate-50 dark:bg-dark-800/50 text-sm font-medium text-slate-500 dark:text-slate-400 cursor-not-allowed flex items-center justify-between shadow-sm"
      >
        <span class="truncate">{{ currentBranchName }}</span>
        <Lock class="w-3.5 h-3.5 opacity-50" />
      </div>

      <!-- Arrow Icon (Only for Select) -->
      <ChevronDown v-if="canSelect" class="absolute right-3 top-1/2 -translate-y-1/2 w-4 h-4 text-slate-400 pointer-events-none group-hover:text-primary-500 transition-colors" />
    </div>
  </div>
</template>

<script setup>
const { withApi } = useAppPath()
import { ref, computed, onMounted } from 'vue'
import { Building2, ChevronDown, Lock } from 'lucide-vue-next'

const props = defineProps({
  modelValue: {
    type: [Number, String, null],
    default: null
  }
})

const emit = defineEmits(['update:modelValue'])

const { user, accessAll } = useCurrentBranch()
const branches = ref([])
const loading = ref(true)

const canSelect = computed(() => {
  return accessAll.value || branches.value.length > 1
})

const currentBranchName = computed(() => {
  const currentId = props.modelValue
  const b = branches.value.find(x => x.branch_id == currentId)
  return b ? b.branch_name : 'Authorized Branch'
})

const proxyValue = computed({
  get: () => props.modelValue,
  set: (val) => emit('update:modelValue', val)
})

onMounted(async () => {
    try {
        let userId = null
        if (user.value) userId = user.value.id || user.value.user_id
        
        const isLocal = typeof window !== 'undefined' && window.location.hostname === 'localhost'
        const port = typeof window !== 'undefined' ? window.location.port : ''
        const apiBase = (isLocal && port === '3000') ? 'http://localhost/Zynero_Vue/api-php' : withApi('')

        // Fetch branches allowed for this user
        const res = await $fetch(`${apiBase}/settings_branches.php`, {
            query: { user_id: userId }
        })
        let parsed = typeof res === 'string' ? JSON.parse(res) : res
        branches.value = Array.isArray(parsed) ? parsed : (parsed || [])
        
        // Auto-select if only one option and no value set
        if (branches.value.length === 1 && !props.modelValue) {
             emit('update:modelValue', branches.value[0].branch_id)
        }
    } catch (e) {
        console.error('Failed to load branches filter', e)
    } finally {
        loading.value = false
    }
})
</script>

<style scoped>
/* Remove default arrow in some browsers to use custom one */
select {
  -webkit-appearance: none;
  -moz-appearance: none;
  appearance: none;
}
</style>
