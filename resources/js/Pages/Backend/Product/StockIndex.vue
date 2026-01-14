<script setup>
import Input from "@/Components/Forms/Input.vue";
import { Link, useForm, router } from "@inertiajs/vue3";
import NoData from "@/Components/Tables/NoData.vue";
import { PhX, PhPencilLine, PhMagnifyingGlass } from "@phosphor-icons/vue";
import { computed, ref, watch } from "vue";
import Pagination from "@/Components/Pagination.vue";
import Button from "@/Components/Button/Button.vue";
import Select from "@/Components/Forms/Select.vue";
import AuthenticatedLayout from "@/Pages/Layouts/AuthenticatedLayout.vue";
import { usePagePayload } from "@/Composables/utils";
import { pickBy, throttle } from "lodash";

const { data: inventoryProducts, pagination, compact } = usePagePayload();
const filters = ref({
  search: compact?.filters?.search ?? "",
  status: compact?.filters?.status ?? "",
  category: compact?.filters?.category ?? "",
});

const Open = ref(false);
let modal_inventory = [];

const form = useForm({
  acquired_stocks: [],
});

function openModal(product) {
  Open.value = true;
  modal_inventory.name = product.name;

  form.acquired_stocks = product.inventories.map((inventory) => {
    return {
      product_id: product.id,
      variant_id: inventory.variant.id,
      name: inventory.variant.name,
      stock: inventory.variant.stock,
      is_backorder: inventory.variant.is_backorder,
      status: inventory.variant.status == 1,
      stockType: "purchase",
      new_stock: 0,
    };
  });
}

function reset() {
  form.errors = {};
  form.reset();
  modal_inventory = [];
  Open.value = false;
}

function getStatusColor(status) {
  return {
    published: "border border-green-500 bg-green-500/10 text-green-700",
    draft: "border border-gray-300 bg-gray-100 text-gray-600",
  }[status];
}

function submitForm() {
  form
    .transform((data) => ({
      ...data,
    }))
    .post(route("admin.variants.bulk-update"), {
      forceFormData: true,
      preserveScroll: true,
      preserveState: false,
      onSuccess: () => {
        reset();
      },
    });
}

const classes = computed(() => {
  return Open
    ? "fixed inset-0 bg-black/60 z-[999] hidden overflow-y-auto !block"
    : "fixed inset-0 bg-black/60 z-[999] hidden overflow-y-auto";
});

const totalStock = computed(() => {
  return form.acquired_stocks.reduce((acc, cur) => {
    if (cur.stockType == "purchase") {
      return Number(acc) + (Number(cur.stock) + Number(cur.new_stock));
    } else {
      return Number(acc) + (Number(cur.stock) - Number(cur.new_stock));
    }
  }, 0);
});

// Throttled watch to update URL
watch(
  filters,
  throttle(() => {
    router.get(route("admin.stock-levels.index"), pickBy(filters.value), {
      preserveState: true,
      preserveScroll: true,
      replace: true,
    });
  }, 500),
  { deep: true }
);
</script>

<template>
  <AuthenticatedLayout>
    <Head title="Stock Levels Adjustment" />
    <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-4 mb-4">
      <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
        <!-- Page Title -->
        <div class="flex items-center gap-3">
          <div>
            <h1 class="text-xl font-bold text-gray-900">Stock Adjustment</h1>
            <p class="text-sm text-gray-500 mt-1">
              Manage and adjust stock levels for your inventories.
            </p>
          </div>
        </div>

        <!-- Top Actions -->
        <div class="flex flex-wrap items-center gap-3">
          <!-- Search -->
          <div class="relative flex-1">
            <PhMagnifyingGlass
              class="absolute left-3 top-1/2 transform -translate-y-1/2 w-4 h-4 text-gray-500"
            />
            <Input
              id="search"
              type="text"
              v-model="filters.search"
              placeholder="Search ..."
              class="pl-10 !mt-0"
            />
          </div>
        </div>
      </div>
    </div>

    <div v-if="Open" :class="classes">
      <div class="flex items-start justify-center min-h-screen px-4">
        <div
          class="bg-white relative shadow-3xl border-0 p-0 rounded-lg overflow-hidden w-full max-w-4xl my-8"
        >
          <div
            class="flex bg-white border-b border-black/10 items-center justify-between px-5 py-3"
          >
            <h5 class="font-semibold text-lg">
              Stock Update: #{{ modal_inventory.name }}
            </h5>
            <button type="button" class="text-black/40 hover:text-black" @click="reset()">
              <ph-x class="w-5 h-5" :size="32" />
            </button>
          </div>
          <div class="p-5">
            <form @submit.prevent="submitForm" method="POST">
              <div class="table-responsive w-full">
                <table class="table-auto border">
                  <thead>
                    <tr class="bg-black/10">
                      <th>Variant</th>
                      <th>Enabled</th>
                      <th>Available Stock</th>
                      <th>Adjust Type</th>
                      <th>Value</th>
                      <th>New Stock</th>

                      <th>Backorder?</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr v-for="(variant, index) in form.acquired_stocks" :key="index">
                      <td>
                        {{ variant.name }}
                      </td>
                      <td>
                        <input
                          type="checkbox"
                          v-model="variant.status"
                          class="form-checkbox h-5 w-5 primary-text border border-gray-300 rounded"
                        />
                      </td>
                      <td>
                        {{ variant.stock }}
                      </td>
                      <td>
                        <Select
                          id="stock_type"
                          v-model="variant.stockType"
                          type="text"
                          class="min-w-[115px]"
                        >
                          <option value="purchase">Purchase</option>
                          <option value="external_sale">External Sale</option>
                          <option value="damage">Damage</option>
                          <option value="lost">Lost</option>
                        </Select>
                      </td>
                      <td>
                        <Input
                          v-model="variant.new_stock"
                          min="0"
                          type="number"
                          class="min-w-[50px] max-w-[100px]"
                        />
                      </td>
                      <td>
                        {{
                          variant.stockType == "purchase"
                            ? Number(variant.stock) + Number(variant.new_stock)
                            : Number(variant.stock) - Number(variant.new_stock)
                        }}
                      </td>

                      <td>
                        <input
                          type="checkbox"
                          v-model="variant.is_backorder"
                          class="form-checkbox h-5 w-5 primary-text border border-gray-300 rounded"
                        />
                      </td>
                    </tr>
                    <tr class="border bg-black/10 font-bold">
                      <td colspan="6">Grand Total Stock</td>
                      <td>{{ totalStock }}</td>
                    </tr>
                  </tbody>
                </table>
              </div>
              <div>
                <div
                  v-for="error in Object.values(form.errors)"
                  class="form-error mt-1 text-red"
                >
                  {{ error }}
                </div>
              </div>

              <div class="flex justify-end items-center mt-8 gap-4">
                <Button
                  type="button"
                  @click="reset()"
                  name="Discard"
                  class="!bg-gray-400"
                />
                <Button type="submit" :disabled="form.processing" name="Update" />
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>

    <div class="border bg-white border-black/10 mb-8 p-5 rounded-md">
      <div class="overflow-x-auto">
        <table class="table-hover whitespace-nowrap">
          <thead>
            <tr>
              <th>Sku</th>
              <th>
                <span>Inventory Name </span>
              </th>
              <th>
                <span title="Total Remaining Stock">Stock</span>
              </th>
              <th>
                <span>Price</span>
              </th>

              <th>
                <span>Sold Count</span>
              </th>

              <th></th>
            </tr>
          </thead>
          <tbody>
            <tr
              v-for="product in inventoryProducts"
              :key="product.id"
              :class="product.stock_count < 10 ? 'bg-red-50' : ''"
            >
              <td>{{ product?.sku }}</td>

              <td class="flex gap-2 place-items-center">
                <img
                  class="size-12 object-contain"
                  v-if="product.files"
                  :src="product.files[0].url"
                  alt="product"
                />

                <span
                  v-else
                  class="size-12 flex items-center justify-center rounded bg-gray-100 text-sm font-semibold text-gray-800"
                >
                  {{ product?.initials }}
                </span>

                <Link
                  prefetch
                  :href="route('admin.stock-levels.show', product.id)"
                  title="View product details"
                  class="text-gray-800 hover:text-blue-500"
                >
                  {{ product.name ?? "" }}
                </Link>
              </td>

              <td>{{ product.stock_count ?? "-" }}</td>

              <!-- <td class="text-center">
                <span v-if="product?.has_variant"
                  class="rounded-full text-xs p-2 primary-bg text-white opacity-80">
                  {{ product.variant_count }}</span>

                <span v-else class="rounded-full text-xs px-2 py-0.5 bg-black text-white opacity-80">No Variant</span>
              </td> -->

              <td>
                {{ $page.props.currency }}
                {{ product?.price_range ?? product?.price ?? "-" }}
              </td>

              <td>
                <span>{{ product.sold_count }}</span>
              </td>

              <td class="p-2">
                <div class="flex items-center justify-center space-x-2">
                  <button
                    @click="openModal(product)"
                    type="button"
                    title="Change Stock"
                    class="btn px-2 text-black primary-bg-hover hover:text-white"
                  >
                    <ph-pencil-line class="w-5 h-5" :size="32" />
                  </button>

                  <Link
                    prefetch
                    :href="route('admin.stock-histories.index', product.id)"
                    title="View Stock History"
                    class="btn px-2 text-gray-700 primary-bg-hover hover:text-white"
                  >
                    View History
                  </Link>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
        <NoData :data="inventories" />
        <Pagination :meta="pagination.meta" :key="pagination.meta.current_page" />
      </div>
    </div>
  </AuthenticatedLayout>
</template>
