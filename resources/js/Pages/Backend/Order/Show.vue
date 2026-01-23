<script setup>
import { computed } from "vue";
import { Head, Link } from "@inertiajs/vue3";
import AuthenticatedLayout from "@/Pages/Layouts/AuthenticatedLayout.vue";
import { usePagePayload } from "@/Composables/utils";
import {
  PhArrowLeft,
  PhMapPin,
  PhTruck,
  PhCreditCard,
  PhUser,
  PhCalendar,
  PhPackage,
} from "@phosphor-icons/vue";

const { data } = usePagePayload();
const order = computed(() => data.value || {});
const items = computed(() => order.value.orderItems ?? []);

const fallbackTotal = computed(() => {
  const itemTotal = items.value.reduce((sum, item) => sum + (item.total_amount || 0), 0);
  return order.value.grand_total ?? order.value.sub_total ?? itemTotal;
});

const primaryAddress = computed(() => order.value.addresses?.[0]);

const statusBadgeClass = computed(() => {
  const tone = (order.value.status || "").toLowerCase();
  if (tone === "delivered") return "bg-emerald-100 text-emerald-800";
  if (tone === "shipped") return "bg-blue-100 text-blue-800";
  if (tone === "pending") return "bg-amber-100 text-amber-800";
  if (tone === "cancelled") return "bg-rose-100 text-rose-800";
  return "bg-gray-100 text-gray-700";
});

const formatCurrency = (value) => {
  const amount = Number(value);
  return Number.isFinite(amount)
    ? amount.toLocaleString(undefined, {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
      })
    : "—";
};

const formatAddress = (address) => {
  if (!address) return "—";
  const parts = [
    address.name,
    address.line1,
    address.line2,
    address.city,
    address.state,
    address.postal_code,
    address.country,
  ].filter(Boolean);
  return parts.join(", ");
};
</script>

<template>
  <AuthenticatedLayout>
    <Head title="Order Details" />

    <div class="space-y-4">
      <div
        class="bg-white border border-gray-200 rounded-xl px-4 sm:px-6 py-4 flex flex-col md:flex-row md:items-center md:justify-between gap-4"
      >
        <div class="flex items-center gap-3">
          <Link
            :href="route('admin.orders.index')"
            class="inline-flex items-center gap-2 text-sm text-indigo-600 hover:text-indigo-800"
          >
            <PhArrowLeft class="w-4 h-4" />
            Back to orders
          </Link>
          <div>
            <p class="text-xs uppercase text-gray-500">Order Code</p>
            <p class="text-xl font-semibold text-gray-900">
              {{ order.order_code || order.id }}
            </p>
            <p class="text-xs text-gray-500">Updated {{ order.updated_at || "—" }}</p>
          </div>
        </div>
        <div class="flex items-center gap-2">
          <span
            :class="['px-3 py-1 rounded-full text-xs font-semibold', statusBadgeClass]"
          >
            {{ (order.status || "unknown").replace("_", " ") }}
          </span>
          <span
            class="px-3 py-1 rounded-full text-xs font-semibold bg-slate-800 text-white"
          >
            {{ formatCurrency(fallbackTotal) }}
          </span>
        </div>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        <div class="space-y-4 lg:col-span-2">
          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="rounded-lg border border-gray-200 bg-white p-4 space-y-2">
              <div class="flex items-center gap-2 text-gray-600 text-sm">
                <PhCreditCard class="w-4 h-4" />
                <span>Payment</span>
              </div>
              <p class="text-sm text-gray-500">Method</p>
              <p class="font-semibold">{{ order.payment_method || "—" }}</p>
              <p class="text-sm text-gray-500">Status</p>
              <p class="font-semibold">{{ order.payment_status || "—" }}</p>
              <div
                class="text-sm text-gray-600 flex justify-between pt-2 border-t border-gray-100"
              >
                <span>Subtotal</span>
                <span>{{ formatCurrency(order.sub_total) }}</span>
              </div>
              <!-- <div class="text-sm text-gray-600 flex justify-between">
                <span>Tax</span>
                <span>{{ formatCurrency(order.tax_amount) }}</span>
              </div>-->
              <div class="text-sm text-gray-600 flex justify-between">
                <span>Shipping</span>
                <span>{{ formatCurrency(order.shipping_amount) }}</span>
              </div>
              <!--
              <div class="text-sm text-gray-600 flex justify-between">
                <span>Discount</span>
                <span>{{ formatCurrency(order.discount_amount) }}</span>
              </div> -->
              <div
                class="text-sm font-bold flex justify-between pt-2 border-t border-gray-100"
              >
                <span>Grand Total</span>
                <span>{{ formatCurrency(order.grand_total ?? fallbackTotal) }}</span>
              </div>
            </div>

            <div class="rounded-lg border border-gray-200 bg-white p-4 space-y-2">
              <div class="flex items-center gap-2 text-gray-600 text-sm">
                <PhTruck class="w-4 h-4" />
                <span>Delivery</span>
              </div>
              <p class="text-sm text-gray-500">Method</p>
              <p class="font-semibold capitalize">{{ order.delivery_method || "—" }}</p>
              <p class="text-sm text-gray-500">Dispatch</p>
              <p class="font-semibold">{{ order.dispatch_time || "—" }}</p>
              <p class="text-sm text-gray-500">Delivery Partner</p>
              <p class="font-semibold">{{ order.delivery_man?.name || "—" }}</p>
              <p class="text-sm text-gray-500">Recipient</p>
              <p class="font-semibold">{{ order.recipient_name || "—" }}</p>
              <p class="text-sm text-gray-500">Notes</p>
              <p class="font-semibold">{{ order.notes || "—" }}</p>
            </div>
          </div>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <div class="rounded-lg border border-gray-200 bg-white p-4 space-y-2">
              <div class="flex items-center gap-2 text-gray-600 text-sm">
                <PhUser class="w-4 h-4" />
                <span>Customer</span>
              </div>
              <p class="font-semibold">{{ order.user?.name || "—" }}</p>
              <p class="text-sm text-gray-600">{{ order.user?.email || "—" }}</p>
              <p class="text-sm text-gray-600">{{ order.user?.phone || "—" }}</p>
            </div>
            <div class="rounded-lg border border-gray-200 bg-white p-4 space-y-2">
              <div class="flex items-center gap-2 text-gray-600 text-sm">
                <PhMapPin class="w-4 h-4" />
                <span>Address</span>
              </div>
              <p class="text-sm text-gray-600">{{ formatAddress(primaryAddress) }}</p>
            </div>
          </div>

          <div class="rounded-lg border border-gray-200 bg-white">
            <div
              class="flex items-center justify-between px-4 py-3 border-b border-gray-100"
            >
              <div class="flex items-center gap-2 text-gray-800 font-semibold">
                <PhPackage class="w-5 h-5" />
                <span>Order Items</span>
              </div>
              <span class="text-xs text-gray-500">{{ items.length }} items</span>
            </div>
            <div class="p-4 overflow-x-auto">
              <table class="w-full min-w-[560px] text-sm" v-if="items.length">
                <thead class="bg-gray-50 text-gray-600">
                  <tr>
                    <th class="text-left font-semibold px-2 py-2">Product</th>
                    <th class="text-center font-semibold px-2 py-2">Qty</th>
                    <th class="text-right font-semibold px-2 py-2">Price</th>
                    <th class="text-right font-semibold px-2 py-2">Total</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                  <tr v-for="item in items" :key="item.id" class="hover:bg-gray-50">
                    <td class="px-2 py-3">
                      <div class="font-semibold text-gray-900">
                        {{ item.product?.name || "—" }}
                      </div>
                      <div
                        class="text-xs text-gray-500"
                        v-if="item.product?.variant?.name"
                      >
                        Variant: {{ item.product.variant.name }}
                      </div>
                      <div class="text-xs text-gray-400" v-if="item.product?.sku">
                        SKU {{ item.product.sku }}
                      </div>
                    </td>
                    <td class="text-center px-2 py-3 font-semibold">
                      {{ item.quantity }}
                    </td>
                    <td class="text-right px-2 py-3">
                      {{ formatCurrency(item.unit_amount) }}
                    </td>
                    <td class="text-right px-2 py-3 font-semibold text-gray-900">
                      {{ formatCurrency(item.total_amount) }}
                    </td>
                  </tr>
                </tbody>
                <tfoot class="bg-gray-50 text-gray-900">
                  <tr>
                    <td colspan="3" class="text-right px-2 py-2 font-semibold">
                      Subtotal
                    </td>
                    <td class="text-right px-2 py-2 font-semibold">
                      {{ formatCurrency(order.sub_total ?? fallbackTotal) }}
                    </td>
                  </tr>
                  <tr>
                    <td colspan="3" class="text-right px-2 py-2 text-gray-600">
                      Shipping
                    </td>
                    <td class="text-right px-2 py-2 text-gray-600">
                      {{ formatCurrency(order.shipping_amount) }}
                    </td>
                  </tr>
                  <!-- <tr>
                    <td colspan="3" class="text-right px-2 py-2 text-gray-600">Tax</td>
                    <td class="text-right px-2 py-2 text-gray-600">
                      {{ formatCurrency(order.tax_amount) }}
                    </td>
                  </tr> -->
                  <!-- <tr>
                    <td colspan="3" class="text-right px-2 py-2 text-gray-600">
                      Discount
                    </td>
                    <td class="text-right px-2 py-2 text-gray-600">
                      {{ formatCurrency(order.discount_amount) }}
                    </td>
                  </tr> -->
                  <tr>
                    <td colspan="3" class="text-right px-2 py-3 font-bold">
                      Grand Total
                    </td>
                    <td class="text-right px-2 py-3 font-bold">
                      {{ formatCurrency(order.grand_total ?? fallbackTotal) }}
                    </td>
                  </tr>
                </tfoot>
              </table>
              <div v-else class="text-sm text-gray-500">No items in this order.</div>
            </div>
          </div>

          <div
            v-if="order.delivery_proof"
            class="rounded-lg border border-gray-200 bg-white p-4"
          >
            <p class="text-xs uppercase text-gray-500 mb-2">Delivery Proof</p>
            <img
              :src="order.delivery_proof"
              alt="Delivery proof"
              class="w-full max-w-xl rounded-md border border-gray-200"
            />
          </div>
        </div>

        <div class="rounded-lg border border-gray-200 bg-white p-4 space-y-3">
          <div class="flex items-center gap-2 text-gray-600 text-sm">
            <PhCalendar class="w-4 h-4" />
            <span>Order Info</span>
          </div>
          <div class="text-sm text-gray-700 space-y-2">
            <div class="flex justify-between">
              <span>Order ID</span>
              <span class="font-semibold">{{ order.id }}</span>
            </div>
            <div class="flex justify-between">
              <span>Placed</span>
              <span class="font-semibold">{{ order.created_at || "—" }}</span>
            </div>
            <div class="flex justify-between">
              <span>Last Updated</span>
              <span class="font-semibold">{{ order.updated_at || "—" }}</span>
            </div>
            <div class="flex justify-between">
              <span>Payment Status</span>
              <span class="font-semibold">{{ order.payment_status || "—" }}</span>
            </div>
            <div class="flex justify-between">
              <span>Delivery Method</span>
              <span class="font-semibold capitalize">{{
                order.delivery_method || "—"
              }}</span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </AuthenticatedLayout>
</template>
