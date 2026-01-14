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
      toolbar: {
        show: false,
      },
    },
    xaxis: {
      categories: props.categories,
    },
    colors: ["#000000"],
  };
});

const series = computed(() => {
  return [
    {
      name: "Total Sale",
      data: props.data,
    },
  ];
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
      type="line"
      :options="chartOptions"
      :series="series"
    ></apexchart>
    <span v-show="!props.data.length">No data to show</span>
  </div>
</template>
