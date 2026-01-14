<script setup>
import { Link, router, useForm } from "@inertiajs/vue3";
import DeleteIcon from "@/Components/Icon/DeleteIcon.vue";
import Input from "@/Components/Forms/Input.vue";
import { PhArrowLeft, PhCheck, PhCheckCircle, PhPencil, PhX } from "@phosphor-icons/vue";
import FileUpload from "@/Components/Forms/FileUpload.vue";
import AuthenticatedLayout from "@/Pages/Layouts/AuthenticatedLayout.vue";
const props = defineProps({
  validated_products: Array,
  returned: {
    default: false,
  },
  errors: Array,
});

// make inertia form
const form = useForm({
  file: null,
  products: [],
});

function pushFile(file, product = null) {
  form.errors.file = null;
  if (!file) {
    return;
  }
  if (product) {
    product.images.push(...file);
  } else {
    form.file = file;
  }
}

function removeFiles(image, product = null) {
  if (!product) {
    form.file = null;
    return;
  }
  product.images = product.images.filter((item) => item !== image);
}

function uploadFile() {
  if (!form.file) {
    form.errors.file = "Please select a file to upload.";
    return;
  }

  form
    .transform((data) => ({
      file: data.file,
    }))
    .post(route("product.import.finalize"), {
      preserveState: true,
      onSuccess: () => {
        form.products = props.validated_products;
        form.products.forEach((product) => {
          variations(product);
          product.has_variant = product.variants?.length ?? 0;
        });
      },
    });
}

function removeProduct(product) {
  form.products = form.products.filter((item) => item !== product);
}

function toggleVariations(product) {
  if (product.has_variant) {
    product.showVariants = !product.showVariants;
  }
}

function showVariations(product) {
  if (product.has_variant) {
    product.showVariants = true;
  }
}

function finalizeImport() {
  form
    .transform((data) => ({
      products: data.products,
    }))
    .post(route("product.import.finalize"), {
      preserveState: true,
      onSuccess: () => {
        form.products = props.validated_products;
      },
      onError: () => {
        form.products = props.validated_products;
      },
    });
}

// Function to get all possible combinations
function getAttributeValuesCombination(product) {
  let allNonEmptyAttributeValues = product.attributes
    .filter((attribute) => attribute.isChecked && attribute.values.length)
    .map((attribute) => attribute.values);

  if (!allNonEmptyAttributeValues.length) {
    return [];
  }
  return cartesian(...allNonEmptyAttributeValues).map((piece) => [
    Array.isArray(piece) ? piece.sort().join("-") : piece,
    piece,
  ]);
}

const cartesian = (...a) =>
  a.reduce((a, b) => a.flatMap((d) => b.map((e) => [d, e].flat())));

const variations = (product) => {
  const combo = getAttributeValuesCombination(product);

  if (!combo.length) {
    return [];
  }

  const newVariations = [];

  combo.forEach((element) => {
    newVariations.push({
      name: element[0],
      attributes: element[1],
      cost_per_item: "",
      previous_price: "",
      sell_price: product.sell_price,
      stock: product.stock,
      backorder: product.backorder == 1,
      status: true,
    });
  });
  product.showVariants = false;
  product.variants = newVariations;
  return product.name;
};

function getPriceRange(variants = []) {
  const prices = variants.map((variant) => variant.sell_price);
  const min = Math.min(...prices);
  const max = Math.max(...prices);
  if (min == max) {
    return min;
  }
  return `${min} - ${max}`;
}

function getProductStock(variants = []) {
  const stocks = variants.map((variant) => variant.stock);
  return stocks.reduce((a, b) => parseInt(a) + parseInt(b), 0);
}
</script>

<template>
  <AuthenticatedLayout>

    <Head title="Bulk Product Import" />

    <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-4 mb-4">
      <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
        <!-- Page Title -->
        <div class="flex items-center gap-3">
          <Link prefetch :href="route('product')"
            class="p-2 text-gray-500 hover:text-gray-700 hover:bg-gray-50 rounded-lg transition-colors">
            <ph-arrow-left class="w-5 h-5" />
          </Link>
          <div>
            <h1 class="text-xl font-bold text-gray-900">
              Bulk Product Import
            </h1>
          </div>
        </div>
      </div>
    </div>

    <div class="flex flex-col gap-4">

      <div v-if="props.validated_products.length == 0 && !props.returned">
        <section class="bg-white border border-gray-200 p-6 rounded-md shadow">
          <h3 class="text-lg font-semibold mb-4 text-gray-700">1. Import Instructions</h3>
          <ul class="list-decimal list-inside space-y-2 text-gray-600">
            <li>
              Download the
              <a :href="route('product.import.index', { download_template: true })"
                class="text-blue-600 underline cursor-pointer">Microsoft Excel</a>
              or
              <a target="orderflow_bulk_import_gs"
                href="https://docs.google.com/spreadsheets/d/18kGIzL5XgNqLwK5KsyLyKsNpZML23gTF/copy"
                class="text-blue-600 underline cursor-pointer">Google Spreadsheet</a>
              template for bulk product import.
            </li>
            <li>
              Edit file and Fill in your details according to the rules
              below:
            </li>
            <ul class="list-disc list-inside pl-4 space-y-1">
              <li><strong>SKU:</strong> Optional</li>
              <li><strong>Product Name:</strong> Required</li>
              <li><strong>Selling Price:</strong> Required (must be numeric)</li>
              <li><strong>Initial Stock:</strong> Required (must be numeric)</li>
              <li><strong>Description:</strong> Optional</li>
              <li><strong>Backorder:</strong> 1 = Yes, 0 = No</li>
              <li>
                <strong>Has Variants:</strong> 1 = Yes, 0 = No. If Yes, include at least
                one attribute.
              </li>
              <li>
                <strong>Attribute Name:</strong> Names must be single word. eg.
                FrameSizes.
              </li>
              <li>
                <strong>Attribute Values:</strong> Seperate multiple value by comma. eg.
                King, QueenLarge
              </li>
            </ul>
            <li>After finalizing, proceed to step 2.</li>
          </ul>
        </section>

        <section class="bg-white border border-gray-200 p-6 rounded-md shadow mt-4">
          <h3 class="text-lg font-semibold mb-4 text-gray-700">
            2. Upload Excel Template File
          </h3>
          <div class="flex flex-col gap-4 items-center">
            <input type="file" @input="pushFile($event.target.files[0])" @click="$event.target.value = null"
              accept=".xlsx, .xls" class="border border-gray-300 rounded-md p-2 w-full md:w-auto" />
            <p class="text-sm text-red-500" v-if="form.errors.file">
              {{ form.errors.file }}
            </p>
            <button @click="uploadFile"
              class="primary-bg hover:opacity-90 text-white font-semibold py-2 px-4 rounded-md">
              Upload
            </button>
          </div>
        </section>
      </div>

      <div class="flex flex-col gap-2" v-if="props.returned">
        <div v-if="form.products?.length"
          class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative">
          <PhX class="h-6 w-6 mr-2 inline-block" />
          <strong class="font-bold">Error! </strong>
          <span class="block sm:inline">
            There was some errors while importing your products. Below is the list of
            products that are not imported, Please fix and finalize.</span>
          <div class="ml-5">
            <ul class="list-disc list-inside space-y-2">
              <li v-for="(error, index) in props.errors">
                Error at SN {{ index + 1 }}. {{ error }}
              </li>
            </ul>
          </div>
        </div>
        <div v-else class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded relative">
          <PhCheck class="h-6 w-6 inline-block mr-2" />
          <strong class="font-bold">Success!</strong>
          <span class="block sm:inline">
            Your products have been successfully imported.</span>
        </div>
      </div>

      <section class="bg-white border border-gray-200 p-6 rounded-md shadow" v-if="form.products.length">
        <h3 class="text-lg font-semibold mb-4 text-gray-700">3. Validated Products</h3>
        <p class="text-sm text-gray-500 mb-4">
          Review the imported products and make any necessary changes before finalizing.
        </p>
        <div class="overflow-x-auto">
          <table class="min-w-full table-auto border-collapse border border-gray-300"
            :key="props.validated_products?.length">
            <thead>
              <tr class="bg-gray-100">
                <th>SN</th>
                <th class="border-y px-4 py-2">Images</th>
                <th class="border-y px-4 py-2 text-left">Sku</th>
                <th class="border-y px-4 py-2 text-left">Name</th>
                <th class="border-y px-4 py-2 text-left">Sell Price</th>
                <th class="border-y px-4 py-2 text-left">Initial Stock</th>
                <th class="border-y px-4 py-2 text-left">Unit Weight</th>
                <th class="border-y px-4 py-2 text-left">Backorder</th>
                <th class="border-y px-4 py-2 text-left">Active</th>
                <th class="border-y px-4 py-2 text-left">Variants</th>
                <th class="border-y px-4 py-2 text-left">Actions</th>
              </tr>
            </thead>
            <tbody>
              <template v-for="(product, index) in form.products" :key="product.id">
                <tr class="bg-white border-t-2 border-gray-300" @click="showVariations(product)">
                  <td class="border text-lg text-gray-450">{{ index + 1 }}.</td>
                  <td class="border-y px-2 py-2">
                    <div class="bg-white">
                      <FileUpload accept="image/*" @handleFiles="pushFile($event, product)"
                        @removePreview="removeFiles($event, product)" :previewFiles="product.images" :mode="multiple"
                        boxSize="3" multiple :cropAspectRatio=Number($page.props.image_ratio) />
                    </div>
                  </td>
                  <td class="border px-2 py-2">
                    <Input type="text" v-model="product.sku" placeholder="-" class="max-w-16 !py-0" />
                  </td>
                  <td class="border px-2 py-2">
                    <Input type="text" v-model="product.name" placeholder="Product name" class="max-w-25 !py-0" />
                  </td>
                  <td class="border px-2 py-2">
                    <template v-if="product.showVariants"> Sell Price </template>
                    <template v-else>
                      <Input v-if="product.has_variant == 0" type="number" v-model="product.sell_price"
                        :placeholder="$page.props.currency" class="max-w-20 !py-0" />
                      <span v-else>
                        {{ $page.props.currency }}
                        {{ getPriceRange(product?.variants) }}
                      </span>
                    </template>
                  </td>
                  <td class="border px-2 py-2">
                    <template v-if="product.showVariants"> Initial Stock </template>
                    <template v-else>
                      <Input v-if="product.has_variant == 0" type="number" v-model="product.stock" placeholder="stock"
                        class="max-w-20 !py-0" />
                      <span v-else>
                        {{ getProductStock(product.variants) }}
                      </span>
                    </template>
                  </td>
                  <td class="border px-2 py-2">
                    <Input type="number" v-model="product.unit_weight" placeholder="weight" class="max-w-16 !py-0" />
                    kg
                  </td>
                  <td class="border px-2 py-2" :class="{ 'text-red-400': !product.backorder }">
                    <template v-if="product.showVariants"> Backorder </template>
                    <template v-else>
                      <input v-if="product.has_variant == 0" type="checkbox" v-model="product.backorder"
                        class="form-checkbox h-5 w-5 primary-text border border-gray-300 rounded" />

                      <span v-else>
                        {{ product.backorder ? "Yes" : "No" }}
                      </span>
                    </template>
                  </td>
                  <td class="border px-2 py-2">
                    {{ product.showVariants ? "Active?" : "" }}
                    <div class="togglebutton inline-block">
                      <label :for="index" class="flex items-center cursor-pointer">
                        <div class="relative">
                          <input type="checkbox" :id="index" class="sr-only" v-model="product.status" />
                          <div class="block band bg-black/20 w-[35px] h-5 rounded-full"></div>
                          <div class="dot absolute left-[1.5px] top-[2px] bg-white w-4 h-4 rounded-full transition">
                          </div>
                        </div>
                      </label>
                    </div>
                  </td>
                  <td class="border px-2 py-2">
                    {{ product.variants?.length ? product.variants?.length : "No" }}
                    Variants
                    <button v-if="product.variants?.length"
                      :title="`${product.showVariants ? 'Hide' : 'Show'} Variants`"
                      @click.stop="toggleVariations(product)" class="inline-block ml-1 underline text-blue-500">
                      {{ product.showVariants ? "Hide" : "Show" }}
                    </button>
                  </td>
                  <td class="border">
                    <button title="Remove Item from the list" @click="removeProduct(product)"
                      class="px-3 py-1 rounded-md flex items-center gap-1">
                      <DeleteIcon />
                    </button>
                  </td>
                </tr>
                <tr class="bg-gray-50" v-for="(variant, indexChild) in product.variants" v-if="product.showVariants">
                  <td class="text-gray-400 !py-0">
                    {{ index + 1 }}.{{ indexChild + 1 }}
                  </td>
                  <td class="!py-0" colspan="2"></td>
                  <td class="px-4 !py-0">{{ variant.name }}</td>
                  <td class="px-4 !py-0">
                    <Input type="number" required v-model="variant.sell_price" :placeholder="$page.props.currency"
                      class="max-w-20 !py-0" />
                  </td>
                  <td class="px-4 !py-0">
                    <Input type="number" required v-model="variant.stock" placeholder="stock" class="max-w-20 !py-0" />
                  </td>
                  <td class="px-4 !py-0">-</td>
                  <td class="px-4 !py-0" :class="{ 'text-red-400': !variant.backorder }">
                    <input type="checkbox" v-model="variant.backorder"
                      class="form-checkbox h-5 w-5 primary-text border border-gray-300 rounded" />
                  </td>
                  <td colspan="3" class="px-4 !py-0">
                    <div class="togglebutton inline-block">
                      <label :for="`${index}-${indexChild}`" class="flex items-center cursor-pointer">
                        <div class="relative">
                          <input type="checkbox" :id="`${index}-${indexChild}`" class="sr-only"
                            v-model="variant.status" />
                          <div class="block band bg-black/20 w-[35px] h-5 rounded-full"></div>
                          <div class="dot absolute left-[1.5px] top-[2px] bg-white w-4 h-4 rounded-full transition">
                          </div>
                        </div>
                      </label>
                    </div>
                  </td>
                </tr>
              </template>
            </tbody>
          </table>
          <div class="mt-6 text-center">
            <button v-if="form.products.length" @click="finalizeImport"
              class="bg-green-600 hover:bg-green-700 text-white font-semibold py-3 px-6 rounded-md text-lg disabled:opacity-50 disabled:cursor-not-allowed">
              <PhCheckCircle class="h-6 w-6 inline-block -mt-1 mr-2" />
              Finalize and Create
            </button>
          </div>
        </div>
      </section>
    </div>
  </AuthenticatedLayout>
</template>
