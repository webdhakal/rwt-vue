<script setup>
import InputLabel from '@/Components/InputLabel.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import {Head, useForm} from '@inertiajs/vue3';
import Input from "@/Components/Forms/Input.vue";
import GuestLayout from "@/Pages/Layouts/GuestLayout.vue";

const form = useForm({
    password: '',
});

const submit = () => {
    form.post(route('password.confirm'), {
        onFinish: () => form.reset(),
    });
};
</script>

<template>
    <GuestLayout>
        <Head title="Confirm Password"/>
        <div
            class="max-w-[500px] flex-none w-full bg-white p-4 sm:p-10 rounded-2xl loginform">
            <h1 class="text-2xl font-semibold text-black mb-4 text-center">
                Confirm Password
            </h1>
            <hr>
            <div class="mb-4 text-sm text-gray-600 mt-4">
                This is a secure area of the application. Please confirm your password before continuing.
            </div>
            <form @submit.prevent="submit">
                <div class="mb-6">
                    <InputLabel class="required">Password</InputLabel>
                    <Input id="password" type="password" :error="form.errors.password" autofocus v-model="form.password"
                           placeholder="Password" autocapitalize="off"></Input>
                </div>

                <PrimaryButton :class="{ 'opacity-25': form.processing }" :disabled="form.processing">
                    Confirm
                </PrimaryButton>
            </form>
        </div>
    </GuestLayout>
</template>
