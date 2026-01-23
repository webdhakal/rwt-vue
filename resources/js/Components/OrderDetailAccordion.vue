<script setup>
import { computed } from "vue";
import { PhPackage, PhCalendar, PhTruck, PhUser } from "@phosphor-icons/vue";

// destructure order from props
const { order } = defineProps({
  order: Object,
});

// Grand total amount
const grandTotal = computed(() => {
  return order.orderItems?.reduce((sum, item) => sum + (item.total_amount || 0), 0) || 0;
});

</script>

<template>
  <div class="space-y-6">
    <div class="bg-white rounded-xl shadow-sm border overflow-hidden">
      <div class="px-6 py-2 bg-gradient-to-r from-indigo-500 to-purple-600 text-white">
        <h3 class="text-lg font-bold">Order Items</h3>
      </div>
      <div class="px-6 space-y-4">
        <table class="w-full text-sm">
          <thead class="border-b">
            <tr class="text-left">
              <th class="pb-3 font-medium">Product</th>
              <th class="pb-3 text-center">Qty</th>
              <th class="pb-3 text-right">Price</th>
              <th class="pb-3 text-right">Total</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="item in order.orderItems" :key="item.id" class="border-2 bg-black/10">
              <td class="py-2">
                <div class="flex items-center gap-3">
                  <div class="w-12 h-12 bg-gray-400 border-2 border-dashed rounded-lg"></div>
                  <div>
                    <div class="font-medium space-x-1">
                      <span>{{ item.product?.name }}</span>
                      <span class="text-sm text-indigo-600">({{ item.product?.variant?.name }})</span>
                    </div>
                    <div class="text-xs text-gray-500" v-if="item.product?.sku">
                      SKU: {{ item.product?.sku || "-" }}
                    </div>
                  </div>
                </div>
              </td>
              <td class="text-center font-medium">{{ item.quantity }}</td>
              <td class="text-right">{{ item.unit_amount }}</td>
              <td class="text-right font-semibold text-primary">
                {{ item.total_amount }}
              </td>
            </tr>
          </tbody>
        </table>

        <!-- Grand Total Row -->
        <div class="font-bold mt-4">
          <div class="text-right" colspan="4">
            <span class="primary-bg text-white py-2 px-4">Grand Total: {{ grandTotal }}</span>
          </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 text-sm">
          <div class="bg-white rounded-lg border">
            <h4 class="font-bold mb-3 bg-black/10 px-4 py-2">Customer</h4>
            <div class="grid grid-cols-2">
              <p><strong>Email:</strong> {{ order.user?.email }}</p>
              <p><strong>Phone:</strong> {{ order.user?.phone || "—" }}</p>
              <p>
                <img v-if="order.delivery_proof" :src="order.delivery_proof" alt="Delivery proof" width="200"
                  height="200" class="col-span-2 underline">
                <strong><span>Name: </span>{{ order.user?.name }}</strong>
              </p>
            </div>
          </div>

          <div class="bg-white rounded-lg border">
            <h4 class="font-bold mb-3 bg-black/10 px-4 py-2">Delivery</h4>
            <div class="grid grid-cols-2">
              <p>
                <strong>Expected Time:</strong>
                {{
                  order.dispatch_time ?? 'N/A'
                }}
              </p>
              <p><strong>Payment Method:</strong> {{ order.payment_method || "N/A" }}</p>
              <p><strong>Delivered By:</strong> {{ order?.delivered_by?.name || "N/A" }}</p>
              <p class="capitalize">
                <strong>Delivery Through:</strong> {{ order.delivery_through || "TBD" }}
              </p>
              <p><strong>Remarks:</strong> {{ order.remarks || "TBD" }}</p>

              <div v-if="order?.delivered_by">
                <Link :href="route('admin.registered-users.show', order?.delivered_by?.id)">
                <strong class="space-x-1">
                  <span>Delivered By:</span>
                  <span>{{ order?.delivered_by?.name }}</span>
                </strong>
                </Link>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>

</template>
