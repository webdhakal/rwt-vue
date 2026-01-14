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
import { PhMagnifyingGlass, PhX } from "@phosphor-icons/vue";
import Button from "@/Components/Button/Button.vue";
import { showAction } from "@/Components/Modals/showAction";

const props = defineProps({
  shippings: {
    type: Object,
    required: true,
  },
  compact: {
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
const {data:shippings, pagination, compact} = usePagePayload()

// const localProducts = ref(props.products);
const form = useForm({
  state_id: "",
  charge: ""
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
    tmp.push(element.name);
  });
  return tmp;
}

function initUpdate(shipping) {
  Open.value     = true;
  updating.value = shipping;
  form.state_id  = shipping.state.id;
  form.charge    = shipping.charge;
}

function submitForm() {
  if (updating.value != null) {
    form.patch(route("admin.shipping-charges.update", updating.value.id), {
      onSuccess: reset,
    });
  } else {
    form.post(route("admin.shipping-charges.store"), {
      onSuccess: reset,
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

// function saveCategoryProducts() {
//   selectedProductForm.put(route("categories.assign.product"), {
//     onSuccess: (e) => {
//       OpenProduct.value = false;
//       selectedProductForm.reset();
//     },
//   });
// }

async function confirmDelete(category) {
  const userAction = await showAction(
    "Delete Shipping Charge",
    `You are deleting "${category?.name}", Are you sure?`
  );
  if (userAction) {
    router.delete(route("admin.shipping-charges.destroy", category.id), {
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
import Select from "@/Components/Forms/Select.vue";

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
//         this.$inertia.get(route("categories"), pickBy(this.params), {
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

    <Head title="Product Categories" />

    <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-4 mb-4">
      <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
        <!-- Page Title -->
        <div class="flex items-center gap-3">
          <div>
            <h1 class="text-xl font-bold text-gray-900">
              Shipping Charge Management
            </h1>
            <p class="text-sm text-gray-500 mt-1">
              Manage and organize your charge for delivery and orders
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

          <Button @click="Open = !Open" name="Create New" class="hover:opacity-80 text-nowrap text-center"></Button>

        </div>
      </div>
    </div>
    
    <div v-if="Open" :class="classes">
      <div class="flex items-start justify-center min-h-screen px-4">
        <div class="bg-white relative shadow-3xl border-0 p-0 rounded-lg overflow-hidden w-full max-w-lg my-8">
          <div class="flex bg-white border-b border-black/10 items-center justify-between px-5 py-3">
            <h5 class="font-semibold text-lg">
              {{ updating != null ? "Update Shipping" : "Create Shipping" }}
            </h5>
            <button class="text-black/40 hover:text-black" type="button" @click="reset()">
              <ph-x :size="32" class="w-5 h-5" />
            </button>
          </div>
          <div class="p-5">
            <form method="POST" @submit.prevent="submitForm">
              <div class="text-sm text-black space-y-4">
                <div class="mt-1">
                    <InputLabel>States</InputLabel>
                   <Select
                    id="state_id"
                    v-model="form.state_id"
                    :error="form.errors.state_id"
                    required
                  >
                    <option disabled value="">Select State</option>
                    <option
                      v-for="state in compact.defaultStatesOptions"
                      :key="state.value"
                      :value="String(state.value)"
                    >
                      {{ state.label }}
                    </option>
                  </Select>
                </div>
                
                <div class="mt-1">
                  <InputLabel>Shipping Charge</InputLabel>
                  <Input id="charge" inputmode="numeric" v-model="form.charge" :error="form.errors.charge" placeholder="Enter shipping charge"
                    required type="number" min="0"></Input>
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
          <!-- <form method="POST" @submit.prevent="saveCategoryProducts">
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
          </form> -->
        </div>
      </div>
    </div>

    <div class="border bg-white border-black/10 p-5 rounded-md">
      <div class="table-responsive">
        <table class="table-hover">
          <thead>
            <tr>
              <th>SN.</th>
              <th><span @click="sort('name')">State Name</span></th>
              <th><span @click="sort('parent_id')">Shipping Charge &duarr;</span></th>
              <th><span @click="sort('created_at')">Created Date &duarr;</span></th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(shipping, index) in shippings" :key="index">
              <td>{{ index + 1 }}</td>
              <td class="flex gap-1 items-center">
                <img :alt="shipping.name" v-if="shipping.image_url" :src="shipping.image_url" class="w-6 h-6" />
                <div v-else class="w-6 h-6 border bg-gray-200 flex items-center justify-center rounded">
                  {{ shipping.initials ?? "" }}
                </div>
                {{ shipping.state.name }}
              </td>
              <td>
                <span>{{ shipping.charge }}</span>
              </td>
              <td>
                <span>{{ shipping.created_at }}</span>
              </td>
              <td class="p-2">
                <div class="flex items-center justify-center space-x-2">
                  <span @click="initUpdate(shipping)">
                    <EditIcon />
                  </span>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
        <NoData :data="shippings" />
        <Pagination :meta="pagination.meta" :key="pagination.meta.current_page" />
      </div>
    </div>
  </AuthenticatedLayout>
</template>
