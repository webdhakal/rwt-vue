<script setup>
import AuthenticatedLayout from "@/Pages/Layouts/AuthenticatedLayout.vue";
import Pagination from "@/Components/Pagination.vue";
import NoData from "@/Components/Tables/NoData.vue";
import Input from "@/Components/Forms/Input.vue";
import Select from "@/Components/Forms/Select.vue";
import InputLabel from "@/Components/InputLabel.vue";
import Button from "@/Components/Button/Button.vue";
import ActionDropDown from "@/Components/Forms/ActionDropDown.vue";

import { useForm, router } from "@inertiajs/vue3";
import { ref, watch } from "vue";
import { usePagePayload } from "@/Composables/utils";
import { pickBy, throttle } from "lodash";
import { PhX, PhPencil, PhTrash, PhMagnifyingGlass, PhWallet, PhReceipt } from "@phosphor-icons/vue";
import { showAction } from "@/Components/Modals/showAction";
import moment from "moment";

const { data: usages, pagination, compact } = usePagePayload();

const Open = ref(false);
const updating = ref(null);

// Filters
const filters = ref({
  search: compact?.filters?.search ?? "",
  coupon_code: compact?.filters?.coupon_code ?? "",
  user_name: compact?.filters?.user_name ?? "",
});

// Throttled filter watch
watch(
  filters,
  throttle(() => {
    router.get(route("admin.coupon-usages.index"), pickBy(filters.value), {
      preserveState: true,
      preserveScroll: true,
      replace: true,
    });
  }, 500),
  { deep: true }
);

const resetFilters = () => {
  filters.value = { search: "", coupon_code: "", user_name: "" };
};

const form = useForm({
  coupon_id: "",
  user_id: "",
  order_id: "",
  discount_amount: "",
});

function reset() {
  form.reset();
  Open.value = false;
  updating.value = null;
}

function openCreate() {
  reset();
  Open.value = true;
}

function initUpdate(usage) {
  updating.value = usage;
  form.coupon_id = usage.coupon_id ?? "";
  form.user_id = usage.user_id ?? "";
  form.order_id = usage.order_id ?? "";
  form.discount_amount = usage.discount_amount ?? "";
  Open.value = true;
}

function submitForm() {
  if (updating.value) {
    form.patch(route("admin.coupon-usages.update", updating.value.id), {
      preserveScroll: true,
      onSuccess: () => {
        reset();
        router.reload({ only: ["usages", "pagination"] });
      },
    });
  } else {
    form.post(route("admin.coupon-usages.store"), {
      preserveScroll: true,
      onSuccess: () => {
        reset();
        router.reload({ only: ["usages", "pagination"] });
      },
    });
  }
}

async function confirmDelete(usage) {
  const userAction = await showAction(
    "Delete Coupon Usage",
    `You are deleting this coupon usage record for order #${usage?.order_id}, Are you sure?`
  );
  if (!userAction) return;

  router.delete(route("admin.coupon-usages.destroy", usage.id), {
    preserveScroll: true,
    preserveState: false,
    onSuccess: () => {
      router.reload({ only: ["usages", "pagination"] });
    },
  });
}

function formatDate(date) {
  return date ? moment(date).format("MMM DD, YYYY HH:mm") : "-";
}

function sort(field) {
  router.get(route("admin.coupon-usages.index"), {
    ...pickBy(filters.value),
    sort: field,
    direction: compact?.filters?.direction === "asc" ? "desc" : "asc",
  }, {
    preserveState: true,
    preserveScroll: true,
    replace: true,
  });
}
</script>

<template>
  <AuthenticatedLayout>

    <Head title="Coupon Usage" />

    <!-- Header -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-4 mb-4">
      <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
        <div class="flex items-center gap-3">
          <div>
            <h1 class="text-xl font-bold text-gray-900">Coupon Usage History</h1>
            <p class="text-sm text-gray-500 mt-1">Track and manage coupon usage records across all orders.</p>
          </div>
        </div>

        <!-- Top Actions -->
        <div class="flex flex-wrap items-center gap-3">
          <!-- Search -->
          <div class="relative flex-1">
            <PhMagnifyingGlass class="absolute left-3 top-1/2 transform -translate-y-1/2 w-4 h-4 text-gray-500" />
            <Input id="search" type="text" v-model="filters.search" placeholder="Search ..." class="pl-10 !mt-0" />
          </div>

          <!-- Coupon Code Filter -->
          <Input v-model="filters.coupon_code" placeholder="Filter by code" class="!mt-0 min-w-[150px]" />

          <!-- User Name Filter -->
          <Input v-model="filters.user_name" placeholder="Filter by user" class="!mt-0 min-w-[150px]" />

          <Button @click="openCreate" name="Add Usage" class="hover:opacity-80 text-nowrap text-center" />
        </div>
      </div>
    </div>

    <!-- Table -->
    <div class="border bg-white border-black/10 p-5 mb-6 rounded-md min-h-80">
      <div class="overflow-x-auto">
        <table class="table-hover whitespace-nowrap">
          <thead>
            <tr>
              <th>Order ID</th>
              <th><span>User</span></th>
              <th><span>Coupon Code</span></th>
              <th>Discount Amount</th>
              <th><span @click="sort('created_at')">Used At &duarr;</span></th>
              <th>Actions</th>
            </tr>
          </thead>

          <tbody>
            <tr v-for="usage in usages" :key="usage.id">
              <td>
                <div class="flex items-center gap-2">
                  <PhReceipt class="w-5 h-5 text-gray-400" />
                  <span class="font-mono font-semibold text-sm">
                    {{ usage.order_id ? "#" + usage.order_id : "N/A" }}
                  </span>
                </div>
              </td>

              <td>
                <div class="flex gap-1 items-center">
                  <div class="w-8 h-8 bg-gradient-to-br from-blue-400 to-indigo-600 rounded-full flex items-center justify-center text-white text-xs font-bold">
                    {{ usage.user?.name?.charAt(0)?.toUpperCase() ?? "U" }}
                  </div>
                  <div>
                    <div class="font-medium">{{ usage.user?.name ?? "Unknown" }}</div>
                    <div class="text-xs text-gray-500">{{ usage.user?.email ?? "-" }}</div>
                  </div>
                </div>
              </td>

              <td>
                <span class="font-mono font-semibold text-sm bg-gray-100 px-2 py-1 rounded border border-dashed border-gray-300">
                  {{ usage.coupon?.code ?? "N/A" }}
                </span>
                <div class="text-xs text-gray-500 mt-1" v-if="usage.coupon?.name">
                  {{ usage.coupon.name }}
                </div>
              </td>

              <td>
                <div class="flex items-center gap-2">
                  <PhWallet class="w-5 h-5 text-green-600" />
                  <span class="font-semibold text-green-600">
                    {{ $page.props.currency ?? "$" }}{{ parseFloat(usage.discount_amount).toFixed(2) }}
                  </span>
                </div>
              </td>

              <td class="whitespace-nowrap py-2">
                {{ formatDate(usage.created_at) }}
              </td>

              <td class="p-2 cursor-pointer">
                <ActionDropDown>
                  <div @click="initUpdate(usage)"
                    class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 cursor-pointer">
                    <PhPencil class="w-5 h-5 mr-2" /> Edit
                  </div>

                  <div @click="confirmDelete(usage)"
                    class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 cursor-pointer">
                    <PhTrash class="w-5 h-5 mr-2" /> Delete
                  </div>
                </ActionDropDown>
              </td>
            </tr>
          </tbody>
        </table>
        <NoData :data="usages" />
        <Pagination :meta="pagination.meta" :key="pagination.meta.current_page" />
      </div>
    </div>

    <!-- Create/Edit Modal -->
    <div v-if="Open" class="fixed inset-0 bg-black/60 z-[999] overflow-y-auto">
      <div class="flex items-start justify-center min-h-screen px-4">
        <div class="bg-white relative shadow-3xl border-0 p-0 rounded-lg overflow-hidden w-full max-w-lg my-8">
          <!-- Modal Header -->
          <div class="flex bg-white border-b border-black/10 items-center justify-between px-5 py-3">
            <h5 class="text-base font-semibold">{{ updating ? "Update Coupon Usage" : "Add Coupon Usage" }}</h5>
            <button type="button" class="text-black/40 hover:text-black" @click="reset()">
              <PhX class="w-5 h-5" />
            </button>
          </div>

          <!-- Modal Body -->
          <div class="px-8 py-5">
            <form @submit.prevent="submitForm" class="space-y-4">

              <!-- Coupon ID -->
              <div>
                <InputLabel>Coupon *</InputLabel>
                <Input v-model="form.coupon_id" :error="form.errors.coupon_id" 
                  type="number" placeholder="Enter coupon ID" required />
              </div>

              <!-- User ID -->
              <div>
                <InputLabel>User *</InputLabel>
                <Input v-model="form.user_id" :error="form.errors.user_id" 
                  type="number" placeholder="Enter user ID" required />
              </div>

              <!-- Order ID -->
              <div>
                <InputLabel>Order ID</InputLabel>
                <Input v-model="form.order_id" :error="form.errors.order_id" 
                  type="number" placeholder="Enter order ID (optional)" />
              </div>

              <!-- Discount Amount -->
              <div>
                <InputLabel>Discount Amount *</InputLabel>
                <Input v-model="form.discount_amount" :error="form.errors.discount_amount" 
                  type="number" step="0.01" min="0" placeholder="e.g., 50.00" required />
              </div>

              <!-- Form Actions -->
              <div class="flex justify-end items-center mt-8 gap-4">
                <Button type="button" @click="reset()" name="Close" class="!bg-gray-400" />
                <Button type="submit" :disabled="form.processing" 
                  :name="updating ? 'Update' : 'Create'" />
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </AuthenticatedLayout>
</template>
