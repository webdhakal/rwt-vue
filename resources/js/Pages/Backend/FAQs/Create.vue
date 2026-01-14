<script setup>
import AuthenticatedLayout from "@/Pages/Layouts/AuthenticatedLayout.vue";
import { Head, Link } from "@inertiajs/vue3";
import { PhArrowLeft, PhPlus, PhTrash } from "@phosphor-icons/vue";
import InputLabel from "@/Components/InputLabel.vue";
import Input from "@/Components/Forms/Input.vue";
import Button from "@/Components/Button/Button.vue";
import { useForm } from "@inertiajs/inertia-vue3";
import CkEditor from "@/Components/Forms/CkEditor.vue";

const props = defineProps({
    faqableType: String,
    faqableId: String,
    faqs: Array,
});

const form = useForm({
    faqs: props.faqs?.length
        ? props.faqs
        : [{ question: "", answer: "", sort_order: 0, status: 1 }],
    id: props.faqableId,
    type: props.faqableType,
});

function addFAQ() {
    form.faqs.push({ question: "", answer: "", sort_order: 0, status: 1 });
}

function removeFAQ(index) {
    form.faqs.splice(index, 1);
}

function submitForm() {
    form.post(
        route("admin.faqs.store", { type: props.faqableType, id: props.faqableId })
    );
}

function goBack() {
    window.history.back();
}
</script>

<template>
    <AuthenticatedLayout>

        <Head :title="`${faqs?.length ? 'Update' : 'Create'} FAQs`" />
        <div class="flex flex-wrap gap-3 items-center justify-between mb-4">
            <div class="flex items-center gap-3">
                <div @click="goBack">
                    <PhArrowLeft class="h-6 w-6 text-black cursor-pointer" />
                </div>
                <div class="text-lg font-semibold text-black">
                    {{ `${faqs?.length ? 'Update' : 'Create'} FAQ` }}
                </div>
            </div>
        </div>

        <form @submit.prevent="submitForm">
            <div class="bg-white rounded-lg shadow p-6 mb-4">
                <div class="mb-4">
                    <InputLabel>FAQs</InputLabel>
                    <div class="">
                        <div v-for="(faq, index) in form.faqs" :key="index" class="px-4 border border-gray-300 my-4">
                            <div class="flex justify-between items-center mb-4">
                                <div class="text-lg font-semibold">FAQ {{ index + 1 }}</div>
                                <button type="button" @click="removeFAQ(index)" class="text-red-600 hover:text-red-900">
                                    <PhTrash class="h-5 w-5" />
                                </button>
                            </div>
                            <div class="mb-4">
                                <InputLabel>Question</InputLabel>
                                <Input v-model="faq.question" type="text" placeholder="Enter question" />
                            </div>
                            <div class="mb-4">
                                <InputLabel>Answer</InputLabel>
                                <CkEditor v-model="faq.answer" />
                            </div>
                            <div class="mb-4">
                                <InputLabel>Sort Order</InputLabel>
                                <Input v-model="faq.sort_order" type="number" />
                            </div>
                            <div class="mb-4">
                                <InputLabel>Status</InputLabel>
                                <select v-model="faq.status" class="block w-full border-gray-300 rounded-md shadow-sm">
                                    <option value="1">Active</option>
                                    <option value="0">Inactive</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="mb-4">
                    <button type="button" @click="addFAQ" class="flex text-blue-600 hover:text-blue-900 mb-6">
                        <PhPlus class="h-5 w-5 mr-2" />
                        Add Another FAQ
                    </button>
                </div>
            </div>

            <div class="mb-4">
                <Button type="submit" :name="`${faqs?.length ? 'Update' : 'Create'} FAQs`" />
            </div>
        </form>
    </AuthenticatedLayout>
</template>
