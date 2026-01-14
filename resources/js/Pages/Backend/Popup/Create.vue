<script setup>
import AuthenticatedLayout from "@/Pages/Layouts/AuthenticatedLayout.vue";

import { useForm, Link } from "@inertiajs/vue3";
import InputLabel from "@/Components/InputLabel.vue";
import Input from "@/Components/Forms/Input.vue";
import { PhArrowLeft, PhPlus, PhX } from "@phosphor-icons/vue";
import TextArea from "@/Components/Forms/TextArea.vue";
import { useBeforeUnload } from "@/Composables/beforeUnload";
import { ref } from "vue";

const props = defineProps({
    popups: Object,
});

const is_update = !!props.popups;
const isSubmit = ref(false);

const form = useForm({
    title: props.popups?.title ?? "",
    status: true,
    button_text: props.popups?.button_text ?? "",
    button_link: props.popups?.button_link ?? "",
    description: props.popups?.description ?? "",
    subtitle: props.popups?.subtitle ?? "",
    image: props.popups?.full_image_url ?? '',
    mobile_image: props.popups?.full_mobile_image_url ?? '',
});

function getImageUrl(image) {
    image = !(image instanceof File) ? image.url : image;
    if (typeof image === 'string') {
        return image;
    }
    if (!image) {
        return "#";
    }
    return URL.createObjectURL(image);
}

function submitForm() {
    isSubmit.value = true;
    if (props.popups) {
        form.post(route("admin.popup.update", props.popups.id), {
            onSuccess: (e) => {
                form.reset();
            },
            onError: (e) => {
                console.log("error", e);
            },
        });
        isSubmit.value = false;
        return;
    }

    form.post(route("admin.popup.store"), {
        onSuccess: (e) => {
            form.reset();
        },
    });
    isSubmit.value = false;
}

useBeforeUnload(
    () => (form.isDirty && !isSubmit.value),
    'You have unsaved changes. Are you sure you want to navigate away?'
)
</script>

<template>
    <AuthenticatedLayout>

        <Head title="Create popup" />

        <div class="flex flex-wrap gap-3 items-center justify-between mb-4">
            <div class="flex items-center gap-3">
                <Link :href="route('admin.popup')">
                    <PhArrowLeft class="h-6 w-6 text-black cursor-pointer" />
                </Link>
                <div class="text-lg font-semibold text-black">
                    {{ is_update ? "Edit" : "Create" }} Popup
                </div>
            </div>
        </div>
        <form method="POST" @submit.prevent="submitForm">
            <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
                <div class="bg-white">
                    <div v-if="form.image" class="relative">
                        <span class="flex absolute w-6 h-6 right-[-3px] top-[-8px]">
                            <span
                                class="relative flex border-2 primary-border justify-center bg-white items-center rounded-full w-[25px] h-[25px]">
                                <span class="primary-text text-[10px] font-bold cursor-pointer">
                                    <ph-x class="w-4 h-4" @click="form.image = ''" />
                                </span>
                            </span>
                        </span>
                        <img :src="getImageUrl(form.image)" alt="" class="w-full" />
                    </div>
                    <label v-else
                        class="flex flex-col items-center justify-center w-full h-20 border-2 border-gray-300 border-dashed rounded-lg cursor-pointer bg-gray-50 hover:bg-gray-100">
                        <div class="flex flex-col items-center justify-center pt-5 pb-6">
                            <ph-plus class="h-8 w-8 text-gray-500" />
                            <p class="text-gray-500 text-sm">Upload image</p>
                        </div>
                        <Input class="form-control hidden" type="file" @input="form.image = $event.target.files[0]"
                            accept="image/webp,image/jpeg,image/png,image/svg,image/gif" />
                    </label>
                </div>
                <div class="bg-white">
                    <div v-if="form.mobile_image" class="relative">
                        <span class="flex absolute w-6 h-6 right-[-3px] top-[-8px]">
                            <span
                                class="relative flex border-2 primary-border justify-center bg-white items-center rounded-full w-[25px] h-[25px]">
                                <span class="primary-text text-[10px] font-bold cursor-pointer">
                                    <ph-x class="w-4 h-4" @click="form.mobile_image = ''" />
                                </span>
                            </span>
                        </span>
                        <img :src="getImageUrl(form.mobile_image)" alt="" class="w-full" />
                    </div>
                    <label v-else
                        class="flex flex-col items-center justify-center w-full h-20 border-2 border-gray-300 border-dashed rounded-lg cursor-pointer bg-gray-50 hover:bg-gray-100">
                        <div class="flex flex-col items-center justify-center pt-5 pb-6">
                            <ph-plus class="h-8 w-8 text-gray-500" />
                            <p class="text-gray-500 text-sm">Upload image (mobile)</p>
                        </div>
                        <Input class="form-control hidden" type="file"
                            @input="form.mobile_image = $event.target.files[0]"
                            accept="image/webp,image/jpeg,image/png,image/svg,image/gif" />
                    </label>
                </div>

                <div>
                    <div>
                        <InputLabel>Ttile</InputLabel>
                        <Input v-model="form.title" :error="form.errors.title" placeholder="Enter popup title"
                            type="text" />
                    </div>
                    <div class="mt-2">
                        <InputLabel>Sub Title</InputLabel>
                        <Input v-model="form.subtitle" :error="form.errors.subtitle" placeholder="Enter popup subtitle"
                            type="text" />
                    </div>
                </div>
                <div>
                    <div>
                        <InputLabel>Button Text</InputLabel>
                        <Input v-model="form.button_text" :error="form.errors.button_text"
                            placeholder="Enter button text" type="text" />
                    </div>
                    <div class="mt-2">
                        <InputLabel>Button Link Url</InputLabel>
                        <Input v-model="form.button_link" :error="form.errors.button_link"
                            placeholder="Enter button link" type="text" />
                    </div>

                </div>
                <div class="mt-2 col-span-2">
                    <InputLabel>Description</InputLabel>

                    <TextArea :error="form.errors.description" type="text" placeholder=""
                        v-model="form.description"></TextArea>
                </div>


            </div>


            <button :disabled="form.processing"
                class="primary-bg disabled:bg-black/25 text-white mt-3 mb-3 py-2 px-4 rounded disabled:cursor-not-allowed "
                type="submit">
                Save Popup
            </button>
        </form>
    </AuthenticatedLayout>
</template>
