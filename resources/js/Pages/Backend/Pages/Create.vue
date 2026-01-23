<script setup>
import Input from "@/Components/Forms/Input.vue";
import Select from "@/Components/Forms/Select.vue";
import TextArea from "@/Components/Forms/TextArea.vue";
import InputLabel from "@/Components/InputLabel.vue";
import Button from "@/Components/Button/Button.vue";
import CkEditor from "@/Components/Forms/CkEditor.vue";
import AuthenticatedLayout from "@/Pages/Layouts/AuthenticatedLayout.vue";
import { Link, useForm, router, Head } from "@inertiajs/vue3";
import { PhArrowLeft, PhCaretDown, PhCheck, PhNotePencil } from "@phosphor-icons/vue";
import { ref, watch } from "vue";
import { trim } from "lodash";
import SeoMetaForm from "@/Components/Meta/SeoMetaForm.vue";

const props = defineProps({
  parentPages: {
    type: Array,
    default: () => [],
  },
});

const form = useForm({
  name: "",
  slug: "",
  description: "",
  content: "",
  template: "default",
  is_homepage: false,
  order: 0,
  parent_id: null,
  published_at: null,
  status: "published",

  // SEO fields
  seo: {
    title: "",
    keywords: "",
    description: "",
    robots: "",
    structured_data: null,
  },
});

const showEdit = ref(false);
const showSeoSection = ref(false);

function submitForm() {
  form.post(route("admin.pages.store"), {
    onSuccess: () => {
      form.reset();
      router.visit(route("admin.pages.index"));
    },
  });
}

// Generate slug from name
watch(
  () => form.name,
  (value) => {
    if (!showEdit.value) {
      form.slug = trim(value)
        .toLowerCase()
        .replace(/ /g, "-")
        .replace(/[^\w-]+/g, "");
    }
  }
);
</script>

<template>
  <AuthenticatedLayout>
    <Head title="Create New Page" />

    <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-4 mb-4">
      <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
        <div class="flex items-center gap-3">
          <Link
            prefetch
            :href="route('admin.pages.index')"
            class="p-2 text-gray-500 hover:text-gray-700 hover:bg-gray-50 rounded-lg transition-colors"
          >
            <ph-arrow-left class="w-5 h-5" />
          </Link>
          <div>
            <h1 class="text-xl font-bold text-gray-900">New Page</h1>
          </div>
        </div>
      </div>
    </div>

    <div class="max-w-4xl mx-auto">
      <div class="mb-6 p-6 bg-white rounded-lg shadow-sm">
        <div class="mb-5">
          <InputLabel class="required">Page Title</InputLabel>
          <Input
            :error="form.errors.name"
            type="text"
            placeholder="Enter page title"
            v-model="form.name"
          />
        </div>

        <div class="mb-5" v-if="form.name">
          <InputLabel>Slug</InputLabel>
          <div class="flex items-center gap-2">
            <Input
              v-if="showEdit"
              :error="form.errors.slug"
              type="text"
              placeholder="page-slug"
              v-model="form.slug"
            />
            <span v-else class="text-sm text-gray-600 underline">{{ form.slug }}</span>
            <PhCheck
              v-if="showEdit"
              @click="showEdit = !showEdit"
              class="h-5 w-5 cursor-pointer text-green-600"
            />
            <PhNotePencil
              v-else
              @click="showEdit = !showEdit"
              class="h-5 w-5 cursor-pointer text-gray-500"
            />
          </div>
        </div>

        <div class="mb-5">
          <InputLabel>Description</InputLabel>
          <TextArea v-model="form.description" rows="3" placeholder="Short description" />
        </div>

        <div class="mb-5">
          <InputLabel class="mb-2">Content</InputLabel>
          <CkEditor v-model="form.content" />
        </div>

        <div class="grid grid-cols-2 gap-4 mb-5">
          <!-- <div>
            <InputLabel>Template</InputLabel>
            <Select v-model="form.template">
              <option value="default">Default</option>
              <option value="full-width">Full Width</option>
              <option value="sidebar">With Sidebar</option>
            </Select>
          </div> -->

          <!-- <div>
            <InputLabel>Parent Page</InputLabel>
            <Select v-model="form.parent_id">
              <option :value="null">None</option>
              <option v-for="page in parentPages" :key="page.id" :value="page.id">
                {{ page.name }}
              </option>
            </Select>
          </div> -->
        </div>

        <div class="grid grid-cols-2 gap-4 mb-5">
          <div>
            <InputLabel>Order</InputLabel>
            <Input type="number" v-model="form.order" placeholder="0" />
          </div>

          <div>
            <InputLabel>Published At</InputLabel>
            <Input type="date" v-model="form.published_at" />
          </div>
        </div>

        <div class="flex items-center gap-4">
          <!-- <div class="flex items-center gap-2">
            <input type="checkbox" v-model="form.is_homepage" :checked="form.is_homepage"
              class="form-checkbox h-5 w-5 primary-text border border-gray-300 rounded" />
            <InputLabel>Set as Homepage</InputLabel>
          </div> -->

          <div class="flex items-center gap-2">
            <Select v-model="form.status" class="!mt-0">
              <option value="published">Published</option>
              <option value="draft">Draft</option>
            </Select>
          </div>
        </div>
      </div>

      <!-- SEO Section -->
      <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-6 mb-6">
        <button
          type="button"
          @click="showSeoSection = !showSeoSection"
          class="w-full flex items-center justify-between text-left"
        >
          <h3 class="text-lg font-semibold text-gray-900">SEO Meta Information</h3>
          <PhCaretDown
            :class="{ 'rotate-180': showSeoSection }"
            class="w-5 h-5 text-gray-500 transition-transform"
          />
        </button>

        <div v-show="showSeoSection" class="mt-6">
          <SeoMetaForm v-model="form.seo" :errors="form.errors" />
        </div>
      </div>

      <div class="flex gap-3">
        <Button :disabled="form.processing" @click.stop="submitForm">Create Page</Button>
        <Link
          :href="route('admin.pages.index')"
          class="px-4 py-2 bg-gray-300 hover:bg-gray-400 text-gray-800 rounded-lg transition-colors"
        >
          Cancel
        </Link>
      </div>
    </div>
  </AuthenticatedLayout>
</template>
