<script setup>
import { ref } from "vue";
import InputLabel from "@/Components/InputLabel.vue";
import Input from "@/Components/Forms/Input.vue";
import TextArea from "@/Components/Forms/TextArea.vue";
import FileUpload from "@/Components/Forms/FileUpload.vue";
import { PhCaretDown, PhCaretUp } from "@phosphor-icons/vue";

const props = defineProps({
    form: Object,
    errors: Object,
});

const isOpen = ref(true);
</script>

<template>
    <div class="mb-6 p-6 bg-white rounded-lg">
        <div class="flex justify-between items-center cursor-pointer" @click="isOpen = !isOpen">
            <h2 class="text-lg font-semibold text-black">SEO Details</h2>
            <component :is="isOpen ? PhCaretUp : PhCaretDown" class="w-5 h-5" />
        </div>

        <div v-if="isOpen" class="mt-4">
            <div class="mb-5">
                <InputLabel>Meta Keywords</InputLabel>
                <Input v-model="form.meta_keywords" :error="errors.meta_keywords" type="text"
                    placeholder="Keyword1, Keyword2" />
            </div>
            <div class="mb-5">
                <InputLabel>Meta Title</InputLabel>
                <Input v-model="form.meta_title" required :error="errors.meta_title" type="text"
                    placeholder="SEO Title" />
                <div class="text-gray-500 text-sm mt-1">
                    {{ form.meta_title.length }} Characters
                </div>
            </div>
            <div class="mb-5">
                <InputLabel>Meta Description</InputLabel>
                <TextArea v-model="form.meta_description" :error="errors.meta_description" placeholder="SEO Description"
                    required />
                <div class="text-gray-500 text-sm mt-1">
                    {{ form.meta_description.length }} Characters
                </div>
            </div>
            <div class="mb-5">
                <InputLabel>Canonical URL</InputLabel>
                <Input v-model="form.canonical_url" :error="errors.canonical_url" type="text"
                    placeholder="Canonical Url" />
            </div>

            <div class="mb-5">
                <InputLabel>Structured Data</InputLabel>
                <TextArea v-model="form.structured_data" :error="errors.structured_data"
                    placeholder="Structured Data Json" />
            </div>
            <div class="flex gap-2">
                <div class="mb-5">
                    <InputLabel class="mb-2">Meta Image</InputLabel>
                    <FileUpload accept="image/*" mode="single" @handleFiles="(files) => form.meta_image = files"
                        @removePreview="() => form.meta_image = ''" :error="errors.meta_image"
                        :previewFiles="form.meta_image ? [{ url: form.meta_image }] : []" />
                </div>
                <div class="mb-5">
                    <InputLabel>Meta Image Alt</InputLabel>
                    <Input v-model="form.meta_alt" :error="errors.meta_alt" type="text" placeholder="Meta Image Alt" />
                </div>
            </div>
        </div>
    </div>
</template>
