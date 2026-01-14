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
import CkEditor from "@/Components/Forms/CkEditor.vue";

import moment from "moment";
const props = defineProps({
  dynamicfield: Object,
  filters: Object,
});

const Open = ref(false);

const form = useForm({
  'id': '',
  'group': '',
  'key': '',
  'value': '',
});

function openDialog(data = null) {
  if (data) {
    form.id = data.id;
    form.group = data.group;
    form.key = data.key;
    form.value = data.value;
  }
  Open.value = true;
}

function reset() {
  form.reset();
  Open.value = false;
}

function submitForm() {
  if (form.id) {
    form.post(route("admin.dynamicfield.update", form.id), {
      onSuccess: reset,
    });
  }
  else {
    form.post(route("admin.dynamicfield.store"), {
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
  confirm(`Are you sure you want to delete ${data.key} ?`) &&
    router.delete(route("admin.dynamicfield.delete", data.id), {
      preserveScroll: true,
    });
}

</script>
<template>
  <AuthenticatedLayout>

    <Head title="Dynamic Field" />

    <div class="flex flex-wrap gap-3 items-center justify-between mb-4">
      <div class="flex gap-2 items-center content-center">
        <div class="text-lg font-semibold text-black">Dynamic Fields</div>

      </div>
      <div class="px-5 md:flex gird grid-cols-1 justify-end items-center">
        <input id="search" type="text" v-model="params.search" placeholder="Search fields"
          class="py-1.5 mb-2 md:mb-0 mr-4 px-4 text-black border border-gray-200 rounded-lg placeholder:text-black/50 primary-border-focus focus:ring-0 focus:shadow-none;" />
        <Button @click="openDialog()" name="Create Field" class="hover:opacity-80"></Button>
      </div>
    </div>

    <div class="border bg-white border-black/10 p-5 mb-6 rounded-md">
      <div class="overflow-x-auto">
        <table class="table-hover whitespace-nowrap">
          <thead>
            <tr>
              <th>#</th>
              <th>Group</th>
              <th>Key</th>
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
            <tr v-for="(item, index) in dynamicfield.data" :key="item.id">
              <td>{{ ((dynamicfield.current_page - 1) * dynamicfield.per_page) + (index + 1) }}</td>
              <td>
                {{ item.group ?? "-" }}
              </td>
              <td>
                <span>{{ item.key }}</span>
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
        <NoData :data="dynamicfield.data" />
        <Pagination :links="dynamicfield.links" />
      </div>
    </div>

    <div v-if="Open" class="fixed inset-0 bg-black/60 z-[999] hidden overflow-y-auto" :class="classes">
      <div class="flex items-start justify-center min-h-screen px-4">
        <div class="bg-white relative shadow-3xl border-0 p-0 rounded-lg overflow-hidden w-full max-w-lg my-8">
          <div class="flex bg-white border-b border-black/10 items-center justify-between px-5 py-3">
            <h5 class="font-semibold text-lg">{{ `${form.id ? 'Update' : 'Add'}` }} Field</h5>
            <button type="button" class="text-black/40 hover:text-black" @click="reset()">
              <PhX class="w-5 h-5" :size="32" />
            </button>
          </div>
          <div class="px-8 py-4">
            <form @submit.prevent="submitForm" method="POST">
              <div class="grid grid-cols-1  gap-2 text-sm text-black ">
                <div class="mb-5">
                  <InputLabel>Group name</InputLabel>
                  <Input :error="form.errors.group" v-model="form.group" placeholder="Groupname" />
                </div>
                <div class="mb-5">
                  <InputLabel>Key</InputLabel>
                  <Input :error="form.errors.key" v-model="form.key" placeholder="key" />
                </div>

                <div class="mb-5">
                  <InputLabel>Value</InputLabel>
                  <CkEditor v-model="form.value" />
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
        this.$inertia.get(route("admin.dynamicfield"), pickBy(this.params), {
          replace: true,
          preserveState: true,
        });
      }, 500),
    },
  },
};
</script>
