<script setup>
import { Head, useForm, router } from "@inertiajs/vue3";
import AuthenticatedLayout from "@/Pages/Layouts/AuthenticatedLayout.vue";
import InputLabel from "@/Components/InputLabel.vue";
import Input from "@/Components/Forms/Input.vue";
import TextArea from "@/Components/Forms/TextArea.vue";
import Button from "@/Components/Button/Button.vue";
import { usePagePayload } from "@/Composables/utils";

const { data: siteSettingData } = usePagePayload();
const setting = siteSettingData.value || {};

const form = useForm({
    site_name: setting.site_name ?? "",
    slogan: setting.slogan ?? "",
    full_address: setting.address?.full_address ?? "",
    email: setting.emails ?? [""],
    phone: setting.phones ?? [""],
    social_links: setting.social_links ?? [""],
    relation: {
        address: null,
    },
});

function submitForm() {
    // Assign address relation correctly
    form.relation.address = { full_address: form.full_address };

    form
        .transform((data) => ({
            ...data,
            _method: "PATCH",
        }))
        .post(
            route("admin.site-settings.update", {
                site_setting: setting?.id,
            }),
            {
                forceFormData: true,
                preserveScroll: true,
                preserveState: false,
                onSuccess: () => {
                    router.visit(route("admin.site-settings.index"));
                },
            }
        );
}
</script>

<template>
    <AuthenticatedLayout>

        <Head title="Settings" />

        <form @submit.prevent="submitForm" class="py-4 space-y-6">
            <!-- Company Info -->
            <div class="bg-white rounded-lg shadow p-8">
                <h2 class="text-md bg-black/10 p-2 text-gray-800 mb-4">Company Information</h2>
                <div class="grid gap-6 grid-cols-1 lg:grid-cols-2">
                    <div>
                        <InputLabel class="required">Company Name</InputLabel>
                        <Input v-model="form.site_name" :error="form.errors.site_name" required />
                    </div>

                    <div>
                        <InputLabel class="required">Company Address</InputLabel>
                        <Input v-model="form.full_address" :error="form.errors.full_address"
                            placeholder="123 Main St, City, State, ZIP" required />
                    </div>

                    <div class="col-span-2">
                        <InputLabel class="required">Company Slogan</InputLabel>
                        <TextArea v-model="form.slogan" :error="form.errors.slogan" required />
                    </div>
                </div>
            </div>

            <!-- Contact Info -->
            <div class="bg-white rounded-lg shadow p-8">
                <h2 class="text-md bg-black/10 p-2  text-gray-800 mb-4">Contact Information</h2>

                <div class="grid gap-6 grid-cols-1 lg:grid-cols-2">
                    <div v-for="(phone, index) in form.phone" :key="'phone-' + index">
                        <InputLabel class="required capitalize">{{ index }} Phone</InputLabel>
                        <Input v-model="form.phone[index]" :error="form.errors['phone.' + index]"
                            placeholder="+61*********" />
                    </div>
                </div>

                <div class="grid gap-6 grid-cols-1 lg:grid-cols-2 mt-4">
                    <div v-for="(email, index) in form.email" :key="'email-' + index">
                        <InputLabel class="required capitalize">{{ index }} Email</InputLabel>
                        <Input v-model="form.email[index]" :error="form.errors['email.' + index]"
                            placeholder="contact@example.com" />
                    </div>
                </div>
            </div>

            <!-- Social Media -->
            <div class="bg-white rounded-lg shadow p-8">
                <h2 class="text-md bg-black/10 p-2  text-gray-800 mb-4">Social Media Links</h2>
                <div class="grid gap-6 grid-cols-1 lg:grid-cols-2">
                    <div v-for="(link, index) in form.social_links" :key="'social-' + index">
                        <InputLabel class="required capitalize">{{ index }}</InputLabel>
                        <Input v-model="form.social_links[index]" :error="form.errors['social_links.' + index]"
                            placeholder="https://..." />
                    </div>
                </div>
            </div>

            <Button type="submit" class="float-right" name="Update" />
        </form>
    </AuthenticatedLayout>
</template>
