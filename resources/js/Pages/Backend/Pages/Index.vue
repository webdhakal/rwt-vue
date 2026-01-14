<script setup>
import AuthenticatedLayout from "@/Pages/Layouts/AuthenticatedLayout.vue";
import Pagination from "@/Components/Pagination.vue";
import NoData from "@/Components/Tables/NoData.vue";
import { PhTrash, PhPencil } from "@phosphor-icons/vue";
import { Head, Link, router } from "@inertiajs/vue3";
import { usePagePayload } from "@/Composables/utils";
import LinkButton from "@/Components/Button/LinkButton.vue";
import ActionDropDown from "@/Components/Forms/ActionDropDown.vue";

const props = defineProps({
  pages: Array,
  pagination: Object,
});

const { data: pages, pagination } = usePagePayload();

function deleteData(page) {
  if (!confirm(`Are you sure you want to delete "${page.name}"?`)) return;
  router.delete(route("admin.pages.destroy", page.id), {
    preserveScroll: true,
    preserveState: false,
    onSuccess: () => {
      router.reload({ only: ["pages", "pagination"] });
    },
  });
}
</script>

<template>
  <AuthenticatedLayout>
    <Head title="Pages" />

    <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-4 mb-4">
      <div class="flex items-center justify-between">
        <div>
          <h1 class="text-xl font-bold text-gray-900">All Pages</h1>
          <p class="text-sm text-gray-500 mt-1">Manage website pages</p>
        </div>

        <LinkButton
          :href="route('admin.pages.create')"
          name="New Page"
          class="hover:opacity-80 text-nowrap text-center"
        >
        </LinkButton>
      </div>
    </div>

    <div class="bg-white border border-black/10 rounded-md overflow-hidden">
      <table class="table-hover w-full">
        <thead>
          <tr>
            <th>#</th>
            <th>Page</th>
            <th>Slug</th>
            <th>Template</th>
            <th>Status</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="(page, i) in pages" :key="page.id">
            <td>{{ pagination.meta.from + i }}</td>
            <td class="py-3">
              <div class="flex items-center gap-3">
                <img
                  v-if="page.featured_image"
                  :src="page.featured_image"
                  class="w-10 h-10 object-cover rounded"
                />
                <div
                  class="w-10 h-10 bg-gray-200 rounded flex items-center justify-center text-xs font-bold"
                  v-else
                >
                  {{ page.name[0] }}
                </div>
                <div>
                  <div class="font-medium">{{ page.name }}</div>
                  <div class="text-xs text-gray-500" v-if="page.parent">
                    ↳ {{ page.parent.name }}
                  </div>
                </div>
              </div>
            </td>
            <td>/{{ page.slug }}</td>
            <td>{{ page.template }}</td>
            <td>
              <span
                :class="
                  page.published_at
                    ? 'bg-green-100 text-green-800'
                    : 'bg-gray-100 text-gray-800'
                "
                class="px-2 py-1 rounded text-xs"
              >
                {{ page.published_at ? "Published" : "Draft" }}
              </span>
            </td>
            <td class="flex items-center gap-3">
              <ActionDropDown>
                <Link
                  prefetch
                  :href="route('admin.pages.edit', page.id)"
                  class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100"
                >
                  <PhPencil class="w-5 h-5 mr-2" /> Edit
                </Link>
                <div
                  title="Delete"
                  @click="deleteData(page)"
                  class="flex items-center px-4 py-2 text-sm text-red-600 hover:bg-gray-100 cursor-pointer"
                >
                  <PhTrash class="w-5 h-5 mr-2" /> Delete
                </div>
              </ActionDropDown>
            </td>
          </tr>
        </tbody>
      </table>
      <NoData :data="pages" />
      <Pagination :meta="pagination.meta" :key="pagination.meta.current_page" />
    </div>
  </AuthenticatedLayout>
</template>
