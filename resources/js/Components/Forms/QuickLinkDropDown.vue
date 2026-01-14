<template>
  <div class="relative inline-block text-left">
    <!-- Button -->
    <button @click="toggleDropdown"
      class="inline-flex items-center justify-center w-full px-4 py-1 text-sm font-medium text-white primary-bg rounded-md hover:bg-gray-200 focus:outline-none"
      :aria-expanded="isOpen ? 'true' : 'false'">
      <span class="flex items-center">
        <slot name="button-icon" />
        {{ buttonText }}
      </span>

      <PhCaretUp v-if="isOpen" class="w-4 h-4 ml-2 -mr-1" />
      <PhCaretDown v-else class="w-4 h-4 ml-2 -mr-1" />
    </button>

    <!-- Dropdown -->
    <div v-show="isOpen" class="absolute left-0 m-2 z-50 w-48 bg-white border border-gray-200 rounded-md shadow-lg"
      @click.outside="isOpen = false">
      <ul class="py-1">
        <li v-for="item in items" :key="item.name">
          <Link prefetch :href="item.link" class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
          <component :is="item.icon" class="w-5 h-5 mr-2"></component>
          {{ item.name }}
          </Link>
        </li>
      </ul>
    </div>
  </div>
</template>

<script setup>
import { ref } from "vue";
import { PhCaretDown, PhCaretUp } from "@phosphor-icons/vue";
import { Link } from "@inertiajs/vue3";

// Props
const props = defineProps({
  items: {
    type: Array,
    required: true,
    default: () => [],
  },
  buttonText: {
    type: String,
    default: "Create",
  },
});

const isOpen = ref(false);
function toggleDropdown() {
  isOpen.value = !isOpen.value;
}
</script>

<style scoped>
/* Optional custom styling */
</style>
