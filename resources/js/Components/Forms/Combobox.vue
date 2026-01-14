<template>
  <Combobox as="div" v-model="selectedOption" v-bind="$attrs">
    <div class="relative mt-2">
      <ComboboxInput
        class="block w-full rounded-md border-gray-300 shadow-sm primary-border-focus focus:ring-0 sm:text-sm"
        @change="query = $event.target.value"
        :display-value="selectedOptionName"
      />
      <ComboboxButton
        class="absolute inset-y-0 right-0 flex items-center rounded-r-md px-2 focus:outline-none"
      >
        <PhCaretUpDown class="h-5 w-5 text-gray-400" aria-hidden="true" />
      </ComboboxButton>

      <ComboboxOptions
        v-if="filteredOptions.length > 0"
        class="absolute z-10 mt-1 max-h-60 w-full overflow-auto rounded-md bg-white py-1 text-base shadow-lg ring-1 ring-black ring-opacity-5 focus:outline-none sm:text-sm"
      >
        <ComboboxOption
          v-for="option in filteredOptions"
          :key="option.id"
          :value="option.id"
          as="template"
          v-slot="{ active, selected }"
        >
          <li
            :class="[
              'relative cursor-default select-none py-2 pl-3 pr-9',
              active ? 'primary-bg text-white' : 'text-gray-900',
            ]"
          >
            <span :class="['block truncate', selected && 'font-semibold']">
              {{ option.name }}
            </span>

            <span
              v-if="selected"
              :class="[
                'absolute inset-y-0 right-0 flex items-center pr-4',
                active ? 'text-white' : 'primary-text',
              ]"
            >
              <PhCheck class="h-5 w-5" aria-hidden="true" />
            </span>
          </li>
        </ComboboxOption>
      </ComboboxOptions>
    </div>
  </Combobox>
  <div v-if="error" class="form-error mt-1 text-red-600">{{ error }}</div>
</template>

<script setup>
import { computed, ref } from "vue";
import { PhCheck, PhCaretUpDown } from "@phosphor-icons/vue";
import {
  Combobox,
  ComboboxButton,
  ComboboxInput,
  ComboboxOption,
  ComboboxOptions,
} from "@headlessui/vue";

const props = defineProps({
  modelValue: {
    type: [String, Number],
    required: true,
  },
  options: {
    type: Array,
    required: true,
  },
  error: String,
});
const options = props.options;
const query = ref("");
const selectedOption = ref(props.modelValue ?? null);
const filteredOptions = computed(() =>
  query.value === ""
    ? options
    : options.filter((option) => {
        return option.name.toLowerCase().includes(query.value.toLowerCase());
      })
);

function selectedOptionName() {
  return selectedOption.value
    ? options.find((option) => option.id === selectedOption.value).name
    : "";
}
</script>
