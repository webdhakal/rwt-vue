<script setup>
import { ref, computed, watch } from "vue";
import { useForm, router, Link } from "@inertiajs/vue3";
import { pickBy, throttle } from "lodash";
import AuthenticatedLayout from "@/Pages/Layouts/AuthenticatedLayout.vue";
import Pagination from "@/Components/Pagination.vue";
import NoData from "@/Components/Tables/NoData.vue";
import Button from "@/Components/Button/Button.vue";
import {
  PhDownload,
  PhPencil,
  PhSignIn,
  PhTrash,
  PhUpload,
  PhX,
} from "@phosphor-icons/vue";
import { usePage } from "@inertiajs/vue3";
import { getNested, setNested, usePagePayload } from "@/Composables/utils";
import DynamicFields from "@/Components/DynamicFields.vue";
import CsvImportModal from "@/Components/CsvImportModal.vue";
import ActionDropDown from "@/Components/Forms/ActionDropDown.vue";
import { showAction } from "@/Components/Modals/showAction";

const props = defineProps({
  users: { type: Object, required: true },
  pagination: { type: Object, required: true },
  sites: { type: Array, required: false, default: () => [] },
});

const page = usePage();

const hasQueryParams = page.url.includes("?");

const updating = ref(null);
const Open = ref(false);

const selectedUserId = ref(null);
const selectedUserName = ref(null);

const csvModalOpen = ref(false);

const selectedType = ref("user");

const openCsvModalForUser = (userId, userName) => {
  selectedUserId.value = userId;
  selectedUserName.value = userName;
  csvModalOpen.value = true;
};

const form = useForm({
  id: "",
  site_id: "",
  name: "",
  email: "",
  phone: "",
  role: "",
  status: "",
  abn_number: "",
  relation: {
    address: {
      address_line1: "",
      address_line2: "",
      state: 250,
      city: 2059,
      postal_code: "",
      country: 14, // Default AU
    },
  },
});

function initUpdate(user) {
  Open.value = true;
  updating.value = user;

  form.id = user.id;
  form.has_company = user.has_company;
  form.site_id = user.site_id;
  form.name = user.name;
  form.email = user.email;
  form.phone = user.phone;
  form.role = user.role;
  form.status = user.status;
  form.abn_number = user.abn_number;
  form.relation.address.address_line1 = user?.address?.address_line1;
  form.relation.address.address_line2 = user?.address?.address_line2;
  form.relation.address.state = user?.address?.state;
  form.relation.address.city = user?.address?.city;
  form.relation.address.postal_code = user?.address?.postal_code;
  form.relation.address.country = user?.address?.country;
}

const params = ref({
  search: "",
});

const { data: users, pagination, compact } = usePagePayload();

// ——— Helper functions ———
const showAlert = (type, message) => {
  // You can use a notification library or native alert
  if (type === "error") {
    alert("Error: " + message);
  } else {
    alert(message);
  }
};

const downloadErrorReport = () => {
  if (!results.value || !results.value.errors) return;

  let csvContent = "Row,Errors\n";

  for (const [row, errors] of Object.entries(results.value.errors)) {
    const errorString = errors.join("; ");
    csvContent += `${row},"${errorString.replace(/"/g, '""')}"\n`;
  }

  const blob = new Blob([csvContent], { type: "text/csv;charset=utf-8;" });
  const url = URL.createObjectURL(blob);
  const link = document.createElement("a");
  link.href = url;
  link.download = `import-errors-${new Date().toISOString().split("T")[0]}.csv`;
  document.body.appendChild(link);
  link.click();
  document.body.removeChild(link);
  URL.revokeObjectURL(url);
};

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

function reset() {
  form.reset();
  Open.value = false;
}

function getRoleColor(role) {
  switch (role) {
    case "admin":
      return "bg-green-600 text-white px-3 rounded-full";
    case "staff":
      return "bg-yellow-400 text-black px-3 rounded-full";
    case "user":
      return "bg-blue-500 text-white px-3 rounded-full";
    default:
      return "bg-gray-400 text-black px-3 rounded-full";
  }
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

const selectedTypeLabel = computed(() =>
  selectedType.value === "company" ? "Company" : "User"
);

function submitForm() {
  form.type = selectedType.value;

  if (form.id) {
    form.patch(route("admin.registered-users.update", form.id), { onSuccess: reset });
    return;
  }

  form.post(route("admin.registered-users.store"), { onSuccess: reset });
}

async function confirmDelete(section) {
  const userAction = await showAction(
    "Delete Section",
    `You are deleting "${section?.name}", Are you sure?`
  );
  if (!userAction) return;

  router.delete(route("admin.registered-users.destroy", section.id), {
    preserveScroll: true,
    preserveState: false,
    onSuccess: () => {
      reset();
      router.reload({ only: ["users", "pagination"] });
    },
  });
}

// watch params and perform search (throttled)
watch(
  () => params.value,
  throttle(() => {
    const query = pickBy(params.value);
    // replace true to avoid adding to history too often
    router.get(route("admin.registered-users.index"), query, {
      replace: true,
      preserveState: true,
    });
  }, 500),
  { deep: true }
);
</script>

<style scoped>
.fade-enter-active,
.fade-leave-active {
  transition: opacity 0.2s;
}

.fade-enter-from,
.fade-leave-to {
  opacity: 0;
}
</style>

<template>
  <AuthenticatedLayout>

    <Head title="Registered Users" />

    <div class="flex flex-wrap gap-3 items-center justify-between mb-4">
      <div class="flex gap-2 items-center content-center">
        <div class="text-lg font-semibold text-black">Registered Users</div>
      </div>

      <div class="px-5 md:flex grid grid-cols-1 gap-2 justify-end items-center">
        <input id="search" type="text" v-model="params.search" placeholder="Search User"
          class="py-1.5 mb-2 md:mb-0 mr-4 px-4 text-black border border-gray-200 rounded-lg placeholder:text-black/50 primary-border-focus focus:ring-0 focus:shadow-none;" />
        <Link prefetch :href="route('admin.registered-users.create')"
          class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
          <Button name="Create" class="hover:opacity-80" />
        </Link>
      </div>
    </div>

    <div class="border bg-white border-black/10 p-5 mb-6 rounded-md">
      <div class="overflow-x-auto">
        <table class="table-hover whitespace-nowrap w-full">
          <thead>
            <tr>
              <th>Name</th>
              <th>Contact</th>
              <!-- <th>Status</th> -->
              <th>
                <span @click="sort('created_at')" class="cursor-pointer">Created at &duarr;</span>
              </th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(user, index) in users" :key="user.id">
              <td>
                <div class="flex items-center gap-2">
                  <img v-if="user.avatar" :src="user.avatar" class="w-8 h-8 rounded" />
                  <div v-else class="w-8 h-8 border bg-gray-200 flex items-center justify-center rounded">
                    {{ user.initials }}
                  </div>
                  <div>
                    <div class="font-semibold">{{ user.name }}</div>
                    <div class="text-xs text-gray-500" v-if="user.company_name">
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

              <!-- <td>
                <span class="rounded-full text-xs p-2" :class="statusClass(user.status)">{{ user.status }}</span>
              </td> -->

              <td class="whitespace-nowrap py-2">{{ user.created_at }}</td>

              <td>
                <div class="p-2 flex gap-2 align-center">
                  <ActionDropDown>
                    <Link prefetch :href="route('admin.registered-users.edit', user.id)"
                      class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                      <PhPencil class="w-5 h-5 mr-2" /> Edit
                    </Link>

                    <a :href="route('redirect-to-dashboard', user.id)" target="_blank" rel="noopener noreferrer"
                      class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                      <PhSignIn class="w-5 h-5 mr-2" /> Access Dashboard
                    </a>

                    <div title="Delete" @click="confirmDelete(user)"
                      class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                      <PhTrash class="w-5 h-5 mr-2" /> Delete
                    </div>

                    <!-- <div @click="openBarcodePrintDialog(product)"
                    class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 cursor-pointer">
                    <PhBarcode class="w-5 h-5 mr-2" /> Print Barcode
                  </div>

                  <a target="_blank" href="route('frontend.admin.products.show', product.slug)"
                    class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                    <PhLink class="w-5 h-5 mr-2" /> Product Details
                  </a>
                  <div @click="openQuickOrder(product)"
                    class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100 cursor-pointer">
                    <PhShoppingCart class="w-5 h-5 mr-2" /> Quick Purchase Link
                  </div> -->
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

        <CsvImportModal :user-id="selectedUserId" :user-name="selectedUserName" :is-open="csvModalOpen"
          @update:is-open="csvModalOpen = $event" />

        <NoData :data="users" />
        <Pagination :meta="pagination.meta" :key="pagination.meta.current_page" />
      </div>
    </div>

    <!-- Modal -->
    <transition name="fade">
      <div v-if="Open" class="fixed inset-0 bg-black/60 z-[999] overflow-y-auto">
        <div class="flex items-start justify-center min-h-screen px-4">
          <div class="bg-white relative shadow-3xl border-0 p-0 rounded-lg overflow-hidden w-full max-w-2xl my-8">
            <div class="flex bg-white border-b border-black/10 items-center justify-between px-5 py-3">
              <h5 class="font-semibold text-lg">
                {{ form.id ? "Update" : "Add" }} {{ selectedTypeLabel }}
              </h5>
              <button type="button" class="text-black/40 hover:text-black" @click="reset()">
                <PhX class="w-5 h-5" />
              </button>
            </div>

            <div class="px-8 py-6">
              <form @submit.prevent="submitForm">
                <div class="grid grid-cols-2 gap-4 text-sm text-black">
                  <DynamicFields v-for="field in dynamicFields(form)" :key="field.key" :field="field"
                    :model-value="getNested(form, field.key)"
                    @update:model-value="(value) => setNested(form, field.key, value)" />
                </div>

                <div class="flex justify-end items-center mt-6 gap-4">
                  <Button type="button" @click="reset()" name="Discard"
                    class="!border-gray-400 !text-black !bg-gray-300" />
                  <Button type="submit" :disabled="form.processing" :name="form.id ? 'Update' : 'Create'" />
                </div>
              </form>
            </div>
          </div>
        </div>
      </div>
    </transition>
  </AuthenticatedLayout>
</template>
