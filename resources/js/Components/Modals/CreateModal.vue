<script setup>
import { ref, computed } from 'vue';
import { useForm } from '@inertiajs/vue3';

// const isOpen = ref(false);
const props = defineProps({
    test: {
        type: Boolean,
    },
});
const isOpen = ref(props.test);
const classes = computed(() => {
    return isOpen == true ?
        "fixed inset-0 bg-black/60 z-[999] hidden overflow-y-auto !block" : "fixed inset-0 bg-black/60 z-[999] hidden overflow-y-auto";
});



function reset() {
    form.reset();
}

const form = useForm({
    name: '',
});
function submitForm() {
    form.post(route('categories.index.store'), {
        onSuccess: reset
    });
}
</script>
<template>

    <div v-show="isOpen" :class="classes">
        <div class="flex items-start justify-center min-h-screen px-4">
            <div class="bg-white relative shadow-3xl border-0 p-0 rounded-lg overflow-hidden w-full max-w-lg my-8">
                <div class="flex bg-white border-b border-black/10 items-center justify-between px-5 py-3">
                    <h5 class="font-semibold text-lg">Lorem Ipsum</h5>
                    <button type="button" class="text-black/40 hover:text-black" @click="reset()">
                        <svg class="w-5 h-5" width="32" height="32" viewBox="0 0 32 32" fill="none"
                            xmlns="http://www.w3.org/2000/svg">
                            <path
                                d="M24.2929 6.29289L6.29289 24.2929C6.10536 24.4804 6 24.7348 6 25C6 25.2652 6.10536 25.5196 6.29289 25.7071C6.48043 25.8946 6.73478 26 7 26C7.26522 26 7.51957 25.8946 7.70711 25.7071L25.7071 7.70711C25.8946 7.51957 26 7.26522 26 7C26 6.73478 25.8946 6.48043 25.7071 6.29289C25.5196 6.10536 25.2652 6 25 6C24.7348 6 24.4804 6.10536 24.2929 6.29289Z"
                                fill="currentcolor"></path>
                            <path
                                d="M7.70711 6.29289C7.51957 6.10536 7.26522 6 7 6C6.73478 6 6.48043 6.10536 6.29289 6.29289C6.10536 6.48043 6 6.73478 6 7C6 7.26522 6.10536 7.51957 6.29289 7.70711L24.2929 25.7071C24.4804 25.8946 24.7348 26 25 26C25.2652 26 25.5196 25.8946 25.7071 25.7071C25.8946 25.5196 26 25.2652 26 25C26 24.7348 25.8946 24.4804 25.7071 24.2929L7.70711 6.29289Z"
                                fill="currentcolor"></path>
                        </svg>
                    </button>
                </div>
                <div class="p-5">
                    <form @submit.prevent="submitForm" method="POST">
                        <div class="text-sm text-black">
                            <label for="name" class="block mb-1 text-base font-medium text-neutral">
                                Name
                            </label>
                            <input type="text" name="name" id="name"
                                class="w-full px-2 py-2 text-base font-medium bg-white border border-gray-300 rounded-md outline-none focus:border-primary focus:shadow-md"
                                required v-model="form.name" />

                        </div>
                        <div class="flex justify-end items-center mt-8 gap-4">
                            <button type="button" class="btn bg-lightred text-white">Discard</button>
                            <button type="buttosubmitn" class="btn" :disabled="form.processing">Save</button>
                        </div>

                    </form>
                </div>
            </div>
        </div>
    </div>
</template>
