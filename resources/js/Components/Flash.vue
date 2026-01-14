<script setup>
import { usePage } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import { PhCheckCircle, PhWarningCircle, PhX } from "@phosphor-icons/vue";

const show = ref(false);
const message = ref(null);

const flash_notification = computed(function () {
  return usePage().props.flash;
});

watch(flash_notification, function (value) {
  if (value?.success || value?.error) {
    show.value = true;
    message.value = value;
  }
  setTimeout(() => show.value = false, 5000);
},
  {
    immediate: true,
    deep: true
  }
);
</script>

<template>
  <div aria-live="assertive" class="pointer-events-none fixed inset-0 flex items-end px-4 py-6 sm:items-start sm:p-6">
    <div class="flex w-full flex-col items-center space-y-4 sm:items-end">
      <transition enter-active-class="transform ease-out duration-300 transition"
        enter-from-class="translate-y-2 opacity-0 sm:translate-y-0 sm:translate-x-2"
        enter-to-class="translate-y-0 opacity-100 sm:translate-x-0" leave-active-class="transition ease-in duration-100"
        leave-from-class="opacity-100" leave-to-class="opacity-0">
        <div v-if="show" :class="message?.success ? 'bg-green-600' : 'bg-red-600'"
          class=" pointer-events-auto w-full max-w-sm overflow-hidden rounded-lg shadow-lg ring-1 ring-black ring-opacity-5">
          <div class="p-4">
            <div class="flex items-center">
              <div class="flex-shrink-0">
                <ph-check-circle v-if="message?.success" class="h-8 w-8 text-white" aria-hidden="true" />
                <ph-warning-circle v-if="message?.error" class="h-8 w-8 text-white" aria-hidden="true" />
              </div>
              <div class="ml-4 w-0 flex-1 pt-0.5">
                <p class="text-sm font-medium text-white mb-2">{{ message?.success ? 'Success' : 'Error' }}</p>
                <p class="mt-1 text-sm text-white mb-2">{{ message?.success || message?.error }}</p>
              </div>
              <div class="ml-4 flex flex-shrink-0">
                <button type="button" @click="show = false"
                  class="inline-flex rounded-md text-white hover:text-gray-500 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2">
                  <span class="sr-only">Close</span>
                  <ph-x class="h-5 w-5" aria-hidden="true" />
                </button>
              </div>
            </div>
          </div>
        </div>
      </transition>
    </div>
  </div>
</template>
