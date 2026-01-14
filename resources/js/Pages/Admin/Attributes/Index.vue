<script setup>
import Button from "@/Components/Button/Button.vue";
import Input from "@/Components/Forms/Input.vue";
import Pagination from "@/Components/Pagination.vue";
import { Link, router, useForm } from "@inertiajs/vue3";
import NoData from "@/Components/Tables/NoData.vue";
import { ref, computed } from "vue";
import { PhX, PhPlus, PhTrash, PhMagnifyingGlass } from "@phosphor-icons/vue";
import LinkButton from "@/Components/Button/LinkButton.vue";
import InputLabel from "@/Components/InputLabel.vue";
defineProps({
  attributes: Object,
  filters: Object,
});

const form = useForm({
  id: null,
  name: "",
  attribute_values: [{}],
  active: true,
});

const Open = ref(false);
const updating = ref(false);
const classes = computed(() => {
  return Open
    ? "fixed inset-0 bg-black/60 z-[999] hidden overflow-y-auto !block"
    : "fixed inset-0 bg-black/60 z-[999] hidden overflow-y-auto";
});

function reset() {
  form.reset();
  form.errors = {};
  Open.value = false;
  updating.value = false;
}
function editAttribute(attribute) {
  updating.value = true;
  Open.value = true;
  form.name = attribute.name;
  form.id = attribute.id;
  form.attribute_values = [];
  form.attribute_values.push(...attribute.attribute_values);
  form.active = attribute.active ? true : false;
}

function addValue() {
  form.attribute_values.push({});
}

function removeValue(attribute_value) {
  if (attribute_value.id ?? false) {
    let action = confirm(
      "Delete Attribute Value : " +
      attribute_value.value +
      " from server? \nAre you sure?"
    );

    if (action) {
      // removing only if server entry delete is successful
      router.delete(route("product.attribute.values.destroy", attribute_value.id), {
        onSuccess: (form.attribute_values = form.attribute_values.filter(
          (item) => item !== attribute_value
        )),
      });
    }
  } else {
    // remove local changes
    form.attribute_values = form.attribute_values.filter(
      (item) => item !== attribute_value
    );
  }
}

function confirmDelete(attribute) {
  if (confirm("Delete Attribute : " + attribute.name + "\nAre you sure?")) {
    router.delete(route("product.attributes.destroy", attribute.id), {
      // onSuccess: form.reset(),
    });
  }
}

function submitForm() {
  if (updating.value) {
    form.patch(route("product.attributes.update", form.id), {
      onSuccess: reset,
    });
  } else {
    form.post(route("product.attributes.store"), {
      onSuccess: reset,
    });
  }
}
</script>

<script>
import { pickBy, throttle } from "lodash";
import DeleteIcon from "@/Components/Icon/DeleteIcon.vue";
import EditIcon from "@/Components/Icon/EditIcon.vue";
import EyeIcon from "@/Components/Icon/EyeIcon.vue";
export default {
  data() {
    return {
      params: {
        search: this.filters.search,
        field: this.filters.field,
        direction: this.filters.direction,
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
        this.$inertia.get(route("product.attributes.index"), pickBy(this.params), {
          replace: true,
          preserveState: true,
        });
      }, 500),
    },
  },
  components: { DeleteIcon, EditIcon, EyeIcon },
};
</script>
<template>
  <AuthenticatedLayout>

    <Head title="Default Product Attributes" />

    <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-4 mb-4">
      <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
        <!-- Page Title -->
        <div class="flex items-center gap-3">
          <div>
            <h1 class="text-xl font-bold text-gray-900">
              Default Attributes
            </h1>
            <p class="text-sm text-gray-500 mt-1">
              Manage and customize default product attributes.
            </p>
          </div>
        </div>

        <!-- Top Actions -->
        <div class="flex flex-wrap items-center gap-3">
          <!-- Search -->
          <div class="relative flex-1">
            <PhMagnifyingGlass class="absolute left-3 top-1/2 transform -translate-y-1/2 w-4 h-4 text-gray-400" />
            <Input id="search" type="text" v-model="params.search" placeholder="Search" class="pl-10 !mt-0" />
          </div>

          <Button @click.prevent="Open = !Open" class="primary-bg text-white text-nowrap text-center"
            name="Create New"></Button>

        </div>
      </div>
    </div>

    <div v-if="Open" :class="classes">
      <div class="flex items-start justify-center min-h-screen px-4">
        <div class="bg-white relative shadow-3xl border-0 p-0 rounded-lg overflow-hidden w-full max-w-lg my-8">
          <div class="flex bg-white border-b border-black/10 items-center justify-between px-5 py-3">
            <h5 class="font-semibold text-lg">
              {{ updating ? "Update" : "Add" }} Attribute
            </h5>
            <button class="text-black/40 hover:text-black" type="button" @click="reset()">
              <ph-x :size="32" class="w-5 h-5" />
            </button>
          </div>
          <div class="p-5">
            <form method="POST" @submit.prevent="submitForm">
              <div class="text-sm text-blac">
                <div class="mt-1">
                  <InputLabel class="required">Attribute Name</InputLabel>
                  <Input v-model="form.name" :error="form.errors.name" placeholder="Enter Attribute Name" type="text"
                    required></Input>
                </div>
                <div class="mt-1">
                  <InputLabel>Active? </InputLabel>

                  <Input type="checkbox" v-model="form.active" :checked="form.active" />
                </div>
              </div>
              <div class="text-sm text-black">
                <div class="mt-5 border p-3">
                  <InputLabel class="required">Values</InputLabel>
                  <div v-if="form.errors.attribute_values" class="form-error mt-1 text-red-600">
                    {{ form.errors.attribute_values }}
                  </div>
                  <div v-for="(attribute_value, index) in form.attribute_values" :key="index">
                    <div class="flex flex-col-2">
                      <div class="grow">
                        <Input v-model="attribute_value.value"
                          :error="form.errors['attribute_values.' + index + '.value']"
                          :placeholder="'Value #' + (index + 1)" type="text" required />
                      </div>

                      <ph-trash title="Remove item" class="w-5 h-5 cursor-pointer m-4"
                        @click="removeValue(attribute_value)" />
                    </div>
                  </div>
                  <div class="flex flex-col-2 cursor-pointer m-4">
                    <ph-plus title="Add Item" class="w-5 h-5" @click="addValue" />
                  </div>
                </div>
              </div>

              <div class="flex justify-end items-center mt-8 gap-4">
                <Button type="button" @click="reset()" name="Discard" class="!bg-gray-400" />

                <Button :disabled="form.processing" type="submit">
                  {{ updating ? "Update" : "Create" }}
                </Button>
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>

    <div class="border bg-white border-black/10 p-5 mb-6 rounded-md">
      <div class="overflow-x-auto">
        <table class="table-hover whitespace-nowrap">
          <thead>
            <tr>
              <th>#</th>
              <th>
                <span @click="sort('name')">Name &duarr;</span>
              </th>
              <th>
                <span>Values </span>
              </th>
              <th>
                <span @click="sort('active')">Status &duarr;</span>
              </th>
              <th>
                <span @click="sort('created_at')">Created &duarr;</span>
              </th>
              <th>
                <span @click="sort('updated_at')">Updated &duarr;</span>
              </th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="attribute in attributes.data" :key="attribute.id">
              <td>{{ attribute.id }}</td>

              <td>{{ attribute.name ?? "" }}</td>
              <td>
                <span class="bg-gray-200 rounded p-2 ml-2" v-for="values in attribute.attribute_values">
                  {{ values.value }}
                </span>
              </td>

              <td>
                <span class="rounded-full text-xs px-2 py-0.5 text-white" :class="{
                  'bg-lightred': attribute.active == 0,
                  'bg-green-500': attribute.active === 1,
                }">{{ attribute.active ? "Active" : "Inactive" }}</span>
              </td>
              <td class="whitespace-nowrap py-2">
                {{ new Date(attribute.created_at).toLocaleString() }}
              </td>
              <td class="whitespace-nowrap py-2">
                {{ new Date(attribute.updated_at).toLocaleString() }}
              </td>
              <td class="p-2">
                <div class="flex items-center justify-center space-x-2">
                  <span @click="editAttribute(attribute)">
                    <EditIcon />
                  </span>
                  <span @click="confirmDelete(attribute)">
                    <DeleteIcon />
                  </span>
                </div>
              </td>
            </tr>
          </tbody>
        </table>
        <NoData :data="attributes.data" />
        <Pagination :links="attributes.links" :key="attributes.links.current_page" />
      </div>
    </div>
  </AuthenticatedLayout>
</template>
