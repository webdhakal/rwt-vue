<script setup>
import AuthenticatedLayout from "@/Pages/Layouts/AuthenticatedLayout.vue";
import { useForm, Link } from "@inertiajs/vue3";
import { computed, ref, watch } from "vue";
import InputLabel from "@/Components/InputLabel.vue";
import TextArea from "@/Components/Forms/TextArea.vue";
import Input from "@/Components/Forms/Input.vue";
import FileUpload from "@/Components/Forms/FileUpload.vue";
import Select from "@/Components/Forms/Select.vue";
import Button from "@/Components/Button/Button.vue";
import { PhArrowLeft } from "@phosphor-icons/vue";
import SeoDetails from "../Partials/SeoDetails.vue";
import CkEditor from "@/Components/Forms/CkEditor.vue";
import { useBeforeUnload } from "@/Composables/beforeUnload";

const props = defineProps({
  data: Object,
  type: {
    type: String,
    default: "Blog",
  },
  categories: Array,
  parentServices: Array,
});

// Determine if it's an update form
const is_update = computed(() => !!props.data);
const isSubmit = ref(false);
// Initialize form
const form = useForm({
  title: props.data?.title ?? "",
  subtitle: props.data?.subtitle ?? "",
  subdescription: props.data?.subdescription ?? "",
  slug: props.data?.slug ?? "",
  duration: props.data?.duration ?? "",
  short_description: props.data?.short_description ?? "",
  descriptions: props.data?.descriptions ?? "",
  blocks: props.data?.blocks ?? [
    {
      title: "",
      tab_title: "",
      content: "",
    },
  ],
  featured_image: props.data?.featured_image_url ?? "",
  cover_image: props.data?.cover_image_url ?? "",
  status: props.data?.status ?? "1",
  sort_order: props.data?.sort_order ?? "0",

  creationcategory_id: props.data?.creationcategory_id ?? "",
  parent_id: props.data?.parent_id ?? "",

  // SEO fields
  meta_title: props.data?.meta_title ?? "",
  meta_description: props.data?.meta_description ?? "",
  meta_keywords: props.data?.meta_keywords ?? "",
  canonical_url: props.data?.canonical_url ?? "",
  structured_data: props.data?.structured_data ?? "",


  meta_image: props.data?.meta_image_url ?? "",
  meta_alt: props.data?.meta_alt ?? "",
  featured_alt: props.data?.featured_alt ?? "",
  cover_alt: props.data?.cover_alt ?? "",
});

// Watch title changes to auto-generate slug
watch(() => form.title, (newTitle) => {
  form.slug = newTitle?.trim().replace(/[^a-z0-9]+/gi, "-").replace(/^-*|-*$/g, "").toLowerCase();
});


// Submit form
function submitForm() {
  const routeName = is_update.value ? "admin.creation.update" : "admin.creation.store";
  const params = is_update.value ? [props.type, props.data.id] : [props.type];
  isSubmit.value = true;
  form.post(route(routeName, params), {
    // onSuccess: () => form.reset(),
  });
  isSubmit.value = false;
}

function addBlock(index = null) {
  const emptyBlock = { title: "", tab_title: "", content: "" };

  if (index === null) {
    form.blocks.push(emptyBlock);
  } else {
    form.blocks.splice(index, 0, emptyBlock);
  }
}

function removeBlock(index) {
  form.blocks.splice(index, 1);
}

useBeforeUnload(
  () => (form.isDirty && !isSubmit.value),
  'You have unsaved changes. Are you sure you want to navigate away?'
)
</script>

<template>
  <AuthenticatedLayout>

    <Head :title="`${is_update ? 'Edit' : 'Create'} ${props.type}`" />
    <div class="flex flex-wrap gap-3 items-center justify-between mb-4">
      <div class="flex items-center gap-3">
        <Link :href="route('admin.creation', props.type)">
        <PhArrowLeft class="h-6 w-6 text-black cursor-pointer" />
        </Link>
        <div class="text-lg font-semibold text-black">
          {{ is_update ? "Edit" : "Create" }} {{ props.type }}
        </div>
      </div>
    </div>

    <form @submit.prevent="submitForm">
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Main Form -->
        <div class="col-span-2">
          <div class="mb-6 p-6 bg-white rounded-lg">
            <div class="mb-5">
              <InputLabel>Title</InputLabel>
              <Input v-model="form.title" required :error="form.errors.title" type="text"
                :placeholder="`${props.type} Title`" />
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
              <div class="mb-5">
                <InputLabel>Slug</InputLabel>
                <Input v-model="form.slug" required :error="form.errors.slug" type="text"
                  :placeholder="`${props.type?.toLowerCase()}-title`" />
              </div>
              <div class="mb-5">
                <InputLabel>Duration</InputLabel>
                <Input v-model="form.duration" :error="form.errors.duration" type="text" placeholder="3min read" />
              </div>
            </div>
            <div class="mb-5">
              <InputLabel>Short Description</InputLabel>
              <TextArea v-model="form.short_description" :error="form.errors.short_description"
                placeholder="Short Description" />
            </div>

            <div class="mb-5">
              <InputLabel>Sub-title</InputLabel>
              <Input v-model="form.subtitle" :error="form.errors.subtitle" type="text"
                :placeholder="`${props.type} Sub-title`" />
            </div>

            <div class="mb-5">
              <InputLabel>Sub-description</InputLabel>
              <TextArea v-model="form.subdescription" :error="form.errors.subdescription"
                placeholder="Sub description" />
            </div>
            <!-- Blocks Section -->
            <div class="mb-5">
              <div class="flex justify-between items-center mb-3">
                <h2 class="text-lg font-semibold">Content Blocks</h2>
              </div>
              <div v-for="(block, index) in form.blocks" :key="index">
                <div class="opacity-90 cursor-pointer m-4 " @click="addBlock(index)">+ Add Block Here</div>
                <div class="mb-6 p-4 border border-gray-400 bg-gray-200 rounded-lg">
                  <div class="flex justify-between items-center mb-3">
                    <h3 class="font-medium">{{ index + 1 }}. {{ block.title ? block.title : 'New Block' }}</h3>
                    <button type="button" class="text-red-600 hover:underline text-sm" @click="removeBlock(index)">
                      Remove
                    </button>
                  </div>

                  <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div class="mb-4">
                      <InputLabel>Block Title</InputLabel>
                      <Input v-model="block.title" type="text" placeholder="Block Title" />
                    </div>

                    <div class="mb-4">
                      <InputLabel>Tab Title</InputLabel>
                      <Input v-model="block.tab_title" type="text" placeholder="Tab Title" />
                    </div>
                  </div>

                  <div class="mb-4">
                    <InputLabel>Content</InputLabel>
                    <CkEditor v-model="block.content" />
                  </div>
                </div>
              </div>
              <div class="opacity-90 cursor-pointer" @click="addBlock(null)">+ Add Another Block</div>
            </div>
          </div>
        </div>

        <!-- Sidebar -->
        <div>
          <div class="mb-6 p-6 bg-white rounded-lg">
            <div class="mb-5">
              <InputLabel>Status</InputLabel>
              <Select v-model="form.status">
                <option value="1">Active</option>
                <option value="0">Inactive</option>
              </Select>
            </div>
            <div class="flex gap-2">
              <div class="mb-5 flex-1">
                <InputLabel class="mb-3">Featured Image</InputLabel>
                <FileUpload accept="image/*" mode="single" @handleFiles="(files) => form.featured_image = files"
                  @removePreview="() => form.featured_image = ''" :error="form.errors.featured_image"
                  :previewFiles="form.featured_image ? [{ url: form.featured_image }] : []" />
              </div>
              <div class="mb-5">
                <InputLabel>Featured Image Alt</InputLabel>
                <Input v-model="form.featured_alt" :error="form.errors.featured_alt" type="text"
                  placeholder="Featured Image Alt" />
              </div>
            </div>
            <div class="flex gap-2">
              <div class="mb-5">
                <InputLabel class="mb-3">Cover Image</InputLabel>
                <FileUpload accept="image/*" mode="single" @handleFiles="(files) => form.cover_image = files"
                  @removePreview="() => form.cover_image = ''" :error="form.errors.cover_image"
                  :previewFiles="form.cover_image ? [{ url: form.cover_image }] : []" />
              </div>
              <div class="mb-5">
                <InputLabel>Cover Image Alt</InputLabel>
                <Input v-model="form.cover_alt" :error="form.errors.cover_alt" type="text"
                  placeholder="Cover Image Alt" />
              </div>
            </div>
            <div class="mb-5">
              <InputLabel>Sort Order</InputLabel>
              <Input v-model="form.sort_order" :error="form.errors.sort_order" type="number" />
            </div>
            <!-- creationcategory -->
            <div class="mb-5" v-if="props.type == 'Blog'">
              <InputLabel>Category</InputLabel>
              <Select v-model="form.creationcategory_id" :error="form.errors.creationcategory_id">
                <option value="">Select Category</option>
                <option v-for="category in props.categories" :key="category.id" :value="category.id">
                  {{ category.name }}
                </option>
              </Select>
            </div>

            <!-- parent service selection -->
            <div class="mb-5" v-if="props.type == 'Service' && props.parentServices?.length">
              <InputLabel>Parent Service (Optional)</InputLabel>
              <Select v-model="form.parent_id" :error="form.errors.parent_id">
                <option value="">Select Parent Service (None for Main Service)</option>
                <option v-for="service in props.parentServices" :key="service.id" :value="service.id">
                  {{ service.title }}
                </option>
              </Select>
              <small class="text-gray-600">Leave empty to create a main service category. Select a parent to create a
                sub-service.</small>
            </div>

            <!-- SEO Details -->
            <SeoDetails :form="form" :errors="form.errors" />
          </div>
        </div>
      </div>

      <Button type="submit" :name="`${is_update ? 'Update' : 'Create'} ${props.type}`" />
    </form>
  </AuthenticatedLayout>
</template>
