<script setup>
import Pagination from "@/Components/Pagination.vue";
import EditIcon from "@/Components/Icon/EditIcon.vue";
import DeleteIcon from "@/Components/Icon/DeleteIcon.vue";
import { Link, router, useForm } from "@inertiajs/vue3";

import { computed, ref, watch } from "vue";
import TagInput from "@/Components/TagInput.vue";
import Input from "@/Components/Forms/Input.vue";
import NoData from "@/Components/Tables/NoData.vue";
import InputLabel from "@/Components/InputLabel.vue";
import { PhArrowSquareOut, PhBasket, PhMagnifyingGlass, PhSuitcase, PhX } from "@phosphor-icons/vue";
import Button from "@/Components/Button/Button.vue";
import { showAction } from "@/Components/Modals/showAction";

const props = defineProps({
    banners: {
        type: Object,
        required: true,
    },
    pagination: {
        type: Object,
        required: true,
    },
});

const Open = ref(false);
const OpenProduct = ref(false);
const { data: banners, pagination, compact } = usePagePayload()

console.log(banners);
// const localProducts = ref(props.products);
const form = useForm({
    name: "",
    sub_title: "",
    description: "",
    status: true,
    files: [],
    custom_fields: null
});

const updating = ref(null);
const selectedCategory = ref(null);

function reset() {
    form.reset();
    Open.value = false;
    updating.value = null;
}

function getSubCats(child) {
    let tmp = [];
    child.forEach((element) => {
        tmp.push(element.id);
    });
    return tmp;
}

function initUpdate(banner) {
    Open.value = true;
    updating.value = banner;
    form.name = banner.name;
    form.sub_title = banner.sub_title;
    form.description = banner.description;
    form.link = banner.link;
    form.text = banner.text;
    form.files = banner.image;
    form.status = banner.status;
}

function deleteData(category) {
    if (!confirm(`Are you sure you want to delete ${category.name}?`)) return;

    router.delete(route('admin.banners.destroy', category.id), {
        preserveScroll: true,
        preserveState: false,
        onSuccess: () => {
            router.reload({ only: ['banners', 'pagination'] });
        }
    });
}

function submitForm() {
    form.custom_fields = {
        ...form.custom_fields,
        link: form.link,
        text: form.text, // or whatever field you want to store
    };

    if (updating.value !== null) {
        // UPDATE
        form
            .transform((data) => ({
                ...data,
                _method: "PATCH", // ⬅ REQUIRED for FormData PATCH
            }))
            .post(route("admin.banners.update", updating.value.id), {
                forceFormData: true,
                preserveScroll: true,
                preserveState: false,
                onSuccess: () => {
                    reset();
                    router.reload({ only: ["banners", "pagination"] });
                },
            });

    } else {
        // CREATE
        form.post(route("admin.banners.store"), {
            forceFormData: true,
            preserveScroll: true,
            preserveState: false,
            onSuccess: () => {
                reset();
                router.reload({ only: ["banners", "pagination"] });
            },
        });
    }
}

function getProductIdsByCatId($cat_id) {
    return props.products
        .filter((pd) => pd.categories.some((sub) => sub.id == $cat_id))
        .map((pd) => pd.id);
}

function productSelect(category) {
    OpenProduct.value = true;
    selectedCategory.value = category;
    selectedProductForm.cat_id = category.id;
    selectedProductForm.product_ids = getProductIdsByCatId(category.id);
}

const selectedProductForm = useForm({
    cat_id: "",
    product_ids: [],
});

function saveCategoryProducts() {
    selectedProductForm.put(route("admin.products.update", selectedCategory.value.id), {
        onSuccess: (e) => {
            OpenProduct.value = false;
            selectedProductForm.reset();
        },
    });
}

async function confirmDelete(category) {
    const userAction = await showAction(
        "Delete Category",
        `You are deleting "${category?.name}", Are you sure?`
    );
    if (!userAction) return;

    router.delete(route("admin.categories.destroy", category.id), {
        preserveScroll: true,
        preserveState: false,
        onSuccess: () => {
            reset();
            router.reload({ only: ['categories', 'pagination'] });
        }
    });
}


const classes = computed(() => {
    return Open || OpenProduct
        ? "fixed inset-0 bg-black/60 z-[999] hidden overflow-y-auto !block"
        : "fixed inset-0 bg-black/60 z-[999] hidden overflow-y-auto";
});

function searchProduct(e) {
    localProducts.value = props.products.filter((pd) =>
        pd.name.toLowerCase().includes(e.target.value.toLowerCase())
    );
}

// generate slug from name
watch(
    () => [form.sku, form.name],
    (value) => {
        form.slug = trim(`${form.name}`)
            .toLowerCase()
            .replace(/ /g, "-")
            .replace(/[^\w-]+/g, "");
    }
);
</script>

<script>
import { pickBy, throttle, trim, camelCase } from "lodash";
import AuthenticatedLayout from "@/Pages/Layouts/AuthenticatedLayout.vue";
import { usePagePayload, getImageUrl } from "@/Composables/utils";
import ActionDropDown from "@/Components/Forms/ActionDropDown.vue";
import MultiSelect from "@/Components/MultiSelect.vue";
import ImageUpload from "@/Components/ImageUpload.vue";
import TextInput from "@/Components/TextInput.vue";
import TextArea from "@/Components/Forms/TextArea.vue";

export default {
    // data() {
    //   return {
    //     params: {
    //       search: this.filters.search,
    //       field: this.filters.field,
    //       direction: this.filters.direction,
    //     },
    //   };
    // },
    // methods: {
    //   sort(field) {
    //     this.params.field = field;
    //     this.params.direction = this.params.direction === "asc" ? "desc" : "asc";
    //   },
    // },

    // watch: {
    //   params: {
    //     deep: true,
    //     handler: throttle(function () {
    //       this.$inertia.get(route("admin.categories.index"), pickBy(this.params), {
    //         replace: true,
    //         preserveState: true,
    //       });
    //     }, 500),
    //   },
    // },
};
</script>

<template>
    <AuthenticatedLayout>

        <Head title="Banners" />

        <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-4 mb-4">
            <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
                <!-- Page Title -->
                <div class="flex items-center gap-3">
                    <div>
                        <h1 class="text-xl font-bold text-gray-900">
                            Banner Management
                        </h1>
                        <p class="text-sm text-gray-500 mt-1">
                            Manage and organize your homepage banners.
                        </p>
                    </div>
                </div>

                <!-- Top Actions -->
                <div class="flex flex-wrap items-center gap-3">
                    <!-- Search -->
                    <!-- <div class="relative flex-1">
            <PhMagnifyingGlass class="absolute left-3 top-1/2 transform -translate-y-1/2 w-4 h-4 text-gray-500" />
            <Input id="search" type="text" v-model="params.search" placeholder="Search ..." class="pl-10 !mt-0" />
          </div> -->

                    <Button @click="Open = !Open" name="Create New"
                        class="hover:opacity-80 text-nowrap text-center"></Button>

                </div>
            </div>
        </div>

        <div v-if="Open" :class="classes">
            <div class="flex items-start justify-center min-h-screen px-4">
                <div class="bg-white relative shadow-3xl border-0 p-0 rounded-lg overflow-hidden w-full max-w-lg my-8">
                    <div class="flex bg-white border-b border-black/10 items-center justify-between px-5 py-3">
                        <h5 class="font-semibold text-lg">
                            {{ updating != null ? "Update Banner" : "Create Banner" }}
                        </h5>
                        <button class="text-black/40 hover:text-black" type="button" @click="reset()">
                            <ph-x :size="32" class="w-5 h-5" />
                        </button>
                    </div>
                    <div class="p-5">
                        <form @submit.prevent="submitForm" class="space-y-4">
                            <div class="text-sm text-black space-y-4">
                                <div class="mt-1">
                                    <InputLabel class="mb-2">Image</InputLabel>
                                    <ImageUpload v-model="form.files" />
                                </div>

                                <div class="mt-1">
                                    <InputLabel>Title</InputLabel>
                                    <Input id="name" v-model="form.name" :error="form.errors.name"
                                        placeholder="Enter Banner Title" required type="text"></Input>
                                </div>

                                <div class="mt-1">
                                    <InputLabel>Sub Title</InputLabel>
                                    <Input id="sub_title" v-model="form.sub_title" :error="form.errors.sub_title"
                                        placeholder="Enter Banner Sub Title" required type="text"></Input>
                                </div>

                                <div class="mt-1">
                                    <InputLabel>Button Link</InputLabel>
                                    <Input id="link" v-model="form.link" :error="form.errors.link"
                                        placeholder="Enter Banner Button Link" required type="text"></Input>
                                </div>

                                <div class="mt-1">
                                    <InputLabel>Button Text</InputLabel>
                                    <Input id="text" v-model="form.text" :error="form.errors.text"
                                        placeholder="Enter Banner Button Text" required type="text"></Input>
                                </div>

                                <div class="mt-6 flex">
                                    <input type="checkbox" v-model="form.status"
                                        class="ml-2 form-checkbox h-5 w-5 primary-text border border-gray-300 rounded" />
                                    <InputLabel>Status</InputLabel>
                                </div>
                            </div>

                            <div class="flex justify-end items-center mt-8 gap-4">
                                <Button type="button" @click="reset()" name="Discard" class="!bg-gray-300" />

                                <Button :disabled="form.processing" type="submit"
                                    :name="updating != null ? 'Update' : 'Create'">
                                </Button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>

        <div class="bg-white border border-black/10 rounded-md overflow-hidden">
            <table class="table-hover w-full">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Name</th>
                        <th>Sub Title</th>
                        <th>Button Text</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(banner, i) in banners" :key="banner.id">
                        <td>{{ pagination.meta.from + i }}</td>
                        <td class="py-3">
                            <div class="flex items-center gap-3 relative">
                                <img v-if="banner.image" :src="getImageUrl(banner.image)"
                                    class="w-10 h-10 object-cover rounded" />
                                <div>
                                    <div class="font-medium">{{ banner.name }}</div>
                                    <div class="text-xs text-gray-500" v-if="banner.parent">{{ banner.parent.name }}
                                    </div>
                                </div>
                            </div>
                        </td>
                        <td>{{ banner.sub_title }}</td>
                        <td>{{ banner.text }}</td>
                        <td>{{ banner.description }}</td>
                        <td>
                            <span v-if="banner.status == true"
                                class="inline-flex items-center rounded text-xs justify-center px-2 py-1 bg-green-500 text-white">Active</span>
                            <span v-else
                                class="inline-flex items-center rounded text-xs justify-center px-2 py-1 bg-black text-white">Inactive</span>
                        </td>
                        <td class="flex items-center gap-1 mt-2">
                            <ActionDropDown>
                                <div title="Edit" @click="initUpdate(banner)"
                                    class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                                    <PhPencil class="w-5 h-5 mr-2" /> Edit
                                </div>

                                <div title="Delete" @click="deleteData(banner)"
                                    class="flex items-center px-4 py-2 text-sm text-gray-700 hover:bg-gray-100">
                                    <PhTrash class="w-5 h-5 mr-2" /> Delete
                                </div>

                            </ActionDropDown>
                            <Link :href="banner.link" class="text-sm hover:bg-gray-100">
                                <PhArrowSquareOut class="size-5" />
                            </Link>
                        </td>
                    </tr>
                </tbody>
            </table>
            <NoData :data="products" />
            <Pagination :meta="pagination.meta" :key="pagination.meta.current_page" />
        </div>
    </AuthenticatedLayout>
</template>
