<script setup>
import InputLabel from "@/Components/InputLabel.vue";
import TextArea from "@/Components/Forms/TextArea.vue";
import Input from "@/Components/Forms/Input.vue";
import Select from "@/Components/Forms/Select.vue";
import { computed, ref, watch } from "vue";
import { useForm, router, usePage, Link } from "@inertiajs/vue3";
import { PhPlus, PhX, PhArrowLeft, PhCaretDown } from "@phosphor-icons/vue";
import Button from "@/Components/Button/Button.vue";
import ComboBox from "@/Components/Forms/Combobox.vue";
import { debounce } from "lodash";

const props = defineProps({
  products: {
    type: Object,
    required: true,
  },
  locations: {
    type: Object,
    required: true,
  },
  order: {
    type: Object,
    required: false,
  },
  default_delivery_charge: {
    type: String,
    required: false,
  },
});

const updating = props.order?.id;
const OpenCustomItemBox = ref(false);
const form = useForm({
  order_items:
    props.order?.order_items?.map((orderItem) => {
      let product = orderItem.product;
      if (product) {
        product["quantity"] = orderItem.quantity;
        product["product_id"] = product.id;
        return product;
      } else {
        orderItem["name"] = orderItem.item_name; //renaming item_name to name
        orderItem["sell_price"] = orderItem.unit_price;
        return orderItem;
      }
    }) ?? [],
  selected_products:
    props.order?.order_items?.map((orderItem) => orderItem.product_id) ?? [],

  customer_id: props.order?.customer?.id ?? "",
  customer_name: props.order?.customer?.name ?? "",
  customer_phone2: props.order?.customer?.phone2 ?? "",
  customer_phone: props.order?.customer?.phone ?? "",

  customer_address_id:
    props.order?.address_id ?? props.order?.customer?.address?.id ?? "",
  customer_address:
    props.order?.address?.full_address ??
    props.order?.address?.full_address ??
    props.order?.customer?.address?.full_address ??
    "",
  city_id: props.order?.city_id ?? "",
  area_id: props.order?.area_id ?? "",
  customer_nearest:
    props.order?.address?.nearest ?? props.order?.customer?.address?.nearest ?? "",
  notes: props.order?.notes ?? "",

  delivery_instruction: props.order?.attributes?.delivery_instruction ?? "",

  // Billing Address Fields
  billing_customer_name: props.order?.billing_address?.customer_name ?? "",
  billing_country_id: props.order?.billing_address?.country_id ?? "",
  billing_state_zone_id: props.order?.billing_address?.state_zone_id ?? "",
  billing_city: props.order?.billing_address?.city ?? "",
  billing_postal_code: props.order?.billing_address?.postal_code ?? "",
  billing_full_address: props.order?.billing_address?.full_address ?? "",

  // Shipping Address Fields
  use_billing_as_shipping: true,
  shipping_customer_name: props.order?.shipping_address?.customer_name ?? "",
  shipping_country_id: props.order?.shipping_address?.country_id ?? "",
  shipping_state_zone_id: props.order?.shipping_address?.state_zone_id ?? "",
  shipping_city: props.order?.shipping_address?.city ?? "",
  shipping_postal_code: props.order?.shipping_address?.postal_code ?? "",
  shipping_full_address: props.order?.shipping_address?.full_address ?? "",

  // Delivery Options
  delivery_option: props.order?.delivery_option ?? "deliver_asap",
  delivery_date: props.order?.delivery_date ?? null,

  // Payment Mode
  payment_mode: props.order?.payment_mode ?? "credit_account",

  // Shipping Type
  shipping_type: props.order?.shipping_type ?? "flat_rate",
  shipping_fee: props.order?.shipping_fee ?? 0,

  delivery_charge: props.order?.delivery_charge ?? props.default_delivery_charge ?? "",
  amount: props.order?.total_amount ?? "",
  discount: props.order?.discount_amount ?? "",
  customer_email: props.order?.customer?.email ?? "",
  payment_method: props.order?.payment_method ?? "Cash",
  payment_status: props.order?.payment_status ?? "unpaid",
  pre_paid: props.order?.pre_paid ?? "",
  hasExistingOrder: 0,
  has_optional: props.order?.id ? true : false,

  created_at: null,
});
const CustomItemForm = useForm({
  id: 0,
  item_name: "",
  sell_price: "",
  quantity: 1,
});

function getDeliveryFee() {
  form.processing = true;
  axios
    .get(route("delivery.charge.get", { city_id: form.city_id, area_id: form.area_id }))
    .then((res) => {
      form.delivery_charge = res.data;
      form.processing = false;
    });
}

function getOrderExistToday() {
  form.processing = true;

  // if phone number length is 8 to 10 then
  if (form.customer_phone.length < 8 || form.customer_phone.length > 10) {
    form.processing = false;
    return;
  }
  axios.get(route("order.exists.today", { phone: form.customer_phone })).then((res) => {
    form.hasExistingOrder = res.data;
    ExistingOrder.value = res.data?.exists > 0;
    form.processing = false;
  });
}

const OpenProduct = ref(false);
const productLoading = ref(false);
function reset() {
  Open.value = false;
}

const currentSearch = ref("");
const debouncedProductSearch = debounce((search) => {
  currentSearch.value = search;
  productLoading.value = true;
  router.reload({
    only: ["products"],
    replace: true,
    data: {
      product_search: search,
      page: 1,
    },
    onFinish: () => {
      productLoading.value = false;
    },
  });
}, 300);

function searchProduct(event) {
  debouncedProductSearch(event?.target?.value);
}

function navigateToPage(url) {
  if (!url || productLoading.value) return;

  productLoading.value = true;

  // Extract page parameter from URL
  const urlObj = new URL(url);
  const page = urlObj.searchParams.get("page");

  router.reload({
    only: ["products"],
    replace: true,
    data: {
      page: page,
      product_search: currentSearch.value || "", // Keep current search term
    },
    onFinish: () => {
      productLoading.value = false;
    },
  });
}

function showCustomItemBox() {
  OpenCustomItemBox.value = true;
}

function addCustomItem() {
  // add custom item to products list
  let product = {
    id: CustomItemForm.id,
    product_id: 0,
    name: CustomItemForm.item_name,
    sell_price: CustomItemForm.sell_price,
    quantity: CustomItemForm.quantity,
    backorder: true,
    stock: CustomItemForm.quantity,
    image: {
      image: "",
    },
  };
  form.selected_products.push(product.id);
  form.order_items.push(product);
  OpenCustomItemBox.value = false;
  OpenProduct.value = false;
  CustomItemForm.reset();
}

function findProduct(id) {
  for (const product of props.products.data) {
    // Check if the ID matches the product's ID
    if (product.id === id) {
      return { ...product }; // Return the product object
    }

    // If the ID didn't match the product ID, check variations
    for (const variation of product.product_variations) {
      if (variation.id === id) {
        return { ...variation }; // Return the variation object
      }
    }
  }
  return null;
}

const allAreas = ref([]);
const selectedAreaByCity = computed(() => {
  if (!form.city_id) {
    // console.log(form.city_id, allAreas.value);
    return allAreas.value;
  }

  let areas = props.locations.find((city) => city.id == form.city_id)?.areas ?? [];
  // Reset area_id if not in the city area list
  if (!areas.map((area) => area.id).includes(form.area_id)) {
    form.area_id = "";
  } else {
    // getDeliveryFee();
  }
  return areas;
});

const generateAreas = () => {
  let areas = [];
  props.locations.forEach((city) => {
    city.areas.map((area) => {
      areas.push({
        id: area.id,
        name: `${area.name}`,
        extra: city.name,
        tags: area.tags,
      });
    });
  });
  return areas;
};

const Open = ref(false);
const ExistingOrder = ref(false);

function submitForm() {
  form.order_items = form.order_items.map((orderItem) => ({ ...orderItem }));

  if (props.order?.id) {
    form.patch(route("orders.update", props.order.id), {
      onSuccess: reset,
    });
  } else {
    form.post(route("orders.store"), {
      onSuccess: () => {
        form.reset();
      },
    });
  }
}

const classes = computed(() => {
  return Open || ExistingOrder
    ? "fixed inset-0 bg-black/60 z-[999] hidden overflow-y-auto !block"
    : "fixed inset-0 bg-black/60 z-[999] hidden overflow-y-auto";
});

const now = computed(() => {
  const date = new Date();
  const yyyy = date.getFullYear();
  const mm = String(date.getMonth() + 1).padStart(2, "0");
  const dd = String(date.getDate()).padStart(2, "0");
  const hh = String(date.getHours()).padStart(2, "0");
  const min = String(date.getMinutes()).padStart(2, "0");
  return `${yyyy}-${mm}-${dd}T${hh}:${min}`;
});

function closeProduct() {
  OpenProduct.value = false;
}

function removeOrderProduct(orderProductId, name) {
  if (orderProductId == 0) {
    form.order_items = form.order_items.filter((product) => product.name !== name);
    return 0;
  }
  form.selected_products = form.selected_products.filter(
    (product) => product !== orderProductId
  );
}

const orderProductTotal = computed(() => {
  let total = form.order_items.reduce((acc, product) => {
    return acc + product.sell_price * product.quantity;
  }, 0);
  form.amount = total;
  return total;
});

watch(
  () => form.selected_products,
  () => {
    // console.log(form.selected_products, props.order?.order_items);
    form.order_items = form.order_items.filter((orderItem) =>
      form.selected_products.includes(orderItem.product_id)
    );
    form.selected_products.forEach((element) => {
      if (element == 0) return;
      let product = findProduct(element);
      if (!(product?.stock > 0 || product?.backorder)) return;
      if (!form.order_items.find((pd) => pd.id === product.id)) {
        product["quantity"] = 1;
        product["product_id"] = product.id;
        product["parent"] = product.parent_id ? findProduct(product.parent_id) : null;
        form.order_items.push(product);
      }
    });
  }
);

watch(
  () => form.area_id,
  (newArea, oldArea) => {
    if (form.delivery_charge == "" || newArea == "" || oldArea == "") {
      getDeliveryFee();
    } else {
      let confirm = window.confirm("Overwrite delivery charge?");
      if (confirm) {
        getDeliveryFee();
      }
    }
  }
);

allAreas.value = generateAreas();
</script>

<template>
  <AuthenticatedLayout>
    <Head :title="`${updating ? 'Update' : 'Create'} Order`" />
    <div class="rounded-md max-w-3xl mx-auto">
      <div class="flex flex-wrap gap-3 items-center justify-between mb-4">
        <div class="flex gap-3 items-center justify-between">
          <h2 class="text-lg text-nowrap">
            <Link prefetch :href="route('orders.index')">
              <ph-arrow-left class="w-6 h-6 inline-block mr-2 cursor-pointer" />
            </Link>
            {{ updating ? "Update" : "Create" }} Order
          </h2>
        </div>
        <div v-if="!updating">
          <Input
            id="created_at"
            v-model="form.created_at"
            :max="now"
            :error="form.errors.created_at"
            type="datetime-local"
            class="!mt-0 !py-1 !text-gray-500"
          />
        </div>
      </div>
      <div v-if="ExistingOrder" :class="classes">
        <div class="flex items-start justify-center min-h-screen px-4 py-4">
          <div
            class="bg-white relative shadow-3xl border-0 rounded-lg overflow-hidden w-full max-w-xl"
          >
            <div
              class="flex bg-white border-b border-black/10 items-center justify-end px-5 py-3"
            >
              <button
                class="text-black/40 hover:text-black"
                type="button"
                @click="ExistingOrder = !ExistingOrder"
              >
                <ph-x :size="32" class="w-5 h-5" />
              </button>
            </div>
            <div class="text-md px-5 py-3">
              <span class="mb-2 block">
                The customer with phone number <b>{{ form.customer_phone }}</b> has
                existing
                <b>{{ form.hasExistingOrder?.exists ?? 0 }} order(s)</b> today.<br />
                Do you want continue?
              </span>
              <div class="table-responsive mb-3">
                <table>
                  <thead>
                    <tr>
                      <th>OrderID</th>
                      <th>Customer Name</th>
                      <th>COD</th>
                      <th>No. of Items</th>
                    </tr>
                  </thead>
                  <tbody>
                    <tr v-for="existingOrder in form.hasExistingOrder?.orders">
                      <td>#{{ existingOrder.id }}</td>
                      <td>{{ existingOrder?.customer?.name }}</td>
                      <td>
                        {{ existingOrder.total_amount + existingOrder.delivery_charge }}
                      </td>
                      <td>{{ existingOrder.order_items_count }} Item</td>
                    </tr>
                  </tbody>
                </table>
              </div>
              <div class="px-5 flex gap-2 justify-end">
                <a
                  :href="route('orders.index')"
                  class="!bg-gray-500 text-white px-4 py-2 rounded-md hover:!bg-gray-600"
                >
                  No, Cancel
                </a>
                <Button
                  name="Yes, Continue to create"
                  @click="ExistingOrder = !ExistingOrder"
                  class="!bg-green-500"
                />
              </div>
            </div>
          </div>
        </div>
      </div>
      <div v-if="OpenProduct" class="fixed inset-0 bg-black/40 z-[999] overflow-y-auto">
        <div class="flex items-start justify-center min-h-screen px-4 py-8">
          <div
            class="bg-white relative shadow-3xl border-0 rounded-lg overflow-hidden w-full max-w-xl"
          >
            <div
              class="flex bg-white border-b border-black/10 items-center text-gray-600 justify-between px-5 py-3"
            >
              <div class="underline cursor-pointer" @click="showCustomItemBox">
                Attach Custom Item
              </div>
              <button
                class="text-black/40 hover:text-black"
                type="button"
                @click="closeProduct()"
              >
                <ph-x :size="32" class="w-5 h-5" />
              </button>
            </div>
            <div class="px-5 flex gap-2">
              <Input
                id="search"
                placeholder="Search Products"
                type="text"
                @input="searchProduct"
                class="!py-1 !border-b-2 !border-x-0 border-t-0 !rounded-none"
              />
            </div>
            <form>
              <div class="overflow-y-auto w-100 overflow-x-hidden h-[500px]">
                <div
                  v-for="product in props.products.data"
                  v-if="props.products.data.length && !productLoading"
                  :key="product.id"
                  class="px-6"
                >
                  <div class="flex items-center border-b border-gray-100 py-2">
                    <div class="flex gap-2">
                      <img
                        class="w-10 h-10 object-cover"
                        :alt="product.name"
                        :src="product.thumb ?? '/assets/images/image_placeholder.png'"
                      />
                    </div>
                    <div class="flex flex-col ml-8 my-2 gap-2 flex-wrap">
                      {{ product.name }}<br />
                      <span class="text-gray-500">{{
                        product.sku ? `sku: ${product.sku}` : ""
                      }}</span>
                      <div class="grid grid-cols-2 gap-2">
                        <div
                          v-for="variant in product?.product_variations"
                          :key="variant.id"
                        >
                          <input
                            :disabled="!(variant?.stock > 0 || variant?.backorder)"
                            v-model="form.selected_products"
                            :value="variant.id"
                            type="checkbox"
                            class="form-checkbox h-5 w-5 primary-text border border-gray-300 rounded"
                          />
                          {{ variant.name }}
                        </div>
                      </div>
                      <div v-if="!product.has_variant">
                        <input
                          :disabled="!(product?.stock > 0 || product?.backorder)"
                          v-model="form.selected_products"
                          :value="product.id"
                          type="checkbox"
                          class="form-checkbox h-5 w-5 primary-text border border-gray-300 rounded"
                        />
                        {{ product.name }}
                      </div>
                    </div>
                  </div>
                </div>
                <div
                  v-else
                  class="flex flex-col items-center justify-center border-y py-4 px-2 gap-1 text-gray-400 h-full"
                >
                  <div v-if="productLoading">
                    <p>Loading products...</p>
                  </div>
                  <div v-else>
                    <p class="text-lg mb-5">No products found.</p>
                    <p>
                      Start by creating a
                      <Link
                        prefetch
                        :href="route('product.create')"
                        class="underline font-semibold text-red-600"
                      >
                        New product
                      </Link>
                    </p>
                    <p>
                      or
                      <span
                        @click="showCustomItemBox"
                        class="underline font-semibold cursor-pointer text-red-600"
                        >Add custom Item</span
                      >
                    </p>
                  </div>
                </div>
                <div class="flex justify-between items-center px-5 pt-2">
                  <!-- Laravel SimplePagination -->
                  <div class="px-6 border-gray-100">
                    <div class="flex items-center gap-2">
                      <!-- Previous Page Link -->
                      <button
                        type="button"
                        :disabled="!props.products.prev_page_url"
                        @click="navigateToPage(props.products.prev_page_url)"
                        class="flex items-center px-3 py-2 text-sm font-medium text-gray-500 bg-white border border-gray-300 rounded-md hover:bg-gray-50 hover:text-gray-700 disabled:opacity-50 disabled:cursor-not-allowed"
                      >
                        <svg class="w-4 h-4 mr-1" fill="currentColor" viewBox="0 0 20 20">
                          <path
                            fill-rule="evenodd"
                            d="M12.707 5.293a1 1 0 010 1.414L9.414 10l3.293 3.293a1 1 0 01-1.414 1.414l-4-4a1 1 0 010-1.414l4-4a1 1 0 011.414 0z"
                            clip-rule="evenodd"
                          ></path>
                        </svg>
                        Previous
                      </button>

                      <!-- Next Page Link -->
                      <button
                        type="button"
                        :disabled="!props.products.next_page_url"
                        @click="navigateToPage(props.products.next_page_url)"
                        class="flex items-center px-3 py-2 text-sm font-medium text-gray-500 bg-white border border-gray-300 rounded-md hover:bg-gray-50 hover:text-gray-700 disabled:opacity-50 disabled:cursor-not-allowed"
                      >
                        Next
                        <svg class="w-4 h-4 ml-1" fill="currentColor" viewBox="0 0 20 20">
                          <path
                            fill-rule="evenodd"
                            d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z"
                            clip-rule="evenodd"
                          ></path>
                        </svg>
                      </button>
                    </div>
                  </div>
                </div>
              </div>
            </form>
            <div class="flex justify-end items-center px-5 py-3">
              <Button @click="closeProduct()" class="!bg-gray-500">Close</Button>
            </div>
          </div>
        </div>
      </div>
      <div v-if="OpenCustomItemBox" :class="classes" class="z-50">
        <div class="flex items-start justify-center min-h-screen px-4">
          <div
            class="bg-gray-50 relative shadow-3xl border-0 p-0 rounded-lg overflow-hidden w-full max-w-md my-8"
          >
            <div
              class="flex bg-white border-b border-black/10 items-center justify-between px-5 py-3"
            >
              <h5 class="font-semibold text-md">Add Custom Item</h5>
              <button
                type="button"
                class="text-black/40 hover:text-black"
                @click="
                  () => {
                    OpenCustomItemBox = false;
                    CustomItemForm.reset();
                  }
                "
              >
                <ph-x class="w-5 h-5" :size="32" />
              </button>
            </div>
            <div class="px-8 p-4">
              <form method="POST" @submit.prevent="addCustomItem()">
                <div>
                  <InputLabel>Item Name</InputLabel>
                  <Input
                    required
                    v-model="CustomItemForm.item_name"
                    :error="CustomItemForm.errors.item_name"
                    type="text"
                    placeholder="Item name"
                  />
                </div>
                <div class="flex gap-2 mt-3">
                  <div>
                    <InputLabel>Amount</InputLabel>
                    <Input
                      required
                      v-model="CustomItemForm.sell_price"
                      :error="CustomItemForm.errors.sell_price"
                      type="number"
                      placeholder="0"
                    />
                  </div>
                  <div>
                    <InputLabel>Quantity</InputLabel>
                    <Input
                      is-spin
                      required
                      v-model="CustomItemForm.quantity"
                      :error="CustomItemForm.errors.quantity"
                      type="number"
                    />
                  </div>
                </div>
                <div class="flex justify-end my-2">
                  <Button type="submit" :disabled="CustomItemForm.processing"
                    >Attach to Order
                  </Button>
                </div>
              </form>
            </div>
          </div>
        </div>
      </div>
      <div class="mb-3 p-6 bg-white">
        <p class="text-lg mb-4 font-semibold text-gray-500">Order Items</p>
        <div class="flex flex-wrap md:flex-nowrap gap-1">
          <div class="table-responsive w-full">
            <table class="table-auto border" aria-label="Order Items Table">
              <thead>
                <tr>
                  <th></th>
                  <th>Items</th>
                  <th>Unit Price</th>
                  <th>Quantity</th>
                  <th>Total</th>
                  <th></th>
                </tr>
              </thead>
              <tbody v-if="form.order_items.length">
                <tr v-for="(orderProduct, index) in form.order_items" class="border">
                  <td class="px-3 float-right">
                    <div
                      v-if="
                        orderProduct?.image?.image == '' || orderProduct?.product_id == 0
                      "
                      class="w-10 h-10 !text-lg border bg-gray-200 flex items-center justify-center rounded"
                    >
                      {{ orderProduct.name.charAt(0) ?? "" }}
                    </div>
                    <img
                      v-else
                      :alt="orderProduct.name"
                      :src="
                        orderProduct.parent_id
                          ? orderProduct.parent?.image?.image
                          : orderProduct?.image?.image
                      "
                      class="w-10 h-10 object-contain rounded"
                    />
                  </td>
                  <td>
                    {{
                      orderProduct.parent_id
                        ? `${orderProduct.parent.name} / ${orderProduct.name}`
                        : orderProduct.name
                    }}
                    <br />
                    <span class="text-gray-500">
                      {{
                        orderProduct.parent_id
                          ? orderProduct?.parent?.sku
                          : orderProduct?.sku
                      }}</span
                    >
                  </td>
                  <td>{{ $page.props.currency }} {{ orderProduct.sell_price }}</td>
                  <td class="w-56 px-4">
                    <Input
                      type="number"
                      class="max-w-16 !px-3 !mt-0 !py-0.5"
                      is-spin
                      v-model="orderProduct.quantity"
                      :error="form.errors['order_items.' + index + '.quantity']"
                      min="1"
                      :max="orderProduct?.backorder ? null : orderProduct?.stock"
                    />
                  </td>
                  <td>
                    {{ $page.props.currency }}
                    {{ orderProduct.sell_price * orderProduct.quantity }}
                  </td>
                  <td>
                    <ph-x
                      class="h-5 w-5 ml-3 cursor-pointer"
                      @click="
                        removeOrderProduct(orderProduct.product_id, orderProduct.name)
                      "
                    />
                  </td>
                </tr>
              </tbody>

              <tbody v-else>
                <tr class="border text-md font-bold">
                  <td colspan="6" class="text-gray-400 px-10">Item list is empty</td>
                </tr>
              </tbody>
              <tfoot>
                <tr class="text-lg cursor-pointer">
                  <td colspan="6" class="text-center py-0">
                    <div class="flex items-center">
                      <div
                        class="text-base cursor-pointer font-bold hover:opacity-80 text-gray-600 px-2 py-1 m-4 rounded-md bg-gray-200"
                        @click="OpenProduct = !OpenProduct"
                      >
                        <ph-plus weight="bold" class="size-5 inline-block" />
                        Add {{ form.order_items.length ? "More Item" : "Item" }}
                      </div>
                    </div>
                  </td>
                </tr>
                <tr class="font-bold text-md" v-if="form.order_items.length">
                  <td colspan="3"></td>
                  <td>Order Total:</td>
                  <td class="primary-text">
                    {{ $page.props.currency }} {{ orderProductTotal }}
                  </td>
                </tr>
              </tfoot>
            </table>
          </div>
        </div>
        <div v-if="form.errors.order_items" class="form-error mt-1 text-red-600">
          {{ form.errors.order_items }}
        </div>
      </div>

      <form method="POST" @submit.prevent="submitForm">
        <div class="grid gap-2">
          <div class="mb-2 p-6 bg-white">
            <p class="text-lg mb-4 font-semibold text-gray-500">Customer Details</p>
            <div class="grid md:grid-cols-2 gap-x-8 gap-y-4">
              <div>
                <InputLabel for="name">Full Name</InputLabel>
                <Input
                  id="name"
                  v-model="form.customer_name"
                  :error="form.errors.customer_name"
                  type="text"
                  placeholder="Customer Name (Optional)"
                />
              </div>
              <div>
                <InputLabel class="required" for="phone">Mobile / Phone</InputLabel>
                <Input
                  id="phone"
                  v-model="form.customer_phone"
                  :error="form.errors.customer_phone"
                  required
                  type="number"
                  placeholder="9841XXXXXX"
                  @blur="getOrderExistToday"
                />
                <span
                  class="text-red-500 text-xs"
                  v-if="form.hasExistingOrder?.exists ?? 0"
                >
                  *This phone has {{ form.hasExistingOrder?.exists ?? 0 }} existing
                  order(s) today.
                </span>
              </div>

              <div>
                <InputLabel>Filter By Location</InputLabel>
                <ComboBox
                  placeholder="-Filter By City-"
                  v-model="form.city_id"
                  :error="form.errors.city_id"
                  nullable
                  :options="
                    props.locations.map((city) => ({
                      id: city.id,
                      name: city.name,
                    }))
                  "
                />
              </div>
              <div>
                <InputLabel class="required">Location </InputLabel>
                <ComboBox
                  placeholder="-Select Location-"
                  :key="selectedAreaByCity"
                  v-model="form.area_id"
                  :error="form.errors.area_id"
                  nullable
                  :options="
                    selectedAreaByCity.map((area) => ({
                      id: area.id,
                      name: area.name,
                      extra: area.extra,
                      searchKeywords: area.tags,
                    }))
                  "
                  required
                />
              </div>

              <div class="md:col-span-2">
                <InputLabel>Nearest Landmark</InputLabel>
                <Input
                  v-model="form.customer_address"
                  :error="form.errors.customer_address"
                  type="text"
                  placeholder="South street 12 (Optional)"
                />
              </div>
            </div>
          </div>
          
          <!-- Billing Address Section -->
          <div class="mb-2 p-6 bg-white">
            <p class="text-lg mb-4 font-semibold text-gray-500">Billing Address</p>
            <div class="grid md:grid-cols-2 gap-x-8 gap-y-4">
              <div>
                <InputLabel for="billing_customer_name">Customer Name</InputLabel>
                <Input
                  id="billing_customer_name"
                  v-model="form.billing_customer_name"
                  :error="form.errors.billing_customer_name"
                  type="text"
                  placeholder="Customer Name"
                />
              </div>
              <div>
                <InputLabel for="billing_country_id">Country</InputLabel>
                <ComboBox
                  placeholder="Select Country"
                  v-model="form.billing_country_id"
                  :error="form.errors.billing_country_id"
                  :options="
                    props.locations.map((city) => ({
                      id: city.id,
                      name: city.name,
                    }))
                  "
                />
              </div>
              <div>
                <InputLabel for="billing_state_zone_id">State/Zone</InputLabel>
                <ComboBox
                  placeholder="Select State/Zone"
                  v-model="form.billing_state_zone_id"
                  :error="form.errors.billing_state_zone_id"
                  :options="
                    selectedAreaByCity.map((area) => ({
                      id: area.id,
                      name: area.name,
                    }))
                  "
                />
              </div>
              <div>
                <InputLabel for="billing_city">City</InputLabel>
                <Input
                  id="billing_city"
                  v-model="form.billing_city"
                  :error="form.errors.billing_city"
                  type="text"
                  placeholder="City"
                />
              </div>
              <div>
                <InputLabel for="billing_postal_code">Postal Code</InputLabel>
                <Input
                  id="billing_postal_code"
                  v-model="form.billing_postal_code"
                  :error="form.errors.billing_postal_code"
                  type="text"
                  placeholder="Postal Code"
                />
              </div>
              <div class="md:col-span-2">
                <InputLabel for="billing_full_address">Full Address</InputLabel>
                <TextArea
                  id="billing_full_address"
                  v-model="form.billing_full_address"
                  :error="form.errors.billing_full_address"
                  placeholder="Complete billing address"
                />
              </div>
            </div>
          </div>

          <!-- Shipping Address Section -->
          <div class="mb-2 p-6 bg-white">
            <div class="flex items-center justify-between mb-4">
              <p class="text-lg font-semibold text-gray-500">Shipping Address</p>
              <label class="flex items-center">
                <input
                  type="checkbox"
                  v-model="form.use_billing_as_shipping"
                  class="mr-2"
                />
                <span class="text-sm text-gray-600">Same as billing address</span>
              </label>
            </div>
            <div v-if="!form.use_billing_as_shipping" class="grid md:grid-cols-2 gap-x-8 gap-y-4">
              <div>
                <InputLabel for="shipping_customer_name">Customer Name</InputLabel>
                <Input
                  id="shipping_customer_name"
                  v-model="form.shipping_customer_name"
                  :error="form.errors.shipping_customer_name"
                  type="text"
                  placeholder="Customer Name"
                />
              </div>
              <div>
                <InputLabel for="shipping_country_id">Country</InputLabel>
                <ComboBox
                  placeholder="Select Country"
                  v-model="form.shipping_country_id"
                  :error="form.errors.shipping_country_id"
                  :options="
                    props.locations.map((city) => ({
                      id: city.id,
                      name: city.name,
                    }))
                  "
                />
              </div>
              <div>
                <InputLabel for="shipping_state_zone_id">State/Zone</InputLabel>
                <ComboBox
                  placeholder="Select State/Zone"
                  v-model="form.shipping_state_zone_id"
                  :error="form.errors.shipping_state_zone_id"
                  :options="
                    selectedAreaByCity.map((area) => ({
                      id: area.id,
                      name: area.name,
                    }))
                  "
                />
              </div>
              <div>
                <InputLabel for="shipping_city">City</InputLabel>
                <Input
                  id="shipping_city"
                  v-model="form.shipping_city"
                  :error="form.errors.shipping_city"
                  type="text"
                  placeholder="City"
                />
              </div>
              <div>
                <InputLabel for="shipping_postal_code">Postal Code</InputLabel>
                <Input
                  id="shipping_postal_code"
                  v-model="form.shipping_postal_code"
                  :error="form.errors.shipping_postal_code"
                  type="text"
                  placeholder="Postal Code"
                />
              </div>
              <div class="md:col-span-2">
                <InputLabel for="shipping_full_address">Full Address</InputLabel>
                <TextArea
                  id="shipping_full_address"
                  v-model="form.shipping_full_address"
                  :error="form.errors.shipping_full_address"
                  placeholder="Complete shipping address"
                />
              </div>
            </div>
          </div>

          <!-- Delivery & Payment Options -->
          <div class="mb-2 p-6 bg-white">
            <p class="text-lg mb-4 font-semibold text-gray-500">Delivery & Payment Options</p>
            <div class="grid md:grid-cols-2 gap-x-8 gap-y-4">
              <div>
                <InputLabel for="delivery_option">Delivery Option</InputLabel>
                <Select
                  id="delivery_option"
                  v-model="form.delivery_option"
                  :error="form.errors.delivery_option"
                >
                  <option value="collect_from_warehouse">Collect from Warehouse</option>
                  <option value="deliver_asap">Deliver as Soon as Possible</option>
                  <option value="deliver_future_date">Deliver on Future Date</option>
                </Select>
              </div>
              <div v-if="form.delivery_option === 'deliver_future_date'">
                <InputLabel for="delivery_date">Delivery Date</InputLabel>
                <Input
                  id="delivery_date"
                  v-model="form.delivery_date"
                  :error="form.errors.delivery_date"
                  type="datetime-local"
                />
              </div>
              <div>
                <InputLabel for="payment_mode">Payment Mode</InputLabel>
                <Select
                  id="payment_mode"
                  v-model="form.payment_mode"
                  :error="form.errors.payment_mode"
                >
                  <option value="credit_account">Credit Account</option>
                  <option value="master_card">Master Card</option>
                </Select>
              </div>
              <div>
                <InputLabel for="shipping_type">Shipping Type</InputLabel>
                <Select
                  id="shipping_type"
                  v-model="form.shipping_type"
                  :error="form.errors.shipping_type"
                >
                  <option value="flat_rate">Flat Rate</option>
                  <option value="local_pickup">Local Pickup</option>
                </Select>
              </div>
              <div v-if="form.shipping_type === 'flat_rate'">
                <InputLabel for="shipping_fee">Shipping Fee</InputLabel>
                <Input
                  id="shipping_fee"
                  v-model="form.shipping_fee"
                  :error="form.errors.shipping_fee"
                  type="number"
                  min="0"
                  step="0.01"
                  placeholder="0.00"
                />
              </div>
            </div>
          </div>

          <div class="mb-4 p-6 bg-white">
            <div class="md:flex items-center justify-between md:flex-row-reverse">
              <p class="text-lg mb-4 font-semibold text-gray-500">Payment Details</p>
              <p class="text-lg mb-4 font-semibold text-black">
                Order Total:
                <span class="primary-text"
                  >{{ $page.props.currency }} {{ form.amount ? form.amount : "0" }}</span
                >
              </p>
            </div>
            <div class="grid gap-x-8 gap-y-4 md:grid-cols-2">
              <div>
                <InputLabel>Discount</InputLabel>
                <Input
                  id="amount"
                  v-model="form.discount"
                  :error="form.errors.discount"
                  placeholder="0"
                  type="number"
                  :min="0"
                  :max="form.amount ? form.amount : 0"
                />
              </div>
              <div>
                <InputLabel>Delivery Charge</InputLabel>
                <Input
                  id="delivery_charge"
                  placeholder="0"
                  v-model="form.delivery_charge"
                  :error="form.errors.delivery_charge"
                  type="number"
                />
              </div>
              <div>
                <InputLabel class="required">Payment Method</InputLabel>
                <Select
                  id="payment_method"
                  v-model="form.payment_method"
                  :error="form.errors.payment_method"
                >
                  <option value="Cash">Cash</option>
                  <option value="Wallet">Wallet</option>
                  <option value="Bank">Bank</option>
                </Select>
              </div>
              <div v-if="!updating">
                <InputLabel class="required">Payment Status</InputLabel>
                <Select
                  id="payment_status"
                  v-model="form.payment_status"
                  :error="form.errors.payment_status"
                >
                  <option value="unpaid">Unpaid</option>
                  <option value="partial">Partial Paid</option>
                  <option value="paid">Paid</option>
                </Select>
                <Input
                  v-if="form.payment_status == 'partial'"
                  id="partial_paid"
                  v-model="form.pre_paid"
                  :error="form.errors.pre_paid"
                  placeholder="Paid Amount"
                  required
                  type="number"
                />
              </div>
            </div>
          </div>
        </div>

        <div class="grid mb-4">
          <div class="p-6 bg-white">
            <div
              class="flex items-center w-full cursor-pointer text-gray-500 hover:text-gray-700 font-semibold text-lg"
              @click="() => (form.has_optional = !form.has_optional)"
              v-if="!updating"
            >
              <p>Additional Order details</p>
              <PhCaretDown
                :class="[form.has_optional ? 'rotate-180' : '', 'w-6 h-6 ml-2']"
              />
            </div>

            <div
              v-if="form.has_optional || updating"
              class="grid md:grid-cols-2 gap-x-8 gap-y-4 mt-4"
            >
              <div>
                <InputLabel>Alternative Phone</InputLabel>
                <Input
                  id="phone2"
                  placeholder="9841XXXXXX (Optional)"
                  v-model="form.customer_phone2"
                  :error="form.errors.customer_phone2"
                  type="number"
                />
              </div>
              <div>
                <InputLabel>Email</InputLabel>
                <Input
                  id="email"
                  v-model="form.customer_email"
                  :error="form.errors.customer_email"
                  type="email"
                  placeholder="Customer Email (Optional)"
                />
              </div>

              <div class="md:col-span-2">
                <InputLabel>Order Notes</InputLabel>
                <TextArea
                  v-model="form.notes"
                  :error="form.errors.notes"
                  placeholder="eg. Add invoice with it. (Optional)"
                  rows="3"
                />
              </div>

              <div class="md:col-span-2">
                <InputLabel>Delivery Instruction</InputLabel>
                <span class="text-gray-500 text-xs"
                  >Delivery instructions will be sent to Logistic.</span
                >
                <TextArea
                  v-model="form.delivery_instruction"
                  :error="form.errors.delivery_instruction"
                  placeholder="eg. Deliver within office time. (Optional)"
                  rows="3"
                />
              </div>
            </div>
          </div>
        </div>
        <Button
          class="mb-3 mx-3 md:mx-5 text-lg"
          :disabled="form.processing"
          type="submit"
          :name="`${updating ? 'Update' : 'Create'} Order`"
        >
          <span v-if="form.amount != '' || form.delivery_charge != ''">
            <span class="font-bold"
              >(
              {{ $page.props.currency }}
              {{
                (form.delivery_charge ? parseInt(form.delivery_charge) : 0) +
                (form.amount ? parseInt(form.amount) : 0) -
                (form.discount ? parseInt(form.discount) : 0)
              }})</span
            >
          </span>
        </Button>
      </form>
    </div>
  </AuthenticatedLayout>
</template>
