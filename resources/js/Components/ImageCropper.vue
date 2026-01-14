<template>
  <div v-if="isVisible" class="fixed inset-0 bg-black bg-opacity-60 z-50 flex justify-center items-center">
    <div class="bg-white rounded-lg p-6 w-[800px] max-h-[90vh] overflow-y-auto">
      <div class="flex justify-between items-center mb-4">
        <div>
          <h3 class="text-base font-semibold">Crop Image</h3>
        </div>

        <button @click="close" class="text-gray-500 hover:text-gray-700">
          <ph-x class="w-6 h-6" />
        </button>
      </div>

      <div class="mb-4">
        <vue-picture-cropper :boxStyle="{
          width: '100%',
          height: '400px',
          backgroundColor: '#f0f0f0',
          margin: 'auto',
        }" :img="imageSrc" :options="{
            viewMode: 1,
            imageSmoothingEnabled: false,
            dragMode: 'crop',
            aspectRatio: aspectRatio,
            autoCropArea: 0.8,
            restore: false,
            guides: true,
            center: true,
            highlight: true,
            cropBoxMovable: true,
            cropBoxResizable: true,
            toggleDragModeOnDblclick: true,
          }" @ready="ready" />
      </div>

      <div class="flex justify-end gap-5">
        <button @click="close" class="px-6 py-2 bg-gray-300 text-gray-800 rounded hover:bg-gray-400">
          Cancel
        </button>
        <button @click="clear" class="px-6 py-2 bg-gray-300 text-gray-800 rounded hover:bg-gray-400">
          Clear
        </button>
        <button @click="reset" class="px-6 py-2 bg-gray-300 text-gray-800 rounded hover:bg-gray-400">
          Reset
        </button>
        <button @click="crop" class="px-6 py-2 primary-bg text-white rounded" :disabled="!isReady">
          Crop & Save
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, watch } from 'vue'
import VuePictureCropper, { cropper } from 'vue-picture-cropper'
import { PhX } from "@phosphor-icons/vue"

const props = defineProps({
  isVisible: {
    type: Boolean,
    default: false
  },
  imageSrc: {
    type: String,
    default: ''
  },
  aspectRatio: {
    type: Number,
    default: null
  },
  originalFileName: {
    type: String,
    default: ''
  }
})

const emit = defineEmits(['close', 'cropped'])
const isReady = ref(false)

const ready = () => {
  isReady.value = true
}

const close = () => {
  isReady.value = false
  emit('close')
}

const crop = () => {
  if (!isReady.value) return
  const canvas = cropper.getCroppedCanvas()
  canvas.toBlob((blob) => {
    if (blob) {
      let fileName = props.originalFileName
      if (!fileName) {
        fileName = `cropped-image-${Date.now()}.png`
      }
      const croppedFile = new File([blob], fileName)
      emit('cropped', croppedFile)
      close()
    }
  })
}
watch(() => props.imageSrc, () => {
  isReady.value = false
})

function clear() {
  if (!cropper) return
  cropper.clear()
}

function reset() {
  if (!cropper) return
  cropper.reset()
}
</script>
