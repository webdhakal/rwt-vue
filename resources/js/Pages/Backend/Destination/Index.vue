<script setup>
import LinkButton from "@/Components/Button/LinkButton.vue";
import Pagination from "@/Components/Pagination.vue";
import { Link, router } from "@inertiajs/vue3";
import moment from "moment";
import NoData from "@/Components/Tables/NoData.vue";
import AuthenticatedLayout from "@/Pages/Layouts/AuthenticatedLayout.vue";
import EditIcon from "@/Components/Icon/EditIcon.vue";
import DeleteIcon from "@/Components/Icon/DeleteIcon.vue";

defineProps({
  destinations: Object,
  filters: Object,
});

function deleteData(data) {
  confirm(`Are you sure you want to delete ${data.name} ?`) &&
    router.delete(route("admin.destination.destroy", data.id), {
      preserveScroll: true,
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
        this.$inertia.get(route("admin.destination"), pickBy(this.params), {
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

    <Head title="Destination" />
    <div class="flex flex-wrap gap-3 items-center justify-between mb-4">
      <h2 class="text-lg font-semibold text-black capitalize"> Destination List</h2>
      <div class="px-5 md:flex gird grid-cols-1 justify-end items-center">
        <input id="search" type="text" v-model="params.search" placeholder="Search Destination"
          class="py-1.5 mb-2 md:mb-0 mr-4 px-4 text-black border border-gray-200 rounded-lg placeholder:text-black/50 primary-border-focus focus:ring-0 focus:shadow-none;" />
        <LinkButton :href="route('admin.destination.create')" name="Create Destination" class="hover:opacity-80">
        </LinkButton>
      </div>
    </div>
    <div class="border bg-white border-black/10 p-5 mb-6 rounded-md">
      <div class="overflow-x-auto">
        <table class="table-hover whitespace-nowrap">
          <thead>
            <tr>
              <th @click="sort('id')"><span>SN. &duarr;</span></th>
              <th>Destinations
              </th>
              <th>
                <span>Status </span>
              </th>
              <th>
                <span @click="sort('created_at')">Created &duarr;</span>
              </th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(destination, index) in destinations.data" :key="destination.id">
              <td>{{ (destinations.current_page - 1) * destinations.per_page + (index + 1) }}</td>

              <td>
                <div class="flex gap-2 items-center">
                  <img class="w-10 h-10 object-contain" :src="destination.featured_image_url" :alt="destination.name" />

                  <div>
                    <div>{{ destination.name ?? "" }}</div>
                    <div class="!text-xs text-gray-500"> {{ destination.website_url }}</div>
                  </div>
                </div>
              </td>

              <td>
                <span class="rounded-full text-xs px-2 py-0.5 text-white" :class="{
                  'bg-lightred': destination.status == 0,
                  'bg-green-500': destination.status == 1
                }">
                  {{ destination.status == 1 ? 'Active' : 'Inactive' }}
                </span>
                <span v-if="destination.featured == 1"
                  class="rounded-full text-xs ml-1 px-2 py-0.5 text-white primary-bg">
                  Featured
                </span>
              </td>
              <td class="whitespace-nowrap py-2">
                {{ moment(destination.created_at).calendar() }}
              </td>
              <td class="p-2">
                <div class="flex items-center justify-center space-x-2">
                  <Link :href="route('admin.faqs.create', { 'type': 'Destination', 'id': destination.id })"
                    class="btn px-2 text-black primary-bg-hover hover:text-white">
                  FAQs
                  </Link>
                  <Link :href="route('admin.testimonial.create', { 'type': 'Destination', 'id': destination.id })"
                    class="btn px-2 text-black primary-bg-hover hover:text-white">
                  Testimonials
                  </Link>
                  <Link :href="route('admin.destination.edit', destination.id)">
                  <EditIcon />
                  </Link>
                  <button @click="deleteData(destination)">
                    <DeleteIcon />
                  </button>

                </div>
              </td>
            </tr>
          </tbody>
        </table>
        <NoData :data="destinations.data" />
        <Pagination :links="destinations.links" />
      </div>
    </div>
  </AuthenticatedLayout>
</template>
