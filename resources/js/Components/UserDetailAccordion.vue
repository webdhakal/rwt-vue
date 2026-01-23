<script setup>
import { ref, computed, nextTick } from "vue";
import { router, useForm } from "@inertiajs/vue3";
import AuthenticatedLayout from "@/Pages/Layouts/AuthenticatedLayout.vue";
import UserDetailAccordion from "@/Components/UserDetailAccordion.vue";
import Input from "@/Components/Forms/Input.vue";
import Select from "@/Components/Forms/Select.vue";
import Checkbox from "@/Components/Checkbox.vue";
import Button from "@/Components/Button/Button.vue";
import InputLabel from "@/Components/InputLabel.vue";
import EditIcon from "@/Components/Icon/EditIcon.vue";
import { usePagePayload } from "@/Composables/utils";
import moment from "moment";
import ActionDropDown from "./Forms/ActionDropDown.vue";

const props = defineProps({
    user: Array,
});

const { compact } = usePagePayload()

const Open = ref(false);
const updating = ref(null);
const expandedUserId = ref(null);

/**
 * ✅ FLAT, STABLE FORM
 */
const form = useForm({
    user_id: null,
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
function initUpdate(user) {
    Open.value = true;
    updating.value = user;

    const wallet = user.wallet;
    form.user_id = user.id;
    form.original_balance = user.original_balance ?? ''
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
    expandedUserId.value =
        expandedUserId.value === id ? null : id;

    nextTick(() => {
        document
            .getElementById(`user-details-${id}`)
            ?.scrollIntoView({ behavior: "smooth", block: "center" });
    });
}

const roleColors = {
    admin: "bg-green-600 text-white",
    staff: "bg-yellow-400 text-black",
    user: "bg-blue-500 text-white",
    default: "bg-gray-400 text-black",
};

function getRoleColor(role) {
    return roleColors[role] ?? roleColors.default;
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
    <!-- <div v-if="Open" :class="classes">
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
                                    <InputLabel for="start_date">Start Date</InputLabel>
                                    <Input id="start_date" v-model="form.start_date" :error="form.errors.start_date"
                                        placeholder="Start Date" required type="date" />
                                </div>
                            </div>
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
    </div> -->

    <div class="border bg-white border-black/10 p-5 rounded-md">
        <div class="table-responsive">
            <table class="table-hover whitespace-nowrap w-full">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Contact</th>
                        <th>Role / Type</th>
                        <!-- <th>Status</th> -->
                        <th>
                            <span @click="sort('created_at')" class="cursor-pointer">Created at &duarr;</span>
                        </th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="user in user?.staffs" :key="user.id">
                        <td>
                            <div class="flex items-center gap-2">
                                <img v-if="user.avatar" :src="user.avatar" class="w-8 h-8 rounded" />
                                <div v-else class="w-8 h-8 border bg-gray-200 flex items-center justify-center rounded">
                                    {{ user.initials }}
                                </div>
                                <div>
                                    <div class="font-semibold">
                                        {{ user.name ?? user.first_name + " " + (user.last_name || "") }}
                                    </div>
                                    <div class="text-xs text-gray-500">
                                        {{ user.company_name ?? "" }}
                                    </div>
                                </div>
                            </div>
                        </td>

                        <td>
                            <div class="text-sm">
                                <span class="font-semibold">Email:</span> {{ user.email }}
                            </div>
                            <div class="text-sm">
                                <span class="font-semibold">Phone:</span> {{ user.phone }}
                            </div>
                            <div class="text-sm">
                                <span class="font-semibold">Address:</span>
                                {{ user?.address?.full_address ?? "-" }}
                            </div>
                        </td>

                        <td>
                            <div>
                                <span class="text-xs p-2 rounded-full" :class="getRoleColor(user.role)">
                                    {{ user.role ?? "N/A" }}
                                </span>
                            </div>
                        </td>

                        <!-- <td>
                            <span class="rounded-full text-xs p-2" :class="statusClass(user.status)">{{ user.status
                            }}</span>
                        </td> -->

                        <td class="whitespace-nowrap py-2">{{ user.created_at }}</td>

                        <td>
                            <div class="p-2 flex gap-2 align-center">
                                <ActionDropDown @click.stop>
                                    <Link prefetch :href="route('admin.internal-users.edit', user.id)"
                                        class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                                    <PhPencil class="w-5 h-5 mr-2" /> Edit
                                    </Link>

                                    <a :href="route('redirect-to-dashboard', user.id)" target="_blank"
                                        rel="noopener noreferrer"
                                        class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                                        <PhSignIn class="w-5 h-5 mr-2" /> Access Dashboard
                                    </a>

                                    <div title="Delete" @click="confirmDelete(user)"
                                        class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                                        <PhTrash class="w-5 h-5 mr-2" /> Delete
                                    </div>
                                </ActionDropDown>

                                <div v-if="user.has_company" title="Upload Csv" @click="csvModalOpen = true"
                                    class="flex items-center text-sm text-gray-700 hover:bg-gray-100">
                                    <PhUpload class="w-5 h-5 mr-2" @click="openCsvModalForUser(user.id, user.name)" />
                                </div>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
            <NoData :data="props.companies" />
        </div>
    </div>
</template>
