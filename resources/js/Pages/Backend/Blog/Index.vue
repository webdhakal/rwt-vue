<script setup>
import Pagination from "@/Components/Pagination.vue";
import EditIcon from "@/Components/Icon/EditIcon.vue";
import DeleteIcon from "@/Components/Icon/DeleteIcon.vue";
import { router, useForm } from "@inertiajs/vue3";

import { computed, ref } from "vue";
import TagInput from "@/Components/TagInput.vue";
import Input from "@/Components/Forms/Input.vue";
import NoData from "@/Components/Tables/NoData.vue";
import InputLabel from "@/Components/InputLabel.vue";
import { PhMagnifyingGlass, PhX, PhCaretDown } from "@phosphor-icons/vue";
import Button from "@/Components/Button/Button.vue";
import { showAction } from "@/Components/Modals/showAction";
import SeoMetaForm from "@/Components/Meta/SeoMetaForm.vue";

const props = defineProps({
  blogs: {
    type: Object,
    required: true,
  },
  pagination: {
    type: Object,
    required: true,
  },
});

const Open = ref(false);
const OpenProduct = ref(false);
const showSeoSection = ref(false);
const { data: blogs, pagination, compact } = usePagePayload()

// const localProducts = ref(props.products);
const form = useForm({
  name: "",
  parent_id: "",
  image_url: "",
  sub_title: [],
  status: true,
  files: [],

  // SEO fields
  seo: {
    title: "",
    keywords: "",
    description: "",
    robots: "",
    structured_data: null,
  },
});

const updating = ref(null);
const selectedBlog = ref(null);

function reset() {
  form.reset();
  Open.value = false;
  updating.value = null;
}

function getSubCats(child) {
  let tmp = [];
  child.forEach((element) => {
    tmp.push(element.name);
  });
  return tmp;
}

function initUpdate(blog) {
  Open.value = true;
  updating.value = blog;
  form.name = blog.name;
  form.description = blog.description;
  form.sub_title = blog.sub_title;
  form.files = blog.files;
  form.status = blog.status;

  // Load SEO data
  form.seo.title = blog.meta?.title || "";
  form.seo.keywords = blog.meta?.keywords || "";
  form.seo.description = blog.meta?.description || "";
  form.seo.robots = blog.meta?.robots || "";
  form.seo.structured_data = blog.meta?.structured_data || null;
}

function submitForm() {
  if (updating.value != null) {
    form.patch(route("admin.blogs.update", updating.value.id), {
      onSuccess: reset,
    });
  } else {
    form.post(route("admin.blogs.store"), {
      onSuccess: reset,
    });
  }
}

function getProductIdsByCatId($cat_id) {
  return props.products
    .filter((pd) => pd.blogs.some((sub) => sub.id == $cat_id))
    .map((pd) => pd.id);
}

function productSelect(blog) {
  OpenProduct.value = true;
  selectedBlog.value = blog;
  selectedProductForm.cat_id = blog.id;
  selectedProductForm.product_ids = getProductIdsByCatId(blog.id);
}

const selectedProductForm = useForm({
  cat_id: "",
  product_ids: [],
});

// function saveBlogProducts() {
//   selectedProductForm.put(route("blogs.assign.product"), {
//     onSuccess: (e) => {
//       OpenProduct.value = false;
//       selectedProductForm.reset();
//     },
//   });
// }

async function confirmDelete(blog) {
  const userAction = await showAction(
    "Delete Blog",
    `You are deleting "${blog?.name}", Are you sure?`
  );
  if (userAction) {
    router.delete(route("blogs.destroy", blog.id), {
      onSuccess: reset,
    });
  }
}

const classes = computed(() => {
  return Open || OpenProduct
    ? "fixed inset-0 bg-black/60 z-[999] hidden overflow-y-auto !block"
    : "fixed inset-0 bg-black/60 z-[999] hidden overflow-y-auto";
});

function searchProduct(e) {
  localProducts.value = props.products.filter((pd) =>
    pd.name.toLowerCase().includes(e.target.value.toLowerCase())
  );
}

function handleLogoChange(event) {
  form.image_url = event.target?.files[0] ?? "";
}

function getCatImage(cat) {
  return form.image_url instanceof File
    ? URL.createObjectURL(form.image_url)
    : form.image_url;
}
</script>
<script>
import { pickBy, throttle } from "lodash";
import AuthenticatedLayout from "@/Pages/Layouts/AuthenticatedLayout.vue";
import { usePagePayload } from "@/Composables/utils";

// export default {
//   data() {
//     return {
//       params: {
//         search: this.filters.search,
//         field: this.filters.field,
//         direction: this.filters.direction,
//       },
//     };
//   },
//   methods: {
//     sort(field) {
//       this.params.field = field;
//       this.params.direction = this.params.direction === "asc" ? "desc" : "asc";
//     },
//   },

//   watch: {
//     params: {
//       deep: true,
//       handler: throttle(function () {
//         this.$inertia.get(route("blogs"), pickBy(this.params), {
//           replace: true,
//           preserveState: true,
//         });
//       }, 500),
//     },
//   },
// };
</script>

<template>
  <AuthenticatedLayout>

    <Head title="Blogs" />

    <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-4 mb-4">
      <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
        <!-- Page Title -->
        <div class="flex items-center gap-3">
          <div>
            <h1 class="text-xl font-bold text-gray-900">
              Blogs
            </h1>
            <p class="text-sm text-gray-500 mt-1">
              Manage and organize your blogs.
            </p>
          </div>
        </div>

        <!-- Top Actions -->
        <div class="flex flex-wrap items-center gap-3">
          <!-- Search -->
          <!-- <div class="relative flex-1">
            <PhMagnifyingGlass class="absolute left-3 top-1/2 transform -translate-y-1/2 w-4 h-4 text-gray-500" />
            <Input id="search" type="text" v-model="params.search" placeholder="Search ..." class="pl-10 !mt-0" />
          </div> -->

          <Link :href="route('admin.blogs.create')"
            class="px-4 py-2 primary-bg hover:bg-indigo-700 text-white rounded-lg transition-colors">
          Create New
          </Link>
        </div>
      </div>
    </div>

    <div class="border bg-white border-black/10 p-5 rounded-md">
      <div class="table-responsive">
        <table class="table-hover">
          <thead>
            <tr>
              <th>SN.</th>
              <th><span @click="sort('name')">Name </span></th>
              <th><span @click="sort('parent_id')">Titles &duarr;</span></th>
              <th><span @click="sort('status')">Status &duarr;</span></th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(blog, index) in blogs" :key="blog.id" class="hover:bg-gray-50 transition">
              <td class="px-3 py-2 text-sm text-gray-600">
                {{ pagination.meta.from + index }}
              </td>

              <td class="px-3 py-2">
                <div class="flex items-center gap-2">
                  <img v-if="blog.files?.url" :src="blog.files.url" :alt="blog.name"
                    class="w-7 h-7 rounded object-cover" />

                  <div v-else
                    class="w-7 h-7 rounded bg-gray-200 flex items-center justify-center text-xs font-medium text-gray-600">
                    {{ blog.initials }}
                  </div>

                  <span class="font-medium text-gray-800 truncate">
                    {{ blog.name }}
                  </span>
                </div>
              </td>

              <td>
                {{ blog.sub_title }}
              </td>

              <td class="flex place-items-center gap-1">
                <span v-if="blog.status == 1"
                  class="inline-flex items-center rounded text-xs justify-center px-2 py-1 bg-green-500 text-white">Active</span>
                <span v-else
                  class="inline-flex items-center rounded text-xs justify-center px-2 py-1 bg-red-500 text-white">Inactive</span>

                <Link :href="route('admin.blogs.edit', blog.uuid || blog.id)" class="inline-flex items-center">
                <EditIcon />
                </Link>
              </td>
            </tr>
          </tbody>
        </table>


        <NoData :data="blogs" />
        <Pagination :meta="pagination.meta" :key="pagination.meta.current_page" />
      </div>
    </div>
  </AuthenticatedLayout>
</template>
