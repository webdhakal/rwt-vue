<script setup>
import GuestLayout from "@/Pages/Layouts/GuestLayout.vue";
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import {Head, Link, useForm} from '@inertiajs/vue3';
import Input from "@/Components/Forms/Input.vue";

const props = defineProps({
    email: {
        type: String,
        required: true,
    },
    token: {
        type: String,
        required: true,
    },
});

const form = useForm({
    token: props.token,
    email: props.email,
    password: '',
    password_confirmation: '',
});

const submit = () => {
    form.post(route('password.store'), {
        onFinish: () => form.reset('password', 'password_confirmation'),
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Reset Password" />
        <div class="max-w-[500px] flex-none w-full bg-white p-4 sm:p-10 rounded-2xl loginform">
            <h1 class="text-2xl font-semibold text-black mb-2 text-center">
                Reset Password
            </h1>

            <form @submit.prevent="submit">
                <div class="mb-4">
                    <InputLabel class="required">Email</InputLabel>
                    <Input id="email" type="email" :error="form.errors.email" autofocus v-model="form.email"
                           placeholder="Email" autocapitalize="off"></Input>
                </div>
                <div class="mb-2">

                    <InputLabel class="required">Password</InputLabel>
                    <Input id="email" type="password" :error="form.errors.password" autofocus v-model="form.password"
                          required placeholder="Password" autocapitalize="off"></Input>
                </div>
                <div class="mb-2">
                    <InputLabel class="required">Confirm Password</InputLabel>
                    <Input id="password_confirmation" type="password" :error="form.errors.password_confirmation" autofocus v-model="form.password_confirmation"
                           placeholder="Confirm Password" autocapitalize="off"></Input>
                </div>
                <PrimaryButton :class="{ 'opacity-25': form.processing }" :disabled="form.processing">
                    Reset Password
                </PrimaryButton>
            </form>
        </div>
    </GuestLayout>
</template>
