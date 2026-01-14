<script setup>
import Pagination from "@/Components/Pagination.vue";
import EditIcon from "@/Components/Icon/EditIcon.vue";
import DeleteIcon from "@/Components/Icon/DeleteIcon.vue";
import { router, useForm } from "@inertiajs/vue3";

import { computed, ref, watch } from "vue";
import TagInput from "@/Components/TagInput.vue";
import Input from "@/Components/Forms/Input.vue";
import NoData from "@/Components/Tables/NoData.vue";
import InputLabel from "@/Components/InputLabel.vue";
import {
  PhBasket,
  PhMagnifyingGlass,
  PhSuitcase,
  PhX,
  PhCaretDown,
} from "@phosphor-icons/vue";
import Button from "@/Components/Button/Button.vue";
import { showAction } from "@/Components/Modals/showAction";
import SeoMetaForm from "@/Components/Meta/SeoMetaForm.vue";

const props = defineProps({
  categories: {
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
const { data: categories, pagination, compact } = usePagePayload();

const filters = ref({
  search: compact?.filters?.search ?? "",
  status: compact?.filters?.status ?? "",
  category: compact?.filters?.category ?? "",
});

const subCategoryOptions = computed(() =>
  compact.value?.subCategories?.map((cat) => ({ label: cat.name, value: cat.id }))
);

// const localProducts = ref(props.products);
const form = useForm({
  name: "",
  slug: "",
  is_parent: false,
  parent_id: "",
  subCategories: [],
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
const selectedCategory = ref(null);

function reset() {
  form.reset();
  Open.value = false;
  updating.value = null;
}

function getSubCats(child) {
  let tmp = [];
  child.forEach((element) => {
    tmp.push(element.id);
  });
  return tmp;
}

function initUpdate(category) {
  Open.value = true;
  updating.value = category;
  form.name = category.name;
  form.slug = category.slug;
  form.parent_id = category.parent_id;
  form.is_parent = category.is_parent;
  form.files = category.files;
  form.subCategories = getSubCats(category.children);
  form.status = category.status == 1;

  // Load SEO data
  form.seo.title = category.meta?.title || "";
  form.seo.keywords = category.meta?.keywords || "";
  form.seo.description = category.meta?.description || "";
  form.seo.robots = category.meta?.robots || "";
  form.seo.structured_data = category.meta?.structured_data || null;
}

function deleteData(category) {
  if (!confirm(`Are you sure you want to delete ${category.name}?`)) return;

  router.delete(route("admin.categories.destroy", category.id), {
    preserveScroll: true,
    preserveState: false,
    onSuccess: () => {
      router.reload({ only: ["categories", "pagination"] });
    },
  });
}

function submitForm() {
  if (updating.value !== null) {
    // UPDATE
    form
      .transform((data) => ({
        ...data,
        _method: "PATCH", // ⬅ REQUIRED for FormData PATCH
      }))
      .post(route("admin.categories.update", updating.value.id), {
        forceFormData: true,
        preserveScroll: true,
        preserveState: false,
        onSuccess: () => {
          reset();
          router.reload({ only: ["categories", "pagination"] });
        },
      });
  } else {
    // CREATE
    form.post(route("admin.categories.store"), {
      forceFormData: true,
      preserveScroll: true,
      preserveState: false,
      onSuccess: () => {
        reset();
        router.reload({ only: ["categories", "pagination"] });
      },
    });
  }
}

function getProductIdsByCatId($cat_id) {
  return props.products
    .filter((pd) => pd.categories.some((sub) => sub.id == $cat_id))
    .map((pd) => pd.id);
}

function productSelect(category) {
  OpenProduct.value = true;
  selectedCategory.value = category;
  selectedProductForm.cat_id = category.id;
  selectedProductForm.product_ids = getProductIdsByCatId(category.id);
}

const selectedProductForm = useForm({
  cat_id: "",
  product_ids: [],
});

function saveCategoryProducts() {
  selectedProductForm.put(route("admin.products.update", selectedCategory.value.id), {
    onSuccess: (e) => {
      OpenProduct.value = false;
      selectedProductForm.reset();
    },
  });
}

async function confirmDelete(category) {
  const userAction = await showAction(
    "Delete Category",
    `You are deleting "${category?.name}", Are you sure?`
  );
  if (!userAction) return;

  router.delete(route("admin.categories.destroy", category.id), {
    preserveScroll: true,
    preserveState: false,
    onSuccess: () => {
      reset();
      router.reload({ only: ["categories", "pagination"] });
    },
  });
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

// generate slug from name
watch(
  () => [form.sku, form.name],
  (value) => {
    form.slug = trim(`${form.name}`)
      .toLowerCase()
      .replace(/ /g, "-")
      .replace(/[^\w-]+/g, "");
  }
);

watch(
  filters,
  throttle(() => {
    router.get(route("admin.categories.index"), pickBy(filters.value), {
      preserveState: true,
      preserveScroll: true,
      replace: true,
    });
  }, 500),
  { deep: true }
);
</script>
<script>
import { pickBy, throttle, trim, camelCase } from "lodash";
import AuthenticatedLayout from "@/Pages/Layouts/AuthenticatedLayout.vue";
import { usePagePayload } from "@/Composables/utils";
import ActionDropDown from "@/Components/Forms/ActionDropDown.vue";
import MultiSelect from "@/Components/MultiSelect.vue";
import ImageUpload from "@/Components/ImageUpload.vue";

export default {
  // data() {
  //   return {
  //     params: {
  //       search: this.filters.search,
  //       field: this.filters.field,
  //       direction: this.filters.direction,
  //     },
  //   };
  // },
  // methods: {
  //   sort(field) {
  //     this.params.field = field;
  //     this.params.direction = this.params.direction === "asc" ? "desc" : "asc";
  //   },
  // },
  // watch: {
  //   params: {
  //     deep: true,
  //     handler: throttle(function () {
  //       this.$inertia.get(route("admin.categories.index"), pickBy(this.params), {
  //         replace: true,
  //         preserveState: true,
  //       });
  //     }, 500),
  //   },
  // },
};
</script>

<template>
  <AuthenticatedLayout>

    <Head title="Product Categories" />

    <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-4 mb-4">
      <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
        <!-- Page Title -->
        <div class="flex items-center gap-3">
          <div>
            <h1 class="text-xl font-bold text-gray-900">Product Categories</h1>
            <p class="text-sm text-gray-500 mt-1">
              Manage and organize your product categories.
            </p>
          </div>
        </div>

        <!-- Top Actions -->
        <div class="flex flex-wrap items-center gap-3">
          <!-- Search -->
          <div class="relative flex-1">
            <PhMagnifyingGlass class="absolute left-3 top-1/2 transform -translate-y-1/2 w-4 h-4 text-gray-500" />
            <Input id="search" v-model="filters.search" type="text" placeholder="Search ..." class="pl-10 !mt-0" />
          </div>

          <Button @click="Open = !Open" name="Create New" class="hover:opacity-80 text-nowrap text-center"></Button>
        </div>
      </div>
    </div>

    <div v-if="Open" :class="classes">
      <div class="flex items-start justify-center min-h-screen px-4">
        <div class="bg-white relative shadow-3xl border-0 p-0 rounded-lg overflow-hidden w-full max-w-lg my-8">
          <div class="flex bg-white border-b border-black/10 items-center justify-between px-5 py-3">
            <h5 class="font-semibold text-lg">
              {{ updating != null ? "Update Category" : "Create Category" }}
            </h5>
            <button class="text-black/40 hover:text-black" type="button" @click="reset()">
              <ph-x :size="32" class="w-5 h-5" />
            </button>
          </div>
          <div class="p-5">
            <form @submit.prevent="submitForm" class="space-y-4">
              <div class="text-sm text-black">
                <div class="mt-1">
                  <InputLabel>Category Name</InputLabel>
                  <Input id="name" v-model="form.name" :error="form.errors.name" placeholder="Enter Categories Name"
                    required type="text"></Input>
                </div>
                <div class="mt-1">
                  <InputLabel>Category Slug</InputLabel>
                  <Input id="slug" v-model="form.slug" :error="form.errors.slug" placeholder="Enter Categories Slug"
                    required type="text"></Input>
                </div>

                <div class="mt-1">
                  <InputLabel class="mb-2">Image</InputLabel>
                  <ImageUpload v-model="form.files" />
                </div>

                <div class="mt-6">
                  <InputLabel>Sub Categories</InputLabel>
                  <div>
                    <!-- <TagInput v-model="form.subCategories" /> -->

                    <MultiSelect v-model="form.subCategories" :options="subCategoryOptions"
                      :options-max-height="'20rem'" :modal-max-width="'30rem'" placeholder="Choose sub categories"
                      modal-title="Pick Your Sub Categories" />
                  </div>
                  <div v-if="form.errors.subCategories" class="form-error mt-1 text-red-600">
                    {{ form.errors.subCategories }}
                  </div>
                </div>

                <div class="flex gap-4">
                  <div class="mt-6 flex">
                    <input type="checkbox" v-model="form.is_parent"
                      class="ml-2 form-checkbox h-5 w-5 primary-text border border-gray-300 rounded" />
                    <InputLabel>Parent Category</InputLabel>
                  </div>

                  <div class="mt-6 flex">
                    <input type="checkbox" v-model="form.status"
                      class="ml-2 form-checkbox h-5 w-5 primary-text border border-gray-300 rounded" />
                    <InputLabel>Status</InputLabel>
                  </div>
                </div>

                <!-- SEO Section -->
                <div class="mt-6 border-t pt-4">
                  <button type="button" @click="showSeoSection = !showSeoSection"
                    class="w-full flex items-center justify-between text-left mb-3">
                    <span class="font-semibold text-gray-900">SEO Meta Information</span>
                    <PhCaretDown :class="{ 'rotate-180': showSeoSection }"
                      class="w-5 h-5 text-gray-500 transition-transform" />
                  </button>

                  <div v-show="showSeoSection">
                    <SeoMetaForm v-model="form.seo" :errors="form.errors" />
                  </div>
                </div>
              </div>

              <div class="flex justify-end items-center mt-8 gap-4">
                <Button type="button" @click="reset()" name="Discard" class="!bg-gray-300" />

                <Button :disabled="form.processing" type="submit" :name="updating != null ? 'Update' : 'Create'">
                </Button>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>

    <div v-if="OpenProduct" :class="classes">
      <div class="flex items-start justify-center min-h-screen px-4">
        <div class="bg-white relative shadow-3xl border-0 p-0 rounded-lg overflow-hidden w-full max-w-lg my-8">
          <div class="flex bg-white border-b border-black/10 items-center justify-between px-5 py-3">
            <h5 class="font-semibold text-lg">Bulk Product Assign</h5>
            <button class="text-black/40 hover:text-black" type="button" @click="OpenProduct = !OpenProduct">
              <ph-x :size="32" class="w-5 h-5" />
            </button>
          </div>
          <div class="px-8 pt-4">
            Assign products for "<b>{{ selectedCategory.name }} </b>"
          </div>
          <div class="w-full px-8 py-4">
            <input id="search"
              class="py-1.5 mx-auto w-full text-black border border-gray-200 rounded-lg placeholder:text-black/50 focus:border-indigo-500 focus:ring-0 focus:shadow-none;"
              placeholder="Search" type="text" @input="searchProduct" />
          </div>
          <form method="POST" @submit.prevent="saveCategoryProducts">
            <div class="overflow-y-auto w-100 overflow-x-hidden h-[400px]">
              <div v-for="(product, index) in localProducts" :key="index" class="px-8 py-4">
                <div class="flex gap-2">
                  <input v-model="selectedProductForm.product_ids" :value="product.id" type="checkbox"
                    class="form-checkbox h-5 w-5 primary-text border border-gray-300 rounded" />
                  <img class="h-6 object-cover" :alt="product.name"
                    :src="route('product.image', product.image?.name ?? 'product.jpg')" />
                  {{ product.name }}
                </div>
              </div>
            </div>
            <div class="flex justify-end items-center mt-8 gap-4 m-8">
              <Button type="button" @click="OpenProduct = !OpenProduct" name="Discard" class="!bg-gray-400" />
              <Button :disabled="selectedProductForm.processing" type="submit" name="Save Changes" />
            </div>
          </form>
        </div>
      </div>
    </div>

    <div class="border bg-white border-black/10 p-5 rounded-md">
      <div class="table-responsive">
        <table class="table-hover">
          <thead class="bg-gray-50">
            <tr class="text-left text-sm font-semibold text-gray-700">
              <th class="px-3 py-3 cursor-pointer select-none" @click="sort('name')">
                Categories
              </th>

              <th class="px-3 py-3 cursor-pointer select-none" @click="sort('parent_id')">
                Child Categories
              </th>

              <th class="px-3 py-3 w-24 cursor-pointer select-none" @click="sort('status')">
                Status
              </th>

              <th class="px-3 py-3 w-28 text-center">Actions</th>
            </tr>
          </thead>

          <tbody>
            <tr v-for="(category, index) in categories" :key="category.id" class="hover:bg-gray-50 transition">
              <!-- Category -->
              <td class="px-3 py-2">
                <!-- {{ category.parent.id }} -->
                <div class="flex items-center gap-2">
                  <img v-if="category.files?.url" :src="category.files.url" :alt="category.name"
                    class="w-7 h-7 rounded object-cover" />

                  <div v-else
                    class="w-7 h-7 rounded bg-gray-200 flex items-center justify-center text-xs font-medium text-gray-600">
                    {{ category.initials }}
                  </div>

                  <span class="font-medium text-gray-800 truncate">
                    {{ category.name }}
                  </span>
                </div>
              </td>

              <!-- Child Categories -->
              <td class="px-3 py-2">
                <div class="flex flex-wrap gap-1">
                  <span v-for="child in category.children" :key="child.id"
                    class="inline-flex items-center rounded-md bg-indigo-100 px-2 py-0.5 text-xs font-medium text-indigo-700">
                    {{ child.name }}
                  </span>

                  <span v-if="!category.children?.length"
                    class="inline-flex items-center rounded-md bg-gray-100 px-2 py-0.5 text-xs font-medium text-gray-500">
                    No Sub Category
                  </span>
                </div>
              </td>

              <!-- Status -->
              <td class="px-3 py-2">
                <span :class="category.status === 1 ? statusActive : statusInactive">
                  {{ category.status ? "Active" : "Inactive" }}
                </span>
              </td>

              <td class="p-2">
                <div class="flex items-center justify-center space-x-2">
                  <ActionDropDown>
                    <div title="Edit" @click="initUpdate(category)"
                      class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                      <PhPencil class="w-5 h-5 mr-2" /> Edit
                    </div>

                    <div title="Delete" @click="deleteData(category)"
                      class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                      <PhTrash class="w-5 h-5 mr-2" /> Delete
                    </div>

                    <div title="Bulk assign" @click="productSelect(category)"
                      class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                      <PhBasket class="w-5 h-5 mr-2" /> Bulk assign
                    </div>
                  </ActionDropDown>
                </div>
              </td>
            </tr>
          </tbody>
        </table>

        <NoData :data="categories" />
        <Pagination :meta="pagination.meta" :key="pagination.meta.current_page" />
      </div>
    </div>
  </AuthenticatedLayout>
</template>
