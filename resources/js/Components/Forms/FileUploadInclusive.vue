<template>
  <div class="flex items-center justify-start w-auto flex-wrap gap-3">
    <div class="relative" v-for="(image, index) in modelValue" :key="index">
      <span class="flex absolute w-6 h-6 right-[-3px] top-[-8px]">
        <span
          class="relative flex border primary-border justify-center bg-white items-center rounded-full w-[25px] h-[25px]">
          <span class="primary-text text-[10px] font-bold cursor-pointer">
            <ph-x class="w-4 h-4" @click="removeFile(image)" />
          </span>
        </span>
      </span>

      <img alt="image" :src="getImageUrl(image)" class="border primary-border rounded-lg cursor-pointer object-contain"
        :style="`width: ${boxSize}rem; height: ${boxSize}rem;`" />
    </div>

    <label v-if="modelValue.length === 0 || multiple" :for="$.uid"
      class="flex flex-col items-center justify-center border primary-border border-dashed rounded-lg cursor-pointer bg-gray-50 hover:bg-gray-100"
      :style="`width: ${boxSize}rem; height: ${boxSize}rem;`">
      <div class="flex flex-col items-center justify-center pt-5 pb-6">
        <ph-plus class="h-8 w-8 text-gray-300" />
      </div>
      <input v-bind="$attrs" :id="$.uid" @change="handleFiles" @click="$event.target.value = null" :multiple="multiple"
        type="file" class="hidden" />
    </label>
  </div>
  <div v-if="error" class="form-error mt-1 text-red-600" v-html="error"></div>

  <!-- Image Cropper Modal -->
  <ImageCropper :isVisible="showCropper" :imageSrc="selectedImageSrc" :aspectRatio="cropAspectRatio"
    @close="closeCropper"
    :originalFileName="pendingFiles ? (props.mode === 'multiple' ? pendingFiles[0]?.name : pendingFiles.name) : ''"
    @cropped="handleCroppedImage" />
</template>

<script setup>
import { ref } from "vue";
import { PhPlus, PhX } from "@phosphor-icons/vue";
import ImageCropper from "@/Components/ImageCropper.vue";
import { router } from "@inertiajs/vue3";

const props = defineProps({
  modelValue: {
    type: Array,
    required: true,
  },
  error: String,
  multiple: Boolean,
  boxSize: {
    type: String,
    default: "7",
  },
  crop: {
    type: Boolean,
    default: true,
  },
  cropAspectRatio: {
    type: Number,
    default: null,
  }
});

const emit = defineEmits(["update:modelValue"]);

const showCropper = ref(false);
const selectedImageSrc = ref("");
const pendingFiles = ref(null);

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

function handleFiles(event) {
  const files = event.target.files;
  if (!files.length) return;

  const fileArray = Array.from(files);
  const firstFile = fileArray[0];

  // Check if cropping is enabled and first file is an image
  if (props.crop && firstFile && firstFile.type.startsWith("image/")) {
    pendingFiles.value = files;
    selectedImageSrc.value = URL.createObjectURL(firstFile);
    showCropper.value = true;
  } else {
    // No cropping needed, process files normally
    const newFiles = props.multiple ? [...props.modelValue, ...fileArray] : [firstFile];
    emit("update:modelValue", newFiles);
  }
}

function closeCropper() {
  showCropper.value = false;
  selectedImageSrc.value = "";
  pendingFiles.value = null;
}

function handleCroppedImage(croppedFile) {
  if (props.multiple && pendingFiles.value) {
    const fileArray = Array.from(pendingFiles.value);
    fileArray[0] = croppedFile;
    const newFiles = [...props.modelValue, ...fileArray];
    emit("update:modelValue", newFiles);
  } else {
    // Single file
    emit("update:modelValue", [croppedFile]);
  }

  closeCropper();
}

function removeFile(image) {
  // 1️⃣ Remove from UI immediately
  emit(
    "update:modelValue",
    props.modelValue.filter((file) => file !== image)
  );

  // 2️⃣ Only call delete route for existing images
  if (
    typeof image === "object" &&
    !(image instanceof File) &&
    image.id
  ) {
    router.delete(
      route('media.destroy', { media: image.id }),
      {
        preserveScroll: true,
        preserveState: true,
      }
    );
  }
}
</script>
