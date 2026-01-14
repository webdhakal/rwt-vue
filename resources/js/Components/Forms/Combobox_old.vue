<template>
  <div class="relative" @focusout="hideOptions" @keyup="showComboOptions">
    <!-- Text input -->
    <input
      ref="search"
      type="text"
      v-model="selectedLabel"
      placeholder="- Select -"
      @click="toggleOptions"
      class="block w-full px-4 py-2 border border-gray-300 rounded-md focus:outline-none focus:border-blue-500 focus:ring focus:ring-blue-200 transition duration-300"
    />
    <div v-if="error" class="form-error mt-1 text-lightred">{{ error }}</div>

    <!-- Dropdown icon centered below the text input -->
    <div
      class="absolute inset-y-0 right-0 flex items-center justify-center pointer-events-none px-3"
    >
      <ph-caret-down :class="{ 'rotate-180': showOptions }" />
    </div>

    <!-- Dropdown list -->
    <div
      class="absolute w-full bg-white border border-gray-300 rounded-md shadow-lg max-h-[200px] overflow-y-auto z-10]"
      :class="{ hidden: !showOptions }"
    >
      <!-- Replace the items below with your actual dropdown items -->
      <div class="py-1">
        <div
          @mousedown="selectOption({ value: '', label: '' })"
          class="block w-full cursor-pointer px-4 py-2 text-gray-800 hover:bg-blue-500 hover:text-white"
        >
          None <span class="mr-2" v-if="selectedValue == ''">✔</span>
        </div>
        <div
          v-for="option in filteredOptions"
          @mousedown="selectOption(option)"
          class="block w-full cursor-pointer px-4 py-2 text-gray-800 hover:bg-blue-500 hover:text-white"
        >
          {{ option.label }}
          <span class="mr-2" v-if="selectedValue == option.value">✔</span>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { onMounted, ref, getCurrentInstance, computed } from "vue";
import { PhCaretDown } from "@phosphor-icons/vue";
const props = defineProps({
  modelValue: {
    type: String,
    required: false,
  },
  error: String,
  options: {
    type: Array,
    required: true,
  },
});

const showOptions = ref(false);
const selectedValue = ref(null);
const selectedLabel = ref("");

const instance = getCurrentInstance();
const search = ref(null);

onMounted(() => {
  if (search.value.hasAttribute("autofocus")) {
    search.value.focus();
  }
  initilizeDefault(props.modelValue);
});

const toggleOptions = () => {
  showOptions.value = !showOptions.value;
  initilizeDefault();
};

const hideOptions = () => {
  // Use nextTick to allow the click event to propagate before hiding the options
  setTimeout(() => {
    showOptions.value = false;
    initilizeDefault();
  }, 0);
};

function showComboOptions() {
  showOptions.value = true;
}

const selectOption = (option) => {
  selectedValue.value = option.value;
  selectedLabel.value = option.label;
  showOptions.value = false;
  instance.emit("update:modelValue", selectedValue.value);
};
function initilizeDefault() {
  selectedValue.value = props.modelValue;
  selectedLabel.value =
    props.options.find((option) => option.value == props.modelValue)?.label ?? "";
}
const filteredOptions = computed(() => {
  if (!selectedLabel.value || selectedLabel.value === "") {
    return props.options;
  }
  return props.options.filter((option) =>
    option.label.toLowerCase().includes(selectedLabel.value.toLowerCase())
  );
});
</script>

<style scoped>
.rotate-180 {
  transform: rotate(180deg);
}
</style>
