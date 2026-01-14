<script setup>
import AuthenticatedLayout from "@/Pages/Layouts/AuthenticatedLayout.vue";

import { useForm } from "@inertiajs/vue3";
import InputLabel from "@/Components/InputLabel.vue";
import Input from "@/Components/Forms/Input.vue";
import Button from "@/Components/Button/Button.vue";
import { PhArrowLeft, PhPlus, PhX } from "@phosphor-icons/vue";

const props = defineProps({
  sliders: Object,
});
const form = useForm({
  servicearea_id: "",
  country: "",
  areas: [
    {
      name: "",
    },
  ],
});

if (props.sliders) {
  form.servicearea_id = props.sliders.id;
  form.country = props.sliders.country;
  form.areas = props.sliders.area ?? [];
}

function removeSlide(slide) {
  form.area = form.areas.filter((item) => item !== slide);
}

function addSlide() {
  form.areas.push({
    name: "",
  });
}

function submitForm() {
  // console.log(form);
  // return;
  if (props.sliders) {
    form.post(route("admin.servicearea.update", props.sliders.id), {
      onSuccess: (e) => {
        form.reset();
      },
      onError: (e) => {
        console.log("error", e);
      },
    });
    return;
  }

  form.post(route("admin.servicearea.store"), {
    onSuccess: (e) => {
      form.reset();
    },
  });
}
</script>

<template>
  <AuthenticatedLayout>

    <Head title="Create Service Area" />
    <div class="flex items-center gap-3 mb-4">
      <a :href="route('admin.servicearea')">
        <PhArrowLeft class="h-6 w-6 text-black cursor-pointer" />
      </a>
      <div class="text-lg font-semibold text-black">Create Service Area</div>
    </div>

    <form method="POST" @submit.prevent="submitForm">
      <div class="grid grid-cols-1 content-center lg:grid-cols-4">
        <div class="mb-2 col-span-3 p-6 bg-white">
          <div class="mb-5">
            <InputLabel>Service Country Name</InputLabel>
            <Input id="slider_name" v-model="form.country" :error="form.errors.country" name="country_name"
              placeholder="Enter a Country Name" type="text" />
          </div>
        </div>
        <div class="mb-2 p-6 bg-white">

        </div>
      </div>

      <div v-for="(slide, index) in form.areas" :key="index"
        class="border bg-white border-black/10 p-5 rounded-md mb-3">
        <div class="flex justify-between content-center">
          <p class="text-gray-600 text-md">Area #{{ index + 1 }}</p>
          <span class="float-right cursor-pointer" @click="removeSlide(slide)">
            <ph-x class="h-6 w-6" />
          </span>
        </div>
        <div class="grid grid-cols-1  gap-6">
          <div>
            <InputLabel>Area Name</InputLabel>
            <Input v-model="slide.name" :error="form.errors['slides.' + index + '.name']" placeholder="Enter area name"
              type="text" />
          </div>
        </div>
      </div>
      <div>
        <Button class="primary-bg text-white py-2 px-4 rounded" name="Add Area" type="button" @click="addSlide" />
      </div>
      <button :disabled="form.processing"
        class="primary-bg disabled:bg-black/25 text-white mt-3 mb-3 py-2 px-4 rounded disabled:cursor-not-allowed float-right"
        type="submit">
        Save Service Area
      </button>
    </form>
  </AuthenticatedLayout>
</template>
