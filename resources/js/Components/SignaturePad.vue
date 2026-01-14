<script setup>
import { ref, onMounted, onBeforeUnmount } from "vue";
import SignaturePadLibrary from "signature_pad";

const props = defineProps({
  width: {
    type: Number,
    default: 500,
  },
  height: {
    type: Number,
    default: 200,
  },
  velocityFilterWeight: {
    type: Number,
    default: 0.7,
  },
  minWidth: {
    type: Number,
    default: 0.5,
  },
  maxWidth: {
    type: Number,
    default: 2.5,
  },
  throttle: {
    type: Number,
    default: 16,
  },
  minDistance: {
    type: Number,
    default: 5,
  },
  dotSize: {
    type: [Number, Function],
    default: 1.5,
  },
  penColor: {
    type: String,
    default: "#000000",
  },
  backgroundColor: {
    type: String,
    default: "#ffffff",
  },
  onEnd: {
    type: Function,
    default: () => {},
  },
});

const emit = defineEmits(["signature-captured"]);

const canvas = ref(null);
let signaturePad = null;
let imageData = null;
const isDrawing = ref(false);

onMounted(() => {
  if (canvas.value) {
    const rect = canvas.value.getBoundingClientRect();
    canvas.value.width = rect.width;
    canvas.value.height = rect.height;

    signaturePad = new SignaturePadLibrary(canvas.value, {
      minWidth: props.minWidth,
      maxWidth: props.maxWidth,
      penColor: props.penColor,
      velocityFilterWeight: props.velocityFilterWeight,
      throttle: props.throttle,
      minDistance: props.minDistance,
      dotSize: typeof props.dotSize === "function" ? props.dotSize() : props.dotSize,
    });

    canvas.value.addEventListener("pointerdown", () => {
      isDrawing.value = true;
    });

    canvas.value.addEventListener("pointerup", () => {
      isDrawing.value = false;
      if (!signaturePad.isEmpty()) {
        imageData = canvas.value.toDataURL();
      }
    });
  }
});

onBeforeUnmount(() => {
  if (canvas.value) {
    canvas.value.removeEventListener("pointerdown", () => {
      isDrawing.value = true;
    });
    canvas.value.removeEventListener("pointerup", () => {
      isDrawing.value = false;
    });
  }
});

const clear = () => {
  if (signaturePad) {
    signaturePad.clear();
  }
};
const confirm = () => {
  if (signaturePad && !signaturePad.isEmpty()) {
    const dataURL = signaturePad.toDataURL();
    emit("signature-captured", dataURL);
  }
};
const isEmpty = () => {
  return signaturePad ? signaturePad.isEmpty() : true;
};

const toDataURL = () => {
  return signaturePad ? signaturePad.toDataURL() : null;
};

defineExpose({
  clear,
  isEmpty,
  toDataURL,
});
</script>

<template>
  <div class="signature-pad-container">
    <canvas
      ref="canvas"
      class="signature-pad-canvas border-2 border-gray-300 rounded-lg cursor-crosshair bg-white w-full"
      :style="{ height: height + 'px', touchAction: 'none' }"
    >
    </canvas>
    <div class="flex gap-2 mt-3 justify-between items-center">
      <button
        type="button"
        @click="clear()"
        class="flex-1 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100 rounded-lg border border-gray-300"
      >
        Clear
      </button>
      <button
        type="button"
        @click="confirm()"
        class="flex-1 px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-100 rounded-lg border border-gray-300"
      >
        Confirm
      </button>
      <p class="flex-1 text-center text-xs text-gray-500 py-2">
        <span v-if="isDrawing" class="text-blue-600 font-medium">Drawing...</span>
        <span v-else class="text-gray-400">Draw your signature</span>
      </p>
    </div>
  </div>
</template>

<style scoped>
.signature-pad-container {
  display: flex;
  flex-direction: column;
}

.signature-pad-canvas {
  display: block;
  border: 1px solid #e0e0e0;
}
</style>
