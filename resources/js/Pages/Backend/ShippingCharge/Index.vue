<script setup>
import { ref, computed, watch } from "vue";
import { Head, Link, router, useForm } from "@inertiajs/vue3";
import Button from "@/Components/Button/Button.vue";
import Input from "@/Components/Forms/Input.vue";
import InputLabel from "@/Components/InputLabel.vue";
import Pagination from "@/Components/Pagination.vue";
import EditIcon from "@/Components/Icon/EditIcon.vue";
import NoData from "@/Components/Tables/NoData.vue";
import AuthenticatedLayout from "@/Pages/Layouts/AuthenticatedLayout.vue";
import { usePagePayload } from "@/Composables/utils";
import { showAction } from "@/Components/Modals/showAction";
import { PhTrash } from "@phosphor-icons/vue";
import LinkButton from "@/Components/Button/LinkButton.vue";

/* -------------------------------------------------------
 | Page Payload
------------------------------------------------------- */
const { data: shippings, pagination } = usePagePayload();

/* -------------------------------------------------------
 | Reactive Variables
------------------------------------------------------- */
const Open = ref(false);
const updating = ref(null);

/* -------------------------------------------------------
 | Form
------------------------------------------------------- */
const form = useForm({
  postal_code_min: "",
  postal_code_max: "",
  charge: "",
});

/* -------------------------------------------------------
 | Helpers
------------------------------------------------------- */
function parseRange(postalCode) {
  if (!postalCode) return null;

  if (postalCode.includes("-")) {
    const [min, max] = postalCode.split("-").map((v) => parseInt(v.trim()));
    return { min, max };
  }

  const value = parseInt(postalCode);
  return { min: value, max: value };
}

/* -------------------------------------------------------
 | Sorted Shipping Ranges
------------------------------------------------------- */
const sortedShippings = computed(() =>
  [...shippings.value]
    .map((s) => ({ ...s, range: parseRange(s.postal_code) }))
    .sort((a, b) => a.range.min - b.range.min)
);

/* -------------------------------------------------------
 | First Record Detection
------------------------------------------------------- */
const isFirstRecord = computed(
  () => sortedShippings.value.length === 0 && !updating.value
);

/* -------------------------------------------------------
 | Next Allowed Max (for EDIT)
------------------------------------------------------- */
const nextAllowedMax = computed(() => {
  if (!updating.value) return 9999;

  const index = sortedShippings.value.findIndex(
    (s) => s.id === updating.value.id
  );
  const next = sortedShippings.value[index + 1];

  return next?.range?.min ? next.range.min - 1 : 9999;
});

/* -------------------------------------------------------
 | Auto-fill logic
------------------------------------------------------- */
watch(Open, (open) => {
  if (!open) return;

  if (updating.value) {
    // EDIT MODE → load values
    const range = parseRange(updating.value.postal_code);
    form.postal_code_min = range.min;
    form.postal_code_max = range.max;
    form.charge = updating.value.charge;
  } else if (sortedShippings.value.length === 0) {
    // FIRST RECORD → user sets min manually
    form.postal_code_min = "";
    form.postal_code_max = "";
    form.charge = "";
  } else {
    // CREATE → chain after last
    const last = sortedShippings.value.at(-1);
    form.postal_code_min = last.range.max + 1;
    form.postal_code_max = "";
    form.charge = "";
  }
});

/* -------------------------------------------------------
 | Validation
------------------------------------------------------- */
watch(() => form.postal_code_max, (val) => {
  if (!val) return;

  if (!isFirstRecord.value && parseInt(val) < parseInt(form.postal_code_min)) {
    form.setError("postal_code_max", "Max must be ≥ Min");
    return;
  }

  if (!isFirstRecord.value && parseInt(val) > nextAllowedMax.value) {
    form.setError(
      "postal_code_max",
      `Max must be ≤ ${nextAllowedMax.value}`
    );
    return;
  }

  form.clearErrors("postal_code_max");
});

/* -------------------------------------------------------
 | Actions
------------------------------------------------------- */
function reset() {
  Open.value = false;
  updating.value = null;
  form.reset();
}

function initUpdate(shipping) {
  updating.value = shipping;
  Open.value = true;
}

function submitForm() {
  const postal_code =
    form.postal_code_min === form.postal_code_max
      ? form.postal_code_min
      : `${form.postal_code_min}-${form.postal_code_max}`;

  const payload = {
    postal_code,
    charge: form.charge,
  };

  if (updating.value) {
    router.patch(
      route("admin.shipping-charges.update", updating.value.id),
      payload,
      { onSuccess: reset }
    );
  } else {
    router.post(route("admin.shipping-charges.store"), payload, {
      onSuccess: reset,
    });
  }
}

async function confirmDelete(shipping) {
  const userAction = await showAction(
    "Delete Shipping",
    `You are deleting "${shipping?.postal_code}", Are you sure?`
  );
  if (!userAction) return;

  router.delete(route("admin.shipping-charges.destroy", shipping.id), {
    preserveScroll: true,
    preserveState: false,
    onSuccess: () => {
      reset();
      router.reload({ only: ["shippings", "pagination"] });
    },
  });
}
</script>

<template>
  <AuthenticatedLayout>

    <Head title="Shipping Charges" />

    <div class="bg-white p-4 rounded shadow mb-4 flex justify-between">
      <div class="flex items-center gap-3">
        <div>
          <h1 class="text-xl font-bold text-gray-900">Shipping Charge Management</h1>
          <p class="text-sm text-gray-500 mt-1">Manage your shipping charges here.</p>
        </div>
      </div>

      <!-- Top Actions -->
      <div class="flex flex-wrap items-center gap-3">
        <!-- <div class="relative flex-1">
          <PhMagnifyingGlass class="absolute left-3 top-1/2 transform -translate-y-1/2 w-4 h-4 text-gray-500" />
          <Input id="search" type="text" v-model="filters.postal_code" placeholder="Search ..." class="pl-10 !mt-0" />
        </div> -->

        <Button @click="Open = true" name="Create New" />
      </div>
    </div>

    <!-- MODAL -->
    <div v-if="Open" class="fixed inset-0 bg-black/60 z-50 flex items-center justify-center">
      <div class="bg-white w-full max-w-lg rounded p-6">
        <h2 class="text-lg font-semibold mb-4">
          {{ updating ? "Update Shipping" : "Create Shipping" }}
        </h2>

        <form @submit.prevent="submitForm" class="space-y-2">
          <div class="grid grid-cols-2 gap-4">
            <div>
              <InputLabel>Postal Min</InputLabel>
              <Input v-model="form.postal_code_min" type="number" :readonly="!isFirstRecord && updating"
                :disabled="!isFirstRecord && updating" placeholder="Start postal code" />
              <p v-if="isFirstRecord && !updating" class="text-xs text-gray-500 mt-1">
                First record: you can set the starting postal code
              </p>
            </div>

            <div>
              <InputLabel>
                Postal Max (≤ {{ nextAllowedMax }})
              </InputLabel>
              <Input v-model="form.postal_code_max" type="number" :max="nextAllowedMax" required />
              <p class="text-xs">
                {{ form.errors.postal_code_max }}
              </p>
            </div>
          </div>

          <div>
            <InputLabel>Shipping Charge</InputLabel>
            <Input v-model="form.charge" type="number" min="0" required />
          </div>

          <div class="flex justify-end gap-3">
            <Button type="button" @click="reset" name="Cancel" class="!bg-black/80" />
            <Button type="submit" name="Save" />
          </div>
        </form>
      </div>
    </div>

    <!-- TABLE -->
    <div class="bg-white p-4 rounded shadow">
      <table class="w-full">
        <thead>
          <tr>
            <th>Postal Range</th>
            <th><span>Shipping Charge &duarr;</span></th>
            <th><span @click="sort('created_at')">Created Date &duarr;</span></th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="shipping in shippings" :key="shipping.id">
            <td>
              <span class="bg-black/70 text-white px-2 py-1 rounded">
                {{ shipping.postal_code }}
              </span>
            </td>
            <td>
              <span class="mr-2 text-xs">{{ $page.props.currency }}</span>
              <span class="bg-black/70 px-2 py-1 tracking-wide rounded text-sm text-white">{{ shipping.charge
              }}</span>
            </td>
            <td class="w-48">
              <span>{{ shipping.created_at }}</span>
            </td>
            <td class="space-x-2">
              <span @click="initUpdate(shipping)">
                <EditIcon />
              </span>

              <button title="Delete" @click="confirmDelete(shipping)"
                class="btn px-2 text-black border border-red-500 hover:text-white">
                <PhTrash class="size-5 " />
              </button>
            </td>
          </tr>
        </tbody>
      </table>

      <NoData :data="shippings" />
      <Pagination :meta="pagination.meta" />
    </div>
  </AuthenticatedLayout>
</template>
