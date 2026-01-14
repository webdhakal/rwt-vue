<!-- components/DynamicField.vue -->
<script setup>
import { ref, watch, onMounted } from 'vue';
import axios from 'axios';

const props = defineProps({
  field: { type: Object, required: true },
  modelValue: { type: [String, Number, Object, null], default: '' },
  wrapperClass: { type: String, default: 'grid gap-1' },
  labelClass: { type: String, default: 'block font-medium text-sm text-gray-700' },
  inputClass: { type: String, default: 'w-full border rounded-md px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-blue-500' },
});

const emit = defineEmits(['update:modelValue']);

const updateValue = (value) => {
  emit('update:modelValue', value);
};

// Dynamic options for state/city
const dynamicOptions = ref([]);

// Fetch states
const fetchStates = async () => {
  try {
    const { data } = await axios.get(route('api.public.locations')); // your state API

    if (!data.payload.states) {
      dynamicOptions.value = [];
      return;
    }

    dynamicOptions.value = data.payload.states.map(s => ({ id: s.id, label: s.name }));
  } catch (e) {
    console.error('Failed to load states', e);
  }
};

// Fetch cities based on selected state
const fetchCities = async (stateId) => {
  try {
    if (!stateId) {
      dynamicOptions.value = [];
      updateValue('');
      return;
    }
    const { data } = await axios.get(route('api.public.locations') + `?state=${stateId}`);

    if (!data.payload.cities) {
      dynamicOptions.value = [];
      return;
    }

    dynamicOptions.value = data.payload.cities.map(c => ({ id: c.id, label: c.name }));
  } catch (e) {
    console.error('Failed to load cities', e);
  }
};

// Watch for state changes to reload cities
watch(
  () => props.modelValue,
  (val) => {
    if (props.field.key === 'relation.address.state') {
      fetchCities(val);
    }
  }
);

// Load initial data
onMounted(() => {
  if (props.field.key === 'relation.address.state') fetchStates();
  if (props.field.key === 'relation.address.city' && props.modelValue) {
    fetchCities(props.modelValue);
  }
});
</script>

<template>
  <div :class="wrapperClass + ' ' + field.class">
    <label :class="labelClass">
      {{ field.label }}
      <span v-if="field.required" class="text-red-500">*</span>
    </label>

    <!-- Input Types: text, email, password, number -->
    <input v-if="['text', 'email', 'password', 'number'].includes(field.type)" :type="field.type"
      :placeholder="field.placeholder ?? `Enter ${field.label.toLowerCase()}...`" :value="modelValue"
      :class="inputClass" @input="updateValue($event.target.value)" />

    <!-- Select Dropdown -->
    <select v-else-if="field.type === 'select'" :class="inputClass" :value="modelValue ?? ''"
      @change="updateValue($event.target.value)">
      <option value="" disabled>{{ field.placeholder ?? `Select ${field.label}` }}</option>

      <!-- Use dynamicOptions for state/city, otherwise use field.options -->
      <option
        v-for="option in (field.key.includes('state') || field.key.includes('city') ? dynamicOptions : field.options)"
        :key="typeof option === 'object' ? option.id : option" :value="typeof option === 'object' ? option.id : option">
        {{ typeof option === 'object' ? option.label : option }}
      </option>
    </select>

    <!-- Fallback -->
    <div v-else class="text-gray-400 italic">Unsupported field type: {{ field.type }}</div>
  </div>
</template>
