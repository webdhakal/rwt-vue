<script setup>
import Input from "@/Components/Forms/Input.vue";
import InputLabel from "@/Components/InputLabel.vue";
import Button from "@/Components/Button/Button.vue";

const props = defineProps({
    show: Boolean,
    form: Object,
});

const emit = defineEmits(["close", "save"]);
</script>

<template>
    <div v-if="show" class="fixed inset-0 bg-black/50 flex items-center justify-center z-[999]">
        <div class="bg-white rounded-lg w-full max-w-md p-6">
            <h2 class="text-lg font-semibold mb-4">Edit Coupon</h2>

            <div class="space-y-3">
                <div>
                    <InputLabel>Name</InputLabel>
                    <Input v-model="form.name" />
                </div>

                <div>
                    <InputLabel>Code</InputLabel>
                    <Input v-model="form.code" />
                </div>

                <div>
                    <InputLabel>Value</InputLabel>
                    <Input v-model="form.value" />
                </div>

                <div>
                    <InputLabel>Usage Limit</InputLabel>
                    <Input v-model="form.usage_limit" />
                </div>

                <div class="flex items-center gap-2">
                    <InputLabel>Status</InputLabel>
                    <input type="checkbox" v-model="form.status" />
                </div>
            </div>

            <div class="mt-6 flex justify-end gap-3">
                <Button class="!bg-gray-300" @click="$emit('close')" name="Cancel" />
                <Button :disabled="form.processing" @click="$emit('save')" name="Update" />
            </div>
        </div>
    </div>
</template>
