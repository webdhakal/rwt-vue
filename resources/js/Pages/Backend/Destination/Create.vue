<script setup>
import AuthenticatedLayout from "@/Pages/Layouts/AuthenticatedLayout.vue";
import { useForm, Link } from "@inertiajs/vue3";
import { computed, watch, ref } from "vue";
import InputLabel from "@/Components/InputLabel.vue";
import Input from "@/Components/Forms/Input.vue";
import FileUpload from "@/Components/Forms/FileUpload.vue";
import Select from "@/Components/Forms/Select.vue";
import CkEditor from "@/Components/Forms/CkEditor.vue";
import Button from "@/Components/Button/Button.vue";
import { PhArrowLeft } from "@phosphor-icons/vue";
import SeoDetails from "../Partials/SeoDetails.vue";
import TextArea from "@/Components/Forms/TextArea.vue";
import { useBeforeUnload } from "@/Composables/beforeUnload";
const props = defineProps({
  destination: Object,
});

const is_update = computed(() => !!props.destination);
const isSubmit = ref(false);
const form = useForm({
  name: props.destination?.name ?? "",
  slug: props.destination?.slug ?? "",
  subtitle: props.destination?.subtitle ?? "",
  subdescription: props.destination?.subdescription ?? "",
  short_description: props.destination?.short_description ?? "",
  description: props.destination?.description ?? "",
  blocks: props.destination?.blocks ?? [
    {
      title: "",
      tab_title: "",
      content: "",
    },
  ],
  featured_image: props.destination?.featured_image_url ?? "",
  cover_image: props.destination?.cover_image_url ?? "",
  status: props.destination?.status ?? "1",
  sortorder: props.destination?.sortorder ?? "0",

  meta_title: props.destination?.meta_title ?? "",
  meta_description: props.destination?.meta_description ?? "",
  meta_keywords: props.destination?.meta_keywords ?? "",
  meta_image: props.destination?.meta_image_url ?? "",

  canonical_url: props.destination?.canonical_url ?? "",
  structured_data: props.destination?.structured_data ?? "",

  meta_alt: props.destination?.meta_alt ?? "",
  featured_alt: props.destination?.featured_alt ?? "",
  cover_alt: props.destination?.cover_alt ?? "",

  attributes: props.destination?.attributes ?? {},
});

watch(() => form.name, (newName) => {
  form.slug = newName?.trim().replace(/[^a-z0-9]+/gi, "-").replace(/^-*|-*$/g, "").toLowerCase();
});

function submitForm() {
  const routeName = is_update.value ? "admin.destination.update" : "admin.destination.store";
  const params = is_update.value ? [props.destination.id] : [];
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

    <Head :title="`${is_update ? 'Edit' : 'Create'} Destination`" />
    <div class="flex flex-wrap gap-3 items-center justify-between mb-4">
      <div class="flex items-center gap-3">
        <Link :href="route('admin.destination')">
        <PhArrowLeft class="h-6 w-6 text-black cursor-pointer" />
        </Link>
        <div class="text-lg font-semibold text-black">
          {{ is_update ? "Edit" : "Create" }} Destination
        </div>
      </div>
    </div>

    <form @submit.prevent="submitForm">
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="col-span-2">
          <div class="mb-6 p-6 bg-white rounded-lg">
            <div class="mb-5">
              <InputLabel>Name</InputLabel>
              <Input v-model="form.name" required :error="form.errors.name" type="text"
                placeholder="Destination Name" />
            </div>
            <div class="mb-5">
              <InputLabel>Slug</InputLabel>
              <Input v-model="form.slug" required :error="form.errors.slug" type="text" placeholder="" />
            </div>
            <div class="mb-5">
              <InputLabel>Short Description</InputLabel>
              <TextArea v-model="form.short_description" :error="form.errors.short_description"
                placeholder="Short Description" />
            </div>

            <div class="mb-5">
              <InputLabel>Sub-title</InputLabel>
              <Input v-model="form.subtitle" :error="form.errors.subtitle" type="text"
                :placeholder="`Destination Sub-title`" />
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
              <div class="mb-5">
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
              <Input v-model="form.sortorder" :error="form.errors.sortorder" type="number" />
            </div>
            <SeoDetails :form="form" :errors="form.errors" />
          </div>
        </div>
      </div>

      <Button type="submit" :name="`${is_update ? 'Update' : 'Create'} Destination`" />
    </form>
  </AuthenticatedLayout>
</template>
