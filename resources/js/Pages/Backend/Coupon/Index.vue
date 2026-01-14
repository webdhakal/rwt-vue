<script setup>
import Pagination from "@/Components/Pagination.vue";
import AuthenticatedLayout from "@/Pages/Layouts/AuthenticatedLayout.vue";
import NoData from "@/Components/Tables/NoData.vue";
import Input from "@/Components/Forms/Input.vue";
import Select from "@/Components/Forms/Select.vue";
import InputLabel from "@/Components/InputLabel.vue";
import Button from "@/Components/Button/Button.vue";
import ActionDropDown from "@/Components/Forms/ActionDropDown.vue";

import { useForm, router } from "@inertiajs/vue3";
import { ref, computed, watch } from "vue";
import { pickBy, throttle } from "lodash";
import {
  PhX,
  PhPencil,
  PhTrash,
  PhCopy,
  PhMagnifyingGlass,
  PhTag,
  PhEye,
} from "@phosphor-icons/vue";
import { showAction } from "@/Components/Modals/showAction";
import moment from "moment";

const props = defineProps({
  page: Object,
});

const coupons = computed(() => props.page?.payload?.data ?? []);
const pagination = computed(() => props.page?.payload ?? {
  links: { first: null, last: null, prev: null, next: null },
  meta: {
    current_page: 1,
    from: null,
    to: null,
    last_page: 1,
    per_page: 15,
    total: 0,
    path: '',
    links: [],
  }
});
const compact = computed(() => props.page?.compact ?? { filters: {} });

const Open = ref(false);
const updating = ref(null);

// Filters
const filters = ref({
  search: compact?.filters?.search ?? "",
  status: compact?.filters?.status ?? "",
  type: compact?.filters?.type ?? "",
});

// Sort function
function sort(field) {
  router.get(
    route("admin.coupons.index"),
    {
      ...pickBy(filters.value),
      sort: field,
      direction: compact?.filters?.direction === "asc" ? "desc" : "asc",
    },
    {
      preserveState: true,
      preserveScroll: true,
      replace: true,
    }
  );
}

// Throttled filter watch
watch(
  filters,
  throttle(() => {
    router.get(route("admin.coupons.index"), pickBy(filters.value), {
      preserveState: true,
      preserveScroll: true,
      replace: true,
    });
  }, 500),
  { deep: true }
);

const resetFilters = () => {
  filters.value = { search: "", status: "", type: "" };
};

const form = useForm({
  name: "",
  code: "",
  description: "",
  type: "fixed",
  value: "",
  min_order_amount: "",
  max_discount_amount: "",
  usage_limit: "",
  usage_limit_per_user: "",
  starts_at: "",
  expires_at: "",
  is_active: true,
  first_order_only: false,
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

function initUpdate(coupon) {
  updating.value = coupon;
  form.name = coupon.name ?? "";
  form.code = coupon.code ?? "";
  form.description = coupon.description ?? "";
  form.type = coupon.type ?? "fixed";
  form.value = coupon.value ?? "";
  form.min_order_amount = coupon.min_order_amount ?? "";
  form.max_discount_amount = coupon.max_discount_amount ?? "";
  form.usage_limit = coupon.usage_limit ?? "";
  form.usage_limit_per_user = coupon.usage_limit_per_user ?? "";
  form.starts_at = coupon.starts_at
    ? moment(coupon.starts_at).format("YYYY-MM-DDTHH:mm")
    : "";
  form.expires_at = coupon.expires_at
    ? moment(coupon.expires_at).format("YYYY-MM-DDTHH:mm")
    : "";
  form.is_active = coupon.is_active ?? true;
  form.first_order_only = coupon.first_order_only ?? false;
  Open.value = true;
}

function submitForm() {
  if (updating.value) {
    form.patch(route("admin.coupons.update", updating.value.id), {
      preserveScroll: true,
      onSuccess: () => {
        reset();
        router.visit(route("admin.coupons.index"));
      },
    });
  } else {
    form.post(route("admin.coupons.store"), {
      preserveScroll: true,
      onSuccess: () => {
        reset();
        router.visit(route("admin.coupons.index"));
      },
    });
  }
}

async function confirmDelete(coupon) {
  const userAction = await showAction(
    "Delete Coupon",
    `You are deleting "${coupon?.code}", Are you sure?`
  );
  if (!userAction) return;

  router.delete(route("admin.coupons.destroy", coupon.id), {
    preserveScroll: true,
    preserveState: false,
    onSuccess: () => {
      router.reload({ only: ["coupons", "pagination"] });
    },
  });
}

async function generateCode() {
  try {
    const res = await axios.post(route("admin.coupons.generate-code"));
    console.log(res);

    form.code = res.data.payload.code;
  } catch (err) {
    console.error("Failed to generate code:", err);
  }
}

function copyCode(code) {
  navigator.clipboard.writeText(code);
}

function formatDate(date) {
  return date ? moment(date).format("MMM DD, YYYY") : "-";
}

function getStatusClass(coupon) {
  if (!coupon.is_active) return "bg-gray-500";
  if (coupon.expires_at && moment(coupon.expires_at).isBefore(moment()))
    return "bg-red-500";
  if (coupon.starts_at && moment(coupon.starts_at).isAfter(moment()))
    return "bg-yellow-500";
  return "bg-green-500";
}

function getStatusText(coupon) {
  if (!coupon.is_active) return "Inactive";
  if (coupon.expires_at && moment(coupon.expires_at).isBefore(moment())) return "Expired";
  if (coupon.starts_at && moment(coupon.starts_at).isAfter(moment())) return "Scheduled";
  return "Active";
}
</script>

<template>
  <AuthenticatedLayout>

    <Head title="Discount Coupons" />

    <!-- Header -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-4 mb-4">
      <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
        <div class="flex items-center gap-3">
          <div>
            <h1 class="text-xl font-bold text-gray-900">Discount Coupons</h1>
            <p class="text-sm text-gray-500 mt-1">
              Create, edit and manage discount coupons for your store.
            </p>
          </div>
        </div>

        <!-- Top Actions -->
        <div class="flex flex-wrap items-center gap-3">
          <!-- Search -->
          <div class="relative flex-1">
            <PhMagnifyingGlass class="absolute left-3 top-1/2 transform -translate-y-1/2 w-4 h-4 text-gray-500" />
            <Input id="search" type="text" v-model="filters.search" placeholder="Search ..." class="pl-10 !mt-0" />
          </div>

          <!-- Status Filter -->
          <Select v-model="filters.status" class="!mt-0">
            <option value="">All Status</option>
            <option value="active">Active</option>
            <option value="inactive">Inactive</option>
            <option value="expired">Expired</option>
          </Select>

          <!-- Type Filter -->
          <Select v-model="filters.type" class="!mt-0">
            <option value="">All Types</option>
            <option value="fixed">Fixed</option>
            <option value="percentage">Percentage</option>
          </Select>

          <Button @click="openCreate" name="New Coupon" class="hover:opacity-80 text-nowrap text-center" />
        </div>
      </div>
    </div>

    <!-- Table -->
    <div class="border bg-white border-black/10 p-5 mb-6 rounded-md min-h-80">
      <div class="overflow-x-auto">
        <table class="table-hover whitespace-nowrap">
          <thead>
            <tr>
              <th>Code</th>
              <th><span>Name</span></th>
              <th><span>Discount</span></th>
              <th>Usage</th>
              <th>Valid Period</th>
              <th><span @click="sort('is_active')">Status &duarr;</span></th>
              <th><span @click="sort('created_at')">Created &duarr;</span></th>
              <th>Actions</th>
            </tr>
          </thead>

          <tbody>
            <tr v-for="(coupon, index) in coupons" :key="coupon.id">
              <td class="text-xs">
                <span
                  class="font-mono font-semibold text-sm bg-gray-100 px-2 py-1 rounded border border-dashed border-gray-300">
                  {{ coupon.code }}
                </span>
              </td>

              <td>
                <div class="flex gap-2 items-center">
                  <div
                    class="w-10 h-10 bg-gradient-to-br from-purple-500 to-indigo-600 rounded-lg flex items-center justify-center">
                    <PhTag class="w-6 h-6 text-white" />
                  </div>
                  <div>
                    <div class="font-medium">{{ coupon.name }}</div>
                    <div class="text-xs text-gray-500" v-if="coupon.description">
                      {{ coupon.description }}
                    </div>
                  </div>
                </div>
              </td>

              <td>
                <div class="flex items-center gap-2">
                  <span v-if="coupon.type === 'percentage'"
                    class="rounded-full text-xs px-2 py-0.5 text-white primary-bg">
                    {{ coupon.value }}% OFF
                  </span>
                  <span v-else class="rounded-full text-xs px-2 py-0.5 text-white primary-bg">
                    {{ $page.props.currency ?? "$"
                    }}{{ parseFloat(coupon.value).toFixed(2) }}
                  </span>
                </div>
                <div class="text-xs text-gray-500 mt-1" v-if="coupon.min_order_amount">
                  Min: {{ $page.props.currency ?? "$"
                  }}{{ parseFloat(coupon.min_order_amount).toFixed(2) }}
                </div>
              </td>

              <td>
                <div class="text-sm">
                  <span class="font-medium">{{ coupon.times_used ?? 0 }}</span>
                  <span class="text-gray-500">/ {{ coupon.usage_limit ?? "∞" }}</span>
                </div>
                <div class="text-xs text-gray-500 mt-1" v-if="coupon.usage_limit_per_user">
                  {{ coupon.usage_limit_per_user }} per user
                </div>
              </td>

              <td>
                <div class="text-sm whitespace-nowrap">
                  <div v-if="coupon.starts_at || coupon.expires_at">
                    <div v-if="coupon.starts_at" class="text-gray-600">
                      From: {{ formatDate(coupon.starts_at) }}
                    </div>
                    <div v-if="coupon.expires_at" class="text-gray-600">
                      Until: {{ formatDate(coupon.expires_at) }}
                    </div>
                  </div>
                  <span v-else class="text-gray-400">No limit</span>
                </div>
              </td>

              <td>
                <span :class="getStatusClass(coupon)" class="rounded-full text-xs px-2 py-0.5 text-white">
                  {{ getStatusText(coupon) }}
                </span>
                <div v-if="coupon.first_order_only" class="text-xs text-orange-500 mt-1">
                  First order only
                </div>
              </td>

              <td class="whitespace-nowrap py-2">
                {{ coupon.created_at }}
              </td>

              <td class="p-2 cursor-pointer">
                <ActionDropDown>
                  <div @click="initUpdate(coupon)"
                    class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 cursor-pointer">
                    <PhPencil class="w-5 h-5 mr-2" /> Edit
                  </div>

                  <div @click="confirmDelete(coupon)"
                    class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 cursor-pointer">
                    <PhTrash class="w-5 h-5 mr-2" /> Delete
                  </div>
                </ActionDropDown>
              </td>
            </tr>
          </tbody>
        </table>
        <NoData :data="coupons" />
        <Pagination :meta="pagination.meta" :key="pagination.meta.current_page" />
      </div>
    </div>

    <!-- Create/Edit Modal -->
    <div v-if="Open" class="fixed inset-0 bg-black/60 z-[999] overflow-y-auto">
      <div class="flex items-start justify-center min-h-screen px-4">
        <div class="bg-white relative shadow-3xl border-0 p-0 rounded-lg overflow-hidden w-full max-w-2xl my-8">
          <!-- Modal Header -->
          <div class="flex bg-white border-b border-black/10 items-center justify-between px-5 py-3">
            <h5 class="text-base font-semibold">
              {{ updating ? "Update Coupon" : "Create Coupon" }}
            </h5>
            <button type="button" class="text-black/40 hover:text-black" @click="reset()">
              <PhX class="w-5 h-5" />
            </button>
          </div>

          <!-- Modal Body -->
          <div class="px-8 py-5">
            <form @submit.prevent="submitForm" class="space-y-5">
              <!-- Basic Info -->
              <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                  <InputLabel>Coupon Name *</InputLabel>
                  <Input v-model="form.name" :error="form.errors.name" placeholder="e.g., Summer Sale" required />
                </div>

                <div>
                  <InputLabel>Coupon Code *</InputLabel>
                  <div class="flex gap-2">
                    <Input v-model="form.code" :error="form.errors.code" placeholder="e.g., SUMMER20"
                      class="flex-1 uppercase" required />
                    <Button type="button" @click="generateCode" name="Generate" class="!bg-gray-600 text-sm" />
                  </div>
                </div>
              </div>

              <div>
                <InputLabel>Description</InputLabel>
                <Input v-model="form.description" :error="form.errors.description"
                  placeholder="Brief description of the coupon" />
              </div>

              <!-- Discount Type & Value -->
              <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                  <InputLabel>Discount Type *</InputLabel>
                  <Select v-model="form.type" :error="form.errors.type" required>
                    <option value="fixed">Fixed Amount ($)</option>
                    <option value="percentage">Percentage (%)</option>
                  </Select>
                </div>

                <div>
                  <InputLabel>Discount Value *</InputLabel>
                  <Input v-model="form.value" :error="form.errors.value" type="number" step="0.01" min="0"
                    :placeholder="form.type === 'percentage' ? 'e.g., 20' : 'e.g., 10.00'" required />
                </div>

                <div v-if="form.type === 'percentage'">
                  <InputLabel>Max Discount Amount</InputLabel>
                  <Input v-model="form.max_discount_amount" :error="form.errors.max_discount_amount" type="number"
                    step="0.01" min="0" placeholder="e.g., 50.00" />
                </div>
              </div>

              <!-- Restrictions -->
              <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                  <InputLabel>Min Order Amount</InputLabel>
                  <Input v-model="form.min_order_amount" :error="form.errors.min_order_amount" type="number" step="0.01"
                    min="0" placeholder="e.g., 100.00" />
                </div>

                <div>
                  <InputLabel>Total Usage Limit</InputLabel>
                  <Input v-model="form.usage_limit" :error="form.errors.usage_limit" type="number" min="0"
                    placeholder="Unlimited if empty" />
                </div>

                <div>
                  <InputLabel>Usage Limit Per User</InputLabel>
                  <Input v-model="form.usage_limit_per_user" :error="form.errors.usage_limit_per_user" type="number"
                    min="0" placeholder="Unlimited if empty" />
                </div>
              </div>

              <!-- Dates -->
              <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                  <InputLabel>Starts At</InputLabel>
                  <Input v-model="form.starts_at" :error="form.errors.starts_at" type="datetime-local" />
                </div>

                <div>
                  <InputLabel>Expires At</InputLabel>
                  <Input v-model="form.expires_at" :error="form.errors.expires_at" type="datetime-local" />
                </div>
              </div>

              <!-- Options -->
              <div class="flex flex-wrap gap-6 pt-2">
                <label class="flex items-center gap-2 cursor-pointer">
                  <input type="checkbox" v-model="form.is_active"
                    class="form-checkbox h-5 w-5 text-indigo-600 border-gray-300 rounded" />
                  <span class="text-sm text-gray-700">Active</span>
                </label>

                <label class="flex items-center gap-2 cursor-pointer">
                  <input type="checkbox" v-model="form.first_order_only"
                    class="form-checkbox h-5 w-5 text-indigo-600 border-gray-300 rounded" />
                  <span class="text-sm text-gray-700">First Order Only</span>
                </label>
              </div>

              <!-- Form Actions -->
              <div class="flex justify-end items-center mt-8 gap-4">
                <Button type="button" @click="reset()" name="Close" class="!bg-gray-400" />
                <Button type="submit" :disabled="form.processing" :name="updating ? 'Update' : 'Create'" />
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </AuthenticatedLayout>
</template>

<style scoped>
.fade-enter-active,
.fade-leave-active {
  transition: opacity 0.2s ease;
}

.fade-enter-from,
.fade-leave-to {
  opacity: 0;
}
</style>
