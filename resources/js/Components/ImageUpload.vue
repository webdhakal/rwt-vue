<script setup>
import { computed } from "vue";

const props = defineProps({
    modelValue: {
        type: [Array, Object, String, null],
        default: null,
    },
    multiple: {
        type: Boolean,
        default: false,
    },
});

const emit = defineEmits(["update:modelValue"]);

// ------------------------------------------------------------
// Handle File Input
// ------------------------------------------------------------
const handleChange = (e) => {
    const files = Array.from(e.target.files || []);

    if (!files.length) return;

    if (!props.multiple) {
        // Single mode: replace with the new file (or null if cleared, but change always has files)
        emit("update:modelValue", files[0] || null);
        return;
    }

    // Multiple mode: append new files to existing value(s)
    let current = [];
    if (Array.isArray(props.modelValue)) {
        current = props.modelValue;
    } else if (props.modelValue) {
        // Handles both object (from backend) and string (existing URL)
        current = [props.modelValue];
    }

    emit("update:modelValue", [...current, ...files]);
};

// ------------------------------------------------------------
// Prepare Preview URLs
// ------------------------------------------------------------
const previews = computed(() => {
    if (!props.modelValue) return [];

    let items = [];
    if (Array.isArray(props.modelValue)) {
        items = props.modelValue;
    } else if (props.modelValue) {
        items = [props.modelValue];
    }

    return items.map((item) => {
        if (item instanceof File) {
            return URL.createObjectURL(item); // New uploaded File
        }
        if (typeof item === "string") {
            return item; // Existing URL string
        }
        return item.url || null; // Backend object with .url property
    }).filter(Boolean);
});

// ------------------------------------------------------------
// Remove file
// ------------------------------------------------------------
const removeImage = (index) => {
    // Normalize modelValue to array (ORIGINAL LOGIC – untouched)
    let currentItems = [];
    if (Array.isArray(props.modelValue)) {
        currentItems = props.modelValue;
    } else if (props.modelValue) {
        currentItems = [props.modelValue];
    }

    // Get removed item BEFORE splicing
    const removedItem = currentItems[index];

    const updated = [...currentItems];
    updated.splice(index, 1);

    // 🔹 DELETE CONDITION (ADDED – does not affect existing logic)
    if (
        removedItem &&
        !(removedItem instanceof File) &&
        removedItem?.id
    ) {
        router.delete(
            route('media.destroy', removedItem.id),
            {
                preserveScroll: true,
                preserveState: true,
            }
        );
    }

    if (!props.multiple) {
        // Single mode: emit remaining item or null (ORIGINAL LOGIC)
        emit("update:modelValue", updated.length ? updated[0] : null);
        return;
    }

    // Multiple mode (ORIGINAL LOGIC)
    emit("update:modelValue", updated.length ? updated : null);
};

</script>

<template>
    <div class="space-y-2">
        <!-- Previews -->
        <div class="flex gap-3 flex-wrap" v-if="previews.length">
            <div v-for="(src, index) in previews" :key="index"
                class="relative w-20 h-20 border rounded-lg overflow-hidden">
                <img :src="src" class="w-full h-full object-cover" alt="Preview" />

                <!-- Remove button always shown if there are previews (works for both single/multiple) -->
                <button type="button" class="absolute top-0 right-0 bg-black/50 text-white text-xs px-1 rounded-bl-lg"
                    @click="removeImage(index)">
                    ✕
                </button>
            </div>
        </div>

        <!-- Upload Input -->
        <input type="file" accept="image/*" :multiple="multiple" @change="handleChange"
            class="form-input mt-1 py-2 px-3 border border-gray-300 rounded-lg" />
    </div>
</template>