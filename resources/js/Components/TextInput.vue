<script setup>
import { onMounted, ref } from "vue";

defineProps({
    modelValue: {
        type: String,
        required: true,
    },
    error: String,
});

defineEmits(["update:modelValue"]);

const input = ref(null);

onMounted(() => {
    if (input.value.hasAttribute("autofocus")) {
        input.value.focus();
    }
});

defineExpose({ focus: () => input.value.focus() });
</script>

<template>
    <input
        v-bind="$attrs"
        class="form-input mt-2 py-1.5 px-4 w-full text-black border border-gray-200 rounded-lg placeholder:text-black/50 focus:border-indigo-500 focus:ring-0 focus:shadow-none;"
        :value="modelValue"
        @input="$emit('update:modelValue', $event.target.value)"
        ref="input"
    />
    <div v-if="error" class="form-error mt-1 text-red-600">{{ error }}</div>
</template>
