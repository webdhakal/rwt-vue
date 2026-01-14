<script setup>
import { PhInfo, PhMagnifyingGlass } from "@phosphor-icons/vue";
import { ref } from "vue";
import LinkButton from "@/Components/Button/LinkButton.vue";
import Input from "@/Components/Forms/Input.vue";
import { usePagePayload } from "@/Composables/utils";
import { Link } from "@inertiajs/vue3";
import AuthenticatedLayout from "@/Pages/Layouts/AuthenticatedLayout.vue";

const props = defineProps({
  product: {
    type: Object,
    required: true,
  },
  pagination: {
    type: Object,
    required: true,
  },
});

function getStockColor(stock) {
  switch (stock) {
    case 'Backorder':
      return 'bg-green-600 text-white px-3 rounded-full';
    case 'Low Stock':
      return 'bg-yellow-400 text-black px-3 rounded-full';
    case 'user':
      return 'bg-blue-500 text-white px-3 rounded-full';
    default:
      return 'bg-gray-400 text-black px-3 rounded-full';
  }
}


const { data: product, pagination, compact } = usePagePayload();
console.log(product);

const selectedImage = null ?? ref({ index: 0, image: (product?.images?.length ? product?.images[0]?.image : '') });

function selectImage(index) {
  selectedImage.value.index = index;
  updateImage();
}

function updateImage(forceImage = null) {
  selectedImage.value.image = forceImage ?? product.images[selectedImage.value.index]?.image;
}
</script>

<template>
  <AuthenticatedLayout>

    <Head :title="product.name + '- Product Details'" />

    <div class="bg-white rounded-lg shadow-sm border border-gray-100 p-4 mb-4">
      <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
        <!-- Page Title -->
        <div class="flex items-center gap-3">
          <Link prefetch :href="route('admin.products.index')"
            class="p-2 text-gray-500 hover:text-gray-700 hover:bg-gray-50 rounded-lg transition-colors">
            <ph-arrow-left class="w-5 h-5" />
          </Link>
          <div>
            <h1 class="text-xl font-bold text-gray-900">
              Back
            </h1>
          </div>
        </div>

        <div class="flex items-center gap-3">
          <LinkButton :href="route('admin.products.edit', product.id)" name="Edit Product"
            class="hover:opacity-80 text-nowrap text-center">
          </LinkButton>
        </div>

      </div>
    </div>

    <div
      class="lg:col-gap-12 xl:col-gap-16 grid grid-cols-1 gap-8 md:gap-12  lg:grid-cols-5 bg-white p-4 md:p-8 lg:gap-16">


      <div class="lg:col-span-2 lg:row-end-1">
        <div class="lg:flex lg:items-start">
          <div class="lg:order-2 lg:ml-5">
            <div class="max-w-lg overflow-hidden rounded-lg">
              <img :src="selectedImage.image" :alt="product?.name" class="h-full w-full max-w-full object-cover" />
            </div>
          </div>

          <!-- Thumbs -->
          <div class="mt-2 w-full lg:order-1 lg:w-32 lg:flex-shrink-0">
            <div class="flex flex-row items-start lg:flex-col">
              <button v-for="(image, index) in product.images" :key="index" @click="selectImage(index)" type="button"
                class="flex-0 aspect-square lg:mb-3 ml-2 h-16 md:h-24 overflow-hidden rounded-lg border-2 border-gray-900 text-center"
                :class="{
                  'border-2 primary-border': selectedImage.index === index,
                }">
                <img class="h-full w-full object-cover" :src="image.image" :alt="`Thumbnail ${index + 1}`" />
              </button>
            </div>
          </div>
        </div>
      </div>

      <!-- details -->
      <div class="lg:col-span-3 lg:row-span-2 lg:row-end-2 capitalize">
        <h1 class="text-xl font-bold text-gray-900">{{ product.name }}</h1>
        <div class="mt-5 flex items-center flex-wrap  gap-y-4 gap-1">
          <p class="mr-2 pr-2 text-sm font-medium text-gray-700 border-r-2" v-if="product.sku">
            Sku code: <span class="bg-green-500 p-2 text-xs text-white rounded-full">
              {{ product.sku ?? "" }}
            </span>
          </p>
          <p class="mr-2 pr-2 border-r-2  text-sm font-medium text-gray-700">
            <span class=" p-2 text-xs text-white rounded-full" :class="{
              'bg-red-500': product.status == 0,
              'bg-green-500': product.status == 1
            }">
              {{ product.status }}
            </span>
          </p>

          <p class="mr-2 pr-2 border-r-2  text-sm font-medium text-gray-700">
            Categories: <span class="bg-green-500 p-2 mr-1 text-xs text-white rounded-full"
              v-for="category in props.categories">
              {{ category.name }}
            </span>
          </p>

          <p class="mr-2 pr-2 border-r-2  text-sm font-medium text-gray-700">
            Total Stock: <span class="bg-green-500 p-2 text-xs text-white rounded-full">
              {{ product.stock }}
            </span>
          </p>


          <p class="mr-2 pr-2  text-sm font-medium text-gray-700">
            <span class=" p-2 text-xs text-black rounded-full">
              {{ product.stock_status }} </span>
          </p>
        </div>

        <div
          class="mt-2 flex-col items-center justify-between space-y-4 border-t border-b py-4 sm:flex-row sm:space-y-0">
          <h1 class="flex items-center gap-2 text-xl ">
            <span class="font-bold ">
              {{ `${$page.props.currency} ${product.price_range}` }}
            </span>
          </h1>
          <div>
            <h2 v-if="product.has_variant === true" class="my-2 text-sm text-gray-900 justify-center">Product variations
            </h2>
            <div class="overflow-x-auto">
              <table class="table-hover whitespace-nowrap">
                <thead>
                  <tr>
                    <th>-</th>
                    <th>Sell Price</th>
                    <th>Prev.Price</th>
                    <th>Your Cost</th>
                    <th>Stock</th>
                    <th>Back order</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="variant in product.variants">
                    <td>{{ variant.name ?? "" }}</td>
                    <td>{{ $page.props.currency }} {{ variant.price_range ?? variant.price }}</td>
                    <td class="line-through">
                      {{ $page.props.currency }}
                      {{ variant.previous_price ?? "" }}
                    </td>
                    <td>
                      {{ $page.props.currency }}
                      {{ variant.cost_per_item ?? "" }}
                    </td>
                    <td>
                      {{ variant.stock ?? 0 }}
                    </td>
                    <td>
                      {{ variant.is_backorder ? "Yes" : "No" }}
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
      <div class="lg:col-span-5">
        <div class="border-b border-gray-300 ">
          <nav class="flex gap-4 items-center">
            <PhInfo class="shrink-0 size-6 text-gray-500 " />
            <div class="border-b-2 border-gray-900 py-2 text-md font-medium
                text-gray-900 hover:border-gray-400 hover:text-gray-800">
              Description
            </div>
          </nav>
        </div>
        <div class="my-8 flow-root sm:mt-12">
          <div v-if="product?.description" v-html="product.description"></div>
          <p v-else class="italic">
            No description available.
          </p>
        </div>
      </div>
    </div>
  </AuthenticatedLayout>
</template>
