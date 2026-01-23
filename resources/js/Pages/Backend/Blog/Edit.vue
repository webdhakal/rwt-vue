<script setup>
import Input from "@/Components/Forms/Input.vue";
import { Link, useForm, router } from "@inertiajs/vue3";
import { ref } from "vue";
import { PhArrowLeft, PhCaretDown } from "@phosphor-icons/vue";
import CkEditor from "@/Components/Forms/CkEditor.vue";
import InputLabel from "@/Components/InputLabel.vue";
import Button from "@/Components/Button/Button.vue";
import TextArea from "@/Components/Forms/TextArea.vue";
import AuthenticatedLayout from "@/Pages/Layouts/AuthenticatedLayout.vue";
import { usePagePayload } from "@/Composables/utils";
import SeoMetaForm from "@/Components/Meta/SeoMetaForm.vue";
import ImageUpload from "@/Components/ImageUpload.vue";

const props = defineProps({
  blog: {
    type: Object,
    required: true,
  },
});

const { data: blogData } = usePagePayload();
const blog = blogData.value

const form = useForm({
  name: blog.name || "",
  slug: blog.slug || "",
  sub_title: blog.sub_title || "",
  description: blog.description || "",
  content: blog.content || "",
  status: blog.status == 1,
  files: blog.files,

  // SEO fields
  seo: {
    title: blog.meta?.title || "",
    keywords: blog.meta?.keywords || "",
    description: blog.meta?.description || "",
    robots: blog.meta?.robots || "",
    structured_data: blog.meta?.structured_data || null,
  },
});

console.log(form.value);

const showSeoSection = ref(false);

function submitForm() {
  // UPDATE
  form
    .transform((data) => ({
      ...data,
      _method: "PATCH", // ⬅ REQUIRED for FormData PATCH
    }))
    .post(route("admin.blogs.update", blog.id), {
      forceFormData: true,
      preserveScroll: true,
      preserveState: false,
      onSuccess: () => {
        // reset();
        router.visit(route('admin.blogs.index'));
      },
    });
}
</script>

<template>
  <AuthenticatedLayout>

    <Head title="Edit Blog" />

    <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-4 mb-4">
      <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
        <div class="flex items-center gap-3">
          <Link prefetch :href="route('admin.blogs.index')"
            class="p-2 text-gray-500 hover:text-gray-700 hover:bg-gray-50 rounded-lg transition-colors">
            <ph-arrow-left class="w-5 h-5" />
          </Link>
          <div>
            <h1 class="text-xl font-bold text-gray-900">Edit Blog</h1>
          </div>
        </div>
      </div>
    </div>

    <div class="grid grid-cols-2 justify-between">
      <div class="mb-6 p-6 bg-white rounded-lg shadow-sm space-y-3">
        <div class="mb-5">
          <InputLabel class="required">Blog Title</InputLabel>
          <Input :error="form.errors.name" type="text" placeholder="Enter blog title" v-model="form.name" />
        </div>

        <div class="mb-5">
          <InputLabel>Slug</InputLabel>
          <Input :error="form.errors.slug" type="text" placeholder="blog-slug" v-model="form.slug" />
        </div>

        <div class="mb-5">
          <InputLabel>Subtitle</InputLabel>
          <Input :error="form.errors.sub_title" type="text" placeholder="Enter subtitle" v-model="form.sub_title" />
        </div>

        <div class="mt-1">
          <InputLabel class="mb-2">Image</InputLabel>
          <ImageUpload v-model="form.files" />
        </div>

        <div class="mb-5">
          <InputLabel>Description</InputLabel>
          <TextArea v-model="form.description" rows="4" placeholder="Short description" />
          <div v-if="form.errors.description" class="form-error mt-1 text-red-600">
            {{ form.errors.description }}
          </div>
        </div>

        <div class="mb-5">
          <InputLabel class="mb-2">Content</InputLabel>
          <CkEditor v-model="form.content" />
          <div v-if="form.errors.content" class="form-error mt-1 text-red-600">
            {{ form.errors.content }}
          </div>
        </div>

        <div class="flex items-center gap-2">
          <input type="checkbox" v-model="form.status" :checked="form.status"
            class="form-checkbox h-5 w-5 primary-text border border-gray-300 rounded" />
          <InputLabel>Published</InputLabel>
        </div>
      </div>

      <!-- SEO Section -->
      <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-6 mb-6">
        <button type="button" class="w-full flex items-center justify-between text-left">
          <h3 class="text-lg font-semibold text-gray-900">SEO Meta Information</h3>
          <!-- <PhCaretDown :class="{ 'rotate-180': showSeoSection }" class="w-5 h-5 text-gray-500 transition-transform" /> -->
        </button>

        <div class="mt-6">
          <SeoMetaForm v-model="form.seo" :errors="form.errors" />
        </div>
      </div>

      <div class="flex gap-3">
        <Button :disabled="form.processing" @click.stop="submitForm">Update Blog</Button>
        <Link :href="route('admin.blogs.index')"
          class="px-4 py-2 bg-gray-300 hover:bg-gray-400 text-gray-800 rounded-lg transition-colors">
          Cancel
        </Link>
      </div>
    </div>
  </AuthenticatedLayout>
</template>
