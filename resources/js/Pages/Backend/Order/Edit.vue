<script setup>
import Create from './Create.vue';

const props = defineProps({
  products: {
    type: Object,
    required: true,
  },
  locations: {
    type: Object,
    required: true,
  },
  order: {
    type: Object,
    required: true,
  },
  default_delivery_charge: {
    type: String,
    required: false,
  },
});
</script>

<template>
  <Create
    :products="products"
    :locations="locations"
    :order="order"
    :default_delivery_charge="default_delivery_charge"
  />
</template>