<script setup>
import Pagination from "@/Components/Pagination.vue";
import EditIcon from "@/Components/Icon/EditIcon.vue";
import AuthenticatedLayout from "@/Pages/Layouts/AuthenticatedLayout.vue";
import { usePagePayload } from "@/Composables/utils";
import { useForm } from "@inertiajs/vue3";

import { computed, ref } from "vue";
import TagInput from "@/Components/TagInput.vue";
import Input from "@/Components/Forms/Input.vue";
import NoData from "@/Components/Tables/NoData.vue";
import InputLabel from "@/Components/InputLabel.vue";
import Button from "@/Components/Button/Button.vue";

const props = defineProps({
  options: {
    type: Object,
    required: true,
  },
  pagination: {
    type: Object,
    required: true,
  },
});

const Open = ref(false);
const OpenProduct = ref(false);
const {data:options, pagination, compact} = usePagePayload()

const form = useForm({
  option_value: "",
  status: true
});

const updating = ref(null);

function reset() {
  form.reset();
  Open.value = false;
  updating.value = null;
}

function initUpdate(option) {
  Open.value = true;
  updating.value = option;
  form.option_name = option.option_name;
  form.option_value = option.option_value;
  form.status = option.status == 1;
}

function submitForm() {
  if (updating.value != null) {
    form.patch(route("admin.static-options.update", updating.value.id), {
      onSuccess: reset,
    });
  }
}

const classes = computed(() => {
  return Open || OpenProduct
    ? "fixed inset-0 bg-black/60 z-[999] hidden overflow-y-auto !block"
    : "fixed inset-0 bg-black/60 z-[999] hidden overflow-y-auto";
});
</script>

<template>
  <AuthenticatedLayout>

    <Head title="Static Options" />

    <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-4 mb-4">
      <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
        <!-- Page Title -->
        <div class="flex items-center gap-3">
          <div>
            <h1 class="text-xl font-bold text-gray-900">
              Static Options
            </h1>
            <p class="text-sm text-gray-500 mt-1">
              Manage and organize your static options.
            </p>
          </div>
        </div>
      </div>
    </div>

    <div v-if="Open" :class="classes">
      <div class="flex items-start justify-center min-h-screen px-4">
        <div class="bg-white relative shadow-3xl border-0 p-0 rounded-lg overflow-hidden w-full max-w-lg my-8">
          <div class="flex bg-white border-b border-black/10 items-center justify-between px-5 py-3">
            <h5 class="font-semibold text-lg">
              {{ updating != null ? "Update Static Option" : "Create Static Option" }}
            </h5>
            <button class="text-black/40 hover:text-black" type="button" @click="reset()">
              <ph-x :size="32" class="w-5 h-5" />
            </button>
          </div>
          <div class="p-5">
            <form method="POST" @submit.prevent="submitForm">
              <div class="text-sm text-black">
                <div class="mt-1">
                  <InputLabel>Option Name</InputLabel>
                  <Input id="option_name" v-model="form.option_name" :error="form.errors.option_name" placeholder="Enter Option Name"
                   type="text" class="!bg-gray-300" disabled></Input>
                </div>

                <div class="mt-1">
                  <InputLabel>Option Value</InputLabel>
                  <Input id="option_value" v-model="form.option_value" :error="form.errors.option_value" placeholder="Enter Option Value"
                    required type="text"></Input>
                </div>

                <div class="mt-6 flex">
                  <InputLabel>Status</InputLabel>
                  <input type="checkbox" v-model="form.status"
                    class="ml-2 form-checkbox h-5 w-5 primary-text border border-gray-300 rounded" />
                </div>
              </div>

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
              <th>SN.</th>
              <th><span @click="sort('option_name')">Option Name </span></th>
              <th>Option Values</th>
              <th><span @click="sort('status')">Status &duarr;</span></th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="(option, index) in options" :key="index">
              <td>{{ index + 1 }}</td>
              <td>
                {{option.option_name}}
              </td>
              <td>
                {{option.option_value}}
              </td>
              <td class="flex align-center gap-1">
                <span @click="initUpdate(option)">
                  <EditIcon />
                </span>

                <span v-if="option.status"
                  class="inline-flex items-center rounded text-xs justify-center px-2 py-1 bg-green-500 text-black">Active</span>
                <span v-else
                  class="inline-flex items-center rounded text-xs justify-center px-2 py-1 bg-red-500 text-black">Inactive</span>
              </td>
            </tr>
          </tbody>
        </table>
        <NoData :data="options" />
        <Pagination :meta="pagination.meta" :key="pagination.meta.current_page" />
      </div>
    </div>
  </AuthenticatedLayout>
</template>
