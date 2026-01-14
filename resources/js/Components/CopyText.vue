<script setup>
import { ref } from 'vue'
import { PhCopy, PhCheck } from '@phosphor-icons/vue'

defineProps({
    text: { type: String, required: true }
})

const copied = ref(false)

const copy = async (text) => {
    await navigator.clipboard.writeText(text)
    copied.value = true
    setTimeout(() => copied.value = false, 1200)
}
</script>

<template>
    <span class="inline-flex items-center gap-1" @click.stop>
        <slot>{{ text }}</slot>

        <sup @click="copy(text)" type="button" class="text-gray-200 hover:text-gray-400" title="Copy">
            <PhCheck v-if="copied" size="14" class="text-black" />
            <PhCopy v-else size="14" class="text-black" />
        </sup>
    </span>
</template>
