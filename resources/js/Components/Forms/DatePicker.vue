<template>
  <VueDatePicker
    v-model="date"
    :enable-time-picker="false"
    :range="{
      partialRange: false,
    }"
  />
</template>

<script setup>
import { ref, watch } from "vue";
import VueDatePicker from "@vuepic/vue-datepicker";
import "@vuepic/vue-datepicker/dist/main.css";

const props = defineProps({
  modelValue: {
    type: Array,
    required: true,
  },
});

const emit = defineEmits(["update:modelValue"]);
const date = ref(props.modelValue);

watch(date, (newDate) => {
  emit("update:modelValue", newDate);
});

watch(
  () => props.modelValue,
  (newValue) => {
    date.value = newValue;
  }
);
</script>
