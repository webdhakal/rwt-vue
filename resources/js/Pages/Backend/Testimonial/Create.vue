<script setup>
import AuthenticatedLayout from "@/Pages/Layouts/AuthenticatedLayout.vue";
import { Head } from "@inertiajs/vue3";
import { PhArrowLeft, PhPlus, PhTrash } from "@phosphor-icons/vue";
import InputLabel from "@/Components/InputLabel.vue";
import Input from "@/Components/Forms/Input.vue";
import Button from "@/Components/Button/Button.vue";
import { useForm } from "@inertiajs/inertia-vue3";
import FileUpload from "@/Components/Forms/FileUpload.vue";
import CkEditor from "@/Components/Forms/CkEditor.vue";

const props = defineProps({
    testimonialableId: String,
    testimonialableType: String,
    testimonials: Array,
});

const form = useForm({
    testimonials: props.testimonials?.length
        ? props.testimonials
        : [{ id: "", customer_name: "", review: "5", message: "", image_url: "", video_url: "", sort_order: 0, status: 1 }],
    id: props.testimonialableId,
    type: props.testimonialableType,
});

const addTestimonial = () => {
    form.testimonials.push({ id: "", customer_name: "", review: "5", message: "", image_url: "", video_url: "", sort_order: 0, status: 1 });
};

const removeTestimonial = (index) => {
    form.testimonials.splice(index, 1);
};

const submitForm = () => {
    form.post(route("admin.testimonial.store", { type: props.testimonialableType, id: props.testimonialableId }));
};

const goBack = () => window.history.back();
</script>

<template>
    <AuthenticatedLayout>

        <Head :title="`${testimonials?.length ? 'Update' : 'Create'} Testimonial`" />

        <div class="flex flex-wrap gap-3 items-center justify-between mb-4">
            <div class="flex items-center gap-3">
                <PhArrowLeft class="h-6 w-6 text-black cursor-pointer" @click="goBack" />
                <h1 class="text-lg font-semibold text-black">
                    {{ testimonials?.length ? "Update" : "Create" }} Testimonial
                </h1>
            </div>
        </div>

        <form @submit.prevent="submitForm()">
            <div class="bg-white rounded-lg shadow p-6 mb-4">
                <InputLabel>Testimonials</InputLabel>

                <div v-for="(testimonial, index) in form.testimonials" :key="index"
                    class="p-4 border  bg-gray-100 mb-4">
                    <div class="flex justify-between items-center mb-4">
                        <h2 class="text-lg font-semibold">Testimonial #{{ index + 1 }}</h2>
                        <button type="button" @click="removeTestimonial(index)" class="text-red-600 hover:text-red-900">
                            <PhTrash class="h-5 w-5" />
                        </button>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <FileUpload accept="image/*" mode="single"
                            @handleFiles="(files) => testimonial.image_url = files"
                            @removePreview="() => testimonial.image_url = ''"
                            :previewFiles="testimonial.image_url ? [{ url: testimonial.image_url }] : []"
                            :error="form.errors[`testimonials.${index}.image_url`]" />

                        <div>
                            <InputLabel class="required">Customer Name</InputLabel>
                            <Input v-model="testimonial.customer_name" type="text" placeholder="Customer name"
                                :error="form.errors[`testimonials.${index}.customer_name`]" />

                        </div>

                        <div class="md:col-span-2">
                            <InputLabel class="required">Message</InputLabel>
                            <CkEditor v-model="testimonial.message" />
                            <div v-if="form.errors[`testimonials.${index}.message`]"
                                class="form-error mt-1 text-red-600">{{ form.errors[`testimonials.${index}.message`] }}
                            </div>

                        </div>

                        <div>
                            <InputLabel>Rating</InputLabel>
                            <select v-model="testimonial.review"
                                class="block w-full border-gray-300 rounded-md shadow-sm">
                                <option value="">Select Review</option>
                                <option v-for="n in 5" :key="n" :value="n">{{ n }} Star{{ n > 1 ? 's' : '' }}</option>
                            </select>
                            <div v-if="form.errors[`testimonials.${index}.review`]"
                                class="form-error mt-1 text-red-600">{{ form.errors[`testimonials.${index}.review`] }}
                            </div>
                        </div>

                        <div>
                            <InputLabel>Video URL</InputLabel>
                            <Input v-model="testimonial.video_url" type="text" placeholder="Enter video URL"
                                :error="form.errors[`testimonials.${index}.video_url`]" />
                        </div>

                        <div>
                            <InputLabel>Sort Order</InputLabel>
                            <Input v-model="testimonial.sort_order" type="number"
                                :error="form.errors[`testimonials.${index}.sort_order`]" />
                        </div>

                        <div>
                            <InputLabel>Status</InputLabel>
                            <select v-model="testimonial.status"
                                class="block w-full border-gray-300 rounded-md shadow-sm">
                                <option value="1">Active</option>
                                <option value="0">Inactive</option>
                            </select>
                            <div v-if="form.errors[`testimonials.${index}.status`]"
                                class="form-error mt-1 text-red-600">{{ form.errors[`testimonials.${index}.status`] }}
                            </div>
                        </div>
                    </div>
                </div>

                <button type="button" @click="addTestimonial" class="flex text-blue-600 hover:text-blue-900 mt-2 mb-6">
                    <PhPlus class="h-5 w-5 mr-2" /> Add Another Testimonial
                </button>
            </div>

            <Button type="submit" :name="`${testimonials?.length ? 'Update' : 'Create'} Testimonials`" />
        </form>
    </AuthenticatedLayout>
</template>
