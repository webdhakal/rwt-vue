<template>
  <div class="attribute-value-selector">
    <!-- Selected Values (Chips) -->
    <div v-if="selectedValues.length" class="flex flex-wrap gap-2 mb-3">
      <span v-for="(value, index) in selectedValues" :key="value.code"
        class="inline-flex items-center gap-2 bg-indigo-100 text-indigo-800 text-xs font-medium px-3 py-1.5 rounded-full">
        {{ value.text }}
        <button type="button" @click="removeValue(index)"
          class="hover:bg-indigo-200 rounded-full w-5 h-5 flex items-center justify-center transition-colors"
          aria-label="Remove">
          <ph-x class="w-3 h-3" />
        </button>
      </span>
    </div>

    <!-- Dropdown -->
    <select v-model="selectedOption" @change="addSelectedValue"
      class="w-full px-4 py-2.5 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 disabled:bg-gray-50"
      :disabled="availableOptions.length === 0">
      <option :value="null" disabled>
        {{ availableOptions.length ? 'Select a value...' : 'No more values available' }}
      </option>
      <option v-for="option in availableOptions" :key="option.code" :value="option">
        {{ option.text }}
      </option>
    </select>

    <!-- Empty state -->
    <p v-if="props.options.length === 0" class="text-sm text-gray-500 mt-2">
      No predefined values available for this attribute.
    </p>
  </div>
</template>

<script setup>
import { ref, computed } from "vue";
import { PhX } from "@phosphor-icons/vue"; // if you're using Phosphor icons

const props = defineProps({
  modelValue: {
    type: Array,
    default: () => [],
  },
  options: {
    type: Array,
    default: () => [],
  },
});

const emit = defineEmits(["update:modelValue"]);

// Important: bind to null/object, not string
const selectedOption = ref(null);

// Normalize incoming options to consistent { text, code }
const normalizedOptions = computed(() => {
  return props.options.map((opt) => ({
    text: opt.value || opt.text || String(opt),
    code: opt.code || opt.id?.toString() || opt.value || String(opt),
  }));
});

// Normalize selected values (handles strings, old data, etc.)
const selectedValues = computed({
  get() {
    return (props.modelValue || []).map((val) => {
      if (val && typeof val === "object" && val.text && val.code) {
        return val;
      }
      // Fallback: try to match by code or text
      const matched = normalizedOptions.value.find(
        (opt) => opt.code === val || opt.text === val || opt.code === val?.toString()
      );
      return matched || { text: String(val), code: String(val) };
    });
  },
  set(newVal) {
    emit("update:modelValue", newVal);
  },
});

// Available (not yet selected) options
const availableOptions = computed(() => {
  const selectedCodes = selectedValues.value.map((v) => v.code);
  return normalizedOptions.value.filter((opt) => !selectedCodes.includes(opt.code));
});

function addSelectedValue() {
  if (!selectedOption.value) return;

  const newValues = [...selectedValues.value, selectedOption.value];
  selectedValues.value = newValues; // triggers setter
  selectedOption.value = null; // reset dropdown
}

function removeValue(index) {
  const newValues = selectedValues.value.filter((_, i) => i !== index);
  selectedValues.value = newValues;
}
</script>

<style scoped>
/* Optional: better focus style */
select:focus {
  box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.2);
}
</style>