<script setup>
import { useForm, router } from "@inertiajs/vue3";
import { computed, ref, } from "vue";
import Pagination from "@/Components/Pagination.vue";

import NoData from "@/Components/Tables/NoData.vue";
import AuthenticatedLayout from "@/Pages/Layouts/AuthenticatedLayout.vue";
import EditIcon from "@/Components/Icon/EditIcon.vue";
import DeleteIcon from "@/Components/Icon/DeleteIcon.vue";

import { PhX } from "@phosphor-icons/vue";
import Button from "@/Components/Button/Button.vue";
import InputLabel from "@/Components/InputLabel.vue";
import Input from "@/Components/Forms/Input.vue";
import Select from "@/Components/Forms/Select.vue";

import { useBeforeUnload } from "@/Composables/beforeUnload";

import moment from "moment";
const props = defineProps({
  bookings: Object,
  destinations: Object,
  offices: Object,
  filters: Object,
});

const Open = ref(false);
const isSubmit = ref(false);
const currentBooking = ref(null);

const bookingStatus = {
  0: "Pending",
  1: "Approved",
  2: "Rejected",
};


const initialState = {
  'id': '',
  'name': '',
  'email': '',
  'phone': '',
  'destination': '',
  'study': '',
  'office': '',
  'intake': '',
  'class': '',
  'message': '',
  'consent': 1,
  'status': 0,
};
const form = useForm(initialState);

function openDialog(data = null) {
  if (data) {
    currentBooking.value = data;
    form.id = data.id;
    form.name = data.name;
    form.email = data.email;
    form.phone = data.phone;
    form.destination = data.destination;
    form.study = data.study;
    form.office = data.office;
    form.intake = data.intake;
    form.class = data.class;
    form.message = data.message;
    form.status = data.status;
    form.consent = data.consent;
    form.defaults();
  } else {
    currentBooking.value = null;
  }

  Open.value = true;
}

function reset(force = false) {
  if (!confirmReset(force)) {
    return;
  }
  form.defaults(initialState);
  form.reset();
  currentBooking.value = null;

  Open.value = false;
}

function confirmReset(force) {
  if (!force && form.isDirty) {
    return confirm("You have unsaved changes. Do you want to discard them?");
  }
  return true;
}

// Utility functions for documents
function formatFileSize(bytes) {
  if (bytes === 0) return '0 Bytes';
  const k = 1024;
  const sizes = ['Bytes', 'KB', 'MB', 'GB'];
  const i = Math.floor(Math.log(bytes) / Math.log(k));
  return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
}

function getDocumentUrl(document) {
  // Try using the file_url attribute first if it exists
  if (document.file_url) {
    return document.file_url;
  }

  // Fallback to constructing the URL from file_path
  if (document.file_path) {
    return `/storage/${document.file_path}`;
  }

  // Last resort - try file_name
  return `/storage/uploads/bookings/${document.booking_id}/${document.file_name}`;
}

useBeforeUnload(
  () => form.isDirty && isSubmitting.value,
  'You have unsaved changes. Are you sure you want to navigate away?'
)

function submitForm() {
  isSubmit.value = true;
  if (form.id) {
    form.post(route("admin.booking.update", form.id), {
      onSuccess: () => reset(true),
    });
  }
  else {
    form.post(route("admin.booking.store"), {
      onSuccess: () => reset(true),
    });
  }
  isSubmit.value = false;
}
const classes = computed(() => {
  return Open
    ? "!block"
    : "";
});

function deleteData(data) {
  confirm(`Are you sure you want to delete ${data.name} 's booking?`) &&
    router.get(route("admin.booking.delete", data.id), {
      preserveScroll: true,
    });
}

</script>
<template>
  <AuthenticatedLayout>

    <Head title="Booking" />

    <div class="flex flex-wrap gap-3 items-center justify-between mb-4">
      <div class="flex gap-2 items-center content-center">
        <div class="text-lg font-semibold text-black">Booking List</div>
        <div class="overflow-x-auto mb-0 pb-0">
          <ul class="flex mb-0 text-sm font-medium text-center text-black/50">
            <li class="m-1">
              <Select v-model="params.status" class="!mt-0 !py-1 !min-w-[120px]">
                <option value="">All Status</option>
                <option value="0">Pending</option>
                <option value="1">Approved</option>
                <option value="2">Rejected</option>
              </Select>
            </li>

            <li class="m-1">
              <Select v-model="params.source" class="!mt-0 !py-1 !min-w-[120px]">
                <option value="">All Source</option>
                <option value="general">General</option>
                <option value="test">From Tests</option>
                <option value="blog">From Blogs</option>
                <option value="destination">From Destinations</option>
              </Select>
            </li>
          </ul>
        </div>
      </div>
      <div class="px-5 md:flex gird grid-cols-1 justify-end items-center">
        <input id="search" type="text" v-model="params.search" placeholder="Search Booking"
          class="py-1.5 mb-2 md:mb-0 mr-4 px-4 text-black border border-gray-200 rounded-lg placeholder:text-black/50 primary-border-focus focus:ring-0 focus:shadow-none;" />
        <Button @click="openDialog()" name="Create Booking" class="hover:opacity-80"></Button>
      </div>
    </div>

    <div class="border bg-white border-black/10 p-5 mb-6 rounded-md">
      <div class="overflow-x-auto">
        <table class="table-hover whitespace-nowrap">
          <thead>
            <tr>
              <th>#</th>
              <th>Full Name</th>
              <th>Contact</th>
              <th>Study</th>
              <th>Status</th>
              <th>Source</th>
              <th>
                <span @click="sort('created_at')">Created at &duarr;</span>
              </th>
              <th>
                <span @click="sort('updated_at')">Updated at &duarr;</span>
              </th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(item, index) in bookings.data" :key="item.id">
              <td>{{ ((bookings.current_page - 1) * bookings.per_page) + (index + 1) }}</td>
              <td>
                {{ item?.name ?? "-" }}
              </td>
              <td>
                {{ item?.phone }}<br>
                <span class="text-xs text-dark-800">{{ item?.email }}</span>
              </td>
              <td>
                {{ item?.study ?? "-" }}
                {{ item?.destination ?? "-" }}<br>
                <span class="text-xs text-dark-800">{{ item?.intake }}</span>
              </td>
              <td>{{ item?.office ?? "-" }}<br>
                <span class="rounded-full text-xs px-2 py-0.5 text-gray-500 border-2 border-gray-400"
                  :class="item.status == 0 ? ' text-yellow-600' : item.status == 1 ? ' text-green-900' : ' text-red-600'">
                  {{ bookingStatus[item.status] }}
                </span>
              </td>
              <td>
                {{ item?.type }}
              </td>
              <td class="whitespace-nowrap py-2">
                {{ moment(item.created_at).calendar() }}
              </td>
              <td class="whitespace-nowrap py-2">
                {{ moment(item.updated_at).calendar() }}
              </td>
              <td class="p-2">
                <div class="flex items-center justify-center space-x-2">
                  <button @click="openDialog(item)">
                    <EditIcon />
                  </button>
                  <button @click="deleteData(item)">
                    <DeleteIcon />
                  </button>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
        <NoData :data="bookings.data" />
        <Pagination :links="bookings.links" />
      </div>
    </div>

    <div v-if="Open" class="fixed inset-0 bg-black/60 z-[999] hidden overflow-y-auto" :class="classes">
      <div class="flex items-start justify-center min-h-screen px-4">
        <div class="bg-white relative shadow-3xl border-0 p-0 rounded-lg overflow-hidden w-full max-w-lg my-8">
          <div class="flex bg-white border-b border-black/10 items-center justify-between px-5 py-3">
            <h5 class="font-semibold text-lg">{{ `${form.id ? 'Update' : 'Add'}` }} Booking</h5>
            <button type="button" class="text-black/40 hover:text-black" @click="reset()">
              <PhX class="w-5 h-5" :size="32" />
            </button>
          </div>
          <div class="px-8 py-4">
            <form @submit.prevent="submitForm" method="POST">
              <div class="grid grid-cols-1 md:grid-cols-2 gap-2 text-sm text-black ">

                <div class="mb-5">
                  <InputLabel>Name</InputLabel>
                  <Input :error="form.errors.name" id="note" v-model="form.name" placeholder="Name" />
                </div>

                <div class="mb-5">
                  <InputLabel>Email</InputLabel>
                  <Input type="email" :error="form.errors.email" v-model="form.email" placeholder="Email" />
                </div>

                <div class="mb-5">
                  <InputLabel>Phone</InputLabel>
                  <Input type="tel" :error="form.errors.phone" id="phone" v-model="form.phone" placeholder="Phone" />
                </div>

                <div class="mb-5">
                  <InputLabel>Destination</InputLabel>
                  <Select v-model="form.destination" :error="form.errors.destination">
                    <option value="">Select Destination</option>
                    <option v-for="{ name } in props.destinations">{{ name }}</option>
                  </Select>
                </div>

                <div class="mb-5">
                  <InputLabel>Study</InputLabel>
                  <Select v-model="form.study" :error="form.errors.study">
                    <option value="">Select Study</option>
                    <option>Bachelor</option>
                    <option>Master</option>
                  </Select>
                </div>

                <div class="mb-5">
                  <InputLabel>Office</InputLabel>
                  <Select v-model="form.office" :error="form.errors.office">
                    <option value="">Select Office</option>
                    <option v-for="{ name } in props.offices">{{ name }}</option>
                  </Select>
                </div>

                <div class="mb-5">
                  <InputLabel>Intake</InputLabel>
                  <Select v-model="form.intake" :error="form.errors.intake">
                    <option value="">Select Intake</option>
                    <option>January</option>
                    <option>February</option>
                    <option>March</option>
                    <option>April</option>
                    <option>May</option>
                    <option>June</option>
                    <option>July</option>
                    <option>August</option>
                    <option>September</option>
                    <option>October</option>
                    <option>November</option>
                    <option>December</option>
                  </Select>
                </div>

                <div class="mb-5">
                  <InputLabel>Status</InputLabel>
                  <Select v-model="form.status" :error="form.errors.status">
                    <option value="0">Pending</option>
                    <option value="1">Approved</option>
                    <option value="2">Rejected</option>
                  </Select>
                </div>
                <div v-if="form.class" class="mb-5">
                  <InputLabel>Class</InputLabel>
                  <div class="text-sm text-green-600">
                    {{ form.class }}
                  </div>
                </div>
                <div v-if="form.message" class="mb-5">
                  <InputLabel>Message</InputLabel>
                  <div class="text-sm text-green-600">
                    {{ form.message }}
                  </div>
                </div>

                <div class="mb-5">
                  <InputLabel>Consent</InputLabel>
                  <Select v-model="form.consent" :error="form.errors.consent">
                    <option value="1">Yes</option>
                    <option value="0">No</option>
                  </Select>
                </div>

                <!-- Uploaded Documents Section -->
                <div v-if="form.id && currentBooking?.documents?.length > 0" class="mb-5 col-span-2">
                  <InputLabel>Uploaded Documents</InputLabel>
                  <div class="bg-gray-50 border border-gray-200 rounded-lg p-4">
                    <ul class="space-y-3">
                      <li v-for="document in currentBooking.documents" :key="document.id"
                        class="flex items-center justify-between">
                        <div class="flex-1">
                          <div class="text-xs text-gray-600 uppercase tracking-wide font-medium mb-1">
                            {{ document.document_type.replace(/_/g, ' ') }}
                          </div>
                          <a :href="document.file_url || getDocumentUrl(document)" target="_blank"
                            rel="noopener noreferrer"
                            class="text-blue-600 hover:text-blue-800 hover:underline text-sm block">
                            {{ document.original_name }}
                          </a>
                        </div>
                      </li>
                    </ul>
                  </div>
                </div>

              </div>
              <div class="flex justify-end items-center mt-8 gap-4">
                <Button type="button" @click="reset()" name="Discard"
                  class="!border-gray-400 !text-black !bg-gray-300" />
                <Button type="submit" :disabled="form.processing" :name="`${form.id ? 'Update' : 'Create'}`" />
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
  </AuthenticatedLayout>
</template>

<script>
import { pickBy, throttle } from "lodash";

export default {
  data() {
    return {
      params: {
        search: this.filters.search,
        direction: this.filters.direction,
        status: this.filters.status,
        source: this.filters.source,
      },
    };
  },
  methods: {
    sort(field) {
      this.params.field = field;
      this.params.direction = this.params.direction === "asc" ? "desc" : "asc";
    },
  },

  watch: {
    params: {
      deep: true,
      handler: throttle(function () {
        this.$inertia.get(route("admin.booking"), pickBy(this.params), {
          replace: true,
          preserveState: true,
        });
      }, 500),
    },
  },
};
</script>
