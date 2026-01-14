<script setup>
import Pagination from "@/Components/Pagination.vue";
import {Link} from "@inertiajs/vue3";
import NoData from "@/Components/Tables/NoData.vue";
import {PhMagnifyingGlass, PhStar} from "@phosphor-icons/vue";
import Button from "@/Components/Button/Button.vue";
import Input from "@/Components/Forms/Input.vue";

defineProps({
  reviews: Object,
  filters: Object,
});

</script>

<script>
import {pickBy, throttle} from "lodash";

export default {
  data() {
    return {
      params: {
        search: this.filters.search,
        field: this.filters.field,
        direction: this.filters.direction,
      },
    };
  },
  methods: {
    sort(field) {
      this.params.field = field;
      this.params.direction = this.params.direction === "asc" ? "desc" : "asc";
    },
  },

  watch: {
    params: {
      deep: true,
      handler: throttle(function () {
        this.$inertia.get(route("product.reviews"), pickBy(this.params), {
          replace: true,
          preserveState: true,
        });
      }, 500),
    },
  },
};
</script>
<template>
  <AuthenticatedLayout>

    <Head title="Pages"/>
    <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-4 mb-4">
      <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
        <!-- Page Title -->
        <div class="flex items-center gap-3">
          <div>
            <h1 class="text-xl font-bold text-gray-900">
              Product Reviews
            </h1>
            <p class="text-sm text-gray-500 mt-1">
              Manage and view product reviews from customers.
            </p>
          </div>
        </div>

        <!-- Top Actions -->
        <div class="flex flex-wrap items-center gap-3">
          <!-- Search -->
          <div class="relative flex-1">
            <PhMagnifyingGlass class="absolute left-3 top-1/2 transform -translate-y-1/2 w-4 h-4 text-gray-400" />
            <Input id="search" type="text" v-model="params.search" placeholder="Search"
                   class="pl-10 !mt-0" />
          </div>
        </div>
      </div>
    </div>


    <div class="border bg-white border-black/10 p-5 mb-6 rounded-md">
      <div class="overflow-x-auto">
        <table class="table-hover whitespace-nowrap">
          <thead>
          <tr>
            <th>SN.</th>
            <th>
              <span @click="sort('title')">Product &duarr;</span>
            </th>
            <th>
              <span @click="sort('total_reviews')">Total Review &duarr;</span>
            </th>
            <th>
              <span @click="sort('avg_rating')">Avg Rating &duarr;</span>
            </th>
            <th></th>
            <th></th>
          </tr>
          </thead>
          <tbody>
          <tr v-for="(review, index) in reviews.data">
            <td>{{ index + 1 }}</td>
            <td>{{ review.product.name ?? '' }}</td>
            <td>{{ review.total_reviews ?? '' }} reviews</td>
            <td>
              <div class="flex items-center space-x-2">
                <div class="flex">
                  <PhStar v-for="i in 5" class="size-4" weight="fill" :class="i <= Math.floor(review.avg_rating) ? 'primary-text' : 'text-gray-300'"/>
                </div>
                <p class="text-sm font-semibold text-gray-700">
                  {{ parseFloat(review.avg_rating ?? 0).toFixed(1) }}
                </p>
              </div>
            </td>
            <td>
              <Link :href="route('product.reviews.details', review.product.id)" class="flex items-center gap-1 px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 cursor-pointer">
                View Details
              </Link>
            </td>
          </tr>
          </tbody>
        </table>
        <NoData :data="reviews.data"/>
        <Pagination :links="reviews.links"/>
      </div>
    </div>
  </AuthenticatedLayout>
</template>
