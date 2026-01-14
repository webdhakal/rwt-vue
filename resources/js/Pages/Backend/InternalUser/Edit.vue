<script setup>
import Input from "@/Components/Forms/Input.vue";
import Select from "@/Components/Forms/Select.vue";
import { Link, router, useForm } from "@inertiajs/vue3";
import { computed, ref, watch, watchEffect, onMounted } from "vue";
import TagInput from "@/Components/TagInput.vue";
import { PhX, PhPlus, PhArrowLeft, PhImage } from "@phosphor-icons/vue";
import CkEditor from "@/Components/Forms/CkEditor.vue";
import InputLabel from "@/Components/InputLabel.vue";
import Button from "@/Components/Button/Button.vue";
import FileUploadInclusive from "@/Components/Forms/FileUploadInclusive.vue";
import { showAction } from "@/Components/Modals/showAction";
import TextArea from "@/Components/Forms/TextArea.vue";
import { usePagePayload } from "@/Composables/utils";
import CategorySelector from "@/Components/CategorySelector.vue";
import AuthenticatedLayout from "@/Pages/Layouts/AuthenticatedLayout.vue";
import admin from "@/routes/admin";
import users from "@/routes/admin/users";

const props = defineProps({
  compact: {
    type: Object,
    required: true,
  },
  default_attributes: {
    type: Array,
    required: true,
  },
  user: {
    type: Object,
    required: true,
  },
});
const { data: userData, compact } = usePagePayload();
const user = userData.value

const emptyAddress = () => ({
  first_name: "",
  last_name: "",
  email: "",
  phone: "",
  address_line1: "",
  address_line2: "",
  landmark: "",
  postal_code: "",
  is_shipping: false,
  is_billing: false,
});

const form = useForm({
  name: user.name,
  first_name: user.first_name,
  last_name: user.last_name,
  username: user.username,
  phone: user.phone,
  role: user.role,
  status: user.status,
  email: user.email,
  email_verified_at: user.email_verified_at,
  email_verified: user.email_verified,

  address: {
    ...emptyAddress(),
    ...(user.address ?? {}),
  }
});

function submitForm() {
  form.email_verified_at = form.email_verified_at ? new Date() : null

  // UPDATE
  form
    .transform((data) => ({
      ...data,
      _method: "PATCH", // ⬅ REQUIRED for FormData PATCH
    }))
    .post(route("admin.internal-users.update", user.id), {
      forceFormData: true,
      preserveScroll: true,
      preserveState: false,
      onSuccess: () => {
        router.visit(route("admin.internal-users.index"));
      },
    });
}

function reset() {
  open.value = false;
}

function getErrors(key) {
  return Object.keys(form.errors)
    .filter((error) => error.startsWith(key))
    .map((error) => form.errors[error])
    .join("<br>")
    .replace(/(\d+)/g, (match) => parseInt(match) + 1);
}

const imageSelectionIndex = ref(null);

function openImageSelection(index) {
  imageSelectionIndex.value = index;
}

</script>

<template>
  <AuthenticatedLayout>

    <Head title="Update User" />
    <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-4 mb-4">
      <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <!-- Left: Back + Title -->
        <div class="flex items-center gap-3 leading-none">
          <Link prefetch :href="route('admin.internal-users.index')" class="inline-flex h-9 w-9 items-center justify-center rounded-lg
           text-gray-500 hover:text-gray-700 hover:bg-gray-100
           transition">
            <ph-arrow-left class="h-5 w-5" />
          </Link>

          <h1 class="text-lg sm:text-xl font-semibold text-gray-900 leading-none">
            Update User
          </h1>
        </div>

        <!-- Right: Action -->
        <div class="flex justify-end">
          <Button :disabled="form.processing" class="w-full sm:w-auto" @click.stop="submitForm">
            Update User
          </Button>
        </div>

      </div>

    </div>

    <div class="grid grid-cols-2 gap-4">
      <div class="grid grid-cols-2 gap-4 bg-white p-6 self-start">
        <h2>User Information</h2>

        <!-- <div class="col-span-2">
          <InputLabel class="required">Full Name </InputLabel>
          <Input :error="form.errors.name" type="text" placeholder="" v-model="form.name"></Input>
        </div> -->

        <div class="col-span-2">
          <InputLabel>Email</InputLabel>
          <Input :error="form.errors.email" type="text" placeholder="" v-model="form.email"></Input>
        </div>

        <div class="col-span-2">
          <InputLabel>Phone</InputLabel>
          <Input :error="form.errors.phone" type="text" placeholder="" v-model="form.phone"></Input>
        </div>

        <div>
          <InputLabel>First Name</InputLabel>
          <Input :error="form.errors.first_name" type="text" placeholder="" v-model="form.first_name"></Input>
        </div>

        <div>
          <InputLabel>Last Name</InputLabel>
          <Input :error="form.errors.last_name" type="text" placeholder="" v-model="form.last_name"></Input>
        </div>

        <div class="flex gap-2 col-span-2">
          <input type="checkbox" v-model="form.email_verified_at" :checked="form.email_verified_at"
            class="form-checkbox h-5 w-5 primary-text border border-gray-300 rounded" />
          <InputLabel>Make Email Verified</InputLabel>
        </div>

        <div>
          <InputLabel>Status</InputLabel>
          <Select v-model="form.status" placeholder="Select Status">
            <option value="">Select Status</option>
            <option v-for="status in compact.userStatusOptions" :key="status.value" :value="status.value"
              :selected="status.value == form.status">
              {{ status.label }}
            </option>
          </Select>
        </div>

        <div>
          <InputLabel>Role</InputLabel>
          <Select v-model="form.role" placeholder="Select Role">
            <option value="admin">Admin</option>
            <option value="manager" selected>Manager</option>
            <option value="staff" selected>Staff</option>
            <option value="delivery_man">Delivery Man</option>
          </Select>
        </div>
      </div>

      <!-- <div class="grid grid-cols-2 gap-4 bg-white p-6 self-start">
        <h2 class="col-span-2 font-semibold">Address Information</h2>
        <div class="col-span-2">
          <InputLabel>Address Line 1</InputLabel>
          <Input v-model="form.address.address_line1" />
        </div>

        <div class="col-span-2">
          <InputLabel>Address Line 2</InputLabel>
          <Input v-model="form.address.address_line2" />
        </div>

        <div>
          <InputLabel>Landmark</InputLabel>
          <Input v-model="form.address.landmark" />
        </div>

        <div>
          <InputLabel>Postal Code</InputLabel>
          <Input v-model="form.address.postal_code" />
        </div>

        <div>
          <InputLabel>Country</InputLabel>
          <Select v-model="form.country_id" placeholder="Select Country">
            <option value="">Select Country</option>
            <option v-for="country in compact.countries" :key="country.id" :value="country.id">
              {{ country.name }}
            </option>
          </Select>
        </div>
      </div> -->

      <!-- <div class="col-span-2 grid grid-cols-2 gap-2 bg-white p-6">
        <h2>Sites And Wallet Information</h2>

      </div> -->
    </div>

    <Button :disabled="form.processing" @click.stop="submitForm"> Update User </Button>
  </AuthenticatedLayout>
</template>
