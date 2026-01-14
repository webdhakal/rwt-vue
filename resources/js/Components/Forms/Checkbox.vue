<template>
    <label class="flex items-center mt-4 cursor-pointer mb-4">
        <input type="checkbox" class="form-checkbox mr-4 border border-gray-200">
        <span>{{ $props.name }}</span>
    </label>
</template>

<script setup>
defineProps({
    'name': String
})
</script>
