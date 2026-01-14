<script setup>
import { onMounted, ref } from "vue";

defineProps({
  modelValue: {
    type: String,
    required: false,
  },
  error: String,
});

defineEmits(["update:modelValue"]);

const select = ref(null);

onMounted(() => {
  if (select.value.hasAttribute("autofocus")) {
    select.value.focus();
  }
});
</script>

<template>
  <select
    ref="select"
    v-bind="$attrs"
    :class="{ error: error }"
    class="form-select block mt-2 py-2 px-4 w-full rounded-lg border-gray-300 primary-bg-focus primary-border-focus focus:ring-0 focus:shadow-none sm:text-sm"
    :value="modelValue"
    @input="$emit('update:modelValue', $event.target.value)"
  >
    <slot />
  </select>
  <div v-if="error" class="form-error mt-1 text-red-600">{{ error }}</div>
</template>
