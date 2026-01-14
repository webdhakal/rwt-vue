<template>
  <div ref="dropdown" class="inline-block text-left cursor-pointer">
    <!-- Button -->
    <div class="cursor-pointer p-0.5" :class="{ 'primary-text rounded-full bg-gray-100': isOpen }">
      <PhDotsThreeVertical @click="toggleDropdown" size="24" weight="bold" :aria-expanded="isOpen ? 'true' : 'false'" />
    </div>

    <!-- Dropdown -->
    <teleport to="body">
      <div v-show="isOpen" :style="dropdownStyles"
        class="absolute z-50 w-48 bg-white border border-gray-200 rounded-md shadow-lg">
        <slot />
      </div>
    </teleport>
  </div>
</template>

<script setup>
import { ref, onMounted, onUnmounted, nextTick } from "vue";
import { PhDotsThreeVertical } from "@phosphor-icons/vue";

const isOpen = ref(false);
const dropdown = ref(null);
const dropdownStyles = ref({ top: "0px", left: "0px" });

function toggleDropdown() {
  isOpen.value = !isOpen.value;
  if (isOpen.value) positionDropdown();
}

function positionDropdown() {
  nextTick(() => {
    const rect = dropdown.value.getBoundingClientRect();
    dropdownStyles.value = {
      top: rect.bottom + "px",
      left: rect.right - 192 + "px", // 192px = dropdown width
    };
  });
}

function handleClickOutside(event) {
  if (dropdown.value && !dropdown.value.contains(event.target)) {
    isOpen.value = false;
  }
}

onMounted(() => {
  document.addEventListener("click", handleClickOutside);
});

onUnmounted(() => {
  document.removeEventListener("click", handleClickOutside);
});
</script>
