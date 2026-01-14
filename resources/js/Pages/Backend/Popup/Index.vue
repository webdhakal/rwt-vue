<script setup>
import LinkButton from "@/Components/Button/LinkButton.vue";
import NoData from "@/Components/Tables/NoData.vue";
import Pagination from "@/Components/Pagination.vue";
import { Link, router, useForm } from "@inertiajs/vue3";
import EditIcon from "@/Components/Icon/EditIcon.vue";
import DeleteIcon from "@/Components/Icon/DeleteIcon.vue";
import AuthenticatedLayout from "@/Pages/Layouts/AuthenticatedLayout.vue";
import moment from "moment";
import Select from "@/Components/Forms/Select.vue";
import { watch } from "vue";

const props = defineProps({
    sliders: Object,
    default_slider: String,
});

const form = useForm({
    default_slider: props.default_slider ?? '',
});

function confirmDelete(slider) {
    if (confirm("Are you sure you want to delete this slider?")) {
        router.delete(route("admin.popup.destroy", slider.id));
    }
}

function changeDefaultSlider() {
    form.post(route("admin.popup.setDefault"), {
        onSuccess: () => {
            // router.reload();
        },
        onError: () => {
            // form.reset();
        },
    });
}
</script>
<template>
    <AuthenticatedLayout>

        <Head title="Popup" />
        <div class="flex flex-wrap justify-between mb-4">
            <h2 class="text-lg font-semibold text-black">Manage Popups</h2>

            <div class="flex gap-2 items-end">

                <div class="flex items-center gap-2">

                    <!-- drop down of all slides -->
                    <div class="relative">
                        <Select v-model="form.default_slider" @change="changeDefaultSlider"
                            class="border border-gray-300 rounded-md p-2 focus:outline-none focus:ring focus:ring-blue-500">
                            <option value="">No Popup</option>
                            <option v-for="slider in sliders.data" :key="slider.id" :value="slider.id">
                                {{ slider.title }}
                            </option>
                        </Select>
                    </div>
                </div>

                <div>
                    <LinkButton :href="route('admin.popup.create')" class="primary-bg text-white" name="Create New">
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
                            <th>Popup Title</th>
                            <!-- <th>Status</th> -->
                            <th>Updated At</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(slider, index) in sliders.data" :key="index">
                            <td>{{ index + 1 }}.</td>
                            <td>{{ slider.title }}</td>
                            <!-- <td>
                                <span v-if="slider.status == 1"
                                    class="bg-green-100 text-green-600 py-1 px-3 rounded-full text-xs">
                                    Active
                                </span>
                                <span v-else class="bg-red-100 text-red-600 py-1 px-3 rounded-full text-xs">
                                    Inactive
                                </span>
                            </td> -->
                            <td>
                                {{
                                    moment(slider.updated_at).calendar()
                                }}
                            </td>
                            <td class="p-2">
                                <div class="flex items-center justify-center space-x-2">
                                    <Link :href="route(
                                        'admin.popup.edit',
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
