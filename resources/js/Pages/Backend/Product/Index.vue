<script setup>
import LinkButton from "@/Components/Button/LinkButton.vue";
import Pagination from "@/Components/Pagination.vue";
import { Link, useForm, router } from "@inertiajs/vue3";
import NoData from "@/Components/Tables/NoData.vue";
import ActionDropDown from "@/Components/Forms/ActionDropDown.vue";
import Input from "@/Components/Forms/Input.vue";
import Select from "@/Components/Forms/Select.vue";
import Button from "@/Components/Button/Button.vue";
import moment from "moment";
import { ref, computed, watch } from "vue";
import {
  PhEye,
  PhLink,
  PhPencil,
  PhBarcode,
  PhX,
  PhCircleNotch,
  PhShoppingCart,
  PhFunnel,
  PhCaretDown,
  PhChats,
  PhMagnifyingGlass,
  PhPlus,
  PhTrash,
  PhDownload,
  PhDownloadSimple,
} from "@phosphor-icons/vue";

import { pickBy, throttle } from "lodash";
import DeleteIcon from "@/Components/Icon/DeleteIcon.vue";
import EditIcon from "@/Components/Icon/EditIcon.vue";
import EyeIcon from "@/Components/Icon/EyeIcon.vue";
import AuthenticatedLayout from "@/Pages/Layouts/AuthenticatedLayout.vue";
import { usePagePayload, getImageUrl } from "@/Composables/utils";
import CopyText from "@/Components/CopyText.vue";

const { data: products, pagination, compact } = usePagePayload();

const updating = ref(false);
const Open = ref(false);
const OpenProduct = ref(false);

console.log(products);

// REACTIVE FILTERS PART START
// Reactive filters
const filters = ref({
  search: compact?.filters?.search ?? "",
  status: compact?.filters?.status ?? "",
  category: compact?.filters?.category ?? "",
});

// Mobile filter toggle
const showFilters = ref(false);

// Unique categories
// const categories = computed(() => {
//   const cats = new Set();
//   products.value.forEach((p) => {
//     p.categories?.forEach((c) => cats.add(c.name));
//   });
//   return Array.from(cats).sort();
// });

// Throttled watch to update URL
watch(
  filters,
  throttle(() => {
    router.get(route("admin.products.index"), pickBy(filters.value), {
      preserveState: true,
      preserveScroll: true,
      replace: true,
    });
  }, 500),
  { deep: true }
);

// Reset filters
const resetFilters = () => {
  filters.value = { search: "", status: "", category: "" };
};
// REACTIVE FILTERS PART ENDS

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
//         this.$inertia.get(route("product"), pickBy(this.params), {
//           replace: true,
//           preserveState: true,
//         });
//       }, 500),
//     },
//   },
//   components: { DeleteIcon, EditIcon, EyeIcon },
// };

// CSV EXPORT USING JOB SCHEDULED RUNNING
const exportFileName = ref(null);
let pollInterval = null;

const startExport = async () => {
  try {
    const res = await axios.post(route("admin.products.export"));
    exportFileName.value = res.data.file_name;

    // Start polling
    pollInterval = setInterval(async () => {
      try {
        const statusRes = await axios.get(route("admin.products.export.check"), {
          params: { file_name: exportFileName.value },
        });

        if (statusRes.data.ready && statusRes.data.url) {
          clearInterval(pollInterval);

          // Trigger download immediately
          const link = document.createElement("a");
          link.href = statusRes.data.url;
          link.download = exportFileName.value + ".csv"; // force filename
          document.body.appendChild(link);
          link.click();
          link.remove();

          // Reset
          exportFileName.value = null;
        }
      } catch (err) {
        console.error("Polling error:", err);
      }
    }, 2000); // check every 2 seconds
  } catch (err) {
    console.error("Export failed:", err);
    alert("Export failed.");
  }
};
// CSV LOGIC ENDS

const loading = ref(false);
const form = useForm({
  printData: [],
  parent: null,
});

const OpenQuickOrder = ref(false);
const QuickLinkCopied = ref(false);
const quickOrderForm = useForm({
  lang: "en",
  qty: 1,
  product: null,
});

const quickOrderUrl = computed(() =>
  route("checkout.instantorder", {
    slug: quickOrderForm.product.slug,
    qty: quickOrderForm.qty,
    lang: quickOrderForm.lang,
  })
);
const copyQuickOrderLink = async () => {
  try {
    await navigator.clipboard.writeText(quickOrderUrl.value);
    QuickLinkCopied.value = true;
    setTimeout(() => (QuickLinkCopied.value = false), 2000);
  } catch (err) {
    console.error("Failed to copy:", err);
  }
};

function openQuickOrder(product) {
  quickOrderForm.product = product;
  OpenQuickOrder.value = true;
}

function resetQuickOrder() {
  OpenQuickOrder.value = false;
  quickOrderForm.reset();
}

const printCount = computed(() => {
  return form.printData.filter((item) => item.checked).length;
});

function openBarcodePrintDialog(product) {
  loading.value = true;
  form.parent = product;
  axios
    // .get(route("admin.products.show.json"), {
    //   params: {
    //     id: product.id,
    //   },
    // })
    .then((response) => {
      if (response.data) {
        form.printData = [];
        form.printData =
          response.data.product_variations?.length > 0
            ? response.data.product_variations.map((variation) => ({
              id: variation.id,
              sku: variation.sku,
              name: variation.name,
              price: variation.sell_price,
              stock: variation.stock,
              checked: false,
            }))
            : [
              {
                id: response.data.id,
                sku: response.data.sku,
                name: response.data.name,
                price: response.data.sell_price,
                stock: response.data.stock,
                checked: true,
              },
            ];
        Open.value = true;
      }
    })
    .catch((error) => {
      console.error("Error fetching product details:", error);
    })
    .finally(() => {
      loading.value = false;
    });
}

function reset() {
  form.printData = [];
  Open.value = false;
  loading.value = false;
}

const classes = computed(() => {
  return Open ? "!block" : "";
});

function deleteData(product) {
  if (!confirm(`Are you sure you want to delete ${product.name ?? product.email}?`))
    return;
  router.delete(route("admin.products.destroy", product.id), {
    preserveScroll: true,
    preserveState: false,
    onSuccess: () => {
      reset();
      router.reload({ only: ["products", "pagination"] });
    },
  });
}

function printLabel() {
  const selectedItems = form.printData.filter((item) => item.checked);
  if (selectedItems.length > 0) {
    const params = new URLSearchParams();
    selectedItems.forEach((item) => {
      params.append("items[]", item.id);
      params.append("stocks[]", item.stock);
    });
    window.open(route("product.labels.print") + "?" + params.toString(), "_blank");
    Open.value = false;
  } else {
    alert("Please select at least one item to print.");
  }
}
</script>

<template>
  <AuthenticatedLayout>

    <Head title="All Products" />

    <!-- Header with ONLY search + filters -->
    <!-- <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-4 mb-4">
      <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4">
        <div>
          <h1 class="text-xl font-bold text-gray-900">All Products</h1>
          <p class="text-sm text-gray-500 mt-1">Manage your products here.</p>
        </div>

        <div class="flex items-center gap-3">
          <div class="relative">
            <PhMagnifyingGlass class="absolute left-3 top-1/2 -translate-y-1/2 w-5 h-5 text-gray-500" />
            <Input v-model="filters.search" type="text" placeholder="Search products..." class="pl-10 w-64 !mt-0" />
          </div>

          <Button @click="showFilters = !showFilters" class="lg:hidden flex items-center gap-2">
            <PhFunnel class="w-5 h-5" />
            Filters
          </Button>
        </div>
      </div>

      <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4"
        :class="{ 'hidden lg:grid': !showFilters, 'grid': showFilters }">
        <Select v-model="filters.status" placeholder="All Statuses" class="!mt-0">
          <option value="">All Statuses</option>
          <option value="published">Published</option>
          <option value="draft">Draft</option>
        </Select>

        <Select v-model="filters.category" placeholder="All Categories" class="!mt-0">
          <option value="">All Categories</option>
          <option v-for="cat in categories" :key="cat" :value="cat">
            {{ cat }}
          </option>
        </Select>

        <div class="flex items-center gap-3 col-span-1 sm:col-span-2 lg:col-span-2 justify-end">
          <span v-if="filters.search || filters.status || filters.category" class="text-sm text-gray-600">
            Active filters
          </span>
          <Button v-if="filters.search || filters.status || filters.category" @click="resetFilters"
            class="text-sm !py-1.5" variant="secondary">
            Clear filters
          </Button>
        </div>
      </div>
    </div> -->

    <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-4 mb-4">
      <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
        <div class="flex items-center gap-3">
          <div>
            <h1 class="text-xl font-bold text-gray-900">All Products</h1>
            <p class="text-sm text-gray-500 mt-1">Manage your products here.</p>
          </div>
        </div>

        <!-- Top Actions -->
        <div class="flex flex-wrap items-center gap-3">
          <div class="relative flex-1">
            <PhMagnifyingGlass class="absolute left-3 top-1/2 transform -translate-y-1/2 w-4 h-4 text-gray-500" />
            <Input id="search" type="text" v-model="filters.search" placeholder="Search ..." class="pl-10 !mt-0" />
          </div>

          <LinkButton @click="startExport" :disabled="!!exportFileName" name="Export CSV"
            class="hover:opacity-80 text-nowrap text-center !bg-transparent !outline !outline-black !text-black" />

          <LinkButton :href="route('admin.products.create')" name="New Product"
            class="hover:opacity-80 text-nowrap text-center">
          </LinkButton>
        </div>
      </div>
    </div>

    <div v-if="Open" :class="classes" class="fixed inset-0 bg-black/60 z-[999] hidden overflow-y-auto">
      <div class="flex items-start justify-center min-h-screen px-4">
        <div class="bg-white relative shadow-3xl border-0 p-0 rounded-lg overflow-hidden w-full max-w-lg my-8">
          <div class="flex bg-white border-b border-black/10 items-center justify-between px-5 py-3">
            <h5 class="text-base">Print Barcode</h5>
            <button type="button" class="text-black/40 hover:text-black" @click="reset()">
              <PhX class="w-5 h-5" :size="32" />
            </button>
          </div>
          <div class="px-8 py-5">
            <form @submit.prevent="printLabel" method="POST">
              <div class="border-b pb-3">
                <div class="text-lg font-semibold pb-3">{{ form.parent.name }}</div>
                <div class="flex items-center justify-between">
                  <div class="flex items-center gap-2 mt-2">
                    <input id="all" type="checkbox" @change="
                      form.printData.forEach(
                        (item) => (item.checked = $event.target.checked)
                      )
                      "
                      class="form-checkbox h-5 w-5 primary-text border border-gray-300 rounded disabled:cursor-not-allowed" />
                    <label for="all" class="text-sm text-gray-700 inline-block w-full cursor-pointer">
                      Select All</label>
                  </div>
                  <p class="pr-4">Print copies</p>
                </div>
              </div>
              <table class="table responsive text-left">
                <thead>
                  <tr>
                    <th></th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="(item, index) in form.printData" :key="item.id">
                    <td class="flex items-center gap-2">
                      <input :id="item.id" type="checkbox" v-model="item.checked"
                        class="form-checkbox h-5 w-5 primary-text border border-gray-300 rounded disabled:cursor-not-allowed" />
                      <label :for="item.id" class="text-sm text-gray-700 inline-block w-full cursor-pointer">{{ item.sku
                        }} {{ item.name }}</label>
                      <Input :disabled="!item.checked" min="1" type="number" :isSpin="true" v-model="item.stock"
                        class="w-20 ml-2 !py-1 disabled:bg-gray-100 disabled:text-gray-400" placeholder="0" />
                    </td>
                    <td></td>
                  </tr>
                </tbody>
              </table>
              <div class="flex justify-end items-center mt-8 gap-4">
                <Button type="button" @click="reset()" name="Close" class="!bg-gray-400" />
                <Button type="submit" :disabled="form.processing || !printCount">
                  {{ printCount ? "Print" : "Select Item" }}
                  <span v-if="printCount">( {{ printCount }} )</span>
                </Button>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>

    <div v-if="OpenQuickOrder" class="fixed inset-0 bg-black/60 z-[999] overflow-y-auto">
      <div class="flex items-start justify-center min-h-screen px-4">
        <div class="bg-white relative shadow-3xl border-0 p-0 rounded-lg overflow-hidden w-full max-w-lg my-8">
          <div class="flex bg-white border-b border-black/10 items-center justify-between px-5 py-3">
            <h5 class="text-base">Quick Purchase Link</h5>
            <button type="button" class="text-black/40 hover:text-black" @click="resetQuickOrder()">
              <PhX class="w-5 h-5" :size="32" />
            </button>
          </div>

          <div class="px-8 pt-2 pb-4">
            <div class="mb-4">
              <p class="text-base text-gray-700 font-semibold">
                {{ quickOrderForm.product.name }} - {{ $page.props.currency }}
                {{ quickOrderForm.product.price_range }}
              </p>
            </div>
            <div class="flex items-center gap-8 justify-center">
              <div class="flex items-center">
                <p class="text-sm text-gray-700 inline-block w-full cursor-pointer">
                  Language:
                </p>
                <Select min="1" v-model="quickOrderForm.lang"
                  class="w-20 !mt-0 ml-2 !py-1 disabled:bg-gray-100 disabled:text-gray-400" placeholder="1">
                  <option value="en">English</option>
                  <option value="ne">नेपाली</option>
                </Select>
              </div>
              <div class="flex items-center">
                <p class="text-sm text-gray-700 inline-block w-full cursor-pointer">
                  Qty:
                </p>
                <Input min="1" type="number" :isSpin="true" v-model="quickOrderForm.qty"
                  class="w-20 ml-2 !py-1 !mt-0 disabled:bg-gray-100 disabled:text-gray-400" placeholder="0" />
              </div>
            </div>
            <div class="mt-4">
              <div class="flex items-center gap-2 bg-gray-50 border border-gray-200 rounded-md p-2">
                <p class="flex-1 bg-transparent text-sm text-gray-800 break-all select-all">
                  {{ quickOrderUrl }}
                </p>
              </div>
            </div>

            <div class="flex justify-end items-center mt-8 gap-4">
              <Button @click="copyQuickOrderLink">
                {{ QuickLinkCopied ? "Copied!" : "Copy Link" }}
              </Button>
              <a target="_blank" :href="quickOrderUrl" class="btn primary-bg text-white hover:opacity-80 !bg-gray-400">
                Open Link
              </a>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- loading with spinner -->
    <div v-if="loading" class="fixed inset-0 bg-black/50 z-[999] flex items-center justify-center">
      <div class="animate-spin size-12 text-gray-100">
        <PhCircleNotch class="size-12" />
      </div>
    </div>

    <div class="border bg-white border-black/10 p-5 mb-6 rounded-md min-h-80">
      <div class="overflow-x-auto">
        <table class="table-hover whitespace-nowrap">
          <thead>
            <tr>
              <th>SKU</th>
              <th>
                <span>Name</span>
              </th>
              <th>
                <span>Code</span>
              </th>
              <th>
                <span>Price </span>
              </th>
              <th>Variations</th>
              <th>Stocks</th>
              <th>Categories</th>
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
            <tr v-for="(product, index) in products" :key="product.id">
              <td class="text-xs">
                <CopyText :text="product.sku" v-if="product.sku">
                  {{ product.sku }}
                </CopyText>
                <span v-else></span>
              </td>
              <td>
                <div class="flex gap-1 items-center">
                  <img class="w-10 h-10 object-contain" v-if="product.files && product.files.length > 0"
                    :src="product.files[0].url || product.files[0].original_url" :alt="product.name" />
                  <span v-else class="w-10 h-10 bg-gray-300 flex justify-center items-center capitalize text-gray-500">
                    {{ product.initials }}
                  </span>
                  {{ product.name ?? "" }}
                </div>
              </td>
              <td>
                <CopyText :text="product.code">
                  #{{ product.code }}
                </CopyText>
              </td>
              <td>
                {{ $page.props.currency }} {{ product.price_range ?? product.price }}
              </td>
              <td>
                <span class="rounded-full text-xs px-2 py-0.5 text-white opacity-80" :class="{
                  'bg-black': product.has_variant == 0,
                  'primary-bg ': product.has_variant != 0,
                }">{{ product.variant_count || "No" }} Varients</span>
              </td>
              <td>{{ product.stock }}</td>
              <td>
                <div class="flex flex-wrap gap-1">
                  <span v-for="(category, index) in product.categories" :key="index"
                    class="px-2 py-0.5 text-xs rounded bg-gray-300 text-gray-700">
                    {{ category.name }}
                  </span>

                  <span v-if="!product.categories?.length">-</span>
                </div>
              </td>

              <td>
                <span class="rounded-full text-xs px-2 py-0.5 text-white bg-black" :class="{
                  'bg-lightred': product.status === 'Inactive',
                  'bg-green-500': product.status === 'Active',
                }">{{ product.status }}</span>
              </td>
              <td class="whitespace-nowrap py-2">
                {{ product.created_at }}
              </td>
              <td class="p-2 cursor-pointer">
                <ActionDropDown>
                  <Link prefetch :href="route('admin.products.show', product.id)"
                    class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                    <PhEye class="w-5 h-5 mr-2" /> View
                  </Link>

                  <Link prefetch :href="route('admin.products.edit', product.id)"
                    class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                    <PhPencil class="w-5 h-5 mr-2" /> Edit
                  </Link>

                  <div title="Delete" @click="deleteData(product)"
                    class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                    <PhTrash class="w-5 h-5 mr-2" /> Delete
                  </div>

                  <!-- <div @click="openBarcodePrintDialog(product)"
                    class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 cursor-pointer">
                    <PhBarcode class="w-5 h-5 mr-2" /> Print Barcode
                  </div>

                  <a target="_blank" href="route('frontend.admin.products.show', product.slug)"
                    class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                    <PhLink class="w-5 h-5 mr-2" /> Product Details
                  </a>
                  <div @click="openQuickOrder(product)"
                    class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 cursor-pointer">
                    <PhShoppingCart class="w-5 h-5 mr-2" /> Quick Purchase Link
                  </div> -->
                </ActionDropDown>
              </td>
            </tr>
          </tbody>
        </table>
        <NoData :data="products" />
        <Pagination :meta="pagination.meta" :key="pagination.meta.current_page" />
      </div>
    </div>
  </AuthenticatedLayout>
</template>
