<template>
    <div ref="rootRef">
        <!-- Clickable Trigger -->
        <div @click="open = true"
            class="w-full min-h-[44px] px-4 py-3 border rounded-lg bg-white flex items-center gap-2 flex-wrap cursor-pointer transition-all hover:border-gray-400"
            :class="[
                modelValue.length ? triggerBorderColor : 'border-gray-300',
                triggerHoverClass
            ]">
            <!-- Selected Tags -->
            <span v-for="item in selectedLabels" :key="item.value"
                class="inline-flex items-center gap-1.5 text-xs font-medium px-2.5 py-1 rounded-full border border-gray-300"
                :style="{ backgroundColor: tagBgColor, color: tagTextColor }">
                {{ item.label }}
                <button @click.stop="removeValue(item.value)"
                    class="ml-1 rounded-full w-4 h-4 flex items-center justify-center hover:opacity-70 transition"
                    :style="{ backgroundColor: tagRemoveBgHover }">
                    ×
                </button>
            </span>

            <span v-if="!modelValue.length" class="text-gray-400">{{ placeholder }}</span>

            <div class="flex-1"></div>
            <svg class="w-5 h-5 text-gray-500 transition-transform" :class="{ 'rotate-180': open }" fill="none"
                stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
            </svg>
        </div>

        <!-- FULL-SCREEN CENTERED MODAL -->
        <teleport to="body">
            <div v-if="open" class="fixed inset-0 z-[9999] flex items-center justify-center bg-black/20"
                @click.self="close">
                <div class="bg-white rounded-xl shadow-2xl w-full max-w-lg mx-4 overflow-hidden animate-in fade-in zoom-in-95 duration-200"
                    :style="{ maxWidth: modalMaxWidth }" @click.stop>
                    <!-- Header -->
                    <div class="px-6 py-4 border-b flex justify-between items-center">
                        <h3 class="text-lg font-semibold">{{ modalTitle }}</h3>
                        <button @click="close" class="text-gray-400 hover:text-gray-600 text-xl">×</button>
                    </div>

                    <!-- Search -->
                    <div class="p-4 border-b">
                        <input ref="searchRef" v-model="query" type="text" :placeholder="searchPlaceholder"
                            class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:border-transparent"
                            :style="{ borderColor: searchBorderColor, ringColor: primaryColor }"
                            @keydown.up.prevent="highlightPrev" @keydown.down.prevent="highlightNext"
                            @keydown.enter.prevent="selectHighlighted" />
                    </div>

                    <!-- Options List -->
                    <div class="overflow-y-auto" :style="{ maxHeight: optionsMaxHeight }">
                        <label v-for="(option, index) in filteredOptions" :key="option.value"
                            class="flex items-center gap-4 px-6 py-3 hover:cursor-pointer transition"
                            :class="[highlightedIndex === index ? optionHighlightBg : 'hover:bg-gray-50']">
                            <input type="checkbox" :checked="isSelected(option.value)" @change="toggleOption(option)"
                                class="w-5 h-5 rounded focus:ring-2 focus:ring-offset-2"
                                :style="{ accentColor: primaryColor }" />
                            <div class="flex-1">
                                <div class="font-medium text-sm">{{ option.label }}</div>
                                <div v-if="option.subLabel" class="text-sm text-gray-500">{{ option.subLabel }}</div>
                            </div>
                        </label>

                        <div v-if="!filteredOptions.length" class="px-6 py-12 text-center text-gray-400">
                            {{ emptyMessage }}
                        </div>
                    </div>

                    <!-- Footer -->
                    <div class="px-6 py-4 bg-gray-50 border-t flex justify-between items-center">
                        <span class="text-sm text-gray-600">{{ modelValue.length }} {{ selectedText }}</span>
                        <button @click="close" class="px-6 py-2.5 text-white rounded-lg transition font-medium"
                            :style="{ backgroundColor: primaryColor }" :class="doneHoverClass">
                            {{ doneButtonText }}
                        </button>
                    </div>
                </div>
            </div>
        </teleport>
    </div>
</template>

<script setup>
import { ref, computed, nextTick, watch } from 'vue'

const props = defineProps({
    modelValue: { type: Array, default: () => [] },
    options: { type: Array, required: true, default: () => [] },

    // Customization Props
    primaryColor: { type: String, default: '#0067c2' }, // indigo-600
    placeholder: { type: String, default: 'Select sub categories...' },
    modalTitle: { type: String, default: 'Select Sub Categories' },
    searchPlaceholder: { type: String, default: 'Search...' },
    emptyMessage: { type: String, default: 'No options found' },
    selectedText: { type: String, default: 'selected' },
    doneButtonText: { type: String, default: 'Done' },
    optionsMaxHeight: { type: String, default: '24rem' }, // e.g., '384px' or '24rem'
    modalMaxWidth: { type: String, default: '32rem' }, // max-w-lg
})

const emit = defineEmits(['update:modelValue'])

const open = ref(false)
const query = ref('')
const highlightedIndex = ref(0)
const searchRef = ref(null)

// Computed styles based on primary color
const primaryColor = computed(() => props.primaryColor)

const tagBgColor = computed(() => transparentize(primaryColor.value, 0.15))
const tagTextColor = computed(() => darken(primaryColor.value, 30))
const tagRemoveBgHover = computed(() => transparentize(primaryColor.value, 0.3))

const triggerBorderColor = computed(() => `${primaryColor.value} border-opacity-100`)
const optionHighlightBg = computed(() => transparentize(primaryColor.value, 0.1))
const doneHoverClass = computed(() => `hover:opacity-90`)

const triggerHoverClass = 'hover:border-gray-400'

// Helper functions for color manipulation
function transparentize(color, opacity) {
    const hex = color.replace('#', '')
    const r = parseInt(hex.substr(0, 2), 16)
    const g = parseInt(hex.substr(2, 2), 16)
    const b = parseInt(hex.substr(4, 2), 16)
    return `rgba(${r}, ${g}, ${b}, ${opacity})`
}

function darken(color, percent) {
    const hex = color.replace('#', '')
    let r = parseInt(hex.substr(0, 2), 16)
    let g = parseInt(hex.substr(2, 2), 16)
    let b = parseInt(hex.substr(4, 2), 16)

    r = Math.floor(r * (1 - percent / 100))
    g = Math.floor(g * (1 - percent / 100))
    b = Math.floor(b * (1 - percent / 100))

    return `rgb(${r}, ${g}, ${b})`
}

const modelValue = computed({
    get: () => props.modelValue || [],
    set: (val) => emit('update:modelValue', val)
})

const filteredOptions = computed(() => {
    if (!query.value.trim()) return props.options
    const q = query.value.toLowerCase()
    return props.options.filter(
        (opt) =>
            opt.label?.toLowerCase().includes(q) ||
            opt.subLabel?.toLowerCase().includes(q)
    )
})

const selectedLabels = computed(() =>
    props.options.filter((opt) => modelValue.value.includes(opt.value))
)

function isSelected(value) {
    return modelValue.value.includes(value)
}

function toggleOption(option) {
    const arr = [...modelValue.value]
    const idx = arr.indexOf(option.value)
    if (idx > -1) arr.splice(idx, 1)
    else arr.push(option.value)
    modelValue.value = arr
}

function removeValue(value) {
    modelValue.value = modelValue.value.filter((v) => v !== value)
}

function close() {
    open.value = false
    query.value = ''
    highlightedIndex.value = 0
}

function highlightNext() {
    if (highlightedIndex.value < filteredOptions.value.length - 1) highlightedIndex.value++
}

function highlightPrev() {
    if (highlightedIndex.value > 0) highlightedIndex.value--
}

function selectHighlighted() {
    const opt = filteredOptions.value[highlightedIndex.value]
    if (opt) toggleOption(opt)
}

// Auto-focus search
watch(open, (val) => {
    if (val) {
        nextTick(() => searchRef.value?.focus())
    }
})

// Close on Escape
watch(open, (val) => {
    if (!val) return
    const handler = (e) => {
        if (e.key === 'Escape') close()
    }
    window.addEventListener('keydown', handler)
    return () => window.removeEventListener('keydown', handler)
})
</script>

<style scoped>
/* Optional: Add smooth focus ring using dynamic color */
input:focus {
    box-shadow: 0 0 0 3px v-bind('transparentize(primaryColor, 0.8)');
}
</style>