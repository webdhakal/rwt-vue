<script setup>
import { onMounted, ref, computed } from "vue";
import {
    RichSelect,
    RichSelectOptionImage,
} from "@flavorly/vanilla-components";

defineProps({
    modelValue: {
        type: String,
        required: false,
    },
    options: {
        type: Array,
        required: true,
    },
    error: String,
});

const val = computed(() => {
    return modelValue;
});
defineEmits(["update:modelValue"]);
const select = ref(null);
</script>
<template>
    <div class="w-full">
        <RichSelect
            v-model="modelValue"
            :options="options"
            :teleport="true"
            :clearable="true"
            :hide-search-box="true"
            feedback="Select Departmnet to Proceed"
            placeholder="Please select an option"
            @input="$emit('update:modelValue', val)"
        />
    </div>
</template>
