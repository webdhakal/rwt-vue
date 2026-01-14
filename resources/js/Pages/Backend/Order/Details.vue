<script setup>
import { computed, ref } from "vue";
import { useForm, Link } from "@inertiajs/vue3";
import {
  PhDotOutline,
  PhChats,
  PhPaperPlaneRight,
  PhArrowSquareOut,
  PhPlus,
  PhX,
  PhWallet,
  PhUserCheck,
  PhPencil,
} from "@phosphor-icons/vue";
import Input from "@/Components/Forms/Input.vue";
import Select from "@/Components/Forms/Select.vue";
import Textarea from "@/Components/Forms/TextArea.vue";
import Button from "@/Components/Button/Button.vue";
import ComboBox from "@/Components/Forms/Combobox.vue";
import moment from "moment";
import InputLabel from "@/Components/InputLabel.vue";
const props = defineProps({
  order: Object,
  logistics: {
    type: Object,
    required: false,
  },
  riders: {
    type: Object,
    required: false,
  },
});

const order = computed(() => props.order);

const form = useForm({
  status: order ? order.value.status : null,
  rider_id: order ? order.value.delivery_by : null,
});

const commentForm = useForm({
  comment: "",
  tag: "comment",
});

const paymentForm = useForm({
  order_id: order.value.id,
  amount: "",
  payment_method: "cash",
  remarks: "",
});

const assignDeliveryForm = useForm({
  logistic_id: "",
  delivery_by: "",
  branch_name: "",
  use_rider: false,
  branches: [],
  orders: [],
});

const open = ref(false);
const OpenDelivery = ref(false);
const editNote = ref(false);

function openPaymentForm() {
  open.value = true;
}

function reset() {
  paymentForm.reset();
  open.value = false;
}

function resetDelivery() {
  OpenDelivery.value = false;
  assignDeliveryForm.reset();
}
const classes = computed(() => {
  return open
    ? "fixed inset-0 bg-black/60 z-[999] hidden overflow-y-auto !block"
    : "fixed inset-0 bg-black/60 z-[999] hidden overflow-y-auto";
});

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

const assignDelivery = () => {
  assignDeliveryForm
    .transform((data) => {
      const { branches, ...rest } = data;
      return rest;
    })
    .post(route("orders.assign.delivery"), {
      preserveScroll: true,
      onSuccess: () => {
        resetDelivery();
      },
    });
};

function editNotes($tag) {
  commentForm.tag = $tag;
  commentForm.comment = $tag == "order" ? order.value.notes : order.value.attributes?.delivery_instruction;
  editNote.value = true;
}
function addComment() {
  commentForm.post(route("order.comment", order.value.id), {
    onSuccess: () => {
      editNote.value = false;
      commentForm.reset();
    }
  });
}

function submitPayment() {
  paymentForm.post(route("order.payment"), {
    onSuccess: () => {
      reset();
    },
  });
}
</script>

<template>
  <AuthenticatedLayout>

    <Head title="Order Details" />
    <div v-if="open" :class="classes" class="z-50">
      <div class="flex items-start justify-center min-h-screen px-4">
        <div class="bg-gray-50 relative shadow-3xl border-0 p-0 rounded-lg overflow-hidden w-full max-w-md my-8">
          <div class="flex bg-white border-b border-black/10 items-center justify-between px-5 py-3">
            <h5 class="font-semibold text-md">Add Payment</h5>
            <button type="button" class="text-black/40 hover:text-black" @click="
              () => {
                open = false;
                paymentForm.reset();
              }
            ">
              <ph-x class="w-5 h-5" :size="32" />
            </button>
          </div>
          <div class="px-8 p-4">
            <form method="POST" @submit.prevent="submitPayment()">
              <div>
                <InputLabel>Pending amount <b>(Rs. {{ order.receivable_amount }})</b></InputLabel>
                <Input required v-model="paymentForm.amount" :error="paymentForm.errors.amount"
                  :max="order.receivable_amount" type="number" placeholder="Paid amount" />
              </div>
              <div class="mb-2">
                <InputLabel>Payment Method</InputLabel>
                <Select v-model="paymentForm.payment_method" class="!mt-2" required>
                  <option value="cash">Cash</option>
                  <option value="wallet">Wallet</option>
                  <option value="bank">Bank</option>
                </Select>
              </div>
              <div>
                <InputLabel>Remarks</InputLabel>
                <Textarea v-model="paymentForm.remarks" :error="paymentForm.errors.remarks" placeholder="Remarks" />
              </div>

              <div class="flex justify-end my-2">
                <Button type="submit" :disabled="paymentForm.processing">
                  Add Payment to order
                </Button>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
    <div v-if="editNote" class="fixed inset-0 bg-black/40 z-[999]  overflow-y-auto">
      <div class="flex items-start justify-center min-h-screen px-4">
        <div class="bg-gray-50 relative shadow-3xl border-0 p-0 rounded-lg overflow-hidden w-full max-w-md my-8">
          <div class="flex bg-white border-b border-black/10 items-center justify-between px-5 py-3">
            <h5 class="font-semibold text-md">Edit {{ commentForm.tag == 'order'
              ? "Order note"
              : "Delivery Instruction" }}
            </h5>
            <button type="button" class="text-black/40 hover:text-black" @click="
              () => {
                editNote = false;
                commentForm.reset();
              }">
              <ph-x class="w-5 h-5" :size="32" />
            </button>
          </div>
          <div class="px-8 p-4">
            <form method="POST" @submit.prevent="addComment()">
              <div>
                <InputLabel>{{ commentForm.tag == 'order'
                  ? "Order note"
                  : "Delivery Instruction" }}</InputLabel>
                <Textarea v-model="commentForm.comment" placeholder="Write here.." />
              </div>

              <div class="flex justify-end my-2">
                <Button type="submit" :disabled="paymentForm.processing">
                  Update
                </Button>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
    <div v-if="OpenDelivery" :class="classes">
      <div class="flex items-start justify-center min-h-screen px-4">
        <div class="bg-white relative shadow-3xl border-0 p-0 rounded-lg w-full max-w-lg my-8">
          <div class="flex bg-white border-b border-black/10 items-center justify-between px-5 py-3">
            <h5 class="font-semibold text-lg">
              Assign Delivery Partner
              <span class="primary-text" v-if="assignDeliveryForm.orders.length">({{ assignDeliveryForm.orders.length }}
                Order)</span>
            </h5>
            <button type="button" class="text-black/40 hover:text-black" @click="resetDelivery()">
              <ph-x class="w-5 h-5" :size="32" />
            </button>
          </div>
          <div class="px-8 py-4">
            <form @submit.prevent="assignDelivery" method="POST">
              <div class="flex gap-4 mb-4">
                <div class="flex">
                  <input type="radio" class="form-radio primary-text border border-gray-300" :value="true"
                    v-model="assignDeliveryForm.use_rider" />
                  <InputLabel class="ml-2">Use Rider</InputLabel>
                </div>
                <div class="flex">
                  <input type="radio" class="form-radio primary-text border border-gray-300" :value="false"
                    v-model="assignDeliveryForm.use_rider" />
                  <InputLabel class="ml-2">Use Logistics</InputLabel>
                </div>
              </div>
              <div v-if="assignDeliveryForm.use_rider">
                <InputLabel>
                  Riders
                  <Link v-if="!props.riders.length" class="cursor-pointer underline form-error mt-1 text-red-600"
                    :href="route('user.create')">
                  (Create rider)
                  </Link>
                </InputLabel>
                <Select v-model="assignDeliveryForm.delivery_by" :error="assignDeliveryForm.errors.delivery_by">
                  <option value="" selected>-Select Rider-</option>
                  <option v-for="rider in props.riders" :key="rider.id" :value="rider.id">
                    {{ rider?.name }}
                  </option>
                </Select>
              </div>
              <div v-else>
                <div class="mb-2">
                  <InputLabel>
                    Logistics
                    <Link v-if="!props.logistics.length" class="cursor-pointer underline form-error mt-1 text-red-600"
                      :href="route('logistic')">
                    (Create logistic)
                    </Link>
                  </InputLabel>
                  <Select v-model="assignDeliveryForm.logistic_id" :error="assignDeliveryForm.errors.logistic_id"
                    @change="loadBranches">
                    <option value="" selected>-Select Logistic-</option>
                    <option v-for="logistic in props.logistics" :key="logistic.id" :value="logistic.id">
                      {{ logistic?.user?.name }}
                    </option>
                  </Select>
                </div>
                <div v-if="assignDeliveryForm.logistic_id">
                  <InputLabel>Logistic Branch</InputLabel>
                  <ComboBox :key="assignDeliveryForm.branches?.length ?? 0" v-model="assignDeliveryForm.branch_name"
                    :error="assignDeliveryForm.errors.branch_name" :options="assignDeliveryForm.branches" />
                </div>
              </div>
              <div class="flex justify-end items-center mt-8 gap-4">
                <Button type="button" @click="resetDelivery()" name="Discard" class="!bg-gray-400" />
                <Button type="submit" :disabled="form.processing" name="Assign" />
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>

    <div class="border border-black/10 p-5 bg-white rounded-md">
      <div class="flex flex-wrap items-center justify-between gap-3 mb-10">
        <div class="flex items-center gap-4">
          <div>
            <div class="text-lg text-black flex gap-2">
              <p>Order Details</p>
              <div v-if="props.order?.rider" class="primary-text flex gap-2 items-center">
                <Link prefetch :href="route('rider.index', props.order?.rider?.id)">({{ props.order?.rider?.name ??
                  "Unknown" }}
                {{ props.order.logistic_id ? `-${props.order.branch_name}` : "" }})
                </Link>

                <a target="_blank" :href="route('orders.redirect.portal', props.order?.id)"
                  class="text-gray-800 flex gap-2 items-center" title="View on portal"
                  v-if="props.order.logistic_order_id != null">
                  <p class="text-black text-sm">| View on portal</p>
                  <ph-arrow-square-out :size="24" />
                </a>
              </div>
              <div v-else class="" @click="openAssignDelivery(props.order)">
                <span class="text-red-600 text-sm font-medium hover:cursor-pointer underline">
                  <PhUserCheck class="w-5 h-5 inline-block" /> Assign Delivery
                </span>
              </div>
            </div>
            <div class="flex gap-1 text-sm font-normal">
              <Link prefetch class="text-md font-bold"
                :href="route('track.order', { tracking_number: order?.tracking_number })">
              Tracking No.:
              <span>
                {{ order?.tracking_number }}
              </span>
              </Link>
              <span class="block primary-text text-md font-bold">| {{ order.store.name }}</span>
            </div>
          </div>
        </div>
        <div class="flex flex-wrap text-right">
          <div class="flex gap-2 justify-center mt-3 mr-6 dropdown">
            <a v-if="order.followup" :href="route('followup', {
              new: order.followup?.followup_id,
            })
              " :target="`followup-${order.followup?.followup_id}`"
              class="flex items-center justify-center text-green-700 hover:underline">
              Followup #{{ order.followup?.followup_id }}
            </a>

            <a v-if="order.status.name != 'Delivered'" :href="route('orders.edit', order.id)"
              class="btn flex items-center border border-black/5 justify-center">Edit Order</a>
            <a target="_blank" :href="route('orders.label.bulk', {
              order_ids: [order.id],
            })
              " class="btn flex items-center border border-black/5 justify-center">Print Label</a>
            <a target="_blank" :href="route('order.invoice.bulk.print', {
              order_ids: [order.id],
            })
              " class="btn flex items-center border border-black/5 justify-center">Print Invoice</a>
          </div>
        </div>
      </div>
      <div class="bg-lightpurple-100/50 rounded-lg p-4 overflow-x-auto">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-8 md:gap-0 md:flex md:divide-x divide-[#000000]/10">
          <div class="md:pr-7">
            <p class="mb-2 text-md text-black/60 whitespace-nowrap">Order</p>
            <p class="text-sm font-semibold text-black whitespace-nowrap">
              #{{ order.id }}
            </p>
          </div>
          <div class="md:px-7">
            <p class="mb-2 text-md text-black/60 whitespace-nowrap">Order Date</p>
            <p class="text-sm font-semibold whitespace-nowrap text-black" :title="moment(order.created_at)">
              <span>{{ moment(order.created_at).calendar() }}</span>
            </p>
          </div>
          <div class="md:px-7">
            <p class="mb-2 text-md text-black/60 whitespace-nowrap">Total Amount</p>
            <p class="text-sm font-semibold text-black whitespace-nowrap">
              {{
                `${order.total_amount}+${order.delivery_charge} = ${$page.props.currency
                } ${order.total_amount + order.delivery_charge}`
              }}
            </p>
          </div>
          <div class="md:px-7">
            <p class="mb-2 text-md text-black/60 whitespace-nowrap">Delivery Charge</p>
            <p class="text-sm font-semibold text-black whitespace-nowrap">
              {{ $page.props.currency }} {{ order.delivery_charge }}
            </p>
          </div>
          <div class="md:px-7">
            <p class="mb-2 text-md text-black/60 whitespace-nowrap">Order Status</p>
            <div v-if="order.status.name == 'Returned'">
              <p
                class="inline-flex items-center rounded text-xs whitespace-nowrap justify-center px-2 py-1 bg-red-500 text-white">
                {{ order.status.name }}
              </p>
            </div>
            <div v-else>
              <p
                class="inline-flex items-center rounded text-xs whitespace-nowrap justify-center px-2 py-1 bg-green-500 text-white">
                {{ order.status.name }}
              </p>
            </div>

            <div class="text-orange-800 font-semibold text-xs">
              {{ order?.attributes?.logistic_status ?? "" }}
            </div>
          </div>
          <div class="md:px-10">
            <p class="mb-2 text-md text-black/60 whitespace-nowrap">Payment Method</p>
            <div class="gap-1">
              <p
                class="inline-flex items-center rounded text-xs justify-center px-2 py-1 bg-green-500 text-white whitespace-nowrap">
                {{ order.payment_method }}
              </p>
            </div>
          </div>
          <div class="md:px-7">
            <p class="mb-2 text-md text-black/60 whitespace-nowrap">Payment Status</p>
            <div class="flex gap-2">
              <p class="inline-flex items-center whitespace-nowrap rounded text-xs justify-center px-2 py-1 text-white capitalize"
                :class="{
                  'bg-red-500': order.payment_status == 'unpaid',
                  'bg-green-500': order.payment_status == 'paid',
                  'bg-yellow-500': order.payment_status == 'partial',
                }">
                {{ order.payment_status }}
              </p>
              <small>{{ order.pre_paid ? "Prepaid" : "" }}</small>
            </div>
          </div>
          <div class="md:px-10">
            <p class="mb-2 text-md text-black/60 whitespace-nowrap">Source</p>
            <div class="gap-1">
              <p class="font-semibold capitalize">
                {{ order.source ?? 'System' }}
              </p>
            </div>
          </div>
        </div>
      </div>

      <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-4">
        <div>
          <div class="bg-lightpurple-100/50 rounded-2xl p-3 sm:p-6">
            <h2 class="text-sm font-semibold text-black my-2">Order Items</h2>
            <hr />
            <div class="text-sm font-semibold text-black flex gap-2 m-2 justify-between items-center"
              v-for="item in order.order_items">
              <div class="flex gap-2 items-center">
                <img v-if="item?.product" :alt="item?.item_name"
                  :src="item.product?.image?.image ?? item.product?.parent?.image?.image"
                  class="w-16 h-16 rounded-lg object-cover" />
                <div v-else class="w-16 h-16 !text-lg border bg-gray-200 flex items-center justify-center rounded">
                  {{ item?.item_name?.charAt(0) ?? "" }}
                </div>

                <div class="text-md md:px-5">
                  <span class="text-gray-500">
                    {{
                      item?.product?.parent_id
                        ? item?.product?.parent?.sku
                        : item?.product?.sku
                    }}</span><br />
                  <span v-if="item.product_id != 0">
                    {{
                      item.product?.parent_id
                        ? item.product?.parent.name + " / " + item.product?.name
                        : item.product?.name ?? item.item_name
                    }}
                    (x{{ item.quantity }})
                  </span>
                  <span v-else> {{ item.item_name }} (x{{ item.quantity }}) </span>
                </div>
              </div>
              <div>
                <dd class="text-sm font-medium text-gray-900">
                  {{ $page.props.currency }}
                  {{ item.unit_price * item.quantity }}
                </dd>
              </div>
            </div>
            <dl class="space-y-6 border-t border-gray-200 px-2 py-3">
              <!-- <dt class="text-md font-semibold border-b-2 border-dashed pb-3">
                Order Summary
              </dt> -->
              <!-- <div class="flex !mt-3 items-center justify-between">
                <dt class="text-sm">Subtotal</dt>
                <dd class="text-sm font-medium text-gray-900">
                  {{ $page.props.currency }}
                  {{ order.total_amount  }}
                </dd>
              </div> -->

              <div class="flex !mt-3 items-center justify-between">
                <dt class="text-sm">Discount</dt>
                <dd class="text-sm font-medium text-gray-900">
                  (-{{ $page.props.currency }}
                  {{ order.discount_amount || 0 }})
                </dd>
              </div>
              <div class="flex !mt-3 items-center justify-between">
                <dt class="text-sm">Delivery Charge</dt>
                <dd class="text-sm font-medium text-gray-900">
                  {{ $page.props.currency }}
                  {{ order.delivery_charge || 0 }}
                </dd>
              </div>

              <div v-if="order?.discount_usages?.length" class="!mt-3">
                <div class="text-sm">Discount(s)</div>
                <div class="flex items-center !mt-1 justify-between primary-bg-light px-5 py-3 rounded-md"
                  v-for="discount in order?.discount_usages ?? []">
                  <p class="text-sm">{{ discount.metadata.title }}</p>
                  <p class="text-sm font-medium text-gray-900">
                    {{ $page.props.currency }} (-{{ discount.metadata.amount }})
                  </p>
                </div>
              </div>

              <div class="flex items-center justify-between border-t-2 border-dashed border-gray-200 pt-2">
                <dt class="text-base font-medium">Total</dt>
                <dd class="text-base font-medium text-gray-900">
                  {{ $page.props.currency }}
                  {{ order.total_amount + order.delivery_charge }}
                </dd>
              </div>
            </dl>
          </div>
          <div class="bg-lightpurple-100/50 rounded-2xl mt-4 p-3 sm:p-6">
            <h2 class="text-sm font-semibold text-black my-2">Customer Details</h2>
            <hr />
            <div class="flex items-center gap-4 my-2">
              <div>
                <p class="text-sm font-semibold text-black">
                  Name: {{ order.customer.name }}
                </p>
                <p class="text-sm font-semibold text-black">
                  Phone: {{ order.customer.phone }} /
                  {{ order.customer.phone2 }}
                </p>
                <p class="text-sm font-semibold text-black mt-2">
                  Address:<br />
                  {{
                    props.order?.address?.address_as_string ??
                    order.customer.address?.address_as_string ??
                    ""
                  }}
                  {{ order.city?.name ?? "" }},
                  {{ order.area?.name ?? "" }}
                </p>
                <p></p>
              </div>
            </div>
          </div>
          <div class="bg-lightpurple-100/50 rounded-2xl mt-4 p-6">
            <h2 class="text-sm font-semibold text-black my-2">Order History</h2>
            <hr />
            <div v-for="track in order.track" class="w-full lg:w-auto flex items-center gap-0 my-2">
              <ph-dot-outline class="h-8 w-8 text-green-500" :size="32"></ph-dot-outline>
              <div class="flex-1 text-left lg:w-[230px]">
                <h2 class="text-md font-semibold text-black/80">
                  {{ track.status.name }} (by: {{ track.user.name }} )
                </h2>
                <p class="text-sm text-gray-500">
                  {{ new Date(track.created_at).toLocaleString() }}
                </p>
              </div>
            </div>
          </div>
        </div>

        <div>
          <div class="bg-lightpurple-100/50 rounded-2xl p-3 sm:p-6 mb-2">
            <div class="flex justify-between my-2">
              <h2 class="text-sm font-semibold text-black my-2">Payments</h2>
              <button v-if="order.pending_amount > 0 && !order.logistic_order_id" @click="openPaymentForm"
                class="btn primary-bg text-white hover:opacity-80 flex gap-2" :disabled="paymentForm.processing">
                Add Payment
                <ph-plus :size="18" />
              </button>
            </div>
            <hr />

            <div v-for="payment in order.payments"
              class="w-full lg:w-auto grid grid-cols-1 md:grid-cols-2 items-center gap-4 my-2 mx-5">
              <div class="flex gap-2">
                <ph-wallet class="h-5 w-5" :size="32" />
                <div class="text-left lg:w-[230px]">
                  <h2 class="text-md font-semibold text-black/80">
                    {{
                      $page.props.auth.user.id == payment?.user?.id
                        ? "You"
                        : payment?.user?.name ?? "Unknown"
                    }}
                  </h2>
                  <p class="text-sm text-gray-500">
                    {{ $page.props.currency }} {{ payment.amount }} -
                    {{ payment.payment_method }}
                  </p>
                  <p class="text-sm text-gray-500">
                    {{ payment.remarks ?? "No" }}
                  </p>
                </div>
              </div>
              <p class="flex-none text-sm ttext-gray-500">
                {{ new Date(payment.created_at).toLocaleString() }}
              </p>
            </div>
            <div v-if="!order?.payments?.length" class="p-2">No Records.</div>

            <div class="flex gap-2 border-t-2 mx-5 p-2">
              <div class="text-sm text-green-600 font-bold">
                Received :
                {{ $page.props.currency }}
                {{ order.total_amount + order.delivery_charge - order.receivable_amount }}
              </div>
              |
              <div class="text-sm text-red-500 font-bold">
                Pending : <b>{{ $page.props.currency }} {{ order.receivable_amount }}</b>
              </div>
            </div>
          </div>
          <div class="bg-lightpurple-100/50 rounded-2xl p-3 sm:p-6 mb-2">
            <div>
              <h2 class="text-sm font-semibold text-gray-600 my-2">Order Note</h2>
              <p :class="[order.notes ? '' : 'text-gray-400 italic', 'flex gap-2']">
                {{ order.notes ?? 'No Notes' }}
                <PhPencil class="size-4 text-gray-500 cursor-pointer hover:text-gray-700" @click="editNotes('order')" />
              </p>
            </div>
            <div>
              <h2 class="text-sm font-semibold text-gray-600 my-2">Delivery Instruction</h2>
              <p :class="[order.attributes?.delivery_instruction ? '' : 'text-gray-400 italic', 'flex gap-2']">
                {{ order.attributes?.delivery_instruction ?? "No Delivery Instruction" }}
                <PhPencil class="size-4 text-gray-500 cursor-pointer hover:text-gray-700"
                  @click="editNotes('delivery')" />
              </p>
            </div>
          </div>
          <div class="bg-lightpurple-100/50 rounded-2xl p-3 sm:p-6 mb-2" v-if="order.delivery_proof">
            <h2 class="text-sm font-semibold text-black my-2">Delivery Proofs</h2>

            <div class="flex items-center gap-4 my-2">
              <div>
                <p class="text-sm font-semibold text-black">
                  Receiver Name: {{ order?.delivery_proof?.receiver_name ?? "" }}
                </p>
                <p class="text-sm font-semibold text-black">
                  Receiver Relation:
                  {{ order?.delivery_proof?.receiver_relation ?? "" }}
                </p>
                <p class="text-sm font-semibold text-black">
                  Receiver Phone: {{ order?.delivery_proof?.receiver_phone ?? "" }}
                </p>
              </div>
              <div>
                <img :src="route(
                  'deliveryproof.image',
                  order?.delivery_proof?.signature ?? 'default.png'
                )
                  " alt="Receiver Signature" class="w-32 h-32 rounded-lg object-cover" />
              </div>
              <div>
                <img :src="route(
                  'deliveryproof.image',
                  order?.delivery_proof?.photo ?? 'default.png'
                )
                  " alt="Receiver Image" class="w-32 h-32 rounded-lg object-cover" />
              </div>
            </div>
          </div>
          <div class="bg-lightpurple-100/50 rounded-2xl p-3 sm:p-6">
            <h2 class="text-sm font-semibold text-black my-2">Comments</h2>
            <hr />

            <div v-for="comment in order.comments"
              class="w-full lg:w-auto grid grid-cols-1 md:grid-cols-2 items-center gap-4 my-2 mx-5">
              <div class="flex gap-2">
                <ph-chats class="h-5 w-5" :size="32" />
                <div class="flex-1 text-left lg:w-[230px]">
                  <h2 class="text-md font-semibold text-black/80">
                    {{
                      $page.props.auth.user.id == comment.user.id
                        ? "You"
                        : comment.user.name
                    }}
                  </h2>
                  <p class="text-sm text-gray-500">
                    {{ comment.comment }}
                  </p>
                </div>
              </div>
              <p class="flex-none text-sm ttext-gray-500">
                {{ moment(comment.created_at).calendar() }}
              </p>
            </div>
            <div v-if="!order?.comments?.length" class="p-2 text-gray-400 italic">No comments</div>

            <form @submit.prevent="addComment" method="POST" v-if="!editNote">
              <div class="text-sm text-black">
                <div class="mb-5 pr-5 mt-5">
                  <Input id="comment" required v-model="commentForm.comment" placeholder="Write your comment here"
                    type="search"></Input>
                </div>
              </div>

              <div class="flex justify-end items-center gap-4">
                <button type="submit" class="btn primary-bg text-white hover:opacity-80 flex gap-2"
                  :disabled="commentForm.processing">
                  Send
                  <ph-paper-plane-right :size="18" />
                </button>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </AuthenticatedLayout>
</template>
