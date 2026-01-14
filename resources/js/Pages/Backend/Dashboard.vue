<script setup>
import { usePagePayload } from "@/Composables/utils";
import AuthenticatedLayout from "@/Pages/Layouts/AuthenticatedLayout.vue";
import { PhActivity, PhAddressBook, PhAirplaneInFlight, PhCalendar, PhCalendarCheck, PhFiles, PhHandHeart, PhHouse, PhListChecks, PhNewspaper, PhPlanet, PhProjectorScreen, PhReceipt, PhShoppingBag, PhUsers } from "@phosphor-icons/vue";
import moment from "moment";
const props = defineProps({
    orders: {
        type: Object,
        required: true,
    },
    productCounts: {
        type: Number,
        required: true,
    },
    pagination: {
        type: Object,
        required: false,
    },
});

function getGreetings() {
    const hours = new Date().getHours();
    if (hours < 12) return "morning";
    if (hours < 18) return "afternoon";
    return "evening";
}

function statusClass(status) {
    return {
        pending: 'border border-lightred bg-lightred/10 text-lightred',
        active: 'border border-green-500 bg-green-500/10 text-green-700',
        inactive: 'border border-gray-300 bg-gray-100 text-gray-600',
    }[status] || 'border border-gray-300 bg-gray-100 text-gray-600';
}

</script>

<template>
    <AuthenticatedLayout>

        <Head title="Dashboard" />
        <div class="flex flex-wrap gap-3 items-center justify-between mb-4">
            <div class="font-bold text-lg inline-block">Good {{ getGreetings() }} !</div>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-6 gap-6">
            <div
                class="flex flex-col justify-center shadow-sm items-center gap-2 border border-dashed border-gray-500 p-4 rounded-md h-32 bg-white">
                <div class="flex gap-2 items-center">
                    <span class="font-bold text-4xl">{{ props.productCounts }}</span>
                    <PhShoppingBag class="w-12 h-12" />
                </div>
                <span class="font-semibold opacity-70 text-sm text-center">Total Product</span>
            </div>


        </div>

        <div class="w-full mt-5 mb-5">
            <div class="md:col-span-2 bg-white dark:bg-white/5 p-6 mb-4 rounded-2xl">
                <div class="flex content-center justify-between">
                    <h2 class="text-sm font-semibold text-black dark:text-white mb-4">
                        Latest Orders
                    </h2>
                </div>
                <div>
                    <table class="table-hover whitespace-nowrap">
                        <thead>
                            <tr>
                                <th>Order Code</th>
                                <th>Order For</th>
                                <th>Total</th>
                                <th>Order Date</th>
                                <th>Delivery Date</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(order, index) in props.orders.data" :key="order.id">
                                <td>
                                    {{ order.order_code }}
                                </td>
                                <td class="flex flex-col gap-1">
                                    <div class="flex gap-1"><span class="font-bold">Name:</span><span>{{
                                        order.user?.name }}</span></div>
                                    <div class="flex gap-1"><span class="font-bold">Email:</span><span>{{
                                        order.user?.email }}</span></div>
                                    <div v-if="order.user?.sites" class="flex gap-1"><span class="font-bold">Site
                                            Name:</span><span>{{
                                                order.user?.sites[0]?.name }}</span></div>
                                </td>
                                <td>
                                    {{ order.grand_total }}
                                </td>
                                <td>
                                    {{ order.created_at }}
                                </td>
                                <td>
                                    {{ order.dispatch_time }}
                                </td>
                                <td>
                                    <span :class="statusClass(order.status)"
                                        class="inline-flex items-center rounded text-xs justify-center px-2 py-1 text-black capitalize">{{
                                            order.status }}</span>
                                </td>
                            </tr>
                        </tbody>
                        <tbody v-if="props.orders.data.length === 0">
                            <tr>
                                <td colspan="5" class="pt-4 text-gray-600">No orders to show.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
