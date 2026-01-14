<script setup>
import PrimaryButton from "@/Components/PrimaryButton.vue";
import {Head, Link, useForm} from "@inertiajs/vue3";
import InputLabel from "@/Components/InputLabel.vue";

import Input from "@/Components/Forms/Input.vue";
import {PhEye, PhEyeSlash} from "@phosphor-icons/vue";
import {ref} from "vue";
import GuestLayout from "@/Pages/Layouts/GuestLayout.vue";

defineProps({
  canResetPassword: {
    type: Boolean,
  },
  status: {
    type: String,
  },
});

const form = useForm({
  email: "",
  password: "",
  remember: false,
});
const show_pass = ref(false);

const submit = () => {
  form.post(route("login"), {
    onFinish: () => form.reset("password"),
  });
};
</script>

<template>
  <GuestLayout>
    <Head title="Log in"/>
    <div class="max-w-[500px] flex-none w-full bg-white p-4 sm:p-10 rounded-2xl loginform">
      <h1 class="text-2xl font-semibold text-black mb-2 text-center">
        Login
      </h1>

      <form @submit.prevent="submit">
        <div class="mb-4">
          <InputLabel class="required">Email</InputLabel>
          <Input
              id="email"
              type="email"
              :error="form.errors.email"
              autofocus
              v-model="form.email"
              placeholder="Email"
              autocapitalize="off"
          ></Input>
        </div>
        <div class="mb-2">
          <InputLabel class="required">Password</InputLabel>
          <div class="relative align-middle">
            <Input
                :type="show_pass ? 'text' : 'password'"
                :error="form.errors.password"
                v-model="form.password"
                placeholder="Password"
                autocapitalize="off"
            ></Input>
            <ph-eye
                v-show="!show_pass"
                class="cursor-pointer absolute right-3 top-5 h-6 w-6 text-gray-700 hover:text-gray-900"
                :size="32"
                @click="show_pass = !show_pass"
            />
            <ph-eye-slash
                v-show="show_pass"
                class="cursor-pointer absolute right-3 top-5 h-6 w-6 text-gray-700 hover:text-gray-900"
                :size="32"
                @click="show_pass = !show_pass"
            />
          </div>

        </div>
        <div class="mb-7 text-right">
          <Link
              v-if="canResetPassword"
              :href="route('password.request')"
              class="primary-text hover:opacity-80"
          >
            Forgot your password?
          </Link>
        </div>
        <PrimaryButton
            :class="{ 'opacity-25': form.processing }"
            :disabled="form.processing"
        >
          Log in
        </PrimaryButton>
      </form>
    </div>
  </GuestLayout>
</template>
