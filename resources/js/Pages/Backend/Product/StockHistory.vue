<script setup>
import LinkButton from "@/Components/Button/LinkButton.vue";
import NoData from "@/Components/Tables/NoData.vue";
import Pagination from "@/Components/Pagination.vue";
import { Link } from "@inertiajs/vue3";

import moment from "moment";
import { PhMagnifyingGlass } from "@phosphor-icons/vue";
import { usePagePayload } from "@/Composables/utils";
import AuthenticatedLayout from "@/Pages/Layouts/AuthenticatedLayout.vue";
const props = defineProps({
  inventoryHistories: Object,
});

const { data: inventoryHistories, pagination, meta } = usePagePayload();

function getTotalStock() {
  if (!props.product?.product_variations?.length) {
    return props.product?.stock;
  }
  return props.product?.product_variations?.reduce((acc, child) => acc + child.stock, 0);
}
</script>

<template>
  <AuthenticatedLayout>

    <Head title="Stock Adjustment History" />
    <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-4 mb-4">
      <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
        <!-- Page Title -->
        <div class="flex items-center gap-3">
          <div>
            <h1 class="text-xl font-bold text-gray-900">
              Stock Level Histories
            </h1>
            <p class="text-sm text-gray-500 mt-1">
              Manage and track stock adjustments for your products.
            </p>
          </div>
        </div>

        <!-- Top Actions -->
        <div class="flex items-center gap-3">
          <!-- Search -->
          <LinkButton :href="route('admin.stock-levels.index')" class="primary-bg text-white" name="Stocks List">
          </LinkButton>

        </div>
      </div>
    </div>

    <div class="border bg-white border-black/10 p-5 rounded-md">
      <div class="flex items-center gap-3">
        <div>
          <img :src="product?.image ? product?.image?.image : product?.parent?.image?.image" :alt="product?.name"
            class="w-16 h-16 object-cover rounded-md" />
        </div>
        <div>
          <h3 class="text-lg font-semibold text-black">
            <!-- {{
              product.parent
                ? `${product?.parent?.name} (${product.name})`
                : `${product.name}`
            }} -->
          </h3>
          <p class="text-sm text-gray-500">Current Stock: {{ getTotalStock() }}</p>
        </div>
      </div>
    </div>
    <div class="border bg-white border-black/10 p-5 rounded-md">
      <div class="table-responsive">
        <table class="table-hover">
          <thead>
            <tr>
              <th>Adjust Type</th>
              <th>Variation</th>
              <th>Qty</th>
              <th>Remarks</th>
              <th>Created At</th>
              <th>Created By</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(history, index) in inventoryHistories" :key="index" :class="{
              'bg-red-100': history.adjust_type != 'purchase',
              'bg-green-100': history.adjust_type == 'purchase',
            }">
              <td>
                <span class="capitalize font-semibold">
                  <!-- {{ history.adjust_type }} -->
                </span>
              </td>
              <td>
                <span v-if="history.id != 'null'">
                  <Link prefetch :href="route('admin.stock-levels.index', history.product_id)"
                    title="View Stock History">
                    <!-- {{ history.product?.name }} -->
                  </Link>
                </span>
                <span v-else class="capitalize font-semibold">
                  <!-- {{ history.product?.name }} -->
                </span>
              </td>
              <td>
                <!-- {{ history.adjust_quantity }} -->
              </td>
              <td>
                <!-- {{ history.remarks ?? "" }} -->
              </td>
              <td>
                {{ history.created_at }}
                <small>({{ history.created_at }})</small>
              </td>
              <td>
                <!-- {{ history.user.name }} -->
              </td>
            </tr>
          </tbody>
        </table>
        <NoData :data="inventoryHistories" />
        <Pagination :meta="pagination.meta" :key="pagination.meta.current_page" />
      </div>
    </div>
  </AuthenticatedLayout>
</template>
