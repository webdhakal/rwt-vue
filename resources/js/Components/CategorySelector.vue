<!-- CategorySelector.vue -->
<script setup>
import { ref, watchEffect, provide, nextTick, computed } from "vue";
import InputLabel from "@/Components/InputLabel.vue";
import CategoryNode from "@/Components/CategoryNode.vue";

const props = defineProps({
  categories: {
    type: Array,
    required: true,
    default: () => [],
  },
  modelValue: {
    type: Array,
    default: () => [],
  },
  /** Maximum depth level to allow selection (1 = only root, 2 = root + 1st children, etc.) */
  level: {
    type: Number,
    default: Number.MAX_SAFE_INTEGER, // unlimited by default
  },
});

const emit = defineEmits(["update:modelValue"]);

// ──────────────────────────────────────────────────────────────
// Search functionality
// ──────────────────────────────────────────────────────────────
const searchQuery = ref("");

const filterCategoriesBySearch = (categories, query) => {
  if (!query.trim()) return categories;

  const lowerQuery = query.toLowerCase();
  return categories
    .map((category) => {
      const nameMatches = category.name?.toLowerCase().includes(lowerQuery);
      const filteredChildren = category.children
        ? filterCategoriesBySearch(category.children, query)
        : [];

      if (nameMatches || filteredChildren.length > 0) {
        return {
          ...category,
          children: filteredChildren.length > 0 ? filteredChildren : category.children,
        };
      }
      return null;
    })
    .filter(Boolean);
};

const filteredCategories = computed(() => {
  return filterCategoriesBySearch(props.categories, searchQuery.value);
});

// ──────────────────────────────────────────────────────────────
// Sync props.modelValue → selectedIds (external → internal)
// Prevents infinite loops with a flag
// ──────────────────────────────────────────────────────────────
const selectedIds = ref([]);
let isInternalUpdate = false;

watchEffect(() => {
  const incoming = Array.isArray(props.modelValue) ? props.modelValue : [];
  if (JSON.stringify(incoming.sort()) !== JSON.stringify(selectedIds.value.sort())) {
    isInternalUpdate = true;
    selectedIds.value = [...incoming];
    nextTick(() => {
      isInternalUpdate = false;
    });
  }
});

provide("selectedIds", selectedIds);

// ──────────────────────────────────────────────────────────────
// Accordion state - initialize all categories as open by default
// Preserve state across selections and searches
// ──────────────────────────────────────────────────────────────
const openState = ref({});

const ensureAllCategoriesInState = (categories, state = openState.value) => {
  categories.forEach((category) => {
    // Only set to true if not already defined (preserve existing state)
    if (!(category.id in state)) {
      state[category.id] = true; // all expanded by default
    }
    if (category.children?.length) {
      ensureAllCategoriesInState(category.children, state);
    }
  });
  return state;
};

// Initialize on mount
ensureAllCategoriesInState(props.categories);

// Update state when categories change, but preserve manual toggles
watchEffect(() => {
  ensureAllCategoriesInState(props.categories);
});

const toggleOpen = (id) => {
  openState.value = { ...openState.value, [id]: !openState.value[id] };
};
const isOpen = (id) => !!openState.value[id];
provide("accordionUtils", { toggleOpen, isOpen });

// ──────────────────────────────────────────────────────────────
// Selection logic - only leaf nodes can be selected
// ──────────────────────────────────────────────────────────────
const isSelected = (id) => selectedIds.value.includes(id);

const areAllChildrenSelected = (parent) =>
  parent.children?.every((c) => isSelected(c.id)) ?? false;

const areSomeChildrenSelected = (parent) => {
  if (!parent.children?.length) return false;
  const selectedCount = parent.children.filter((c) => isSelected(c.id)).length;
  return selectedCount > 0 && selectedCount < parent.children.length;
};

// Check if a node is a leaf node (no children)
const isLeafNode = (category) => !category.children || category.children.length === 0;

// Check if a node is selectable based on its depth and if it's a leaf node
const isSelectable = (category, depth) => {
  return depth < props.level && isLeafNode(category);
};

const handleParentChange = (category, depth) => {
  if (!isSelectable(category, depth)) return; // block interaction if not a leaf node

  const id = category.id;
  const idx = selectedIds.value.indexOf(id);
  if (idx > -1) {
    selectedIds.value = selectedIds.value.filter((selectedId) => selectedId !== id);
  } else {
    selectedIds.value = [...selectedIds.value, id];
  }
  emit("update:modelValue", [...selectedIds.value]);
};

const handleChildChange = (childId, parent, depth, childCategory) => {
  // depth passed here is the depth of the *parent*, so child depth = depth + 1
  if (!isSelectable(childCategory, depth + 1)) return;

  const idx = selectedIds.value.indexOf(childId);
  if (idx > -1) {
    selectedIds.value = selectedIds.value.filter((selectedId) => selectedId !== childId);
  } else {
    selectedIds.value = [...selectedIds.value, childId];
  }
  updateParentSelection(parent);
  emit("update:modelValue", [...selectedIds.value]);
};

const updateParentSelection = (parent) => {
  if (!parent?.children?.length) return;

  const allSelected = parent.children.every((c) => selectedIds.value.includes(c.id));
  const parentIdx = selectedIds.value.indexOf(parent.id);

  if (allSelected && parentIdx === -1) {
    selectedIds.value = [...selectedIds.value, parent.id];
  } else if (!allSelected && parentIdx > -1) {
    selectedIds.value = selectedIds.value.filter(
      (selectedId) => selectedId !== parent.id
    );
  }
};

provide("selectionUtils", {
  isSelected,
  areAllChildrenSelected,
  areSomeChildrenSelected,
  isSelectable,
  isLeafNode,
  handleParentChange,
  handleChildChange,
  updateParentSelection,
});
</script>

<template>
  <div class="mb-6">
    <InputLabel class="mb-3">Product categories</InputLabel>

    <!-- Search input -->
    <div class="mb-4">
      <input
        v-model="searchQuery"
        type="text"
        placeholder="Search categories..."
        class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500"
      />
    </div>

    <div class="bg-white rounded-lg border border-gray-200 p-4 max-h-96 overflow-y-auto">
      <div v-if="filteredCategories.length === 0" class="text-center py-8 text-gray-500">
        No categories available
      </div>

      <CategoryNode
        v-else
        v-for="category in filteredCategories"
        :key="category.id"
        :category="category"
        :depth="0"
      />
    </div>

    <div class="mt-3 text-sm text-gray-600">
      <strong>{{ selectedIds.length }}</strong>
      category{{ selectedIds.length !== 1 ? "s" : "" }} selected
      <span v-if="level < Number.MAX_SAFE_INTEGER" class="ml-2 text-xs">
        (up to level {{ level }})
      </span>
    </div>
  </div>
</template>
