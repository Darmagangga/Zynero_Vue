<template>
  <div class="relative w-full min-w-0" ref="containerRef">

    <!-- ── Trigger Button ── -->
    <button
      type="button"
      @click="toggleDropdown"
      class="w-full min-w-0 flex items-center justify-between gap-2 px-3 py-2 rounded-lg border text-sm transition-all duration-150 focus:outline-none text-left overflow-hidden"
      :class="[
        isOpen
          ? 'border-primary-500 ring-2 ring-primary-500/20 bg-white dark:bg-dark-900'
          : 'border-slate-300 dark:border-dark-600 bg-white dark:bg-dark-900 hover:border-slate-400 dark:hover:border-dark-500',
        disabled ? 'opacity-50 cursor-not-allowed' : 'cursor-pointer'
      ]"
      :disabled="disabled"
    >
      <span class="flex items-center gap-2 min-w-0 flex-1 overflow-hidden">
        <slot name="icon" />
        <span v-if="selectedOption" class="truncate font-medium text-slate-800 dark:text-slate-100">
          {{ displayFormat(selectedOption) }}
        </span>
        <span v-else class="truncate text-slate-400 dark:text-slate-500">
          {{ placeholder }}
        </span>
      </span>

      <span class="flex items-center gap-1 shrink-0">
        <!-- Clear -->
        <span
          v-if="selectedOption && clearable && !disabled"
          @click.stop="clearSelection"
          class="w-4 h-4 flex items-center justify-center rounded-full hover:bg-slate-200 dark:hover:bg-dark-600 text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 transition-colors"
        >
          <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path d="M6 18L18 6M6 6l12 12"/></svg>
        </span>
        <!-- Chevron -->
        <svg class="w-4 h-4 text-slate-400 transition-transform duration-200" :class="isOpen ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
          <path d="M6 9l6 6 6-6"/>
        </svg>
      </span>
    </button>

    <!-- ── Dropdown (Teleported to body, position:fixed) ── -->
    <Teleport to="body">
      <Transition
        enter-active-class="transition duration-100 ease-out"
        enter-from-class="opacity-0 scale-95 -translate-y-1"
        enter-to-class="opacity-100 scale-100 translate-y-0"
        leave-active-class="transition duration-75 ease-in"
        leave-from-class="opacity-100 scale-100 translate-y-0"
        leave-to-class="opacity-0 scale-95 -translate-y-1"
      >
        <div
          v-if="isOpen"
          ref="dropdownRef"
          :style="dropdownStyle"
          class="fixed z-[99999] flex flex-col rounded-xl border border-slate-200 dark:border-dark-600 bg-white dark:bg-dark-800 shadow-2xl shadow-slate-900/20 dark:shadow-slate-900/60 overflow-hidden"
          style="transform-origin: top center;"
        >
          <!-- Search input -->
          <div class="p-2 bg-slate-50 dark:bg-dark-900 border-b border-slate-100 dark:border-dark-700">
            <div class="relative">
              <svg class="absolute left-2.5 top-1/2 -translate-y-1/2 w-3.5 h-3.5 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>
              </svg>
              <input
                ref="searchInput"
                v-model="searchQuery"
                type="text"
                class="w-full pl-8 pr-3 py-1.5 text-sm rounded-lg border border-slate-200 dark:border-dark-600 bg-white dark:bg-dark-800 focus:outline-none focus:ring-2 focus:ring-primary-500/30 focus:border-primary-500 text-slate-800 dark:text-slate-100 placeholder-slate-400 transition-all"
                placeholder="Cari..."
                @keydown.down.prevent="navigate(1)"
                @keydown.up.prevent="navigate(-1)"
                @keydown.enter.prevent="pickFocused"
                @keydown.esc="close"
              >
            </div>
          </div>

          <!-- Options -->
          <ul ref="listRef" class="overflow-y-auto overscroll-contain flex-1">
            <li v-if="filtered.length === 0" class="px-4 py-6 text-center text-sm text-slate-400 dark:text-slate-500">
              <svg class="w-8 h-8 mx-auto mb-2 text-slate-200 dark:text-slate-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
              Tidak ditemukan
            </li>
            <li
              v-for="(opt, i) in filtered"
              :key="opt[valueKey]"
              @click="pick(opt)"
              @mouseenter="focusedIdx = i"
              class="flex items-center justify-between px-3 py-2 text-sm cursor-pointer select-none transition-colors"
              :class="[
                opt[valueKey] == modelValue
                  ? 'bg-primary-50 dark:bg-primary-900/30 text-primary-700 dark:text-primary-300 font-semibold'
                  : 'text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-dark-700',
                focusedIdx === i && opt[valueKey] != modelValue ? 'bg-slate-50 dark:bg-dark-700' : ''
              ]"
            >
              <slot name="option" :option="opt">
                <span class="truncate">{{ displayFormat(opt) }}</span>
              </slot>
              <svg v-if="opt[valueKey] == modelValue" class="w-4 h-4 shrink-0 text-primary-500 ml-1" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
            </li>
          </ul>

          <!-- Count footer -->
          <div v-if="options.length > 10" class="px-3 py-1.5 border-t border-slate-100 dark:border-dark-700 bg-slate-50 dark:bg-dark-900 text-xs text-slate-400 text-right">
            {{ filtered.length }} / {{ options.length }} item
          </div>
        </div>
      </Transition>
    </Teleport>

  </div>
</template>

<script setup>
import { ref, computed, nextTick, onMounted, onUnmounted } from 'vue'

const props = defineProps({
  modelValue:  { type: [String, Number, null], default: null },
  options:     { type: Array, default: () => [] },
  placeholder: { type: String, default: 'Pilih...' },
  valueKey:    { type: String, default: 'id' },
  labelKey:    { type: String, default: 'name' },
  formatFn:    { type: Function, default: null },
  searchKeys:  { type: Array, default: () => ['name'] },
  clearable:   { type: Boolean, default: true },
  disabled:    { type: Boolean, default: false },
})
const emit = defineEmits(['update:modelValue', 'change'])

// ── Refs ──
const containerRef = ref(null)
const dropdownRef  = ref(null)
const searchInput  = ref(null)
const listRef      = ref(null)
const isOpen       = ref(false)
const searchQuery  = ref('')
const focusedIdx   = ref(-1)
const dropdownStyle = ref({})

// ── Computed ──
const selectedOption = computed(() => {
  if (props.modelValue === null || props.modelValue === undefined || props.modelValue === '') return null
  return props.options.find(o => o[props.valueKey] == props.modelValue) ?? null
})

const filtered = computed(() => {
  if (!searchQuery.value) return props.options
  const q = searchQuery.value.toLowerCase()
  return props.options.filter(o =>
    props.searchKeys.some(k => {
      const v = o[k]
      return v && String(v).toLowerCase().includes(q)
    })
  )
})

const displayFormat = (o) => {
  if (!o) return ''
  return props.formatFn ? props.formatFn(o) : (o[props.labelKey] ?? '')
}

// ── Positioning (position:fixed → no scrollY needed) ──
const updatePos = () => {
  const el = containerRef.value
  if (!el) return
  const r = el.getBoundingClientRect()

  const GAP = 4
  const spaceBelow = window.innerHeight - r.bottom - GAP
  const spaceAbove = r.top - GAP

  // Prefer below; switch to above only if space below < 180px AND more space above
  const openUp = spaceBelow < 180 && spaceAbove > spaceBelow

  if (openUp) {
    // Anchor bottom of dropdown to top of trigger
    // 'bottom' in fixed = distance from viewport bottom edge
    dropdownStyle.value = {
      position: 'fixed',
      width:    Math.max(r.width, 200) + 'px',
      left:     r.left + 'px',
      minWidth: '180px',
      bottom:   (window.innerHeight - r.top + GAP) + 'px',
      top:      'auto',
      maxHeight: Math.min(spaceAbove, 280) + 'px',
    }
  } else {
    // Anchor top of dropdown to bottom of trigger
    dropdownStyle.value = {
      position: 'fixed',
      width:    Math.max(r.width, 200) + 'px',
      left:     r.left + 'px',
      minWidth: '180px',
      top:      (r.bottom + GAP) + 'px',
      bottom:   'auto',
      maxHeight: Math.min(spaceBelow, 280) + 'px',
    }
  }
}

// ── Open / Close ──
const open = async () => {
  if (props.disabled) return
  updatePos()
  isOpen.value     = true
  searchQuery.value = ''
  focusedIdx.value = selectedOption.value
    ? filtered.value.findIndex(o => o[props.valueKey] == props.modelValue)
    : -1
  await nextTick()
  searchInput.value?.focus()
}

const close = () => {
  isOpen.value   = false
  focusedIdx.value = -1
}

const toggleDropdown = () => isOpen.value ? close() : open()

// ── Selection ──
const pick = (opt) => {
  emit('update:modelValue', opt[props.valueKey])
  emit('change', opt)
  close()
}

const clearSelection = () => {
  emit('update:modelValue', null)
  emit('change', null)
}

// ── Keyboard ──
const navigate = (dir) => {
  const total = filtered.value.length
  if (!total) return
  focusedIdx.value = ((focusedIdx.value + dir) + total) % total
  // Scroll focused item into view
  nextTick(() => {
    const ul = listRef.value
    const li = ul?.children[focusedIdx.value]
    li?.scrollIntoView({ block: 'nearest' })
  })
}

const pickFocused = () => {
  if (focusedIdx.value >= 0 && filtered.value[focusedIdx.value]) {
    pick(filtered.value[focusedIdx.value])
  } else if (filtered.value.length === 1) {
    pick(filtered.value[0])
  }
}

// ── Outside click ──
const onOutside = (e) => {
  const clickedInsideTrigger = containerRef.value?.contains(e.target)
  const clickedInsideDropdown = dropdownRef.value?.contains(e.target)
  if (isOpen.value && !clickedInsideTrigger && !clickedInsideDropdown) {
    close()
  }
}

// ── Reposition on scroll/resize ──
const onScrollResize = () => { if (isOpen.value) updatePos() }

onMounted(() => {
  document.addEventListener('mousedown', onOutside)
  window.addEventListener('scroll', onScrollResize, true)
  window.addEventListener('resize', onScrollResize)
})

onUnmounted(() => {
  document.removeEventListener('mousedown', onOutside)
  window.removeEventListener('scroll', onScrollResize, true)
  window.removeEventListener('resize', onScrollResize)
})
</script>
