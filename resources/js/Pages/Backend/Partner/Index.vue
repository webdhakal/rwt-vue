<script setup>
import { useForm, router } from "@inertiajs/vue3";
import { computed, ref } from "vue";
import Pagination from "@/Components/Pagination.vue";

import NoData from "@/Components/Tables/NoData.vue";
import AuthenticatedLayout from "@/Pages/Layouts/AuthenticatedLayout.vue";
import EditIcon from "@/Components/Icon/EditIcon.vue";
import DeleteIcon from "@/Components/Icon/DeleteIcon.vue";

import { PhStar, PhX } from "@phosphor-icons/vue";
import Button from "@/Components/Button/Button.vue";
import InputLabel from "@/Components/InputLabel.vue";
import Input from "@/Components/Forms/Input.vue";
import Select from "@/Components/Forms/Select.vue";
import FileUpload from "@/Components/Forms/FileUpload.vue";
import { useBeforeUnload } from "@/Composables/beforeUnload";

import moment from "moment";
const props = defineProps({
  partners: Object,
  filters: Object,
});

const Open = ref(false);
const isSubmit = ref(false);

const initialState = {
  'id': '',
  'name': '',
  'description': '',
  'website_url': '',
  'featured': false,
  'logo': '',
  'status': 1,
};
const form = useForm(initialState);

function openDialog(data = null) {
  if (data) {
    form.id = data.id;
    form.name = data.name;
    form.description = data.description;
    form.website_url = data.website_url;
    form.featured = data.featured == 1;
    form.logo = data.logo_url;
    form.status = data.status;

    form.defaults();
  }
  Open.value = true;
}


function submitForm() {
  isSubmit.value = true;
  if (form.id) {
    form.post(route("admin.partner.update", form.id), {
      onSuccess: () => reset(true),
    });
  }
  else {
    form.post(route("admin.partner.store"), {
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
  confirm(`Are you sure you want to delete ${data.name} ?`) &&
    router.delete(route("admin.partner.delete", data.id), {
      preserveScroll: true,
    });
}

function reset(force = false) {
  if (!confirmReset(force)) {
    return;
  }
  form.defaults(initialState);
  form.reset();

  Open.value = false;
}

function confirmReset(force) {
  if (!force && form.isDirty) {
    return confirm("You have unsaved changes. Do you want to discard them?");
  }
  return true;
}

useBeforeUnload(
  () => form.isDirty && !isSubmit.value,
  'You have unsaved changes. Are you sure you want to navigate away?'
)
</script>
<template>
  <AuthenticatedLayout>

    <Head title="Partner" />

    <div class="flex flex-wrap gap-3 items-center justify-between mb-4">
      <div class="flex gap-2 items-center content-center">
        <div class="text-lg font-semibold text-black">Partner List</div>
        <div class="overflow-x-auto mb-0 pb-0">
          <ul class="flex mb-0 text-sm font-medium text-center text-black/50">
            <li class="m-1">
              <Select v-model="params.status" class="!mt-0 !py-1 !min-w-[120px]">
                <option value="">All</option>
                <option value="1">Active</option>
                <option value="0">Inactive</option>

              </Select>
            </li>
          </ul>
        </div>
      </div>
      <div class="px-5 md:flex gird grid-cols-1 justify-end items-center">
        <input id="search" type="text" v-model="params.search" placeholder="Search Partners"
          class="py-1.5 mb-2 md:mb-0 mr-4 px-4 text-black border border-gray-200 rounded-lg placeholder:text-black/50 primary-border-focus focus:ring-0 focus:shadow-none;" />
        <Button @click="openDialog()" name="Create Partner" class="hover:opacity-80"></Button>
      </div>
    </div>

    <div class="border bg-white border-black/10 p-5 mb-6 rounded-md">
      <div class="overflow-x-auto">
        <table class="table-hover whitespace-nowrap">
          <thead>
            <tr>
              <th>#</th>
              <th>Name</th>
              <th>Description</th>
              <th>Status</th>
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
            <tr v-for="(item, index) in partners.data" :key="item.id">
              <td>{{ ((partners.current_page - 1) * partners.per_page) + (index + 1) }}</td>
              <td>

                <div class="flex items-center gap-2">
                  <a :href="item.logo_url" target="_blank">
                    <img class="w-12 h-12 object-contain" :src="item.logo_url" />
                  </a>
                  {{ item?.name ?? "-" }}

                </div>

              </td>
              <td>
                <span class="text-xs">{{ item?.description?.slice(0, 50) }}...</span>
              </td>

              <td class="flex items-center content-center">

                <span class="rounded-full text-xs px-2 py-0.5 text-gray-500 border-2 border-gray-400"
                  :class="item.status == 0 ? ' text-red-600' : ' text-green-900'">
                  {{ item.status == 1 ? 'Active' : 'Inactive' }}
                </span>
                <PhStar class="w-3 h-3 text-yellow-600" weight="fill" v-if="item.featured" />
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
        <NoData :data="partners.data" />
        <Pagination :links="partners.links" />
      </div>
    </div>

    <div v-if="Open" class="fixed inset-0 bg-black/60 z-[999] hidden overflow-y-auto" :class="classes">
      <div class="flex items-start justify-center min-h-screen px-4">
        <div class="bg-white relative shadow-3xl border-0 p-0 rounded-lg overflow-hidden w-full max-w-lg my-8">
          <div class="flex bg-white border-b border-black/10 items-center justify-between px-5 py-3">
            <h5 class="font-semibold text-lg">{{ `${form.id ? 'Update' : 'Add'}` }} Partners</h5>
            <button type="button" class="text-black/40 hover:text-black" @click="reset()">
              <PhX class="w-5 h-5" :size="32" />
            </button>
          </div>
          <div class="px-8 py-4">
            <form @submit.prevent="submitForm" method="POST">
              <div class="grid grid-cols-1  gap-2 text-sm text-black ">

                <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
                  <div class="mb-3 flex justify-items-start gap-2">
                    <InputLabel class="mb-1">Logo</InputLabel>
                    <FileUpload accept="image/*" mode="single" @handleFiles="(files) => form.logo = files"
                      @removePreview="() => form.logo = ''" :error="form.errors.logo"
                      :previewFiles="form.logo ? [{ url: form.logo }] : []" />

                  </div>
                  <div class="mb-3">
                    <InputLabel>Name</InputLabel>
                    <Input :error="form.errors.name" v-model="form.name" placeholder="Name" />
                  </div>
                </div>

                <div class="mb-3">
                  <InputLabel>Description</InputLabel>
                  <TextArea v-model="form.description" placeholder="Description" />
                  <div v-if="form.errors.description" class="form-error mt-1 text-red-600">{{ form.errors.description }}
                  </div>
                </div>

                <div class="mb-3">
                  <InputLabel>Website</InputLabel>
                  <Input :error="form.errors.website_url" v-model="form.website_url" placeholder="Website" />
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-2">
                  <div class="mb-4">
                    <InputLabel>Featured</InputLabel>
                    <div class="togglebutton inline-block">
                      <label for="featuredToggle" class="flex items-center cursor-pointer">
                        <div class="relative">
                          <input type="checkbox" id="featuredToggle" class="sr-only" v-model="form.featured" />
                          <div class="block band bg-black/20 w-[52px] h-7 rounded-full"></div>
                          <div class="dot absolute left-[1.5px] top-[2px] bg-white w-6 h-6 rounded-full transition">
                          </div>
                        </div>
                      </label>
                    </div>
                  </div>

                  <div class="mb-3">
                    <InputLabel>Status</InputLabel>
                    <Select v-model="form.status" :error="form.errors.status">
                      <option value="0">Inactive</option>
                      <option value="1">Active</option>
                    </Select>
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
import TextArea from "@/Components/Forms/TextArea.vue";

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
        this.$inertia.get(route("admin.partner"), pickBy(this.params), {
          replace: true,
          preserveState: true,
        });
      }, 500),
    },
  },
};
</script>
