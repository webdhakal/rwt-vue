<script setup>
import Input from "@/Components/Forms/Input.vue";
import Select from "@/Components/Forms/Select.vue";
import { Link, router, useForm } from "@inertiajs/vue3";
import { computed, ref, watch, watchEffect, onMounted } from "vue";
import AttributeValueSelector from "@/Components/AttributeValueSelector.vue";
import { PhX, PhPlus, PhArrowLeft, PhImage, PhCaretDown } from "@phosphor-icons/vue";
import CkEditor from "@/Components/Forms/CkEditor.vue";
import InputLabel from "@/Components/InputLabel.vue";
import Button from "@/Components/Button/Button.vue";
import FileUploadInclusive from "@/Components/Forms/FileUploadInclusive.vue";
import { showAction } from "@/Components/Modals/showAction";
import TextArea from "@/Components/Forms/TextArea.vue";
import { usePagePayload } from "@/Composables/utils";
import CategorySelector from "@/Components/CategorySelector.vue";
import AuthenticatedLayout from "@/Pages/Layouts/AuthenticatedLayout.vue";
import SeoMetaForm from "@/Components/Meta/SeoMetaForm.vue";

const props = defineProps({
  compact: {
    type: Object,
    required: true,
  },
  product: {
    type: Object,
    required: true,
  },
});

const { data: productData, compact } = usePagePayload();

const product = productData.value;
const categories = compact.value.categories.data;
const selectedCategories = compact.value.selectedCategories;
const defaultAttributes = compact.value.defaultAttributes.data;

const form = useForm({
  name: product.name,
  sku: product.sku ?? "",
  slug: product.slug ?? "",
  short_description: product.short_description ?? "",
  description: product.description ?? "",
  summary: "",
  cost_price: product.cost_per_item,
  cost_per_item: product.cost_per_item,
  previous_price: product.previous_price,
  price: product.price,
  stock: product.stock,
  is_backorder: product.is_backorder,
  unit_weight: product.unit_weight,
  images: product.images,
  featured_image: product.featured_image,
  status: product.status,
  files: product.files ?? [],

  is_featured: product.is_featured,
  is_published: product.is_published,
  is_visible: 1,
  has_variant: product.has_variant,
  featured_image: product.featured_image,

  // specifications: "",
  // features: "",
  // custom_fields: {
  // },
  relation: {
    brand: "",
    badge: "",
    vendor: "",
    categories: selectedCategories,
    shippings: [],
    variants: [],
  },

  // SEO fields
  seo: {
    title: product.meta?.title || "",
    keywords: product.meta?.keywords || "",
    description: product.meta?.description || "",
    robots: product.meta?.robots || "",
    structured_data: product.meta?.structured_data || null,
  },

  attributes: (product.attributes || []).map((attr) => {
    const defaultAttr = defaultAttributes.find(
      (da) => da.id === attr.id || da.name?.toLowerCase() === attr.name?.toLowerCase()
    );

    // Normalize available values to { text, code }
    const availableValues = (defaultAttr?.attribute_values || []).map((av) => ({
      text: av.value || av.text || String(av),
      code: av.code || av.id?.toString() || av.value || String(av),
    }));

    // Normalize already selected values
    const selectedValues = (attr.values || []).map((val) => {
      if (typeof val === "object" && val.text && val.code) return val;

      // Try to match by code/id/value
      const matched = availableValues.find(
        (opt) =>
          opt.code === val ||
          opt.code === val?.toString() ||
          opt.text === val ||
          opt.text === val?.value
      );

      return matched || { text: String(val), code: String(val) };
    });

    return {
      id: attr.id || defaultAttr?.id,
      name: attr.name,
      isChecked: true,
      values: selectedValues,
      availableValues: availableValues, // ← Critical: always normalized
    };
  }),

  selected_attribute_id: "", // For adding new attributes from the list
});

console.log(product);

// Get attributes not yet added to the product
const availableAttributes = computed(() => {
  const addedIds = new Set(form.attributes.map((a) => a.id));
  const addedNames = new Set(form.attributes.map((a) => a.name?.toLowerCase()));

  return defaultAttributes.filter((attr) => {
    const nameLower = attr.name?.toLowerCase();
    return !addedIds.has(attr.id) && !addedNames.has(nameLower);
  });
});

function addAttribute() {
  if (!form.selected_attribute_id) return;

  const selectedAttr = defaultAttributes.find(
    (attr) => attr.id === parseInt(form.selected_attribute_id)
  );

  if (selectedAttr) {
    const normalizedAvailable = (selectedAttr.attribute_values || []).map((av) => ({
      text: av.value || av.text || String(av),
      code: av.code || av.id?.toString() || av.value || String(av),
    }));

    form.attributes.push({
      id: selectedAttr.id,
      name: selectedAttr.name,
      isChecked: true,
      values: [],
      availableValues: normalizedAvailable,
    });

    form.selected_attribute_id = "";
  }
}

function removeAttribute(attribute) {
  form.attributes = form.attributes.filter((item) => item !== attribute);
}

// const filteredAttributes = computed(() => {
//   console.log("Attributes " + form.attributes);

//   return form.attributes?.filter(attr => attr?.name?.toLowerCase().includes('name')) || [];
// });

// Function to get all possible combinations
const cartesian = (...a) =>
  a.reduce((a, b) => a.flatMap((d) => b.map((e) => [d, e].flat())));

function getAttributeValuesCombination() {
  let allNonEmptyAttributeValues = form.attributes
    ?.filter((attribute) => attribute.isChecked && attribute?.values?.length)
    .map((attribute) => ({
      attributeId: attribute.id,
      attributeName: attribute.name,
      values: attribute.values,
    }));

  if (!allNonEmptyAttributeValues?.length) {
    return [];
  }

  // Extract just the values for cartesian product
  const valueSets = allNonEmptyAttributeValues.map((attr) => attr.values);

  return cartesian(...valueSets).map((piece) => {
    // piece is either a single {text, code} object or array of them
    const pieces = Array.isArray(piece) ? piece : [piece];

    // Build detailed attributes array with metadata
    const detailedAttributes = pieces.map((value, idx) => ({
      attribute_id: allNonEmptyAttributeValues[idx].attributeId,
      attribute_name: allNonEmptyAttributeValues[idx].attributeName,
      value_id: value.id || value.code,
      value_text: value.text || value.value || value,
      value_code: value.code || value.id?.toString() || value.value || value,
    }));

    const name = pieces
      .map((p) => p.text || p.value || p)
      .sort()
      .join("-");
    const codes = pieces
      .map((p) => p.code || p.id?.toString() || p.value || p)
      .sort()
      .join("-");

    return [name, detailedAttributes, codes];
  });
}

const variations = ref([]);

onMounted(() => {
  if (product.variants?.length) {
    variations.value = product.variants.map((variant) => ({
      id: variant.id,
      name: variant.name,
      attributes: variant.attributes ?? [],
      price: variant.price,
      previous_price: variant.previous_price,
      cost_per_item: variant.cost_per_item,
      stock: variant.stock,
      image: variant.image,
      is_backorder: variant.is_backorder,
      unit_weight: variant.unit_weight,
      status: Boolean(variant.status),
    }));
  }
});

// const variations = computed(() => {
//   const combo = getAttributeValuesCombination();

//   // const filteredVariations = form.product_variants.filter((variation) => {
//   //   return combo.some((arr) => {
//   //     return arr[0] === variation.name;
//   //   });
//   // });

//   const newVariations = [];

//   combo.forEach((element) => {
//     if (!filteredVariations.some((variation) => variation.name === element[0])) {
//       newVariations.push({
//         name: element[0],
//         attributes: element[1],
//         cost_per_item: form.cost_per_item,
//         previous_price: form.previous_price,
//         price: form.price,
//         image: null,
//         stock: null,
//         status: true,
//       });
//     }
//   });

//   return []
//   // Concatenate the filtered variations with the new variations
//   // return [...filteredVariations, ...newVariations];
// });

function submitForm() {
  // normalize variants
  form.relation = form.relation ?? {};
  form.relation.variants = Array.isArray(variations.value) ? variations.value : [];

  // default variant
  if (!form.has_variant) {
    form.relation.variants = [
      {
        name: "Default",
        price: form.price || null,
        stock: form.stock || null,
        unit_weight: form.unit_weight || null,
        cost_per_item: form.cost_per_item || null,
        cost_price: form.cost_price || null,
        is_backorder: form.is_backorder,
        previous_price: form.previous_price || null,
        base_price: form.previous_price || null,
      },
    ];
  }

  console.log("Variants " + form.relation.variants.value);

  // UPDATE
  form
    .transform((data) => ({
      ...data,
      _method: "PATCH", // ⬅ REQUIRED for FormData PATCH
    }))
    .post(route("admin.products.update", product.id), {
      forceFormData: true,
      preserveScroll: true,
      preserveState: false,
      onSuccess: () => {
        router.visit(route("admin.products.index"));
      },
    });
}

const open = ref(false);
const showSeoSection = ref(false);

const classes = computed(() => {
  return open ? "!block" : "";
});

function reset() {
  open.value = false;
}

function getErrors(key) {
  return Object.keys(form.errors)
    .filter((error) => error.startsWith(key))
    .map((error) => form.errors[error])
    .join("<br>")
    .replace(/(\d+)/g, (match) => parseInt(match) + 1);
}

const imageSelectionIndex = ref(null);

function openImageSelection(index) {
  imageSelectionIndex.value = index;
}

function assignImage(image) {
  if (imageSelectionIndex.value === -1) {
    form.featured_image = image;
    imageSelectionIndex.value = null;
    return 0;
  }

  if (imageSelectionIndex.value !== null) {
    variations.value[imageSelectionIndex.value].image = image;
    imageSelectionIndex.value = null;
  }
}

function getImageUrl(image) {
  image = !(image instanceof File) ? image.url : image;
  if (typeof image === "string") {
    return image;
  }
  if (!image) {
    return "#";
  }
  return URL.createObjectURL(image);
}

watch(
  () => form.attributes,
  () => {
    const combo = getAttributeValuesCombination();
    const filteredVariations = variations.value.filter((variation) => {
      return combo.some((arr) => {
        return arr[0] === variation.name;
      });
    });

    const newVariations = [];

    combo.forEach((element) => {
      if (!filteredVariations.some((variation) => variation.name === element[0])) {
        newVariations.push({
          name: element[0], // Display name (text values joined)
          name_code: element[2], // Code values joined for backend
          attributes: element[1], // Array with {attribute_id, attribute_name, value_id, value_text, value_code}
          cost_per_item: form.cost_per_item,
          previous_price: form.previous_price,
          price: form.price,
          stock: form.stock,
          is_backorder: form.is_backorder,
          status: true,
        });
      }
    });

    variations.value = [...filteredVariations, ...newVariations];
  },
  { deep: true }
);

// add has_variant checking variations.length !== 0
watch(
  () => variations.value,
  () => {
    form.has_variant = variations.value.length !== 0;
  }
);

const showUnitWeight = computed(() => {
  const attributes = form.attributes;

  const hasSizes = attributes.some((attr) =>
    ["size", "sizes"].includes(attr.name?.toLowerCase())
  );

  return hasSizes;
});
</script>

<template>
  <AuthenticatedLayout>
    <Head title="Update Product" />
    <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-4 mb-4">
      <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
        <div class="flex items-center gap-3">
          <Link
            prefetch
            :href="route('admin.products.index')"
            class="p-2 text-gray-500 hover:text-gray-700 hover:bg-gray-50 rounded-lg transition-colors"
          >
            <ph-arrow-left class="w-5 h-5" />
          </Link>
          <div>
            <h1 class="text-xl font-bold text-gray-900">Update Product</h1>
          </div>
        </div>
      </div>
    </div>

    <div
      v-if="open"
      class="fixed inset-0 bg-black/60 z-[999] hidden overflow-y-auto"
      :class="classes"
    >
      <div class="flex items-start justify-center min-h-screen px-4">
        <div
          class="bg-white relative shadow-3xl border-0 p-0 rounded-lg overflow-hidden w-full max-w-lg my-8"
        >
          <div
            class="flex bg-white border-b border-black/10 items-center justify-between px-5 py-3"
          >
            <h5 class="font-semibold text-lg">Add Attribute</h5>
            <button type="button" class="text-black/40 hover:text-black" @click="reset()">
              <ph-x class="w-5 h-5" :size="32" />
            </button>
          </div>
          <div class="px-8 py-4">
            <div class="text-sm text-black">
              <div class="mb-5">
                <InputLabel>Select Attribute</InputLabel>
                <select
                  v-model="form.selected_attribute_id"
                  class="w-full px-3 py-2 border border-gray-300 focus:outline-none focus:ring-2 focus:ring-indigo-500"
                >
                  <option value="" disabled>Select an attribute...</option>
                  <option
                    v-for="attr in availableAttributes"
                    :key="attr.id"
                    :value="attr.id"
                  >
                    {{ attr.name }}
                  </option>
                </select>
                <p v-if="!availableAttributes.length" class="text-sm text-gray-500 mt-2">
                  All attributes have been added or no attributes available.
                </p>
              </div>
            </div>
            <div class="flex justify-end items-center mt-8 gap-4">
              <Button
                type="button"
                @click="reset()"
                name="Discard"
                class="!bg-gray-400"
              />
              <Button
                @click="addAttribute()"
                :disabled="!form.selected_attribute_id"
                name="Add"
              />
            </div>
          </div>
        </div>
      </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
      <div>
        <div class="mb-6 p-6 bg-white">
          <div class="md:flex gap-2 mb-5">
            <div class="md:w-28">
              <InputLabel>SKU</InputLabel>
              <Input
                :error="form.errors.sku"
                type="text"
                placeholder="sku"
                v-model="form.sku"
              ></Input>
            </div>
            <div class="w-full">
              <InputLabel class="required">Product Name </InputLabel>
              <Input
                :error="form.errors.name"
                type="text"
                placeholder="eg: Mug (Custom Photo Printed)"
                v-model="form.name"
              ></Input>
            </div>
          </div>
          <div class="mb-5" v-if="form.name">
            <div class="w-full items-center">
              <InputLabel>Slug</InputLabel>
              <Input
                :error="form.errors.slug"
                type="text"
                placeholder="eg: Mug (Custom Photo Printed)"
                v-model="form.slug"
              ></Input>
            </div>
          </div>

          <div class="mb-6 pb-6 pt-2 bg-white" v-if="!form.has_variant">
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-3">
              <div>
                <InputLabel class="required">Selling Price (SP) </InputLabel>
                <Input
                  :error="form.errors.price"
                  type="number"
                  v-model="form.price"
                  placeholder="eg: 280"
                ></Input>
              </div>
              <div>
                <InputLabel>Unit Weight (kg) </InputLabel>
                <Input
                  :error="form.errors.unit_weight"
                  type="number"
                  v-model="form.unit_weight"
                  placeholder="eg: 0.5"
                ></Input>
              </div>
              <div class="mb-5">
                <InputLabel>Initial Stock</InputLabel>
                <Input
                  :error="form.errors.stock"
                  type="number"
                  v-model="form.stock"
                  placeholder="eg: 60"
                ></Input>
              </div>
            </div>
            <div class="grid lg:grid-cols-2 gap-3">
              <div>
                <InputLabel
                  >Cost Price (CP)
                  <small class="text-red-400">Not visible to buyer</small>
                </InputLabel>
                <Input
                  :error="form.errors.cost_price"
                  type="number"
                  v-model="form.cost_price"
                  placeholder="Optional"
                ></Input>
              </div>

              <div>
                <InputLabel
                  >Cost Per Item
                  <small class="text-red-400">Unit price for sale</small>
                </InputLabel>
                <Input
                  :error="form.errors.cost_per_item"
                  type="number"
                  v-model="form.cost_per_item"
                  placeholder="Optional"
                ></Input>
              </div>

              <div>
                <InputLabel>Previous Price </InputLabel>
                <Input
                  :error="form.errors.previous_price"
                  type="number"
                  v-model="form.previous_price"
                  placeholder="Optional"
                ></Input>
              </div>
            </div>
          </div>

          <div class="mb-5">
            <InputLabel class="mb-2">Short description </InputLabel>
            <TextArea
              v-model="form.short_description"
              maxlength="400"
              class="w-full p-2"
              placeholder="Short description"
            ></TextArea>
            <div
              v-if="form.errors.short_description"
              class="form-error mt-1 text-red-600"
            >
              {{ form.errors.short_description }}
            </div>
          </div>
          <div class="mb-5">
            <InputLabel>Product Description</InputLabel>

            <CkEditor v-model="form.description" />
            <div v-if="form.errors.description" class="form-error mt-1 text-red-600">
              {{ form.errors.description }}
            </div>
          </div>
        </div>
      </div>

      <div>
        <div class="flex flex-col md:flex-row gap-3">
          <div class="mb-6 p-6 bg-white md:basis-4/5">
            <InputLabel class="required mb-2"
              >Images
              <span class="text-xs italic">(Media will be deleted immediatedly)</span>
            </InputLabel>

            <FileUploadInclusive
              boxSize="5"
              accept="image/*"
              v-model="form.files"
              :multiple="true"
              :crop="true"
              :error="getErrors('images')"
              :cropAspectRatio="Number($page.props.image_ratio)"
            />
          </div>
          <div class="mb-6 p-6 bg-white">
            <InputLabel class="mb-3">Featured </InputLabel>
            <div class="relative">
              <img
                v-if="form.featured_image"
                :src="getImageUrl(form.featured_image)"
                class="size-20 object-contain rounded border cursor-pointer"
                @click="form.featured_image = null"
                title="Click to remove"
              />
              <div
                v-else
                class="size-20 flex items-center justify-center border rounded cursor-pointer bg-black/30"
                @click="openImageSelection(-1)"
              >
                <PhImage class="w-5 h-5 text-gray-400" />
              </div>
            </div>
          </div>
        </div>

        <div class="mb-5 bg-white p-6">
          <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
            <div>
              <InputLabel>Status</InputLabel>
              <Select v-model="form.status">
                <option value="published">Published</option>
                <option value="draft">Draft</option>
              </Select>
            </div>
            <div>
              <InputLabel>Show on website</InputLabel>
              <Select v-model="form.is_visible">
                <option value="1">Visible</option>
                <option value="0">Hidden</option>
              </Select>
            </div>
            <div class="flex gap-2 col-span-2" v-if="!form.has_variant">
              <input
                type="checkbox"
                v-model="form.is_backorder"
                :checked="form.is_backorder"
                :true-value="true"
                :false-value="false"
                class="form-checkbox h-5 w-5 primary-text border border-gray-300 rounded"
              />
              <InputLabel>Accept order even when out of stock</InputLabel>
            </div>
            <div class="flex gap-2">
              <input
                type="checkbox"
                v-model="form.is_featured"
                :checked="form.is_featured"
                class="form-checkbox h-5 w-5 primary-text border border-gray-300 rounded"
              />
              <InputLabel>Make product to be featured</InputLabel>
            </div>
          </div>
        </div>
        <CategorySelector
          v-model="form.relation.categories"
          key="form.relation.categories"
          :categories="categories"
          :level="4"
        />

        <div v-if="form.name" class="p-4 bg-white shadow-sm">
          <InputLabel class="mb-4 px-2 text-lg font-semibold">
            Product Variations for <b>{{ form.name }}</b>
          </InputLabel>

          <div>
            <!-- Attributes List -->
            <div
              v-for="attribute in form.attributes"
              :key="attribute.id"
              class="border border-gray-200 p-4 rounded-lg bg-gray-50"
            >
              <div class="flex items-center justify-between">
                <div class="flex gap-2 cursor-pointer">
                  <input
                    v-model="attribute.isChecked"
                    type="checkbox"
                    class="form-checkbox size-5 primary-text border border-gray-300 rounded"
                  />
                  <span class="font-medium">{{ attribute.name }}</span>
                </div>
                <button
                  type="button"
                  @click.prevent="removeAttribute(attribute)"
                  class="flex items-center gap-1 px-2 py-1 text-sm text-red-600 hover:text-red-800 hover:bg-red-50 rounded transition-colors"
                >
                  <ph-x class="size-4" />
                  <span>Remove</span>
                </button>
              </div>

              <!-- Value Selector - only visible if checked -->
              <transition name="fade">
                <div v-if="attribute.isChecked">
                  <AttributeValueSelector
                    v-model="attribute.values"
                    :options="attribute.availableValues"
                    class="mt-3"
                  />

                  <!-- Error display for this specific attribute -->
                  <div
                    v-if="
                      form.errors[
                        `attributes.${form.attributes.indexOf(attribute)}.values`
                      ]
                    "
                    class="mt-2 text-sm text-red-600"
                  >
                    {{
                      form.errors[
                        `attributes.${form.attributes.indexOf(attribute)}.values`
                      ]
                    }}
                  </div>
                </div>
              </transition>
            </div>

            <!-- Empty State -->
            <div
              v-if="!form.attributes || form.attributes.length === 0"
              class="text-center py-8 text-gray-500 italic"
            >
              No attributes added yet.<br />
              You can set up default attributes from
              <strong>Products &gt; Attributes</strong>.
            </div>

            <div class="p-3" v-show="!form.attributes.length">
              You can setup default Attributes from <i>Products &gt;Attributes</i>.
            </div>
            <button
              @click="open = !open"
              type="button"
              class="p-1.5 border primary-bg-light border-gray-100 text-white mb-4 m-2 px-6"
            >
              <ph-plus class="h-5 w-5 primary-text" aria-hidden="true" />
            </button>
          </div>

          <!-- Add Attribute Button -->
          <div class="mt-6 text-center">
            <button
              @click="open = true"
              type="button"
              class="inline-flex items-center gap-2 px-6 py-3 bg-primary text-white font-medium rounded-lg hover:bg-primary/90 transition-colors shadow-sm"
            >
              <ph-plus class="h-5 w-5" />
              Add Attribute
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Image selection modal -->
    <div
      v-if="imageSelectionIndex !== null"
      class="fixed inset-0 bg-black bg-opacity-50 z-50 flex justify-center items-center"
    >
      <div class="bg-white rounded-lg p-6 w-[400px]">
        <h3 class="text-lg font-semibold mb-4">Assign an Image</h3>
        <div class="grid grid-cols-4 gap-2">
          <img
            v-for="image in form.files"
            :key="image"
            :src="image.url"
            class="w-16 h-16 object-contain cursor-pointer border rounded hover:ring-2 hover:ring-primary"
            @click="assignImage(image)"
          />
        </div>
        <p v-if="!form.files.length">No Uploaded image avalibale.</p>
        <button
          class="mt-4 bg-black/50 text-white px-4 py-2 rounded"
          @click="imageSelectionIndex = null"
        >
          Close
        </button>
      </div>
    </div>

    <div v-if="variations.length !== 0" class="bg-white rounded-2xl p-6">
      <div class="flex flex-wrap gap-3 items-center justify-between mb-4">
        <h3 class="text-sm text-black font-semibold">Product Variations</h3>
      </div>
      <div class="table-responsive w-full">
        <table class="table-auto">
          <thead>
            <tr>
              <th>#</th>
              <th></th>
              <th>Name</th>
              <th>Sell Price<span class="text-red-500">*</span></th>
              <th>Previous Price</th>
              <th v-if="showUnitWeight">Unit Weight</th>
              <th class="text-red-400">Cost Price</th>
              <th>Initial Stock<span class="text-red-500">*</span></th>
              <th>Backorder</th>
              <th>Active?</th>
            </tr>
          </thead>

          <tbody>
            <tr
              v-for="(item, index) in variations"
              :key="item.image"
              class="border-y-2 border-black/10"
            >
              <td class="mt-5">{{ index + 1 }}.</td>
              <td>
                <!-- image preview with edit icon on top -->

                <div class="relative">
                  <img
                    v-if="item.image"
                    :src="getImageUrl(item.image)"
                    class="w-12 h-12 object-contain rounded border cursor-pointer"
                    @click="item.image = null"
                    title="Click to remove"
                  />
                  <div
                    v-else
                    class="w-12 h-12 flex items-center justify-center border rounded cursor-pointer bg-gray-100"
                    @click="openImageSelection(index)"
                  >
                    <PhImage class="w-5 h-5 text-gray-400" />
                  </div>
                </div>
              </td>
              <td class="mx-10">
                {{ item.name }}
              </td>
              <td>
                <Input
                  type="number"
                  required
                  v-model="item.price"
                  placeholder="Sell Price"
                  :error="form.errors[`product_variations.${index}.price`]"
                ></Input>
              </td>
              <td>
                <Input
                  type="number"
                  v-model="item.previous_price"
                  placeholder="Previous Price"
                  :error="form.errors[`product_variations.${index}.previous_price`]"
                ></Input>
              </td>

              <td v-if="showUnitWeight">
                <Input
                  type="number"
                  v-model="item.unit_weight"
                  placeholder="Unit Weight"
                  :error="form.errors[`product_variations.${index}.unit_weight`]"
                ></Input>
              </td>
              <td>
                <Input
                  type="number"
                  v-model="item.cost_per_item"
                  placeholder="Cost Price"
                  :error="form.errors[`product_variations.${index}.cost_per_item`]"
                ></Input>
              </td>
              <td>
                <Input
                  type="number"
                  required
                  placeholder="Initial Stock"
                  v-model="item.stock"
                  :error="form.errors[`product_variations.${index}.stock`]"
                ></Input>
              </td>
              <td>
                <input
                  type="checkbox"
                  :checked="item.is_backorder"
                  v-model="item.is_backorder"
                  class="form-checkbox h-5 w-5 primary-text border border-gray-300 rounded"
                />
              </td>
              <td>
                <input
                  type="checkbox"
                  v-model="item.status"
                  :checked="item.status"
                  class="form-checkbox h-5 w-5 primary-text border border-gray-300 rounded"
                />
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </div>

    <!-- SEO Section -->
    <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-6 mb-6">
      <button
        type="button"
        @click="showSeoSection = !showSeoSection"
        class="w-full flex items-center justify-between text-left"
      >
        <h3 class="text-lg font-semibold text-gray-900">SEO Meta Information</h3>
        <PhCaretDown
          :class="{ 'rotate-180': showSeoSection }"
          class="w-5 h-5 text-gray-500 transition-transform"
        />
      </button>

      <div v-show="showSeoSection" class="mt-6">
        <SeoMetaForm v-model="form.seo" :errors="form.errors" />
      </div>
    </div>

    <Button :disabled="form.processing" @click.stop="submitForm"> Update Product </Button>
  </AuthenticatedLayout>
</template>
