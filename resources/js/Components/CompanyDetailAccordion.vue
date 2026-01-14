<script setup>
import { ref, computed, nextTick } from "vue";
import { router, useForm } from "@inertiajs/vue3";
import AuthenticatedLayout from "@/Pages/Layouts/AuthenticatedLayout.vue";
import CompanyDetailAccordion from "@/Components/CompanyDetailAccordion.vue";
import Input from "@/Components/Forms/Input.vue";
import Select from "@/Components/Forms/Select.vue";
import Checkbox from "@/Components/Checkbox.vue";
import Button from "@/Components/Button/Button.vue";
import InputLabel from "@/Components/InputLabel.vue";
import EditIcon from "@/Components/Icon/EditIcon.vue";
import { usePagePayload } from "@/Composables/utils";
import moment from "moment";

const props = defineProps({
    company: Array,
});

const { compact } = usePagePayload()

const Open = ref(false);
const updating = ref(null);
const expandedCompanyId = ref(null);

/**
 * ✅ FLAT, STABLE FORM
 */
const form = useForm({
    company_id: null,
    original_balance: null,
    recurring_type: "monthly",
    // status: true,
    start_date: null,
    overdue_carry: false,
});

/**
 * Reset modal
 */
function reset() {
    Open.value = false;
    updating.value = null;
    form.reset();
}

/**
 * Init edit from hydrated wallet (NO API)
 */
function initUpdate(company) {
    Open.value = true;
    updating.value = company;

    const wallet = company.wallet;
    form.company_id = company.id;
    form.original_balance = company.original_balance ?? ''
    form.recurring_type = wallet?.recurring_type ?? "monthly";
    // form.status = wallet?.status ?? true;
    form.start_date = moment(wallet.start_date).format("YYYY-MM-DD")
    form.overdue_carry = wallet?.overdue_carry;
}

/**
 * Submit wallet update
 */
function submitForm() {
    router.patch(
        route("admin.companies.update", updating.value.id),
        {
            original_balance: form.original_balance,
            wallet: {
                recurring_type: form.recurring_type,
                status: form.status,
                start_date: form.start_date,
                meta: {
                    overdue_carry: form.overdue_carry,
                },
            },
        },
        {
            onSuccess: () => {
                form.reset();
                router.visit(route("admin.companies.index"));
            },
        }
    );
}

/**
 * Accordion toggle
 */
function toggleExpand(id) {
    expandedCompanyId.value =
        expandedCompanyId.value === id ? null : id;

    nextTick(() => {
        document
            .getElementById(`company-details-${id}`)
            ?.scrollIntoView({ behavior: "smooth", block: "center" });
    });
}

/**
 * Status badge
 */
const classes = computed(() => {
    return Open || OpenProduct
        ? "fixed inset-0 bg-black/60 z-[999] hidden overflow-y-auto !block"
        : "fixed inset-0 bg-black/60 z-[999] hidden overflow-y-auto";
});

function statusClass(status) {
    return {
        active: "bg-green-500/10 text-green-700 border-green-500",
        inactive: "bg-gray-100 text-gray-600 border-gray-300",
        pending: "bg-red-500/10 text-red-600 border-red-500",
    }[status] ?? "bg-gray-100 text-gray-600";
}
</script>

<template>
    <div class="px-4 rounded-xl shadow-sm border overflow-hidden" v-if="company">
        <div class="bg-gradient-to-r from-indigo-500 to-purple-600 text-white">
            <h3 class="text-lg font-bold">All Sites</h3>
        </div>
    </div>

    <div v-if="Open" :class="classes">
        <div class="flex items-start justify-center min-h-screen px-4">
            <div class="bg-white relative shadow-3xl border-0 p-0 rounded-lg overflow-hidden w-full max-w-lg my-8">
                <div class="flex bg-white border-b border-black/10 items-center justify-between px-5 py-3">
                    <h5 class="font-semibold text-lg">
                        {{ updating != null ? `Update ${updating.name}` : 'Apply For Credit Account' }}
                    </h5>
                    <button class="text-black/40 hover:text-black" type="button" @click="reset()">
                        <ph-x :size="32" class="w-5 h-5" />
                    </button>
                </div>

                <div class="p-5">
                    <form method="POST" @submit.prevent="submitForm">
                        <div class="text-sm text-black space-y-3">
                            <div class="mt-1">
                                <InputLabel for="original_balance">Credit Amount</InputLabel>
                                <Input id="original_balance" v-model="form.original_balance"
                                    :error="form.errors.original_balance" placeholder="Credit amount" required
                                    type="text" />
                            </div>

                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <InputLabel for="type">Credit Recurring Type</InputLabel>
                                    <Select id="type" v-model="form.recurring_type" :error="form.errors.recurring_type"
                                        required placeholder="Select Type">
                                        <option value="">Select Type</option>
                                        <option v-for="type in compact.creditTypes" :key="type.value"
                                            :value="type.value" :selected="type.value == form.recurring_type">
                                            {{ type.label }}
                                        </option>
                                    </Select>
                                </div>

                                <div>
                                    <InputLabel for="start_date">Budget Cycle Start Time</InputLabel>
                                    <Input id="start_date" v-model="form.start_date" :error="form.errors.start_date"
                                        placeholder="Start Date" required type="date" />
                                </div>
                            </div>

                            <!-- <div>
                                <InputLabel for="status">Status</InputLabel>
                                <Select id="status" v-model="form.status">
                                    <option :value="true">Active</option>
                                    <option :value="false">Inactive</option>
                                </Select>
                            </div> -->
                        </div>

                        <div class="py-3 flex gap-2 items-center">
                            <Checkbox id="overdue_carry" class="size-5 border border-black" v-model="form.overdue_carry"
                                :error="form.errors.overdue_carry" />
                            <InputLabel for="overdue_carry">
                                Overdue carry for upcoming months
                            </InputLabel>
                        </div>


                        <div class="flex justify-end items-center mt-8 gap-4">
                            <Button type="button" @click="reset()" name="Discard" class="!bg-gray-300" />

                            <Button :disabled="form.processing" type="submit"
                                :name="updating != null ? 'Update' : 'Create'">
                            </Button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="border bg-white border-black/10 p-5 rounded-md">
        <div class="table-responsive">
            <table class="table-hover">
                <thead>
                    <tr>
                        <th><span @click="sort('name')">Site Name</span></th>
                        <th><span @click="sort('parent_id')">Contact Information</span></th>
                        <th><span @click="sort('parent_id')">Balance</span></th>
                        <th><span @click="sort('parent_id')">Overdue Carry</span></th>
                        <th><span @click="sort('parent_id')">Requested At</span></th>
                        <th><span @click="sort('parent_id')">Date</span></th>
                        <th><span @click="sort('status')">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    <template v-for="company in props.company.sites" :key="company.id">
                        <!-- Main Row (clickable) -->
                        <tr class="cursor-pointer hover:bg-gray-50 transition-colors"
                            :class="{ 'bg-indigo-50': expandedCompanyId === company.id }"
                            @click="toggleExpand(company.id)">
                            <td>
                                <div class="flex items-center gap-2">
                                    <img v-if="company.avatar" :src="company.avatar" class="w-8 h-8 rounded" />
                                    <div v-else
                                        class="w-8 h-8 border bg-gray-200 flex items-center justify-center rounded">
                                        {{
                                            company.initials }}</div>
                                    <div>
                                        <div class="font-semibold">{{ company.name }}</div>
                                    </div>
                                </div>
                            </td>

                            <td>
                                <div class=" text-sm"><span class="font-semibold">Email:</span> {{ company.email }}
                                </div>
                                <div class="text-sm"><span class="font-semibold">Phone:</span> {{ company.phone }}
                                </div>
                                <div class="text-sm"><span class="font-semibold" v-if="company?.address">Address:</span>
                                    {{
                                        company?.address?.full_address
                                    }}</div>
                            </td>

                            <td class="text-sm w-60">
                                <div class="flex flex-col gap-1 align-center" v-if="company?.wallet?.balance">
                                    <span class="uppercase">({{ company?.wallet?.recurring_type }})</span>
                                    <span class="bg-gray-200 block">Original: {{ company?.original_balance }}</span>
                                    <span class="bg-gray-200">Current: {{ company?.wallet?.balance }}</span>
                                    <span class="bg-gray-200">Used: {{ company?.wallet?.used_balance ?? 0 }}</span>
                                </div>
                            </td>

                            <td class="whitespace-nowrap py-2" :class="{
                                'text-lightred': !company?.wallet?.overdue_carry,
                                'text-green-900': company?.wallet?.overdue_carry,
                            }">{{ company?.wallet?.overdue_carry ? 'Allowed' : 'Not Allowed' }}</td>

                            <td class="whitespace-nowrap py-2">{{ company?.wallet?.created_at }}</td>
                            <td class="whitespace-nowrap">
                                <div class="flex flex-col align-center" v-if="company?.wallet?.remaining_days">
                                    <span>Start Date: {{ company?.wallet?.start_date }}</span>
                                    <span>End Date: {{ company?.wallet?.end_date }}</span>
                                    <span class="bg-gray-300 p-2 w-max">Days Remain: {{ company?.wallet?.remaining_days
                                        }}</span>
                                </div>
                            </td>

                            <td>
                                <div class="flex items-center gap-3">
                                    <button @click.stop="initUpdate(company)" class="text-blue-600 hover:text-blue-800">
                                        <EditIcon />
                                    </button>

                                    <PhCaretDown
                                        :class="{ 'rotate-180 transform transition-transform': expandedOrderId === company.id }"
                                        class="w-5 h-5 text-gray-400 ml-auto" />
                                </div>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
            <NoData :data="props.companies" />
        </div>
    </div>
</template>
