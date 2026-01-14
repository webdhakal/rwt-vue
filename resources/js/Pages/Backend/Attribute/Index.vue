<script setup>
import Button from "@/Components/Button/Button.vue";
import Input from "@/Components/Forms/Input.vue";
import Pagination from "@/Components/Pagination.vue";
import { Link, router, useForm } from "@inertiajs/vue3";
import NoData from "@/Components/Tables/NoData.vue";
import { ref, computed } from "vue";
import { PhX, PhPlus, PhTrash, PhMagnifyingGlass } from "@phosphor-icons/vue";
import InputLabel from "@/Components/InputLabel.vue";
import { pickBy, throttle } from "lodash";
import DeleteIcon from "@/Components/Icon/DeleteIcon.vue";
import EditIcon from "@/Components/Icon/EditIcon.vue";
import EyeIcon from "@/Components/Icon/EyeIcon.vue";
import { usePagePayload } from "@/Composables/utils";
import AuthenticatedLayout from "@/Pages/Layouts/AuthenticatedLayout.vue";

defineProps({
  attributes: Object,
  filters: Object,
});

const { data: attributes, pagination } = usePagePayload();
console.log(attributes);

const form = useForm({
  id: null,
  name: "",
  attribute_values: [{}],
  active: true,
});

const Open = ref(false);
const updating = ref(false);

const classes = computed(() => {
  return Open.value
    ? "fixed inset-0 bg-black/60 z-[999] hidden overflow-y-auto !block"
    : "fixed inset-0 bg-black/60 z-[999] hidden overflow-y-auto";
});

function reset() {
  form.reset();
  form.clearErrors(); // better than form.errors = {}
  Open.value = false;
  updating.value = false;
}

function editAttribute(attribute) {
  updating.value = true;
  Open.value = true;

  console.log("Attribute " + attribute.id);
  form.id = attribute.id;
  form.name = attribute.name;
  form.active = attribute.active ?? true;

  // Deep copy to avoid mutating original data
  form.attribute_values = attribute.attribute_values.map(value => ({
    id: value.id ?? null,
    text: value.text ?? "",
    code: value.code ?? "",
  }));
}

function addValue() {
  form.attribute_values.push({ text: "", code: "" });
}

function removeValue(attribute_value) {
  if (attribute_value.id) {
    if (confirm(`Delete Attribute Value: ${attribute_value.text || attribute_value.code} from server?`)) {
      router.delete(
        route("admin.attribute-values.destroy", { id: attribute_value.id }),
        {
          onSuccess: () => {
            form.attribute_values = form.attribute_values.filter(item => item !== attribute_value);
          },
          onError: (errors) => {
            alert("Failed to delete value from server.");
          }
        }
      );
    }
  } else {
    form.attribute_values = form.attribute_values.filter(item => item !== attribute_value);
  }
}

function confirmDelete(attribute) {
  if (confirm(`Delete Attribute: ${attribute.name}\nAre you sure?`)) {
    router.delete(route("admin.product-attributes.destroy", { product_attribute: attribute.id }), {
      onFinish: () => {
        // Inertia will reload/redirect based on controller response
      }
    });
  }
}

function submitForm() {
  form.transform((data) => ({
    ...data,
    attribute_values: data.attribute_values.map((item) => ({
      id: item.id ?? null, // important for updates/deletes on backend
      custom_fields: {
        text: item.text ?? "",
        code: item.code ?? "",
      },
    })),
  }));

  if (updating.value) {
    console.log("ID " + form.name);
    form.patch(
      route("admin.product-attributes.update", form.id),
      {
        onSuccess: () => {
          reset();
          router.visit(route('admin.product-attributes.index'));
        },
      }
    );
  } else {
    form.post(route("admin.product-attributes.store"), {
      onSuccess: () => {
        reset();
        router.reload(route('admin.product-attributes.index'));
      },
    });
  }
}

// export default {
//   data() {
//     return {
//       params: {
//         search: this.filters.search,
//         field: this.filters.field,
//         direction: this.filters.direction,
//       },
//     };
//   },
//   methods: {
//     sort(field) {
//       this.params.field = field;
//       this.params.direction = this.params.direction === "asc" ? "desc" : "asc";
//     },
//   },

//   watch: {
//     params: {
//       deep: true,
//       handler: throttle(function () {
//         this.$inertia.get(route("product.attributes.index"), pickBy(this.params), {
//           replace: true,
//           preserveState: true,
//         });
//       }, 500),
//     },
//   },
//   components: { DeleteIcon, EditIcon, EyeIcon },
// };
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
          <!-- <div class="relative flex-1">
            <PhMagnifyingGlass class="absolute left-3 top-1/2 transform -translate-y-1/2 w-4 h-4 text-gray-400" />
            <Input id="search" type="text" v-model="params.search" placeholder="Search" class="pl-10 !mt-0" />
          </div> -->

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
                <div class="mt-2">
                  <InputLabel>Active? </InputLabel>
                  <Input type="checkbox" v-model="form.active" :checked="form.active" />
                </div>
              </div>
              <div class="text-sm text-black">
                <div class="mt-5 border p-3">
                  <InputLabel class="required">Values</InputLabel>

                  <div v-for="(attribute_value, index) in form.attribute_values" :key="index">
                    <div class="flex flex-col-2">
                      <div class="grow flex gap-2">
                        <Input v-model="attribute_value.text" required />
                        <Input v-model="attribute_value.code" required />
                      </div>

                      <ph-trash title="Remove item" class="w-5 h-5 cursor-pointer m-4"
                        @click="removeValue(attribute_value)" />
                    </div>

                    <div class="text-red-600 flex flex-col gap-1 my-1">
                      <span v-if="form.errors['attribute_values.' + index + '.text']">{{ form.errors['attribute_values.'
                        +
                        index + '.text'] }}</span>

                      <span v-if="form.errors['attribute_values.' + index + '.code']">{{ form.errors['attribute_values.'
                        +
                        index + '.code'] }}</span>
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
            <tr v-for="attribute in attributes" :key="attribute.id">
              <td>{{ attribute.id }}</td>

              <td>{{ attribute.name ?? "" }}</td>

              <td>
                <span class="bg-gray-200 flex-wrap rounded p-2 ml-2" v-for="values in attribute.attribute_values">
                  {{ values.text }} {{ values.code }}
                </span>
              </td>

              <td>
                <span class="rounded-full text-xs px-2 py-0.5 text-white" :class="{
                  'bg-lightred': attribute.active == 0,
                  'bg-green-500': attribute.active == 1,
                }">{{ attribute.active ? "Active" : "Inactive" }}</span>
              </td>

              <td class="whitespace-nowrap py-2">
                {{ attribute.created_at }}
              </td>

              <td class="whitespace-nowrap py-2">
                {{ attribute.updated_at }}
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
        <NoData :data="attributes" />
        <Pagination :meta="pagination.meta" :key="pagination.meta.current_page" />
      </div>
    </div>
  </AuthenticatedLayout>
</template>
