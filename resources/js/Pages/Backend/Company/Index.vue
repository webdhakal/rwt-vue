<script setup>
import { ref, computed, nextTick, watch } from "vue";
import { router, useForm } from "@inertiajs/vue3";
import { pickBy, throttle } from "lodash";
import AuthenticatedLayout from "@/Pages/Layouts/AuthenticatedLayout.vue";
import CompanyDetailAccordion from "@/Components/CompanyDetailAccordion.vue";
import Input from "@/Components/Forms/Input.vue";
import Select from "@/Components/Forms/Select.vue";
import Checkbox from "@/Components/Checkbox.vue";
import Button from "@/Components/Button/Button.vue";
import InputLabel from "@/Components/InputLabel.vue";
import EditIcon from "@/Components/Icon/EditIcon.vue";
import { usePagePayload } from "@/Composables/utils";
import NoData from "@/Components/Tables/NoData.vue";
import Pagination from "@/Components/Pagination.vue";
import moment from "moment";
import CopyText from "@/Components/CopyText.vue";

const props = defineProps({
  companies: Array,
});

const { data: companies, pagination, compact } = usePagePayload();
const params = ref({
  search: "",
});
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
 * Init edit from hydrated wallet
 */
function initUpdate(company) {
  Open.value = true;
  updating.value = company;

  const wallet = company?.wallet || {};

  form.company_id = company.id;
  form.original_balance = company.original_balance ?? "";
  form.recurring_type = wallet.recurring_type ?? "monthly";
  // form.status = wallet.status ?? true
  form.overdue_carry = wallet.overdue_carry ?? false;
  form.start_date = moment(wallet.start_date).format("YYYY-MM-DD");

  form.clearErrors();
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
  expandedCompanyId.value = expandedCompanyId.value === id ? null : id;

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
  return (
    {
      active: "bg-green-500/10 text-green-700 border-green-500",
      inactive: "bg-gray-100 text-gray-600 border-gray-300",
      pending: "bg-red-500/10 text-red-600 border-red-500",
    }[status] ?? "bg-gray-100 text-gray-600"
  );
}

// watch params and perform search (throttled)
watch(
  () => params.value,
  throttle(() => {
    const query = pickBy(params.value);
    // replace true to avoid adding to history too often
    router.get(route("admin.companies.index"), query, {
      replace: true,
      preserveState: true,
    });
  }, 500),
  { deep: true }
);
</script>

<template>
  <AuthenticatedLayout>

    <Head title="Credit Management" />

    <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-4 mb-4">
      <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
        <!-- Page Title -->
        <div class="flex items-center gap-3">
          <div>
            <h1 class="text-xl font-bold text-gray-900">Credit Management</h1>
            <p class="text-sm text-gray-500 mt-1">
              Manage your credit accounts for companies
            </p>
          </div>
        </div>

        <!-- Top Actions -->
        <div class="flex flex-wrap items-center gap-3">
          <!-- Search -->
          <div class="relative flex-1">
            <PhMagnifyingGlass class="absolute left-3 top-1/2 transform -translate-y-1/2 w-4 h-4 text-gray-500" />
            <Input id="search" type="text" v-model="params.search" placeholder="Search ..." class="pl-10 !mt-0" />
          </div>

          <Button @click="Open = !Open" name="Create New" class="hover:opacity-80 text-nowrap text-center"></Button>
        </div>
      </div>
    </div>

    <div v-if="Open" :class="classes">
      <div class="flex items-start justify-center min-h-screen px-4">
        <div class="bg-white relative shadow-3xl border-0 p-0 rounded-lg overflow-hidden w-full max-w-lg my-8">
          <div class="flex bg-white border-b border-black/10 items-center justify-between px-5 py-3">
            <h5 class="font-semibold text-lg">
              {{
                updating != null ? `Update ${updating.name}` : "Apply For Credit Account"
              }}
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
                  <Input id="original_balance" v-model="form.original_balance" :error="form.errors.original_balance"
                    placeholder="Credit amount" required type="text" />
                </div>

                <!-- <div class="grid grid-cols-2 gap-2">
                  <div>
                    <InputLabel for="type">Credit Recurring Type</InputLabel>
                    <Select id="type" v-model="form.recurring_type" :error="form.errors.recurring_type" required
                      placeholder="Select Type">
                      <option value="">Select Type</option>
                      <option v-for="type in compact.creditTypes" :key="type.value" :value="type.value"
                        :selected="type.value == form.recurring_type">
                        {{ type.label }}
                      </option>
                    </Select>
                  </div>

                  <div>
                    <InputLabel for="start_date">Start Date</InputLabel>
                    <Input id="start_date" type="date" v-model="form.start_date" :error="form.errors.start_date"
                      required />
                  </div>
                </div> -->

                <!-- <div>
                  <InputLabel for="status">Status</InputLabel>
                  <Select id="status" v-model="form.status">
                    <option :value="true">Active</option>
                    <option :value="false">Inactive</option>
                  </Select>
                </div> -->
              </div>

              <!-- <div class="py-3 flex gap-2 items-center">
                <Checkbox id="overdue_carry" class="size-5 border border-black" v-model="form.overdue_carry"
                  :error="form.errors.overdue_carry" />
                <InputLabel for="overdue_carry">
                  Overdue carry for upcoming months
                </InputLabel>
              </div> -->

              <div class="flex justify-end items-center mt-8 gap-4">
                <Button type="button" @click="reset()" name="Discard" class="!bg-gray-300" />

                <Button :disabled="form.processing" type="submit" :name="updating != null ? 'Update' : 'Create'">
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
              <th><span @click="sort('name')">Company Name</span></th>
              <th><span @click="sort('parent_id')">Contact Information</span></th>
              <th><span @click="sort('parent_id')">ABN Number</span></th>
              <th class="space-x-1">
                <span @click="sort('parent_id')">Balance</span><span>({{ $page.props.currency }})</span>
              </th>
              <!-- <th><span @click="sort('parent_id')">Overdue Carry</span></th> -->
              <th><span @click="sort('parent_id')">Requested At</span></th>
              <!-- <th><span @click="sort('parent_id')">Remainings</span></th> -->
              <th><span @click="sort('status')">Actions</span></th>
            </tr>
          </thead>
          <tbody>
            <template v-for="company in companies" :key="company.id">
              <!-- Main Row (clickable) -->
              <tr class="cursor-pointer hover:bg-gray-50 transition-colors"
                :class="{ 'bg-indigo-50': expandedCompanyId === company.id }" @click="toggleExpand(company.id)">
                <td>
                  <div class="flex items-center gap-2">
                    <img v-if="company.avatar" :src="company.avatar" class="w-8 h-8 rounded" />
                    <div v-else class="w-8 h-8 border bg-gray-200 flex items-center justify-center rounded">
                      {{ company.initials }}
                    </div>
                    <div class="relative">
                      <div class="font-semibold">
                        {{ company.name }}
                        <span class="absolute -top-4 -right-4 text-primary-800 text-sm p-1 rounded-full">{{
                          company?.sites?.length }}</span>
                      </div>
                      <div class="text-xs text-gray-500">
                        {{ company.company_name ?? "" }}
                      </div>
                    </div>
                  </div>
                </td>

                <td>
                  <div class="text-sm">
                    <span class="font-semibold">Email:</span> {{ company.email }}
                  </div>
                  <div class="text-sm">
                    <span class="font-semibold">Phone:</span> {{ company.phone }}
                  </div>
                  <div class="text-sm">
                    <span class="font-semibold" v-if="company?.address">Address:</span>
                    {{ company?.address?.full_address }}
                  </div>
                </td>

                <td>
                  <span v-if="company.abn_number" class="font-semibold border p-2 bg-gray-300 rounded-full">
                    <CopyText :text="company.abn_number">
                      {{ company.abn_number }}
                    </CopyText>
                  </span>
                  <span v-else class="font-semibold border p-2 bg-gray-300 rounded-full">N/A</span>
                </td>

                <td class="text-sm w-60">
                  <div class="flex flex-col gap-1 align-center" v-if="company?.wallet">
                    <span class="uppercase">({{ company?.wallet?.recurring_type }})</span>
                    <span class="bg-gray-200 block">Original: {{ company?.original_balance }}</span>
                    <span class="bg-gray-200">Current: {{ company?.wallet?.balance ?? 0 }}</span>
                    <span class="bg-gray-200">Used: {{ company?.wallet?.used_balance ?? 0 }}</span>
                  </div>

                  <div v-else class="bg-black/20 rounded-full text-center inline-block p-2">
                    No wallet
                  </div>
                </td>

                <!-- <td class="whitespace-nowrap py-2" :class="{
                  'text-lightred': !company?.wallet?.overdue_carry,
                  'text-green-900': company?.wallet?.overdue_carry,
                }">
                  {{ company?.wallet?.overdue_carry ? "Allowed" : "Not Allowed" }}
                </td> -->

                <td class="whitespace-nowrap py-2">{{ company?.wallet?.created_at }}</td>

                <!-- <td class="whitespace-nowrap">
                  <div class="flex flex-col align-center" v-if="company?.wallet?.remaining_days">
                    <span>Start Date: {{ company?.wallet?.start_date }}</span>
                    <span>End Date: {{ company?.wallet?.end_date }}</span>
                    <span class="bg-gray-300 p-2 w-max">Days Remain: {{ company?.wallet?.remaining_days }}</span>
                  </div>
                </td> -->

                <td>
                  <div class="flex items-center gap-3">
                    <button @click.stop="initUpdate(company)" class="text-blue-600 hover:text-blue-800">
                      <EditIcon />
                    </button>

                    <PhCaretDown :class="{
                      'rotate-180 transform transition-transform':
                        expandedOrderId === company.id,
                    }" class="w-5 h-5 text-gray-400 ml-auto" />
                  </div>
                </td>
              </tr>

              <!-- Expandable Row (MUST be a <tr><td colspan="all">) -->
              <tr v-if="expandedCompanyId === company.id" :id="`company-details-${company.id}`">
                <td colspan="7" class="p-0">
                  <div
                    class="bg-gray-50 border-t border-gray-200 box-shadow: rgba(6, 24, 44, 0.4) 0px 0px 0px 2px, rgba(6, 24, 44, 0.65) 0px 4px 6px -1px, rgba(255, 255, 255, 0.08) 0px 1px 0px inset;">
                    <div class="p-6 animate-in slide-in-from-top duration-300">
                      <CompanyDetailAccordion :company="company" />
                    </div>
                  </div>
                </td>
              </tr>
            </template>
          </tbody>
        </table>
        <NoData :data="companies" />
        <Pagination :meta="pagination.meta" :key="pagination.meta.current_page" />
      </div>
    </div>
  </AuthenticatedLayout>
</template>
