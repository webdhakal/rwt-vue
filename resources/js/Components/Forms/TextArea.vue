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
    <textarea
        rows="4"
        :value="modelValue"
        @input="$emit('update:modelValue', $event.target.value)"
        ref="input"
        class="form-input mt-2 py-1.5 px-4 w-full text-black border border-gray-300 rounded-lg placeholder:text-black/50 primary-border-focus focus:ring-0 focus:shadow-none;"
    ></textarea>
</template>
