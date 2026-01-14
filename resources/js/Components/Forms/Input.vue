<script setup>
import { onMounted, ref } from "vue";

defineProps({
    modelValue: {
        type: String,
        required: true,
    },
    type: {
        type: String,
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
        class="form-input mt-2 py-2 px-4 text-black border border-gray-300 rounded-lg placeholder:text-black/50 primary-border-focus focus:ring-0 focus:shadow-none"
        v-bind="$attrs"
        :value="modelValue"
        :type="type"
        @input="$emit('update:modelValue', $event.target.value)"
        ref="input"
    />
    <div v-if="error" class="form-error mt-1 text-red-600">{{ error }}</div>
</template>
