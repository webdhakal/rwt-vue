<script setup>
import LinkButton from "@/Components/Button/LinkButton.vue";
import NoData from "@/Components/Tables/NoData.vue";
import Pagination from "@/Components/Pagination.vue";
import { Link, router, useForm } from "@inertiajs/vue3";
import EditIcon from "@/Components/Icon/EditIcon.vue";
import DeleteIcon from "@/Components/Icon/DeleteIcon.vue";
import AuthenticatedLayout from "@/Pages/Layouts/AuthenticatedLayout.vue";

const props = defineProps({
    sliders: Object,
    default_slider: String,
});
const form = useForm({
    default_slider: props.default_slider,
});

function changeDefaultSlider() {
    router.post(route("admin.slider.default"), {
        slider_id: form.default_slider,
    });
}

function confirmDelete(slider) {
    if (confirm("Are you sure you want to delete this slider?")) {
        router.delete(route("admin.slider.destroy", slider.id));
    }
}
</script>

<template>
    <AuthenticatedLayout>

        <Head title="Slider" />
        <div class="flex flex-wrap justify-between mb-4">
            <h2 class="text-lg font-semibold text-black">Slider List</h2>

            <div class="flex flex-row gap-2 items-center justify-center">
                <div class="flex flex-row gap-1 justify-center items-center">
                    <InputLabel class="font-bold text-md">Default:</InputLabel>
                    <select v-model="form.default_slider" @change="changeDefaultSlider()"
                        class="form-select py-1.5 px-4 pr-8 w-full text-black border border-black-200 rounded-lg placeholder:text-black/50 focus:border-indigo-500 focus:ring-0 focus:shadow-none;">
                        <option value="">Select</option>
                        <option v-for="slider in props.sliders.data" :key="slider.id" :value="slider.id">
                            {{ slider.name }}
                        </option>
                    </select>
                </div>
                <div>
                    <LinkButton :href="route('admin.slider.create')" class="primary-bg text-white" name="Create Slider">
                    </LinkButton>
                </div>
            </div>
        </div>

        <div class="border bg-white border-black/10 p-5 rounded-md">
            <div class="table-responsive">
                <table class="table-hover">
                    <thead>
                        <tr>
                            <th>SN.</th>
                            <th>Slider Name</th>
                            <th>Status</th>
                            <th>No. of slides</th>
                            <th>Updated At</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(slider, index) in sliders.data" :key="index">
                            <td>{{ index + 1 }}</td>
                            <td>{{ slider.name }}</td>
                            <td>
                                <span v-if="slider.status"
                                    class="bg-green-600 text-white py-1 px-3 rounded-full text-xs">
                                    Active
                                </span>
                                <span v-else class="bg-red-600 text-white py-1 px-3 rounded-full text-xs">
                                    Inactive
                                </span>
                            </td>
                            <td>
                                {{ slider.slides.length }}
                            </td>
                            <td>
                                {{
                                    new Date(slider.updated_at).toLocaleString()
                                }}
                            </td>
                            <td class="p-2">
                                <div class="flex items-center justify-center space-x-2">
                                    <Link :href="route(
                                        'admin.slider.edit',
                                        slider.id
                                    )
                                        ">
                                    <EditIcon />
                                    </Link>
                                    <span @click="confirmDelete(slider)">
                                        <DeleteIcon />
                                    </span>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>
                <NoData :data="sliders.data" />
                <pagination :links="sliders.links" />
            </div>
        </div>
    </AuthenticatedLayout>
</template>
