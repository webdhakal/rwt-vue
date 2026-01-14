<script setup>
import { defineProps, computed } from "vue";
const props = defineProps({
  data: Array,
  categories: Array,
});

const chartOptions = computed(() => {
  return {
    chart: {
      height: 350,
      type: "pie",
    },
    colors: [],
    labels: props.categories,
  };
});
</script>

<script>
import VueApexCharts from "vue3-apexcharts";

export default {
  components: {
    apexchart: VueApexCharts,
  },
};
</script>

<template>
  <div>
    <apexchart
      v-show="props.data.length"
      type="pie"
      :options="chartOptions"
      :series="props.data"
    ></apexchart>
    <span v-show="!props.data.length">No data to show</span>
  </div>
</template>
