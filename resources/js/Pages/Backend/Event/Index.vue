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
  create_type: {
    type: String,
    default: "",
  },
  events: Object,
  filters: Object,
});

function deleteData(data) {
  confirm(`Are you sure you want to delete ${data.package_name} ?`) &&
    router.get(route("admin.event.delete", data.id), {
      preserveScroll: true,
    });
}


</script>

<script>
import { pickBy, throttle } from "lodash";
import { PhEye } from "@phosphor-icons/vue";
import EyeIcon from "@/Components/Icon/EyeIcon.vue";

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
        this.$inertia.get(route("admin.event"), pickBy(this.params), {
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

    <Head title="Event" />
    <div class="flex flex-wrap gap-3 items-center justify-between mb-4">
      <h2 class="text-lg font-semibold text-black capitalize">Event List</h2>
      <div class="px-5 md:flex gird grid-cols-1 justify-end items-center">
        <input id="search" type="text" v-model="params.search" placeholder="Search Event"
          class="py-1.5 mb-2 md:mb-0 mr-4 px-4 text-black border border-gray-200 rounded-lg placeholder:text-black/50 primary-border-focus focus:ring-0 focus:shadow-none;" />
        <LinkButton :href="route('admin.event.create')" name="Create Event" class="hover:opacity-80"></LinkButton>
      </div>
    </div>
    <div class="border bg-white border-black/10 p-5 mb-6 rounded-md">
      <div class="overflow-x-auto">
        <table class="table-hover whitespace-nowrap">
          <thead>
            <tr>
              <th @click="sort('id')">SN. &duarr;</th>
              <th>
                <span>Event</span>
              </th>
              <th>
                <span @click="sort('status')">Status &duarr;</span>
              </th>
              <th>
                <span @click="sort('created_at')">Created &duarr;</span>
              </th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(event, index) in events.data" :key="event.id">
              <td>{{ (events.current_page - 1) * events.per_page + (index + 1) }}</td>

              <td class="flex gap-2 items-center">
                <a :href="event.featured_image_url" target="_blank"> <img class="w-10 h-10 object-contain"
                    :src="event.featured_image_url" />
                </a>
                {{ event.title ?? "" }}
              </td>

              <td>
                <span class="rounded-full text-xs px-2 py-0.5 text-white" :class="{
                  'bg-lightred': event.status == 0,
                  'bg-green-500': event.status == 1,
                }">{{ event.status == 1 ? 'Active' : 'Inactive' }}</span>
              </td>
              <td class="whitespace-nowrap py-2">
                {{ moment(event.created_at).calendar() }}
              </td>
              <td class="p-2">
                <div class="flex items-center justify-center space-x-2">
                  <Link v-if="event.type == 'festival'" :href="route('admin.event.details', event.id)">
                  <EyeIcon />
                  </Link>
                  <Link :href="route('admin.event.edit', event.id)">
                  <EditIcon />
                  </Link>
                  <button @click="deleteData(event)">
                    <DeleteIcon />
                  </button>

                </div>
              </td>
            </tr>
          </tbody>
        </table>
        <NoData :data="events.data" />
        <Pagination :links="events.links" />
      </div>
    </div>
  </AuthenticatedLayout>
</template>
