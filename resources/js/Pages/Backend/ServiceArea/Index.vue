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
});
const form = useForm({
    default_slider: props.default_slider,
});


function confirmDelete(servicearea) {
    if (confirm("Are you sure you want to delete this service area?")) {
        router.delete(route("admin.servicearea.destroy", servicearea.id));
    }
}
</script>

<template>
    <AuthenticatedLayout>

        <Head title="Service Area" />
        <div class="flex flex-wrap justify-between mb-4">
            <h2 class="text-lg font-semibold text-black">Service Area List</h2>

            <div class="flex flex-row gap-2 items-center justify-center">

                <div>
                    <LinkButton :href="route('admin.servicearea.create')" class="primary-bg text-white"
                        name="Create Service Area">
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
                            <th>Country Name</th>
                            <th>No. of Area</th>
                            <th>Updated At</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(servicearea, index) in sliders.data" :key="index">
                            <td>{{ index + 1 }}</td>
                            <td>{{ servicearea.country }}</td>

                            <td>
                                {{ servicearea.area?.length }}
                            </td>
                            <td>
                                {{
                                    new Date(servicearea.updated_at).toLocaleString()
                                }}
                            </td>
                            <td class="p-2">
                                <div class="flex items-center justify-center space-x-2">
                                    <Link :href="route(
                                        'admin.servicearea.edit',
                                        servicearea.id
                                    )
                                        ">
                                    <EditIcon />
                                    </Link>
                                    <span @click="confirmDelete(servicearea)">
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
