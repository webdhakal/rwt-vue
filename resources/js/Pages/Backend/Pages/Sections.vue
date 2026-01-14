<script setup>
import AuthenticatedLayout from "@/Pages/Layouts/AuthenticatedLayout.vue";
import InputLabel from "@/Components/InputLabel.vue";
import Input from "@/Components/Forms/Input.vue";
import TextArea from "@/Components/Forms/TextArea.vue";
import Button from "@/Components/Button/Button.vue";
import EditIcon from "@/Components/Icon/EditIcon.vue";
import DeleteIcon from "@/Components/Icon/DeleteIcon.vue";
import { PhX } from "@phosphor-icons/vue";
import { router, useForm } from "@inertiajs/vue3";
import { ref, watch } from "vue";
import { showAction } from "@/Components/Modals/showAction";
import { Head } from "@inertiajs/vue3";
import { usePagePayload } from "@/Composables/utils";

const props = defineProps({
    page: {
        type: Object,
        required: true
    },
    // You can keep this if your controller passes it, but we'll use payload data
    sections: {
        type: Array,
        default: () => []
    }
});

// IMPORTANT: Rename 'data' → 'pagePayload' to avoid conflict with internal Inertia .data
const { data: sections, pagination } = usePagePayload();

// Watch if payload updates (e.g. after create/update/delete via Inertia visit)
watch(() => sections, (newSections) => {
    sections.value = newSections || [];
}, { immediate: true });

// Reactive modal state
const OpenModal = ref(false);
const updatingSection = ref(null);

const form = useForm({
    page_id: props.page.id,
    section_type: "text",
    title: "",
    subtitle: "",
    content: "",
    data: {},
    settings: {},
    order: 0,
    is_active: true,
});

function resetForm() {
    form.reset();
    form.page_id = props.page.id;
    form.data = {};
    form.settings = {};
    form.order = sections.value.length;
    updatingSection.value = null;
    OpenModal.value = false;
}

function initCreate() {
    resetForm();
    form.order = sections.value.length;
    OpenModal.value = true;
}

function initUpdate(section) {
    OpenModal.value = true;
    updatingSection.value = section;

    form.section_type = section.section_type;
    form.title = section.title;
    form.subtitle = section.subtitle || "";
    form.content = section.content || "";
    form.order = section.order;
    form.is_active = section.is_active;
    form.data = typeof section.data === "string"
        ? JSON.parse(section.data || "{}")
        : (section.data || {});
    form.settings = typeof section.settings === "string"
        ? JSON.parse(section.settings || "{}")
        : (section.settings || {});
}

function submit() {
    if (updatingSection.value) {
        form.patch(route("admin.page-sections.update", updatingSection.value.id), {
            onSuccess: () => {
                resetForm();
                // Optional: force refresh if needed
                // router.reload({ only: ['pagePayload'] });
            },
            onError: () => console.error(form.errors),
        });
    } else {
        form.post(route("admin.page-sections.store"), {
            onSuccess: () => {
                resetForm();
            },
            onError: () => console.error(form.errors),
        });
    }
}

async function confirmDelete(section) {
    const confirmed = await showAction(
        "Delete Section",
        `Are you sure you want to delete "${section.title}"? This action cannot be undone.`
    );

    if (confirmed) {
        router.delete(
            route("admin.page-sections.destroy", { page_section: section.id }),
            {
                onFinish: () => {
                    // Optimistically remove from list
                    sections.value = sections.value.filter(s => s.id !== section.id);
                },
                onError: (errors) => {
                    alert("Failed to delete section. Please try again.");
                    console.error(errors);
                }
            }
        );
    }
}
</script>

<template>
    <AuthenticatedLayout>

        <Head :title="'Sections - ' + page.name" />

        <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-4 mb-4">
            <div class="flex items-center justify-between">
                <div>
                    <h1 class="text-xl font-bold text-gray-900">Sections — {{ page.name }}</h1>
                    <p class="text-sm text-gray-500 mt-1">Manage content sections for this page</p>
                </div>
                <Button @click="initCreate" name="Add New Section" />
            </div>
        </div>

        <div class="bg-white border border-black/10 rounded-md p-6">
            <div v-if="sections.length === 0" class="text-center py-10 text-gray-500">
                No sections yet. Click "Add New Section" to get started.
            </div>

            <div v-else class="space-y-4">
                <div v-for="section in sections" :key="section.id"
                    class="border rounded-lg p-4 flex justify-between items-start bg-gray-50 hover:bg-gray-100 transition">
                    <div class="flex-1">
                        <div class="font-medium text-lg">{{ section.title }}</div>
                        <div class="text-sm text-gray-600 mt-1">
                            Type: <span class="font-mono bg-gray-200 px-2 py-1 rounded">{{ section.section_type
                                }}</span>
                            | Order: {{ section.order }}
                            | <span :class="section.is_active ? 'text-green-600' : 'text-red-600'">
                                {{ section.is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </div>
                        <div class="text-sm text-gray-500 mt-2 line-clamp-3">
                            {{ section.subtitle || section.content || 'No content' }}
                        </div>
                    </div>

                    <div class="flex items-center gap-3 ml-4">
                        <button @click="initUpdate(section)" class="text-blue-600 hover:text-blue-800">
                            <EditIcon />
                        </button>
                        <button @click="confirmDelete(section)" class="text-red-600 hover:text-red-800">
                            <DeleteIcon />
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal -->
        <div v-if="OpenModal" class="fixed inset-0 bg-black/60 z-[999] overflow-y-auto block">
            <div class="flex min-h-screen items-start justify-center p-4">
                <div class="bg-white rounded-lg shadow-xl w-full max-w-2xl my-8">
                    <div class="flex justify-between items-center border-b px-6 py-4">
                        <h3 class="text-lg font-semibold">
                            {{ updatingSection ? 'Edit' : 'Add' }} Section
                        </h3>
                        <button @click="resetForm" class="text-gray-500 hover:text-gray-700">
                            <PhX :size="24" />
                        </button>
                    </div>

                    <div class="p-6">
                        <form @submit.prevent="submit">
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <InputLabel>Section Type *</InputLabel>
                                    <select v-model="form.section_type" class="form-select w-full mt-1" required>
                                        <option value="hero">Hero Banner</option>
                                        <option value="text">Text Block</option>
                                        <option value="gallery">Gallery</option>
                                        <option value="features">Features</option>
                                        <option value="cta">Call to Action</option>
                                    </select>
                                </div>
                                <div>
                                    <InputLabel>Order *</InputLabel>
                                    <Input type="number" v-model="form.order" required />
                                </div>
                            </div>

                            <div class="mt-4">
                                <InputLabel>Title *</InputLabel>
                                <Input v-model="form.title" :error="form.errors.title" required />
                            </div>

                            <div class="mt-4">
                                <InputLabel>Subtitle</InputLabel>
                                <Input v-model="form.subtitle" :error="form.errors.subtitle" />
                            </div>

                            <div class="mt-4">
                                <InputLabel>Content</InputLabel>
                                <TextArea v-model="form.content" rows="8" :error="form.errors.content" />
                            </div>

                            <div class="mt-6 flex items-center gap-2">
                                <input type="checkbox" v-model="form.is_active" class="form-checkbox h-5 w-5" />
                                <span class="text-gray-700">Section is active</span>
                            </div>

                            <div class="flex justify-end gap-3 mt-8">
                                <Button type="button" @click="resetForm" name="Cancel" class="!bg-gray-300" />
                                <Button type="submit" :disabled="form.processing">
                                    {{ updatingSection ? 'Update Section' : 'Add Section' }}
                                </Button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>