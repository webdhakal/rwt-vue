<template>
  <div class="flex items-center justify-start w-auto flex-wrap gap-3">
    <div class="relative" v-for="image in previewFiles">
      <span class="flex absolute  w-6 h-6 right-[-3px] top-[-8px]">
        <span
          class="relative flex border-2 primary-border justify-center bg-white items-center rounded-full w-[25px] h-[25px]">
          <span class="primary-text text-[10px] font-bold cursor-pointer">
            <ph-x class="w-4 h-4" @click="$emit('removePreview', image, mode)" />
          </span>
        </span>
      </span>

      <img alt="image" :src="getImageUrl(image)"
        class="w-24 h-24 border-2 primary-border rounded-lg cursor-pointer object-contain" />
    </div>

    <label v-if="(previewFiles.length === 0 || mode === 'multiple')" :for="$_uid"
      class="flex flex-col items-center justify-center w-24 h-24 border-2 primary-border border-dashed rounded-lg cursor-pointer bg-gray-50 hover:bg-gray-100">
      <div class="flex flex-col items-center justify-center pt-5 pb-6">
        <ph-plus class="h-8 w-8 text-gray-500" />
      </div>
      <input v-bind="$attrs" :id="$_uid" @input="$emit('handleFiles', $event.target.files[0], mode)"
        @click="$event.target.value = null" type="file" class="hidden" />
    </label>
  </div>
  <div v-if="error" class="form-error mt-1 text-red-600">{{ error }}</div>
</template>

<script setup>
import { PhPlus, PhX } from "@phosphor-icons/vue";

defineProps({

  mode: {
    type: String,
    default: 'multiple'
  },
  error: String,
  previewFiles: {
    type: Array,
    default: () => [],
  },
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
</script>
