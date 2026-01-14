<script setup>
import AuthenticatedLayout from "@/Pages/Layouts/AuthenticatedLayout.vue";

import { useForm } from "@inertiajs/vue3";
import InputLabel from "@/Components/InputLabel.vue";
import Input from "@/Components/Forms/Input.vue";
import Button from "@/Components/Button/Button.vue";
import { PhArrowLeft, PhPlus, PhX } from "@phosphor-icons/vue";

import { Link } from "@inertiajs/inertia-vue3";

const props = defineProps({
  sliders: Object,
});
const form = useForm({
  slider_id: "",
  name: "",
  status: true,
  slides: [
    {
      image: "",
      mobile_image: "",
      title: "",
      body: "",
      button_text: "",
      link: "",
      status: true,
      order: 1,
    },
  ],
});

if (props.sliders) {
  form.slider_id = props.sliders.id;
  form.status = props.sliders.status;
  form.name = props.sliders.name;
  form.slides = props.sliders.slides;
}

function getImageUrl(image) {
  image = !(image instanceof File) ? image.url : image;
  if (typeof image === 'string') {
    return image;
  }
  if (!image) {
    return "#";
  }
  return URL.createObjectURL(image);
}

function removeSlide(slide) {
  form.slides = form.slides.filter((item) => item !== slide);
}

function addSlide() {
  form.slides.push({
    image: "",
    mobile_image: "",
    title: "",
    body: "",
    button_text: "",
    link: "",
    order: form.slides.length + 1,
    status: true,
  });
}

function submitForm() {
  // console.log(form);
  // return;
  if (props.sliders) {
    form.post(route("admin.slider.update", props.sliders.id), {
      onSuccess: (e) => {
        form.reset();
      },
      onError: (e) => {
        console.log("error", e);
      },
    });
    return;
  }

  form.post(route("admin.slider.store"), {
    onSuccess: (e) => {
      form.reset();
    },
  });
}
</script>

<template>
  <AuthenticatedLayout>

    <Head title="Create Slider" />
    <div class="flex items-center gap-3 mb-4">
      <a :href="route('admin.slider')">
        <PhArrowLeft class="h-6 w-6 text-black cursor-pointer" />
      </a>
      <div class="text-lg font-semibold text-black">Create Slider</div>
    </div>

    <form method="POST" @submit.prevent="submitForm">
      <div class="grid grid-cols-1 content-center lg:grid-cols-4">
        <div class="mb-2 col-span-3 p-6 bg-white">
          <div class="mb-5">
            <InputLabel>Slider Name</InputLabel>
            <Input id="slider_name" v-model="form.name" :error="form.errors.name" name="slider_name"
              placeholder="Enter a slider Name" type="text" />
          </div>
        </div>
        <div class="mb-2 p-6 bg-white">
          <div class="mb-5">
            <InputLabel>Status</InputLabel>
            <input type="radio" name="status" class="form-radio m-2 primary-text border border-gray-300" value="1"
              v-model="form.status" :checked="form.status" />
            Active
            <input type="radio" name="status" value="0" class="form-radio m-2 primary-text border border-gray-300"
              v-model="form.status" :checked="!form.status" />
            Inactive
          </div>
        </div>
      </div>

      <div v-for="(slide, index) in form.slides" :key="index"
        class="border bg-white border-black/10 p-5 rounded-md mb-3">
        <div class="flex justify-between content-center">
          <p class="text-gray-600 text-md">Slide #{{ index + 1 }}</p>
          <span class="float-right cursor-pointer" @click="removeSlide(slide)">
            <ph-x class="h-6 w-6" />
          </span>
        </div>
        <div class="grid grid-cols-1 lg:grid-cols-4 gap-6">
          <div class="bg-white">
            <div v-if="slide.image" class="relative">
              <span class="flex absolute w-6 h-6 right-[-3px] top-[-8px]">
                <span
                  class="relative flex border-2 primary-border justify-center bg-white items-center rounded-full w-[25px] h-[25px]">
                  <span class="primary-text text-[10px] font-bold cursor-pointer">
                    <ph-x class="w-4 h-4" @click="slide.image = ''" />
                  </span>
                </span>
              </span>
              <img :src="getImageUrl(slide.image)" alt="" class="w-full" />
            </div>
            <label v-else :for="'m-' + index"
              class="flex flex-col items-center justify-center w-full h-20 border-2 border-gray-300 border-dashed rounded-lg cursor-pointer bg-gray-50 hover:bg-gray-100">
              <div class="flex flex-col items-center justify-center pt-5 pb-6">
                <ph-plus class="h-8 w-8 text-gray-500" />
                <p class="text-gray-500 text-sm">Upload slider image (1500x350)</p>
              </div>
              <Input :id="'m-' + index" :error="form.errors['slides.' + index + '.image']" class="form-control hidden"
                type="file" @input="slide.image = $event.target.files[0]" />
            </label>
          </div>
          <div class="bg-white">
            <div v-if="slide.mobile_image" class="relative">
              <span class="flex absolute w-6 h-6 right-[-3px] top-[-8px]">
                <span
                  class="relative flex border-2 primary-border justify-center bg-white items-center rounded-full w-[25px] h-[25px]">
                  <span class="primary-text text-[10px] font-bold cursor-pointer">
                    <ph-x class="w-4 h-4" @click="slide.mobile_image = ''" />
                  </span>
                </span>
              </span>
              <img :src="getImageUrl(slide.mobile_image)" alt="" class="w-full" />
            </div>

            <label v-else :for="'mi-' + index"
              class="flex flex-col items-center justify-center w-full h-20 border-2 border-gray-300 border-dashed rounded-lg cursor-pointer bg-gray-50 hover:bg-gray-100">
              <div class="flex flex-col items-center justify-center pt-5 pb-6">
                <ph-plus class="h-8 w-8 text-gray-500" />
                <p class="text-gray-500 text-sm">
                  Upload slider image (Mobile) (400x200)
                </p>
              </div>
              <Input :id="'mi-' + index" :error="form.errors['slides.' + index + '.mobile_image']"
                class="form-control hidden" type="file" @input="slide.mobile_image = $event.target.files[0]" />
            </label>
          </div>
          <div>
            <div>
              <InputLabel>Ttile</InputLabel>
              <Input v-model="slide.title" :error="form.errors['slides.' + index + '.title']"
                placeholder="Enter slider title" type="text" />
            </div>
            <div class="mt-2">
              <InputLabel>Sub Title</InputLabel>
              <Input v-model="slide.body" :error="form.errors['slides.' + index + '.body']"
                placeholder="Enter slider subtitle" type="text" />
            </div>
            <div class="mt-2">
              <InputLabel>Button Text</InputLabel>
              <Input v-model="slide.button_text" :error="form.errors['slides.' + index + '.button_text']"
                placeholder="Enter slider button text" type="text" />
            </div>
          </div>
          <div>
            <div>
              <InputLabel>Link Url</InputLabel>
              <Input v-model="slide.link" :error="form.errors['slides.' + index + '.link']"
                placeholder="Enter slider link" type="text" />
            </div>
            <div class="mt-2">
              <InputLabel>Slide Order</InputLabel>
              <Input v-model="slide.sortorder" placeholder="Enter slide priority order." type="number" />
            </div>

            <div class="mt-2">
              <InputLabel>Enabled ?</InputLabel>
              <input @input="slide.status = !slide.status" type="checkbox" :checked="slide.status" checked
                class="form-checkbox h-5 w-5 primary-text border border-gray-300 rounded" />
            </div>

          </div>
        </div>
      </div>
      <div>
        <Button class="primary-bg text-white py-2 px-4 rounded" name="Add Slide" type="button" @click="addSlide" />
      </div>
      <button :disabled="form.processing"
        class="primary-bg disabled:bg-black/25 text-white mt-3 mb-3 py-2 px-4 rounded disabled:cursor-not-allowed float-right"
        type="submit">
        Save Slider
      </button>
    </form>
  </AuthenticatedLayout>
</template>
