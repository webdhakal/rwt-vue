<template>
    <div>
        <!-- Trigger Button -->
        <button @click="openWalletPopup = true" class="flex gap-2 items-center text-blue-600 hover:underline">
            <span>
                <PhWallet />
            </span>
            <span>View Wallet</span>
        </button>

        <!-- Popup Modal -->
        <div v-if="openWalletPopup" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50">
            <div class="bg-white rounded-lg shadow-lg w-full max-w-2xl p-6 relative">

                <!-- Close Button -->
                <button class="absolute top-2 right-2 text-gray-600 hover:text-gray-800"
                    @click="openWalletPopup = false">
                    ✖
                </button>

                <h2 class="text-xl font-semibold mb-4">
                    {{ user.name }} — Site Wallet Details
                </h2>

                <!-- Site Wallet Table -->
                <table class="w-full border-collapse">
                    <thead>
                        <tr class="bg-gray-100">
                            <th class="border px-3 py-2 text-left">Site</th>
                            <th class="border px-3 py-2 text-left">Balance</th>
                            <th class="border px-3 py-2 text-left">Type</th>
                            <th class="border px-3 py-2 text-left">Validity</th>
                            <th class="border px-3 py-2 text-left">Overdue Carry</th>
                        </tr>
                    </thead>

                    <tbody>
                        <tr v-for="site in user.sites" :key="site.id" class="hover:bg-gray-50">
                            <td class="border px-3 py-2">{{ site.name }}</td>

                            <td class="border px-3 py-2">
                                {{ site?.wallet?.balance ?? "—" }}
                            </td>

                            <td class="border px-3 py-2 capitalize">
                                {{ site?.wallet?.recurring_type ?? "—" }}
                            </td>

                            <td class="border px-3 py-2">
                                {{ site?.wallet?.validity_date ?? "—" }}
                            </td>

                            <td class="border px-3 py-2">
                                <span :class="site?.wallet?.overdue_carry ? 'text-green-600' : 'text-red-600'">
                                    {{ site?.wallet?.overdue_carry ? 'Yes' : 'No' }}
                                </span>
                            </td>
                        </tr>
                    </tbody>
                </table>

                <div class="mt-6 text-right">
                    <button @click="openWalletPopup = false" class="px-4 py-2 bg-gray-200 hover:bg-gray-300 rounded-md">
                        Close
                    </button>
                </div>

            </div>
        </div>
    </div>
</template>

<script setup>
import { ref } from "vue";
import { PhWallet } from "@phosphor-icons/vue";

const props = defineProps({
    user: { type: Object, required: true },
});

console.log(props.user);

const openWalletPopup = ref(false);
</script>
