<script setup>
import { useForm, router } from "@inertiajs/vue3";
import { computed, ref } from "vue";
import Pagination from "@/Components/Pagination.vue";

import NoData from "@/Components/Tables/NoData.vue";
import AuthenticatedLayout from "@/Pages/Layouts/AuthenticatedLayout.vue";
import EditIcon from "@/Components/Icon/EditIcon.vue";
import DeleteIcon from "@/Components/Icon/DeleteIcon.vue";

import { PhX } from "@phosphor-icons/vue";
import Button from "@/Components/Button/Button.vue";
import InputLabel from "@/Components/InputLabel.vue";
import Input from "@/Components/Forms/Input.vue";

import moment from "moment";
const props = defineProps({
  locations: Object,
  filters: Object,
});

const Open = ref(false);

const form = useForm({
  'id': '',
  'name': '',
  'email': '',
  'phone': '',
  'address': '',
  'website': '',
  'mapurl': '',
  'sort_order': '0',
  'status': 1,
});

function openDialog(data = null) {
  if (data) {
    form.id = data.id;
    form.name = data.name;
    form.email = data.email;
    form.phone = data.phone;
    form.address = data.address;
    form.website = data.website;
    form.mapurl = data.mapurl;
    form.sort_order = data.sort_order;
    form.status = data.status;
  }
  Open.value = true;
}

function reset() {
  form.reset();
  Open.value = false;
}

function submitForm() {
  if (form.id) {
    form.post(route("admin.location.update", form.id), {
      onSuccess: reset,
    });
  }
  else {
    form.post(route("admin.location.store"), {
      onSuccess: reset,
    });
  }
}
const classes = computed(() => {
  return Open
    ? "!block"
    : "";
});

function deleteData(data) {
  confirm(`Are you sure you want to delete ${data.name} ?`) &&
    router.delete(route("admin.location.delete", data.id), {
      preserveScroll: true,
    });
}

</script>
<template>
  <AuthenticatedLayout>

    <Head title="Locations" />

    <div class="flex flex-wrap gap-3 items-center justify-between mb-4">
      <div class="flex gap-2 items-center content-center">
        <div class="text-lg font-semibold text-black">Locations</div>

      </div>
      <div class="px-5 md:flex gird grid-cols-1 justify-end items-center">
        <input id="search" type="text" v-model="params.search" placeholder="Search location"
          class="py-1.5 mb-2 md:mb-0 mr-4 px-4 text-black border border-gray-200 rounded-lg placeholder:text-black/50 primary-border-focus focus:ring-0 focus:shadow-none;" />
        <Button @click="openDialog()" name="Create Location" class="hover:opacity-80"></Button>
      </div>
    </div>

    <div class="border bg-white border-black/10 p-5 mb-6 rounded-md">
      <div class="overflow-x-auto">
        <table class="table-hover whitespace-nowrap">
          <thead>
            <tr>
              <th>#</th>
              <th>Name</th>
              <th>Address</th>
              <th>Status</th>
              <th>
                <span @click="sort('updated_at')">Updated at &duarr;</span>
              </th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(item, index) in locations.data" :key="item.id">
              <td>{{ ((locations.current_page - 1) * locations.per_page) + (index + 1) }}</td>
              <td>
                {{ item.name ?? "-" }}
              </td>
              <td>
                <span>{{ item.address }}</span>
              </td>
              <td>
                <span class="text-sm text-gray-500">
                  {{ item.status ? "Active" : "Inactive" }}
                </span>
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
        <NoData :data="locations.data" />
        <Pagination :links="locations.links" />
      </div>
    </div>

    <div v-if="Open" class="fixed inset-0 bg-black/60 z-[999] hidden overflow-y-auto" :class="classes">
      <div class="flex items-start justify-center min-h-screen px-4">
        <div class="bg-white relative shadow-3xl border-0 p-0 rounded-lg overflow-hidden w-full max-w-lg my-8">
          <div class="flex bg-white border-b border-black/10 items-center justify-between px-5 py-3">
            <h5 class="font-semibold text-lg">{{ `${form.id ? 'Update' : 'Add'}` }} Location</h5>
            <button type="button" class="text-black/40 hover:text-black" @click="reset()">
              <PhX class="w-5 h-5" :size="32" />
            </button>
          </div>
          <div class="px-8 py-4">
            <form @submit.prevent="submitForm" method="POST">
              <div class="grid grid-cols-1 md:grid-cols-2   gap-2 text-sm text-black ">
                <div class="mb-5">
                  <InputLabel>Name</InputLabel>
                  <Input :error="form.errors.name" v-model="form.name" placeholder="Location Name" />
                </div>
                <div class="mb-5">
                  <InputLabel>Address</InputLabel>
                  <Input :error="form.errors.address" v-model="form.address" placeholder="Address" />
                </div>
                <div class="mb-5">
                  <InputLabel>Phone</InputLabel>
                  <Input :error="form.errors.phone" v-model="form.phone" placeholder="Phone" />
                </div>
                <div class="mb-5">
                  <InputLabel>Email</InputLabel>
                  <Input :error="form.errors.email" v-model="form.email" placeholder="Email" />
                </div>
                <div class="mb-5">
                  <InputLabel>Website</InputLabel>
                  <Input :error="form.errors.website" v-model="form.website" placeholder="Website" />
                </div>
                <div class="mb-5">
                  <InputLabel>Map URL</InputLabel>
                  <Input :error="form.errors.mapurl" v-model="form.mapurl" placeholder="Map URL" />
                </div>
                <div class="mb-5">
                  <InputLabel>Sort Order</InputLabel>
                  <Input :error="form.errors.sort_order" v-model="form.sort_order" placeholder="Sort Order" />
                </div>
                <div class="mb-5">
                  <InputLabel>Status</InputLabel>
                  <select v-model="form.status" class="w-full border border-gray-200 rounded-lg py-2 px-4 text-black">
                    <option value="1">Active</option>
                    <option value="0">Inactive</option>
                  </select>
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
        this.$inertia.get(route("admin.location"), pickBy(this.params), {
          replace: true,
          preserveState: true,
        });
      }, 500),
    },
  },
};
</script>
