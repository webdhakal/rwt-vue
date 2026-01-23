<script setup>
import InputLabel from "@/Components/InputLabel.vue";
import Input from "@/Components/Forms/Input.vue";
import NoData from "@/Components/Tables/NoData.vue";
import Pagination from "@/Components/Pagination.vue";
import { watch, computed, ref, nextTick } from "vue";
import { Link, useForm, router, usePage } from "@inertiajs/vue3";
import {
  PhEye,
  PhInfo,
  PhPencil,
  PhTrash,
  PhX,
  PhMagnifyingGlass,
  PhFunnel,
  PhCaretDown,
} from "@phosphor-icons/vue";
import Button from "@/Components/Button/Button.vue";
import moment from "moment";
import ActionDropDown from "@/Components/Forms/ActionDropDown.vue";
import { showAction } from "@/Components/Modals/showAction";

import { pickBy, throttle } from "lodash";
import LinkButton from "@/Components/Button/LinkButton.vue";
import { usePagePayload } from "@/Composables/utils";
import AuthenticatedLayout from "@/Pages/Layouts/AuthenticatedLayout.vue";
import EditIcon from "@/Components/Icon/EditIcon.vue";
import { route } from "ziggy-js";
import DeleteIcon from "@/Components/Icon/DeleteIcon.vue";
import EyeIcon from "@/Components/Icon/EyeIcon.vue";
import OrderDetailAccordion from "@/Components/OrderDetailAccordion.vue";
import SignaturePad from "@/Components/SignaturePad.vue";
import CopyText from "@/Components/CopyText.vue";

const isSuperAdmin = usePage().props.auth.role === "superadmin";
const isManager = usePage().props.auth.role === "manager";
const isDeliveryMan = usePage().props.auth.role === "delivery_man";
const { data: orders, pagination, compact } = usePagePayload();
const filters = ref({
  search: compact.value?.filters?.search ?? "",
  status: compact.value?.filters?.status ?? "",
  delivery_method: compact.value?.filters?.delivery_method ?? "",
  period: compact.value?.filters?.period ?? "",
});

function dataURLtoFile(dataurl, filename) {
  const arr = dataurl.split(",");
  const mime = arr[0].match(/:(.*?);/)[1];
  const bstr = atob(arr[1]);
  let n = bstr.length;
  const u8arr = new Uint8Array(n);

  while (n--) {
    u8arr[n] = bstr.charCodeAt(n);
  }

  return new File([u8arr], filename, { type: mime });
}

const form = useForm({
  status: "",
  assign_to: "",
  label_ids: [],
  selectAll: false,
  ref: "",
});

const deliveryForm = useForm({
  order_id: "",
  delivery_method: "",
  photos: [],
  signature: null,
  recipient_name: "",
  remarks: "",
});

const updating = ref(null);
const Open = ref(false);
const OpenDelivery = ref(false);
const OpenDeliveryCompletion = ref(false);
const deliveryCompletionOrder = ref(null);
const deliveryMethod = ref(""); // "offline" or "inperson"
const deliveryPhotos = ref([]);
const deliverySignature = ref(null);
const deliveryRemarks = ref("");
const deliveryRecipientName = ref("");
const cameraInputRef = ref(null);
const photoInputRef = ref(null);
const completionLoading = ref(false);

function reset(clear = false) {
  Open.value = false;
  if (clear) {
    form.label_ids = [];
    form.selectAll = false;
  }
}

function resetDelivery(clear = false) {
  OpenDelivery.value = false;

  if (!form.label_ids.length) {
    assignDeliveryForm.reset();
  }
  if (clear) {
    form.label_ids = [];
    form.selectAll = false;
  }
}

function openDeliveryCompletionModal(order) {
  deliveryCompletionOrder.value = order;
  deliveryMethod.value = "";
  deliveryPhotos.value = [];
  deliverySignature.value = null;
  deliveryRemarks.value = "";
  deliveryRecipientName.value = "";
  OpenDeliveryCompletion.value = true;
}

function closeDeliveryCompletionModal() {
  OpenDeliveryCompletion.value = false;
  deliveryCompletionOrder.value = null;
  deliveryMethod.value = "";
  deliveryPhotos.value = [];
  deliverySignature.value = null;
  deliveryRemarks.value = "";
  deliveryRecipientName.value = "";
}

function triggerCameraInput() {
  cameraInputRef.value?.click();
}

function triggerPhotoInput() {
  photoInputRef.value?.click();
}

function handlePhotoCapture(event) {
  const files = event.target.files;
  if (files) {
    for (let file of files) {
      const reader = new FileReader();
      reader.onload = (e) => {
        deliveryPhotos.value.push({
          file: file,
          preview: e.target.result,
          type: "photo",
        });
      };
      reader.readAsDataURL(file);
    }
  }
  // Reset input
  if (photoInputRef.value) {
    photoInputRef.value.value = "";
  }
  if (cameraInputRef.value) {
    cameraInputRef.value.value = "";
  }
}

function removePhoto(index) {
  deliveryPhotos.value.splice(index, 1);
}

function handleSignature(signatureData) {
  deliverySignature.value = signatureData;
}

function clearSignature() {
  deliverySignature.value = null;
}

async function submitDeliveryCompletion() {
  if (!deliveryMethod.value) {
    showAction("Validation Error", "Please select a delivery method.", true);
    return;
  }

  if (deliveryMethod.value === "inperson" && !deliveryRecipientName.value) {
    showAction(
      "Validation Error",
      "Please enter the recipient name for in-person delivery.",
      true
    );
    return;
  }

  if (deliveryMethod.value === "inperson" && !deliverySignature.value) {
    showAction(
      "Validation Error",
      "Please capture a signature for in-person delivery.",
      true
    );
    return;
  }

  if (deliveryMethod.value === "offline" && deliveryPhotos.value.length === 0) {
    showAction(
      "Validation Error",
      "Please upload at least one photo for offline delivery.",
      true
    );
    return;
  }

  completionLoading.value = true;

  try {
    deliveryForm.order_id = deliveryCompletionOrder.value.id;
    deliveryForm.delivery_method = deliveryMethod.value;
    deliveryForm.remarks = deliveryRemarks.value;
    if (deliveryMethod.value === "inperson") {
      deliveryForm.recipient_name = deliveryRecipientName.value;
      deliveryForm.signature = dataURLtoFile(deliverySignature.value, "signature.png");
    } else if (deliveryMethod.value === "offline") {
      deliveryPhotos.value.forEach((photo, index) => {
        deliveryForm.photos.push(photo.file);
      });
    }

    deliveryForm.post(route("admin.orders.complete-delivery", deliveryForm.order_id), {
      preserveScroll: true,
      onSuccess: () => {
        closeDeliveryCompletionModal();
        showAction("Success", "Delivery completed successfully!", true);
      },
      onError: (errors) => {
        showAction("Error", "Failed to complete delivery. Please try again.", true);
      },
    });
  } finally {
    completionLoading.value = false;
  }
}

function initUpdate(order) {
  Open.value = true;
  updating.value = order;
  form.assign_to = order.delivery_man?.id || "";
  form.status = order.status;
  form.ref = order;
}

function openDialog(data = null) {
  Open.value = true;

  if (!data) {
    form.reset();
    form.type = selectedType.value = "user";
    return;
  }

  // copy known fields from data into form
  form.id = data.id ?? "";
  form.type = data.type ?? "user";
  selectedType.value = form.type;

  // copy dynamically present keys
  Object.keys(form).forEach((k) => {
    if (data[k] !== undefined) form[k] = data[k];
  });
}

function submitForm() {
  if (updating.value != null) {
    form.patch(route("admin.orders.update", updating.value.id), {
      onSuccess: () => {
        reset();
        router.reload({ only: ["orders", "pagination"] });
      },
    });
  } else {
    form.post(route("admin.orders.store"), {
      onSuccess: () => {
        reset();
        router.reload({ only: ["orders", "pagination"] });
      },
    });
  }
}

function clearSelection() {
  form.label_ids = [];
  form.selectAll = false;
}

function clearFilters() {
  filters.value = {
    search: "",
    status: "",
    delivery_method: "",
    period: "",
  };
}

const changeStatusForm = useForm({
  status_id: "",
  orders: [],
});

const assignDeliveryForm = useForm({
  logistic_id: "",
  delivery_by: "",
  branch_name: "",
  use_rider: false,
  branches: [],
  orders: [],
});

function openChangeStatus() {
  if (changeStatusForm.orders.length == 0) {
    showAction(
      "No Order selected",
      "Please select at least one order to change their order status.",
      true
    );
    return;
  }
  Open.value = true;
}

function openAssignDelivery(order = null) {
  if (order) {
    assignDeliveryForm.orders = [{ id: order.id }];
    assignDeliveryForm.use_rider = order.logistic_id ? false : props.riders?.length > 0;
    assignDeliveryForm.delivery_by = order.logistic_id ? "" : order.delivery_by;
    assignDeliveryForm.logistic_id = order.logistic_id ?? "";
    assignDeliveryForm.branch_name = order.logistic_id
      ? isNaN(order?.branch_name)
        ? order?.branch_name
        : parseInt(order?.branch_name)
      : "";
    if (!assignDeliveryForm.use_rider) {
      loadBranches();
    }
  }
  if (assignDeliveryForm.orders.length == 0) {
    showAction(
      "No Order selected",
      "Please select at least one order to assign delivery partner.",
      true
    );
    return;
  }
  OpenDelivery.value = true;
}

function openOrderDetails(id) {
  router.get(route("orders.details", id));
}

function loadBranches() {
  if (assignDeliveryForm.logistic_id) {
    let logistic = props.logistics.find(
      (logistic) => logistic.id == assignDeliveryForm.logistic_id
    );
    if (logistic) {
      assignDeliveryForm.branches =
        (logistic.manage_logistic
          ? logistic?.manage_logistic
          : logistic
        )?.attributes?.branches?.map((branch) => {
          return { id: branch?.id ?? branch, name: branch?.name ?? branch };
        }) ?? [];
      return;
    }
  }
}

const changeStatus = () => {
  changeStatusForm.post(route("orders.status.store"), {
    preserveScroll: true,
    onSuccess: () => {
      reset(true);
    },
  });
};

const assignDelivery = () => {
  assignDeliveryForm
    .transform((data) => {
      const { branches, ...rest } = data;
      return rest;
    })
    .post(route("orders.assign.delivery"), {
      preserveScroll: true,
      onSuccess: () => {
        resetDelivery(true);
      },
    });
};

function confirmDelete(order) {
  let result = prompt(
    "Type 'yes' to confirm delete order #" +
      order.id +
      " from: " +
      order?.customer?.name ?? "Unknown"
  );

  if (result) {
    router.delete(route("order.destroy", order.id), {
      preserveState: true,
      data: {
        result: result,
      },
    });
  }
}

const ordersIds = computed(() => {
  let ids = props.orders.data.map((order) => order.id);
  form.selectAll = ids.every((id) => form.label_ids.includes(id));
  return [ids, 0];
});

function selectAll() {
  let ids = ordersIds.value[0] ?? [];
  form.selectAll = !form.selectAll;
  if (form.selectAll) {
    form.label_ids = [...new Set([...form.label_ids, ...ids])];
  } else {
    form.label_ids = form.label_ids.filter((id) => !ids.includes(id));
  }
}

watch(
  () => form.label_ids,
  () => {
    if (form.label_ids.length) {
      changeStatusForm.orders = form.label_ids.map((order) => {
        return { id: order };
      });
      assignDeliveryForm.orders = changeStatusForm.orders;
    } else {
      changeStatusForm.orders = [];
      assignDeliveryForm.orders = [];
    }
  },
  {
    immediate: true,
  }
);

function toTitleCase(str) {
  return str
    .split(" ")
    .map((word) => word.charAt(0).toUpperCase() + word.slice(1).toLowerCase())
    .join(" ");
}

function branchName(order) {
  let branchname = "";
  if (
    (isNaN(order.branch_name) && order.branch_name.length != 36) ||
    order.branch_name == null
  ) {
    branchname = order.branch_name;
  } else {
    let logistic = props.logistics.find(
      (logistic) => logistic.user_id == order.delivery_by
    );
    if (logistic) {
      let branches = (logistic?.manage_logistic ?? logistic)?.attributes?.branches ?? [];
      branchname =
        branches.find((branch) => branch.id == order.branch_name)["name"] ?? "UNKNOWN";
    }
  }
  return branchname;
}

function statusClass(status) {
  return (
    {
      pending: "border border-lightred bg-lightred/10 text-lightred",
      active: "border border-green-500 bg-green-500/10 text-green-700",
      inactive: "border border-gray-300 bg-gray-100 text-gray-600",
    }[status] || "border border-gray-300 bg-gray-100 text-gray-600"
  );
}

const expandedOrderId = ref(null);

function toggleExpand(orderId) {
  if (expandedOrderId.value === orderId) {
    expandedOrderId.value = null;
    return;
  }

  expandedOrderId.value = orderId;

  nextTick(() => {
    setTimeout(() => {
      const el = document.getElementById(`order-details-${orderId}`);
      el?.scrollIntoView({ behavior: "smooth", block: "center" });
    }, 100); // tiny delay ensures animation starts first
  });
}

// Throttled watch to update URL
watch(
  filters,
  throttle(() => {
    router.get(route("admin.orders.index"), pickBy(filters.value), {
      preserveState: true,
      preserveScroll: true,
      replace: true,
    });
  }, 500),
  { deep: true }
);

let wsChannel = null;
let source = "order";

// onMounted(() => {
//   wsChannel = Echo.private(`update.${usePage().props.key}${source}`).listen(
//     "UpdateData",
//     () => {
//       router.reload({
//         only: ["orders", "filters", "selected_status", "range_status", "store_id"],
//       });
//     }
//   );
// });

// onBeforeUnmount(() => {
//   if (wsChannel) {
//     wsChannel.stopListening("UpdateData");
//     Echo.leave(`update.${usePage().props.key}${source}`);
//   }
// });
</script>

<template>
  <AuthenticatedLayout>
    <Head title="All Orders" />

    <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-4 mb-4">
      <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
        <!-- Page Title -->
        <div class="flex items-center gap-3">
          <div>
            <h1 class="text-xl font-bold text-gray-900">All Orders</h1>
            <p class="text-sm text-gray-500 mt-1">Manage and organize your orders.</p>
          </div>
        </div>

        <!-- Top Actions -->
        <div class="flex flex-wrap items-center gap-3">
          <!-- <Button @click="Open = !Open" name="Create New" class="hover:opacity-80 text-nowrap text-center"></Button> -->
        </div>
      </div>
    </div>

    <!-- Filters Section -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-4 mb-4">
      <div class="flex flex-wrap items-center gap-3 justify-between">
        <div class="flex items-center gap-3">
          <!-- Date Filter -->
          <select
            v-model="filters.period"
            class="px-6 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
          >
            <option value="">All Time</option>
            <option value="today">Today</option>
            <option value="yesterday">Yesterday</option>
            <option value="this_week">This Week</option>
            <option value="last_week">Last Week</option>
            <option value="this_month">This Month</option>
            <option value="last_month">Last Month</option>
            <option value="this_year">This Year</option>
            <option value="last_year">Last Year</option>
          </select>

          <!-- Order Status Filter -->
          <select
            v-model="filters.status"
            class="px-6 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
          >
            <option value="">All Statuses</option>
            <option
              v-for="status in compact.order_statuses"
              :key="status.value"
              :value="status.value"
            >
              {{ status.label }}
            </option>
          </select>

          <!-- Delivery Method Filter -->
          <select
            v-model="filters.delivery_method"
            class="px-3 py-2 text-sm border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
          >
            <option value="">All Methods</option>
            <option
              v-for="method in compact.delivery_methods"
              :key="method.value"
              :value="method.value"
            >
              {{ method.label }}
            </option>
          </select>

          <!-- Clear Button -->
          <button
            v-if="filters.status || filters.delivery_method || filters.period"
            @click="clearFilters()"
            class="px-4 py-2 text-sm text-white bg-red-600 hover:bg-red-600/70 rounded-lg font-medium transition-colors"
          >
            Clear All
          </button>
        </div>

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

    <div v-if="Open" class="fixed inset-0 bg-black/60 z-[999] overflow-y-auto">
      <div class="flex items-start justify-center min-h-screen px-4">
        <div
          class="bg-white relative shadow-3xl border-0 p-0 rounded-lg overflow-hidden w-full max-w-lg my-8"
        >
          <div
            class="flex bg-white border-b border-black/10 items-center justify-between px-5 py-3"
          >
            <h5 class="font-semibold text-lg">
              {{ updating != null ? "Update Order" : "Create Order" }}
            </h5>
            <button class="text-black/40 hover:text-black" type="button" @click="reset()">
              <ph-x :size="32" class="w-5 h-5" />
            </button>
          </div>
          <div class="p-5">
            <form @submit.prevent="submitForm">
              <div class="text-sm text-black">
                <div class="space-y-2">
                  <InputLabel>Status</InputLabel>
                  <select v-model="form.status" class="form-select">
                    <option value="">Select Status</option>
                    <option
                      v-for="status in compact.order_statuses"
                      :key="status.value"
                      :value="status.value"
                    >
                      {{ status.label }}
                    </option>
                  </select>
                </div>
                <div
                  class="space-y-2"
                  v-if="
                    form.status === 'shipped' &&
                    form.ref.delivery_method != 'collect_from_warehouse'
                  "
                >
                  <InputLabel>Assigned to</InputLabel>
                  <select v-model="form.assign_to" class="form-select">
                    <option value="">Select Person</option>
                    <option
                      v-for="person in compact.delivery_mans"
                      :key="person.uuid"
                      :value="person.uuid"
                    >
                      {{ person.name }}
                    </option>
                  </select>
                </div>
              </div>

              <div class="flex justify-end items-center mt-8 gap-4">
                <Button
                  type="button"
                  @click="reset()"
                  name="Discard"
                  class="!bg-gray-300"
                />

                <Button
                  :disabled="form.processing"
                  type="submit"
                  :name="updating != null ? 'Update' : 'Create'"
                >
                </Button>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>

    <div class="border bg-white border-black/10 p-5 mb-6 rounded-md min-h-80">
      <div class="overflow-x-auto">
        <table class="table-hover whitespace-nowrap">
          <thead>
            <tr>
              <th><span @click="sort('name')">Order Code</span></th>
              <th><span @click="sort('parent_id')">Order For </span></th>
              <th><span @click="sort('parent_id')">Qty</span></th>
              <th><span @click="sort('parent_id')">Total </span></th>
              <th><span @click="sort('parent_id')">Order Date &duarr;</span></th>
              <th>
                <span @click="sort('delivery_method')">Delivery </span>
              </th>
              <!-- <th><span @click="sort('parent_id')">Delivery Date </span></th> -->
              <th><span @click="sort('status')">Status </span></th>
            </tr>
          </thead>
          <tbody>
            <template v-for="order in orders" :key="order.id">
              <!-- Main Row (clickable) -->
              <tr class="cursor-pointer hover:bg-gray-50 transition-colors">
                <td class="font-medium" @click="">
                  <CopyText :text="order.order_code"> #{{ order.order_code }} </CopyText>
                </td>

                <td class="flex flex-col gap-1 text-sm">
                  <div><strong>Name:</strong> {{ order.user?.name }}</div>
                  <div><strong>Email:</strong> {{ order.user?.email }}</div>
                  <div v-if="order?.site" class="space-x-1">
                    <strong>Site:</strong>
                    <span>
                      {{ order?.site?.name }} - ({{ order?.site?.address?.full_address }})
                    </span>
                  </div>
                </td>
                <td class="text-center font-medium">
                  {{ order.orderItems?.length || 0 }}
                </td>
                <td class="font-semibold text-indigo-600">
                  A$ {{ order.grand_total ?? "—" }}
                </td>
                <td>{{ order.created_at }}</td>
                <td>
                  {{ order.delivery_method ?? "—" }}
                  <p>{{ order.delivery_man?.name }}</p>
                </td>
                <!-- <td>{{ order.dispatch_time ?? "—" }}</td> -->
                <td>
                  <div class="flex items-center gap-3">
                    <button
                      v-if="!isDeliveryMan"
                      @click.stop="initUpdate(order)"
                      class="text-blue-600 hover:text-blue-800"
                    >
                      <EditIcon />
                    </button>

                    <!-- <button
                      v-if="isDeliveryMan && order.status === 'shipped'"
                      @click.stop="openDeliveryCompletionModal(order)"
                      class="btn px-2 text-red-600 hover:bg-red-600 hover:text-white"
                    >
                      Process Return
                    </button> -->

                    <button
                      v-if="isDeliveryMan && order.status === 'shipped'"
                      @click.stop="openDeliveryCompletionModal(order)"
                      class="btn px-2 text-black primary-bg-hover hover:text-white"
                    >
                      Complete Delivery
                    </button>

                    <span
                      :class="statusClass(order.status)"
                      class="inline-flex items-center rounded-full text-xs px-3 py-1 capitalize font-medium"
                    >
                      {{ order.status }}
                    </span>

                    <Link
                      :href="route('admin.orders.show', order.id)"
                      class="text-blue-600 hover:text-blue-800"
                      @click.stop
                    >
                      <PhEye class="w-5 h-5" />
                    </Link>
                  </div>
                </td>
              </tr>
            </template>
          </tbody>
        </table>
        <NoData :data="orders" />
        <Pagination :meta="pagination.meta" :key="pagination.meta.current_page" />
      </div>
    </div>

    <!-- Delivery Completion Modal -->
    <div
      v-if="OpenDeliveryCompletion"
      class="fixed inset-0 bg-black/60 z-[999] overflow-y-auto"
    >
      <div class="flex items-start justify-center min-h-screen px-4 py-6">
        <div
          class="bg-white relative shadow-3xl border-0 p-0 rounded-lg overflow-hidden w-full max-w-2xl"
        >
          <!-- Modal Header -->
          <div
            class="flex bg-white border-b border-black/10 items-center justify-between px-5 py-3"
          >
            <h5 class="font-semibold text-lg">Complete Delivery</h5>
            <button
              class="text-black/40 hover:text-black"
              type="button"
              @click="closeDeliveryCompletionModal()"
            >
              <PhX :size="32" class="w-5 h-5" />
            </button>
          </div>

          <!-- Modal Body -->
          <div class="p-6 max-h-[70vh] overflow-y-auto">
            <!-- Order Info -->
            <div class="bg-gray-50 rounded-lg p-4 mb-6">
              <div class="grid grid-cols-2 gap-4 text-sm">
                <div>
                  <p class="text-gray-600">Order Code</p>
                  <p class="font-semibold">#{{ deliveryCompletionOrder?.order_code }}</p>
                </div>
                <div>
                  <p class="text-gray-600">Customer Name</p>
                  <p class="font-semibold">{{ deliveryCompletionOrder?.user?.name }}</p>
                </div>
              </div>
            </div>

            <!-- Delivery Method Selection -->
            <div class="mb-6">
              <label class="block text-sm font-semibold text-gray-900 mb-3"
                >Delivery Method</label
              >
              <div class="space-y-3">
                <label
                  class="flex items-center p-4 border-2 rounded-lg cursor-pointer transition-all"
                  :class="
                    deliveryMethod === 'inperson'
                      ? 'border-blue-500 bg-blue-50'
                      : 'border-gray-200 hover:border-gray-300'
                  "
                >
                  <input
                    type="radio"
                    v-model="deliveryMethod"
                    value="inperson"
                    class="w-4 h-4 text-blue-600"
                  />
                  <span class="ml-3 font-medium">In Person Delivery</span>
                  <span class="ml-auto text-xs text-gray-500">(With Signature)</span>
                </label>

                <label
                  class="flex items-center p-4 border-2 rounded-lg cursor-pointer transition-all"
                  :class="
                    deliveryMethod === 'offline'
                      ? 'border-blue-500 bg-blue-50'
                      : 'border-gray-200 hover:border-gray-300'
                  "
                >
                  <input
                    type="radio"
                    v-model="deliveryMethod"
                    value="offline"
                    class="w-4 h-4 text-blue-600"
                  />
                  <span class="ml-3 font-medium">Offline Delivery</span>
                  <span class="ml-auto text-xs text-gray-500">(With Photo/Document)</span>
                </label>
              </div>
            </div>

            <!-- In Person Delivery - Recipient Name Section -->
            <div v-if="deliveryMethod === 'inperson'" class="mb-6">
              <label class="block text-sm font-semibold text-gray-900 mb-2"
                >Recipient Name</label
              >
              <input
                v-model="deliveryRecipientName"
                type="text"
                placeholder="Enter recipient name"
                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
              />
            </div>

            <!-- In Person Delivery - Signature Section -->
            <div v-if="deliveryMethod === 'inperson'" class="mb-6">
              <label class="block text-sm font-semibold text-gray-900 mb-3"
                >Recipient Signature</label
              >
              <div class="border-2 border-dashed border-gray-300 rounded-lg p-4">
                <SignaturePad
                  v-if="!deliverySignature"
                  @signature-captured="handleSignature"
                  class="w-full"
                />
                <div v-else class="space-y-3">
                  <img
                    :src="deliverySignature"
                    alt="Signature"
                    class="w-full border border-gray-300 rounded-lg"
                  />
                  <button
                    type="button"
                    @click="clearSignature()"
                    class="w-full px-4 py-2 text-sm font-medium text-red-600 hover:bg-red-50 rounded-lg border border-red-200"
                  >
                    Clear Signature
                  </button>
                </div>
              </div>
            </div>

            <!-- Offline Delivery - Photo Section -->
            <div v-if="deliveryMethod === 'offline'" class="mb-6">
              <label class="block text-sm font-semibold text-gray-900 mb-3"
                >Upload Photo/Document</label
              >

              <!-- Photo Upload Area -->
              <div class="space-y-3 mb-4">
                <button
                  type="button"
                  @click="triggerCameraInput()"
                  class="w-full px-4 py-3 text-sm font-medium text-blue-600 hover:bg-blue-50 rounded-lg border border-blue-200 flex items-center justify-center gap-2"
                >
                  <svg
                    class="w-5 h-5"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24"
                  >
                    <path
                      stroke-linecap="round"
                      stroke-linejoin="round"
                      stroke-width="2"
                      d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z"
                    ></path>
                    <path
                      stroke-linecap="round"
                      stroke-linejoin="round"
                      stroke-width="2"
                      d="M15 13a3 3 0 11-6 0 3 3 0 016 0z"
                    ></path>
                  </svg>
                  Capture from Camera
                </button>

                <button
                  type="button"
                  @click="triggerPhotoInput()"
                  class="w-full px-4 py-3 text-sm font-medium text-green-600 hover:bg-green-50 rounded-lg border border-green-200 flex items-center justify-center gap-2"
                >
                  <svg
                    class="w-5 h-5"
                    fill="none"
                    stroke="currentColor"
                    viewBox="0 0 24 24"
                  >
                    <path
                      stroke-linecap="round"
                      stroke-linejoin="round"
                      stroke-width="2"
                      d="M12 4v16m8-8H4"
                    ></path>
                  </svg>
                  Upload from Gallery
                </button>

                <input
                  ref="cameraInputRef"
                  type="file"
                  accept="image/*"
                  capture="environment"
                  multiple
                  class="hidden"
                  @change="handlePhotoCapture"
                />

                <input
                  ref="photoInputRef"
                  type="file"
                  accept="image/*"
                  multiple
                  class="hidden"
                  @change="handlePhotoCapture"
                />
              </div>

              <!-- Photo Gallery -->
              <div v-if="deliveryPhotos.length > 0" class="grid grid-cols-3 gap-3">
                <div
                  v-for="(photo, index) in deliveryPhotos"
                  :key="index"
                  class="relative group"
                >
                  <img
                    :src="photo.preview"
                    alt="Captured photo"
                    class="w-full h-24 object-cover rounded-lg border border-gray-200"
                  />
                  <button
                    type="button"
                    @click="removePhoto(index)"
                    class="absolute top-1 right-1 bg-red-500 text-white rounded-full p-1 opacity-0 group-hover:opacity-100 transition-opacity"
                  >
                    <svg
                      class="w-4 h-4"
                      fill="none"
                      stroke="currentColor"
                      viewBox="0 0 24 24"
                    >
                      <path
                        stroke-linecap="round"
                        stroke-linejoin="round"
                        stroke-width="2"
                        d="M6 18L18 6M6 6l12 12"
                      ></path>
                    </svg>
                  </button>
                </div>
              </div>
            </div>

            <!-- Remarks Section -->
            <div class="mb-6">
              <label class="block text-sm font-semibold text-gray-900 mb-2"
                >Remarks (Optional)</label
              >
              <textarea
                v-model="deliveryRemarks"
                placeholder="Add any delivery notes or remarks..."
                rows="3"
                class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent"
              >
              </textarea>
            </div>
          </div>

          <!-- Modal Footer -->
          <div
            class="flex justify-end items-center gap-4 px-6 py-4 border-t border-gray-200 bg-gray-50"
          >
            <button
              type="button"
              @click="closeDeliveryCompletionModal()"
              class="px-6 py-2 text-sm font-medium text-gray-700 hover:bg-gray-200 rounded-lg border border-gray-300"
            >
              Cancel
            </button>
            <button
              type="button"
              @click="submitDeliveryCompletion()"
              :disabled="
                completionLoading ||
                (deliveryMethod == 'inperson' &&
                  (!deliveryRecipientName || !deliverySignature)) ||
                (deliveryMethod == 'offline' && deliveryPhotos.length == 0)
              "
              class="px-6 py-2 text-sm font-medium text-white bg-blue-600 hover:bg-blue-700 rounded-lg disabled:opacity-50 disabled:cursor-not-allowed"
            >
              {{ completionLoading ? "Completing..." : "Complete Delivery" }}
            </button>
          </div>
        </div>
      </div>
    </div>
  </AuthenticatedLayout>
</template>
