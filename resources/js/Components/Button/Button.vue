<script setup>
const props = defineProps(['name']);
</script>
<template>
  <button class="btn primary-bg text-white disabled:cursor-not-allowed disabled:opacity-60 hover:opacity-80">
    {{ props.name }} <slot></slot>
  </button>
</template>
