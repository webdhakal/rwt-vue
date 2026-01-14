<script setup>
import { Link, router } from "@inertiajs/vue3";
import Pagination from "@/Components/Pagination.vue";

import NoData from "@/Components/Tables/NoData.vue";
import AuthenticatedLayout from "@/Pages/Layouts/AuthenticatedLayout.vue";

import Button from "@/Components/Button/Button.vue";
import Select from "@/Components/Forms/Select.vue";

import moment from "moment";
const props = defineProps({
  comments: Object,
  filters: Object,
});

</script>
<template>
  <AuthenticatedLayout>

    <Head title="Comments" />

    <div class="flex flex-wrap gap-3 items-center justify-between mb-4">
      <div class="flex gap-2 items-center content-center">
        <div class="text-lg font-semibold text-black">Comments</div>
        <div class="overflow-x-auto mb-0 pb-0">
          <ul class="flex mb-0 text-sm font-medium text-center text-black/50">
            <li class="m-1">
              <Select v-model="params.status" class="!mt-0 !py-1 !min-w-[120px]">
                <option value="1">Approved</option>
                <option value="0">Hidden</option>
              </Select>
            </li>
          </ul>
        </div>
      </div>
      <div class="px-5 md:flex gird grid-cols-1 justify-end items-center">
        <input id="search" type="text" v-model="params.search" placeholder="Search Comments"
          class="py-1.5 mb-2 md:mb-0 mr-4 px-4 text-black border border-gray-200 rounded-lg placeholder:text-black/50 primary-border-focus focus:ring-0 focus:shadow-none;" />

      </div>
    </div>

    <div class="border bg-white border-black/10 p-5 mb-6 rounded-md">
      <div class="overflow-x-auto">
        <table class="table-hover whitespace-nowrap">
          <thead>
            <tr>
              <th>#</th>
              <th>Commenter</th>
              <th>on</th>
              <th>Comment</th>
              <th>
                <span @click="sort('created_at')">Created at &duarr;</span>
              </th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(item, index) in comments.data" :key="item.id">
              <td>{{ ((comments.current_page - 1) * comments.per_page) + (index + 1) }}</td>
              <td class="flex-1">
                {{ item?.name ?? "-" }}
              </td>

              <td>
                {{ item.commentable?.type }}- {{ item.commentable?.title }}
              </td>

              <td>
                {{ item?.comment ?? "" }}
              </td>

              <td class="whitespace-nowrap py-2">
                {{ moment(item.created_at).calendar() }}
              </td>
              <td class="p-2">
                <div class="flex items-center justify-center space-x-2">
                  <!-- toggle link -->
                  <Link :href="route('admin.comment.togglestatus', item.id)"
                    class="text-sm text-gray-500 hover:text-gray-700">
                  <span v-if="item.status == 1">Hide</span>
                  <span v-else>Unhide</span>
                  </Link>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
        <NoData :data="comments.data" message="No comments to show" />
        <Pagination :links="comments.links" />
      </div>
    </div>
  </AuthenticatedLayout>
</template>

<script>
import { pickBy, throttle } from "lodash";

export default {
  data() {
    return {
      params: {
        search: this.filters.search,
        direction: this.filters.direction,
        status: this.filters.status,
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
        this.$inertia.get(window.location.href, pickBy(this.params), {
          replace: true,
          preserveState: true,
        });
      }, 500),
    },
  },
};
</script>
