<script setup>
import AuthenticatedLayout from "@/Pages/Layouts/AuthenticatedLayout.vue";
import { useForm, Link } from "@inertiajs/vue3";
import { ref, watch } from "vue";
import InputLabel from "@/Components/InputLabel.vue";
import Input from "@/Components/Forms/Input.vue";
import Select from "@/Components/Forms/Select.vue";
import SeoDetails from "../Partials/SeoDetails.vue";
import FileUpload from "@/Components/Forms/FileUpload.vue";
import CkEditor from "@/Components/Forms/CkEditor.vue";
import TextArea from "@/Components/Forms/TextArea.vue";
import { PhArrowLeft } from "@phosphor-icons/vue";
import { useBeforeUnload } from "@/Composables/beforeUnload";

const props = defineProps({
  event: Object,
});

const is_update = ref(false);
const isSubmit = ref(false);
if (props.event) {
  is_update.value = true;
}


const form = useForm({
  title: props.event?.title ?? '',
  slug: props.event?.slug ?? '',

  subtitle: props.event?.subtitle ?? "",
  subdescription: props.event?.subdescription ?? "",

  short_description: props.event?.short_description ?? '',
  description: props.event?.description ?? '',
  featured_image: props.event?.featured_image_url ?? "",
  featured_alt: props.event?.featured_alt ?? "",
  cover_image: props.event?.cover_image_url ?? "",
  cover_alt: props.event?.cover_alt ?? "",
  status: props.event?.status ?? 1,
  eventDate: props.event?.eventDate ?? '',
  address: props.event?.address ?? '',
  lastDate: props.event?.lastDate ?? '',

  // SEO fields
  meta_title: props.event?.meta_title ?? "",
  meta_description: props.event?.meta_description ?? "",
  meta_keywords: props.event?.meta_keywords ?? "",
  canonical_url: props.event?.canonical_url ?? "",
  structured_data: props.event?.structured_data ?? "",
  meta_image: props.event?.meta_image_url ?? "",
  meta_alt: props.event?.meta_alt ?? "",
});

// Watch title changes to auto-generate slug
watch(() => form.title, (newTitle) => {
  form.slug = newTitle?.trim().replace(/[^a-z0-9]+/gi, "-").replace(/^-*|-*$/g, "").toLowerCase();
});


function submitForm() {
  isSubmit.value = true;
  if (is_update.value) {
    form.post(route("admin.event.update", props.event.id), {
      onSuccess: () => {
        form.reset();
      },
    });
    return;
  } else {
    form.post(route("admin.event.store"), {
      onSuccess: () => {
        form.reset();
      },
    });
  }
  isSubmit.value = false;
}

useBeforeUnload(
  () => (form.isDirty && !isSubmit.value),
  'You have unsaved changes. Are you sure you want to navigate away?'
)
</script>
<style scoped>
/* don't add "scoped"; note that this will also globalize the CSS for all editors in your project */
.ck-editor__editable {
  min-height: 5000px;
}
</style>=

<template>
  <AuthenticatedLayout>

    <Head :title="`${is_update ? 'Edit' : 'Create'} Event`" />
    <div class="flex flex-wrap gap-3 items-center justify-between mb-4">
      <div class="flex items-center gap-3">
        <Link :href="route('admin.event')">
        <PhArrowLeft class="h-6 w-6 text-black cursor-pointer" />
        </Link>
        <div class="text-lg font-semibold text-black capitalize">{{ is_update ? 'Edit' : 'Create' }} Event
        </div>
      </div>
    </div>
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
      <div class="col-span-2">
        <div class="mb-6 p-6 bg-white rounded-lg">
          <div class="mb-5">
            <InputLabel>Event Title</InputLabel>
            <Input :error="form.errors.title" type="text" placeholder="Event Title" v-model="form.title"></Input>
          </div>
          <div class="mb-5">
            <InputLabel>Slug</InputLabel>
            <Input :error="form.errors.slug" type="text" v-model="form.slug" placeholder=""></Input>
          </div>
          <div class="mb-5">
            <InputLabel>Short Description</InputLabel>
            <TextArea v-model="form.short_description" :error="form.errors.short_description"
              placeholder="Short Description" />
          </div>
          <div class="mb-5">
            <InputLabel>Sub-title</InputLabel>
            <Input v-model="form.subtitle" :error="form.errors.subtitle" type="text" :placeholder="`Event sub-title`" />
          </div>

          <div class="mb-5">
            <InputLabel>Sub-description</InputLabel>
            <TextArea v-model="form.subdescription" :error="form.errors.subdescription" placeholder="Sub description" />
          </div>
          <div class="mb-5">
            <InputLabel>Long Description</InputLabel>
            <CkEditor v-model="form.description" />
            <div v-if="form.errors.description" class="form-error mt-1 text-red-600">{{ form.errors.description }}</div>
          </div>

        </div>
        <SeoDetails :form="form" :errors="form.errors" />
      </div>
      <div>
        <div class="mb-6 p-6 bg-white  rounded-lg">
          <div class="flex gap-2">
            <div class="mb-5">
              <InputLabel class=" mb-3">Featured Image</InputLabel>
              <div>
                <FileUpload accept="image/*" mode="single" @handleFiles="(files) => form.featured_image = files"
                  @removePreview="() => form.featured_image = ''" :error="form.errors.featured_image"
                  :previewFiles="form.featured_image ? [{ url: form.featured_image }] : []" />
              </div>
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
            <InputLabel>Start Date</InputLabel>
            <Input :error="form.errors.eventDate" type="datetime-local" :min="form.lastDate" placeholder=''
              v-model="form.eventDate"></Input>
          </div>
          <div class="mb-5">
            <InputLabel>End Date</InputLabel>
            <Input :disabled="!form.eventDate" :error="form.errors.lastDate" :min="form.eventDate" type="datetime-local"
              placeholder='' v-model="form.lastDate"></Input>
          </div>


          <div class="mb-5">
            <InputLabel>Event Location</InputLabel>
            <Input :error="form.errors.address" type="text" placeholder='Event Location' v-model="form.address"></Input>

          </div>
          <div class="mb-5">
            <InputLabel>Status</InputLabel>
            <Select v-model="form.status">
              <option value="1">Active</option>
              <option value="0">Inactive</option>
            </Select>
          </div>
        </div>

      </div>
    </div>
    <button type="submit" @click="submitForm"
      class="primary-bg disabled:bg-black/25 text-white py-2 px-4 rounded disabled:cursor-not-allowed my-5 hover:opacity-90">
      {{ is_update ? 'Update' : 'Create' }} Event
    </button>
  </AuthenticatedLayout>
</template>
