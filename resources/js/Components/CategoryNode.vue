<!-- resources/js/Components/CategoryNode.vue -->
<script setup>
import { inject, computed } from "vue";

const props = defineProps({
  category: { type: Object, required: true },
  depth: { type: Number, default: 0 },
});

const selectedIds = inject("selectedIds");
const { toggleOpen, isOpen } = inject("accordionUtils");
const {
  isSelected,
  areSomeChildrenSelected,
  isSelectable,
  isLeafNode,
  handleParentChange,
  handleChildChange,
} = inject("selectionUtils");

// Level-based selectability - now checks if it's a leaf node
const selectable = computed(() => isSelectable(props.category, props.depth));
const childrenSelectable = computed(() => isSelectable(props.category, props.depth + 1));

// Selection states
const isParentSelected = computed(() => isSelected(props.category.id));
const isPartial = computed(() => areSomeChildrenSelected(props.category));
const hasKids = computed(() => props.category.children?.length > 0);

// Expanded state - only controlled by manual toggles
const expanded = computed(() => isOpen(props.category.id));

// Handlers
const onParentClick = (e) => {
  if (!selectable.value) return;
  if (e.target.type === "checkbox") {
    handleParentChange(props.category, props.depth);
  }
};

const onChildClick = (childId, childCategory, e) => {
  const child = props.category.children?.find((c) => c.id === childId);
  if (!isSelectable(child, props.depth + 1)) return;
  if (e.target.type === "checkbox") {
    handleChildChange(childId, props.category, props.depth, child);
  }
};

const onToggleExpand = (e) => {
  if (e.target.closest('input[type="checkbox"]')) return;
  toggleOpen(props.category.id);
};

// New: Only 2 columns max when >4 children
const childrenCount = computed(() => props.category.children?.length || 0);
const useTwoColumns = computed(() => childrenCount.value > 4);
</script>

<template>
  <div class="select-none">
    <!-- Category Row -->
    <div
      class="flex items-center gap-2 py-2 px-2 rounded hover:bg-gray-50 transition-colors group"
      :class="[
        depth > 0 ? 'text-sm' : 'font-semibold text-base',
        depth > 1 ? 'text-gray-600' : '',
      ]"
    >
      <!-- Expand/Collapse Button -->
      <button
        v-if="hasKids"
        type="button"
        @click="onToggleExpand"
        class="p-1 rounded transition-all flex-shrink-0"
        :class="['text-gray-500 hover:text-gray-700 hover:bg-gray-200']"
        :title="expanded ? 'Collapse' : 'Expand'"
      >
        <svg
          :class="{ 'rotate-180': expanded }"
          class="h-5 w-5 transition-transform duration-200"
          fill="none"
          stroke="currentColor"
          viewBox="0 0 24 24"
        >
          <path
            stroke-linecap="round"
            stroke-linejoin="round"
            stroke-width="2"
            d="M19 9l-7 7-7-7"
          />
        </svg>
      </button>
      <div v-else class="w-6"></div>

      <!-- Checkbox -->
      <input
        type="checkbox"
        :checked="isParentSelected"
        :indeterminate="isPartial && !isParentSelected"
        v-if="selectable"
        @change="onParentClick"
        @click.stop
        class="size-5 rounded border-gray-300 text-primary focus:ring-primary disabled:opacity-50 disabled:cursor-not-allowed flex-shrink-0"
      />

      <!-- Category Name -->
      <div class="flex-1 flex items-center gap-2">
        <span :class="['flex-1 font-medium transition-colors text-gray-600']">
          {{ category.name }}
        </span>

        <!-- Badge: children count -->
        <span
          v-if="hasKids"
          class="inline-flex items-center justify-center px-2 py-0.5 min-w-[24px] text-xs font-semibold text-white bg-blue-500 rounded-full"
        >
          {{ category.children.length }}
        </span>
      </div>
    </div>

    <!-- Children -->
    <transition
      enter-active-class="transition-all duration-200"
      leave-active-class="transition-all duration-150"
      enter-from-class="opacity-0 max-h-0"
      enter-to-class="opacity-100 max-h-[1000px]"
      leave-from-class="opacity-100 max-h-[1000px]"
      leave-to-class="opacity-0 max-h-0"
    >
      <div
        v-if="hasKids && expanded"
        class="ml-6 mt-1 overflow-hidden border-l-2 border-blue-300 pl-3"
      >
        <div class="space-y-0">
          <CategoryNode
            v-for="child in category.children"
            :key="child.id"
            :category="child"
            :depth="depth + 1"
          />
        </div>
      </div>
    </transition>
  </div>
</template>

<style scoped>
input[type="checkbox"]:indeterminate {
  background-color: #3b82f6;
  border-color: #3b82f6;
  background-image: url("data:image/svg+xml,%3Csvg viewBox='0 0 20 20' fill='white'%3E%3Cpath d='M5 10h10v1H5z'/%3E%3C/svg%3E");
  background-repeat: no-repeat;
  background-position: center;
}

.border-l-2 {
  border-left-style: solid;
}
</style>
