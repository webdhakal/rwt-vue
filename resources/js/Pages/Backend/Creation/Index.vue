<script setup>
import LinkButton from "@/Components/Button/LinkButton.vue";
import Pagination from "@/Components/Pagination.vue";
import { Link, router } from "@inertiajs/vue3";

import NoData from "@/Components/Tables/NoData.vue";
import AuthenticatedLayout from "@/Pages/Layouts/AuthenticatedLayout.vue";
import EditIcon from "@/Components/Icon/EditIcon.vue";
import DeleteIcon from "@/Components/Icon/DeleteIcon.vue";

import moment from "moment";

const props = defineProps({
  posts: Object,
  type: {
    type: String,
    default: "Blog",
  },
  filters: Object,
});

function deleteData(data) {
  confirm(`Are you sure you want to delete ${data.title} ?`) &&
    router.get(route("admin.creation.delete", { 'type': data.type, 'id': data.id }), {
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
        this.$inertia.get(route("admin.creation", this.filters.type), pickBy(this.params), {
          replace: true,
          only: ['posts', 'filters'],
          preserveState: true,
        });
      }, 600),
    },
  },
};
</script>
<template>
  <AuthenticatedLayout>

    <Head :title="props.filters.type" />
    <div class="flex flex-wrap gap-3 items-center justify-between mb-4">
      <h2 class="text-lg font-semibold text-black">{{ props.filters.type }} List</h2>
      <div class="px-5 md:flex gird grid-cols-1 justify-end items-center">
        <input id="search" type="text" v-model="params.search" :placeholder="`Search ${props.filters.type}`"
          class="py-1.5 mb-2 md:mb-0 mr-4 px-4 text-black border border-gray-200 rounded-lg placeholder:text-black/50 primary-border-focus focus:ring-0 focus:shadow-none;" />
        <LinkButton :href="route('admin.creation.create', { type: props.filters.type })"
          :name="`Create ${props.filters.type}`" class="hover:opacity-80">
        </LinkButton>
      </div>
    </div>
    <div class="border bg-white border-black/10 p-5 mb-6 rounded-md">
      <div class="overflow-x-auto">
        <table class="table-hover whitespace-nowrap">
          <thead>
            <tr>
              <th>#</th>
              <th>
                Title
              </th>
              <th v-if="props.type == 'Blog'">
                Category
              </th>
              <th>
                Status
              </th>
              <th>
                <span @click="sort('created_at')">Created at &duarr;</span>
              </th>
              <th>
                <span @click="sort('updated_at')">Updated at &duarr;</span>
              </th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(post, index) in posts.data" :key="post.id">
              <td>{{ index + 1 }}</td>
              <td>
                <div class="flex items-center gap-2">
                  <a :href="post.featured_image_url" target="_blank">
                    <img class="w-10 h-10 object-contain" :src="post.featured_image_url" />
                  </a>
                  {{ post?.title ?? "-" }}
                </div>
              </td>
              <td v-if="props.type == 'Blog'">

                <small class="text-wrap">{{ post?.creationcategory?.name ?? "-" }}</small>
              </td>
              <td>
                <span class="rounded-full text-xs px-2 py-0.5 text-white" :class="{
                  'bg-green-500': post.status,
                  'bg-lightred': !post.status,
                }">{{ post.status == 1 ? 'Active' : 'Inactive' }}</span>
              </td>
              <td class="whitespace-nowrap py-2">
                {{ moment(post.created_at).calendar() }}
              </td>
              <td class="whitespace-nowrap py-2">
                {{ moment(post.updated_at).calendar() }}
              </td>
              <td class="p-2">
                <div class="flex items-center justify-center space-x-2">
                  <Link :href="route('admin.faqs.create', { 'type': 'Post', 'id': post.id })"
                    class="btn px-2 text-black primary-bg-hover hover:text-white">
                  FAQs
                  </Link>
                  <Link :href="route('admin.testimonial.create', { 'type': 'Post', 'id': post.id })"
                    class="btn px-2 text-black primary-bg-hover hover:text-white">
                  Testimonials
                  </Link>
                  <Link v-if="post.type == 'Blog'" :href="route('admin.comment', { 'id': post.id })"
                    class="btn px-2 text-black primary-bg-hover hover:text-white">
                  Comments
                  </Link>

                  <Link :href="route('admin.creation.edit', { 'type': post.type, 'id': post.id })">
                  <EditIcon />
                  </Link>
                  <button @click="deleteData(post)">
                    <DeleteIcon />
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
        <NoData :data="posts.data" :message="`There is no ${props.filters.type} to show.`" />
        <Pagination :links="posts.links" />
      </div>
    </div>
  </AuthenticatedLayout>
</template>
