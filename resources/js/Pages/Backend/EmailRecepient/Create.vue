<script setup>
import AuthenticatedLayout from "@/Pages/Layouts/AuthenticatedLayout.vue";

import { useForm } from "@inertiajs/vue3";
import InputLabel from "@/Components/InputLabel.vue";
import Input from "@/Components/Forms/Input.vue";
import Button from "@/Components/Button/Button.vue";
import { PhArrowLeft, PhX } from "@phosphor-icons/vue";

const props = defineProps({
  sliders: Object,
});
const form = useForm({
  emails_id: "",
  cc: "",
  bcc: [
    {
      email: "",
    },
  ],
});

if (props.sliders) {
  form.emails_id = props.sliders.id;
  form.cc = props.sliders.cc;
  form.bcc = props.sliders.bcc ?? [];
}

function removeSlide(slide) {
  form.bcc = form.bcc.filter((item) => item !== slide);
}

function addSlide() {
  form.bcc.push({
    name: "",
  });
}

function submitForm() {
  // console.log(form);
  // return;
  if (props.sliders) {
    form.post(route("admin.email.update", props.sliders.id), {
      onSuccess: (e) => {
        form.reset();
      },
      onError: (e) => {
        console.log("error", e);
      },
    });
    return;
  }

  form.post(route("admin.email.store"), {
    onSuccess: (e) => {
      form.reset();
    },
  });
}
</script>

<template>
  <AuthenticatedLayout>

    <Head title="Create Emails" />
    <div class="flex items-center gap-3 mb-4">
      <a :href="route('admin.email')">
        <PhArrowLeft class="h-6 w-6 text-black cursor-pointer" />
      </a>
      <div class="text-lg font-semibold text-black">Create Emails</div>
    </div>

    <form method="POST" @submit.prevent="submitForm">
      <div class="grid grid-cols-1 content-center lg:grid-cols-4">
        <div class="mb-2 col-span-3 p-6 bg-white">
          <div class="mb-5">
            <InputLabel>CC</InputLabel>
            <Input id="slider_name" v-model="form.cc" :error="form.errors.cc" name="cc" placeholder="Enter a CC Email"
              type="email" />
          </div>
        </div>
        <div class="mb-2 p-6 bg-white">

        </div>
      </div>

      <div v-for="(slide, index) in form.bcc" :key="index" class="border bg-white border-black/10 p-5 rounded-md mb-3">
        <div class="flex justify-between content-center">
          <p class="text-gray-600 text-md">BCC #{{ index + 1 }}</p>
          <span class="float-right cursor-pointer" @click="removeSlide(slide)">
            <ph-x class="h-6 w-6" />
          </span>
        </div>
        <div class="grid grid-cols-1  gap-6">
          <div>
            <InputLabel>Email</InputLabel>
            <Input v-model="slide.email" :error="form.errors['slides.' + index + '.email']" placeholder="Enter email"
              type="email" />
          </div>
        </div>
      </div>
      <div>
        <Button class="primary-bg text-white py-2 px-4 rounded" name="Add Email" type="button" @click="addSlide" />
      </div>
      <button :disabled="form.processing"
        class="primary-bg disabled:bg-black/25 text-white mt-3 mb-3 py-2 px-4 rounded disabled:cursor-not-allowed float-right"
        type="submit">
        Save Emails
      </button>
    </form>
  </AuthenticatedLayout>
</template>
