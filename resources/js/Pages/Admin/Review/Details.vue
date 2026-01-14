<script setup>
import Pagination from "@/Components/Pagination.vue";
import { Link, router, useForm } from "@inertiajs/vue3";
import NoData from "@/Components/Tables/NoData.vue";
import { PhStar } from "@phosphor-icons/vue";
import Input from "@/Components/Forms/Input.vue";

defineProps({
  reviews: Object,
  product: Object,
  avg_rating: String,
  filters: Object,
});


function updateStatus(ev, id) {
  const data = {
    review_id: id,
    is_hidden: ev.target.checked,
  };
  router.put(route("product.reviews.status", data), {
    preserveScroll: true,
  }, {
    onSuccess: (res) => {
      ev.target.checked = res.props?.flash?.data == '1';
    },
  });
}


</script>

<script>
import { pickBy, throttle } from "lodash";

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
        this.$inertia.get(route("product.reviews.details", this.product.id), pickBy(this.params), {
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

    <Head title="Pages" />
    <section class="mt-6">
      <div class="space-y-8">
        <div class="border-t border-b border-gray-200 bg-white shadow-xs sm:rounded-lg sm:border">
          <div class="px-4 py-6 flex">
            <img :src="route('product.image', product.image?.name ?? 'product.jpg')" :alt="product.name"
              class="aspect-square w-full shrink-0 rounded-lg object-cover sm:size-28">
            <div class="mt-6 sm:mt-0 sm:ml-6">
              <!-- <h3 class="text-base font-medium text-gray-900">
                <a :href="route('admin.products.show', product.id)">{{ product.name }}</a>
              </h3> -->
              <p class="mt-2 text-sm font-medium text-gray-900">{{ $page.props.currency }}
                {{ product.price_range }}</p>

              <div class="flex items-center space-x-2 mt-2">
                <div class="flex">
                  <PhStar v-for="i in 5" class="size-5" weight="fill"
                    :class="i <= Math.floor(avg_rating) ? 'primary-text' : 'text-gray-300'" />
                </div>
                <p class="text-sm font-semibold text-gray-700">
                  {{ parseFloat(avg_rating ?? 0).toFixed(1) }}
                </p>
              </div>
              <p class="mt-2 text-sm font-medium text-gray-900">
                Total: {{ reviews.total }} reviews
              </p>
            </div>
          </div>
        </div>
      </div>
    </section>
    <div class="md:flex grid gap-3 items-center md:justify-between mt-6 mb-4">
      <h2 class="text-lg font-semibold text-black">All Reviews</h2>
      <div class="md:flex grid gap-2 md:justify-end items-center">
        <input id="search" type="text" v-model="params.search" placeholder="Search"
          class="py-1.5 mb-2 w-full md:mb-0 px-4 text-black border border-gray-200 rounded-lg placeholder:text-black/50 primary-border-focus focus:ring-0 focus:shadow-none" />
      </div>
    </div>
    <div class="border bg-white border-black/10 p-5 mb-6 rounded-md">
      <div class="overflow-x-auto">
        <table class="table-hover whitespace-nowrap">
          <thead>
            <tr>
              <th>SN.</th>
              <th>
                <span>User</span>
              </th>
              <th>
                <span @click="sort('verified_purchased')">Purchased &duarr;</span>
              </th>
              <th>
                <span @click="sort('rating')">Rating &duarr;</span>
              </th>
              <th>
                Reviews
              </th>
              <th>
                <span @click="sort('created_at')">Reviews at &duarr;</span>
              </th>
              <th>
                <span @click="sort('is_hidden')">Hidden &duarr;</span>
              </th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(review, index) in reviews.data">
              <td>{{ index + 1 }}</td>
              <td>{{ review.name ?? '' }}
              </td>
              <td>
                <span
                  class="inline-flex items-center whitespace-nowrap rounded text-[10px] justify-center px-1 py-0 capitalize border"
                  :class="{
                    'text-green-500 border-green-500': review.verified_purchased,
                    'text-red-500 border-red-500': !review.verified_purchased
                  }">
                  {{ review.verified_purchased ? 'Purchased ' : 'Not Purchased' }}
                </span>
              </td>
              <td>
                <div class="flex items-center space-x-2">
                  <div class="flex">
                    <PhStar v-for="i in 5" class="size-4" weight="fill"
                      :class="i <= Math.floor(review.rating) ? 'primary-text' : 'text-gray-300'" />
                  </div>
                  <p class="text-sm font-semibold text-gray-700">
                    {{ parseFloat(review.rating ?? 0).toFixed(1) }}
                  </p>
                </div>
              </td>

              <td class="max-w-sm">
                <p class="text-wrap">{{ review.comment ?? '' }}</p>
              </td>
              <td>
                {{ review.created_at }}
              </td>
              <td>
                <div class="togglebutton inline-block">
                  <label :for="review.id" class="flex items-center cursor-pointer">
                    <div class="relative">
                      <input type="checkbox" :id="review.id" class="sr-only" :checked="review.is_hidden"
                        @change="updateStatus($event, review.id)" />
                      <div class="block band bg-black/20 w-[52px] h-7 rounded-full"></div>
                      <div class="dot absolute left-[1.5px] top-[2px] bg-white w-6 h-6 rounded-full transition"></div>
                    </div>
                  </label>
                </div>

              </td>
            </tr>
          </tbody>
        </table>
        <NoData :data="reviews.data" />
        <Pagination :links="reviews.links" />
      </div>
    </div>
  </AuthenticatedLayout>
</template>
