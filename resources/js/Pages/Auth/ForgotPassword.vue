<script setup>
import GuestLayout from "@/Pages/Layouts/GuestLayout.vue";
import InputLabel from "@/Components/InputLabel.vue";
import PrimaryButton from "@/Components/PrimaryButton.vue";
import {Head, useForm} from "@inertiajs/vue3";
import Input from "@/Components/Forms/Input.vue";

defineProps({
    status: {
        type: String,
    },
});

const form = useForm({
    email: "",
});

const submit = () => {
    form.post(route("password.email"));
};
</script>

<template>
    <GuestLayout>
        <Head title="Forgot Password" />

        <div
            class="max-w-[500px] flex-none w-full bg-white p-4 sm:p-10 rounded-2xl loginform"
        >
            <h1 class="text-2xl font-semibold text-black mb-4 text-center">
                Forgot Password
            </h1>
            <hr />
            <div class="mb-4 text-sm text-gray-600 mt-4">
                Forgot your password? No worries! Enter your email, and we'll
                mail you a reset link to create a new password.
            </div>
            <div v-if="status" class="mb-4 font-medium text-sm text-green-600">
                {{ status }}
            </div>
            <form @submit.prevent="submit">
                <div class="mb-6">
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

                <PrimaryButton
                    :class="{ 'opacity-25': form.processing }"
                    :disabled="form.processing"
                >
                    Email Password Reset Link
                </PrimaryButton>
            </form>
        </div>
    </GuestLayout>
</template>
