<script setup>
import Button from "@/Components/Button/Button.vue";
import Input from "@/Components/Forms/Input.vue";
import { router, useForm } from "@inertiajs/vue3";
import { PhArrowSquareOut, PhPencil, PhPlus, PhTrash, PhX } from "@phosphor-icons/vue";
import { computed, ref } from "vue";
import Select from "@/Components/Forms/Select.vue";
import InputLabel from "@/Components/InputLabel.vue";
const props = defineProps({
  areas: Object,
  default_charge: String,
  filters: Object,
});


const OpenCityPopUp = ref(false);
const OpenAreaGroupPopUp = ref(false);
const OpenNewCityPopUp = ref(false);
const EditAreaGroupPopUp = ref(false);
const OpenBulkStatus = ref(false);
const OpenDefaultDelivery = ref(props.default_charge ? false : true);
const selectAllFlag = ref(false);

const selectedObject = ref(null);
const areaForm = useForm({
  name: "",
  city_id: null,
  status: false,
});

const newCityForm = useForm({
  name: "",
})

const areaGroupMembersForm = useForm({
  name: "",
  city_id: null,
  delivery_charge: "",
  group_id: null,
  checked_areas: [],
  search: "",
});

const changeStatusForm = useForm({
  status_id: "",
  cities: [],
});

const defaultDeliveryChargeForm = useForm({
  default_delivery_charge: props.default_charge ?? '',
});

function searchCityArea() {
  const res = selectedObject.value.areas.filter((area) => {
    return area.name.toLowerCase().includes(areaForm.name.toLowerCase()) ||
      area.tags?.toLowerCase().includes(areaForm.name.toLowerCase());
  });

  return res ?? selectedObject.area;
}

function searchAreaInsideGroup() {
  const res = selectedObject.value[0].areas.filter((area) => {
    return area.name?.toLowerCase().includes(areaGroupMembersForm.search.toLowerCase()) ||
      area.tags?.toLowerCase().includes(areaGroupMembersForm.search.toLowerCase());
  });

  return res ?? selectedObject[0].area;
}

function openCityPopup(city) {
  OpenCityPopUp.value = true;
  areaForm.city_id = city.id;
  selectedObject.value = city;
}

function resetNewCityPopUp() {
  newCityForm.reset();
  OpenNewCityPopUp.value = false;
}

function resetCityPopUp() {
  areaForm.reset();
  areaForm.errors = {};
  OpenCityPopUp.value = false;
  selectedObject.value = null;
}
function updateStatus(id) {
  const data = {
    city_id: id,
    status: document.getElementById(id).checked,
  };

  // call router put with error catch
  router.put(route("delivery.locations.updateStatus", data), {
    preserveScroll: true,
  }, {
    onSuccess: (res) => {
      document.getElementById(id).checked = res.props?.flash?.data ?? true;
    },
  });
}

function addNewCity() {
  newCityForm.post(route("delivery.locations.addCity"), {
    preserveScroll: true,
    onSuccess: () => {
      resetNewCityPopUp();
    },
  });
}

function addArea() {
  areaForm.post(route("delivery.locations.addArea"), {
    preserveScroll: true,
    onSuccess: () => {
      resetCityPopUp();
    },
  });
}


// used to add/edit area group
function editCityAreaPopup(areaAndGroup) {
  selectedObject.value = areaAndGroup;
  areaGroupMembersForm.name = areaAndGroup[1]?.name ?? '';
  areaGroupMembersForm.delivery_charge = areaAndGroup[1]?.delivery_charge ?? '';
  selectedObject.value.push(getAreasOfAreaGroupsExceptPassed(areaAndGroup[0], areaAndGroup[1]?.id));
  areaGroupMembersForm.checked_areas = (areaAndGroup[1]?.areas ?? []).map((area) => area.id);
  areaGroupMembersForm.group_id = areaAndGroup[1]?.id;
  areaGroupMembersForm.city_id = areaAndGroup[0]?.id;
  EditAreaGroupPopUp.value = true;
}
function resetEditCityAreaPopUp() {
  selectedObject.value = null;
  EditAreaGroupPopUp.value = false;
  areaGroupMembersForm.errors = {};
  areaGroupMembersForm.reset();
}
function updateAreaGroupMembers() {
  areaGroupMembersForm.put(route("delivery.locations.updateAreaGroup"), {
    preserveScroll: true,
    onSuccess: () => {
      resetEditCityAreaPopUp();
    },
  });
}
function removeAreaGroup(area_group) {
  confirm(`Are you sure you want to delete ${area_group.name} area group?`) &&
    router.delete(route("delivery.locations.removeAreaGroup", area_group.id), {
      preserveScroll: true,
      onSuccess: () => {
        // resetCityAreaPopUp();
      },
    });

}
function getAreasOfAreaGroupsExceptPassed(city, group_id) {
  const res = city.groups.filter((group) => {
    return group.id != group_id;
  });

  let areas = [];
  res.forEach((group) => {
    group.areas.map((area) => {
      areas.push(area.id);
    });
  });

  return areas;
}

const classes = computed(() => {
  return OpenCityPopUp || OpenAreaGroupPopUp || OpenNewCityPopUp
    ? "fixed inset-0 bg-black/40 z-[999] hidden overflow-y-auto !block"
    : "fixed inset-0 bg-black/40 z-[999] hidden overflow-y-auto";
});

function selectAllArea() {
  if (areaGroupMembersForm.checked_areas.length) {
    areaGroupMembersForm.checked_areas = [];
  }
  else {
    areaGroupMembersForm.checked_areas = searchAreaInsideGroup().filter(area => !selectedObject.value[2].includes(area.id)).map((area) => area.id);
  }
}

function selectAll() {
  // get all ids of the areas
  if (selectAllFlag.value) {
    changeStatusForm.cities = [];
  }
  else {
    changeStatusForm.cities = props.areas.map((area) => area.id);
  }
  selectAllFlag.value = !selectAllFlag.value;
}
function clearSelection() {
  changeStatusForm.cities = [];
  selectAllFlag.value = false;
}
function toggleCity(id) {
  if (changeStatusForm.cities.includes(id)) {
    changeStatusForm.cities = changeStatusForm.cities.filter((city) => city !== id);
  } else {
    changeStatusForm.cities.push(id);
  }
}

const changeStatus = () => {
  changeStatusForm.post(route("locations.status.store"), {
    preserveScroll: true,
    onSuccess: () => {
      clearSelection();
      OpenBulkStatus.value = false;
      selectAllFlag.value = false;
    },
  });
};

function changeDeliveryCharge() {
  defaultDeliveryChargeForm.post(route("setting.store.info"), {
    preserveScroll: true,
    onSuccess: () => {
      OpenDefaultDelivery.value = false;
    },
  });
}
</script>
<script>
import { pickBy, throttle } from "lodash";
import DeleteIcon from "@/Components/Icon/DeleteIcon.vue";
import EditIcon from "@/Components/Icon/EditIcon.vue";

export default {
  data() {
    return {
      params: {
        search: this.filters.search,
        field: this.filters.field,
        direction: this.filters.direction,
      },
    };
  },
  methods: {
    sort(field) {
      this.params.field = field;
      this.params.direction =
        this.params.direction === "asc" ? "desc" : "asc";
    },
  },

  watch: {
    params: {
      deep: true,
      handler: throttle(function () {
        this.$inertia.get(route("delivery.locations.index"), pickBy(this.params), {
          replace: true,
          preserveState: true,
        });
      }, 500),
    },
  },
  components: { DeleteIcon, EditIcon },
};
</script>

<template>
  <AuthenticatedLayout>

    <Head title="Delivery Locations and charges" />
    <div class="md:flex grid gap-3 items-center md:justify-between mb-4 px-3">
      <div>
        <h2 class="text-lg font-semibold text-black mb-2">Service Locations</h2>
        <div class="flex gap-2">
          <div @click="selectAll" class="underline text-xs cursor-pointer">{{ selectAllFlag ? 'Deselect' : 'Select' }}
            All
          </div>
          <div class="flex gap-1 text-xs" v-if="changeStatusForm.cities.length">
            <div class="font-semibold text-xs text-gray-600">
              | {{ changeStatusForm.cities.length }} location selected
            </div>
            <div class="underline text-xs cursor-pointer" @click.prevent="clearSelection">
              Clear selected
            </div>
          </div>
        </div>
      </div>
      <div class="flex gap-1">
        <Button v-if="changeStatusForm.cities.length" @click="OpenBulkStatus = !OpenBulkStatus"
          :disabled="$page.props.subscription.remaining_day < 0"
          class="!bg-gray-500 text-gray-500 hover:opacity-85 text-nowrap !py-0">
          Change Status
        </Button>
        <div class="font-semibold text-gray-500   px-4 py-1 border rounded-lg cursor-pointer"
          @click="OpenDefaultDelivery = !OpenDefaultDelivery"
          :class="{ 'bg-green-50': props.default_charge, 'bg-red-50': !props.default_charge }">
          Default Charge: <span class="inline-block primary-text font-semibold text-lg"> {{
            props.default_charge ? `${$page.props.currency} ${props.default_charge}` : 'Not set' }}</span>
          <span class="text-xs px-2 hover:text-gray-600 cursor-pointer primary-text rounded">
            <PhPencil class="w-4 h-4 inline-block" />
          </span>
        </div>
        <div class="md:flex grid gap-2 md:justify-end items-center">
          <input id="search" type="text" v-model="params.search" placeholder="Search City/Area"
            class="py-1.5 mb-2 w-full md:mb-0 px-4 text-black border border-gray-200 rounded-lg placeholder:text-black/50 primary-border-focus focus:ring-0 focus:shadow-none" />
          <Button @click="OpenNewCityPopUp = !OpenNewCityPopUp" name="Add Location"
            class="hover:opacity-80 text-nowrap text-center"></Button>
        </div>
      </div>
    </div>
    <div v-if="OpenDefaultDelivery" class="fixed inset-0 bg-black/40 z-[999] overflow-y-auto">
      <div class="flex items-start justify-center min-h-screen px-4">
        <div class="bg-white relative shadow-3xl border-0 p-0 rounded-lg overflow-hidden w-full max-w-lg my-8">
          <div class="flex bg-white border-b border-black/10 items-center justify-between px-5 py-3">
            <h5 class="font-semibold text-lg">
              Update Default Delivery Charge
            </h5>
            <button type="button" class="text-black/40 hover:text-black"
              @click="() => { OpenDefaultDelivery = false; }">
              <ph-x class="w-5 h-5" :size="32" />
            </button>
          </div>
          <div class="px-8 py-4">
            <form @submit.prevent="changeDeliveryCharge" method="POST">
              <div class="text-sm text-black">
                <div class="mb-2">
                  <InputLabel>Amount ({{ $page.props.currency }}): </InputLabel>
                  <Input v-model="defaultDeliveryChargeForm.default_delivery_charge"
                    :error="defaultDeliveryChargeForm.errors.default_delivery_charge" placeholder="eg. 100" required
                    type="number"></Input>
                </div>
                <span class="text-gray-600 text-sm mb-5">This charge will be applied to those locations if custom charge
                  not defined.</span>
              </div>
              <div class="flex justify-end items-center mt-8 gap-4">
                <Button type="button" @click="() => { OpenDefaultDelivery = false; }" name="Cancel"
                  class="!bg-gray-400" />
                <Button type="submit" :disabled="defaultDeliveryChargeForm.processing" name="Update" />
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
    <div v-if="OpenBulkStatus" class="fixed inset-0 bg-black/40 z-[999] overflow-y-auto">
      <div class="flex items-start justify-center min-h-screen px-4">
        <div class="bg-white relative shadow-3xl border-0 p-0 rounded-lg overflow-hidden w-full max-w-lg my-8">
          <div class="flex bg-white border-b border-black/10 items-center justify-between px-5 py-3">
            <h5 class="font-semibold text-lg">
              Change Status
              <span class="primary-text" v-if="changeStatusForm.cities.length">
                ({{ changeStatusForm.cities.length }} locations)</span>
            </h5>
            <button type="button" class="text-black/40 hover:text-black" @click="() => { OpenBulkStatus = false; }">
              <ph-x class="w-5 h-5" :size="32" />
            </button>
          </div>
          <div class="px-8 py-4">
            <form @submit.prevent="changeStatus" method="POST">
              <div class="text-sm text-black">
                <div class="mb-5">
                  <InputLabel>Location Status: </InputLabel>
                  <Select id="method" type="text" v-model="changeStatusForm.status_id" required>
                    <option value="">-Select Status-</option>
                    <option value="1">Enable</option>
                    <option value="0">Disable</option>
                  </Select>
                </div>
              </div>
              <div class="flex justify-end items-center mt-8 gap-4">
                <Button type="button" @click="() => { OpenBulkStatus = false; }" name="Close" class="!bg-gray-400" />
                <Button type="submit" :disabled="changeStatusForm.processing" name="Confirm" />
              </div>
            </form>
          </div>
        </div>
      </div>
    </div>
    <div v-if="OpenCityPopUp" class="fixed inset-0 bg-black/40 z-[999]  overflow-y-auto">
      <div class="flex items-start justify-center min-h-screen px-4">
        <div class="bg-white relative shadow-3xl border-0 p-0 rounded-lg overflow-hidden w-full max-w-3xl my-8">
          <div class="flex bg-white border-b border-black/10 items-center justify-between px-5 py-3">
            <h5 class="font-semibold text-lg">
              Area of <span class="primary-text">{{ selectedObject.name }}</span>
            </h5>
            <button class="text-black/40 hover:text-black" type="button" @click="resetCityPopUp()">
              <ph-x :size="32" class="w-5 h-5" />
            </button>
          </div>
          <div class="p-5">
            <form method="POST" @submit.prevent="addArea">
              <div class="text-sm text-black flex gap-2 justify-between items-end">
                <div class="mt-1 w-full">
                  <InputLabel>Area Name</InputLabel>
                  <Input v-model="areaForm.name" :error="areaForm.errors.name" placeholder="Enter Area name" required
                    type="text"></Input>
                </div>
                <button :disabled="areaForm.processing || !areaForm.name"
                  class="btn primary-bg text-white disabled:opacity-50 opacity-100 hover:opacity-80" type="submit">
                  Add
                </button>
              </div>

              <div class=" items-center mt-3 px-3 py-2">
                <p class="text-sm text-gray-500">Showing existing areas</p>
              </div>
            </form>
            <div class="grid grid-cols-2 md:grid-cols-4 gap-3  max-h-72 overflow-scroll border p-4 rounded-md">
              <span class="px-3 py-1 rounded-full text-center" v-for="city_area in searchCityArea()"
                :class="(areaForm.name?.toLowerCase() == city_area.name?.toLowerCase()) ? 'bg-green-500 text-white' : 'bg-gray-100'">
                {{ city_area.name }}
              </span>
            </div>
          </div>
        </div>
      </div>
    </div>
    <div v-if="OpenNewCityPopUp" class="fixed inset-0 bg-black/40 z-[999] overflow-y-auto">
      <div class="flex items-start justify-center min-h-screen px-4">
        <div class="bg-white relative shadow-3xl border-0 p-0 rounded-lg overflow-hidden w-full max-w-lg my-8">
          <div class="flex bg-white border-b border-black/10 items-center justify-between px-5 py-3">
            <h5 class="font-semibold text-lg">
              Add New Location
            </h5>
            <button class="text-black/40 hover:text-black" type="button" @click="resetNewCityPopUp">
              <ph-x :size="32" class="w-5 h-5" />
            </button>
          </div>
          <div class="p-5">
            <form method="POST" @submit.prevent="addNewCity">
              <div class="text-sm text-black mb-2">
                <div class="mt-1">
                  <InputLabel>Location Name</InputLabel>
                  <Input v-model="newCityForm.name" :error="newCityForm.errors.name" placeholder="Enter location name"
                    required type="text"></Input>
                </div>

              </div>

              <button :disabled="newCityForm.processing || !newCityForm.isDirty"
                class="btn primary-bg text-white disabled:opacity-50 opacity-90 hover:opacity-100" type="submit">
                Add Location
              </button>
            </form>

          </div>
        </div>
      </div>
    </div>

    <div v-if="EditAreaGroupPopUp" class="fixed inset-0 bg-black/40 z-[999] overflow-y-auto">
      <div class="flex items-start justify-center min-h-screen px-4">
        <div class="bg-white relative shadow-3xl border-0 p-0 rounded-lg overflow-hidden w-full max-w-4xl my-8">
          <div class="flex bg-white border-b border-black/10 items-center justify-between px-5 py-3">
            <h5 class="font-semibold text-lg">
              {{ selectedObject[1] ? 'Edit' : 'Create' }} Area Group
              <span class="primary-text">{{
                selectedObject[1] ? `:${selectedObject[1]?.name}` : `in ${selectedObject[0]?.name}` }} </span>
            </h5>
            <button class="text-black/40 hover:text-black" type="button" @click="resetEditCityAreaPopUp()">
              <ph-x :size="32" class="w-5 h-5" />
            </button>
          </div>
          <div class="p-5">
            <div class="flex gap-2">
              <div>
                <InputLabel class="required">Group Name</InputLabel>
                <Input v-model="areaGroupMembersForm.name" :error="areaGroupMembersForm.errors.name"
                  placeholder="eg, VIP Area" required type="text"></Input>
              </div>
              <div>
                <InputLabel class="required">Delivery Charge</InputLabel>
                <Input v-model="areaGroupMembersForm.delivery_charge"
                  :error="areaGroupMembersForm.errors.delivery_charge" placeholder="eg, 250" required
                  type="number"></Input>
              </div>
            </div>
            <div class="my-2 flex gap-2">
              <p class="required">Select Applicable Area <span
                  :class="areaGroupMembersForm?.checked_areas?.length ? 'text-green-500' : 'text-red-500'">
                  ({{ areaGroupMembersForm?.checked_areas?.length }} Area selected)
                </span>
              </p>
              <span class="text-gray-500 cursor-pointer underline" @click="selectAllArea">
                {{ areaGroupMembersForm.checked_areas.length ? 'Clear Selected' : 'Select all' }}
              </span>
            </div>
            <div class="border p-2 rounded-md">

              <form method="POST" @submit.prevent="updateAreaGroupMembers">
                <Input v-model="areaGroupMembersForm.search" :placeholder="`Search Area in ${selectedObject[0]?.name}`"
                  type="search" class="w-[90%] border border-gray-300 rounded-md flex"
                  :error="areaGroupMembersForm.errors.checked_areas" />

                <ol class="grid grid-cols-2 md:grid-cols-4 mt-2 px-3 py-2 gap-3 max-h-72 overflow-scroll">
                  <li v-for="city_area in searchAreaInsideGroup()"
                    :class="{ 'cursor-not-allowed line-through text-gray-400': selectedObject[2].includes(city_area.id) }">
                    <input type="checkbox" class="form-checkbox h-5 w-5 primary-text border border-gray-300 rounded"
                      :value="city_area.id" :disabled="selectedObject[2].includes(city_area.id)"
                      v-model="areaGroupMembersForm.checked_areas">
                    {{ city_area.name }}
                  </li>
                </ol>
                <div class="flex justify-end items-center mt-8 gap-4 px-3 pb-2">
                  <button class="btn bg-gray-400 text-white hover:bg-gray-500" type="button"
                    @click="resetEditCityAreaPopUp()">
                    Discard
                  </button>
                  <button :disabled="areaForm.processing" class="btn primary-bg text-white" type="submit">
                    {{ selectedObject[1] ? 'Update' : 'Create' }}
                  </button>

                </div>
              </form>

            </div>
          </div>
        </div>
      </div>
    </div>
    <div class="mt-2 px-3 h-screen overflow-scroll ">
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-2">
        <div v-for="area in props.areas" :class="'max-w-sm rounded overflow-hidden'">
          <div class="px-8 py-4 bg-white hover:cursor-pointer hover:shadow-md"
            :class="{ 'primary-bg-light': changeStatusForm.cities.includes(area.id) }" @click="toggleCity(area.id)">
            <div class="flex justify-between mb-2 items-center">
              <div class="font-bold text-md">
                <div>{{ area.name }}</div>
                <span title="View Areas" @click="openCityPopup(area)"
                  class="text-gray-400 text-sm cursor-pointer hover:text-gray-500">{{ area.areas_count ?? 0 }}
                  Area</span>
              </div>
              <div class="flex gap-3 items-center">
                <span title="Add New Area"><ph-plus class="font-bold text-xl cursor-pointer"
                    @click.stop="openCityPopup(area)" /></span>
                <div class="togglebutton inline-block">
                  <label :for="area.id" class="flex items-center cursor-pointer">
                    <div class="relative">
                      <input type="checkbox" :id="area.id" class="sr-only" :checked="area.status"
                        @change="updateStatus(area.id)" />
                      <div class="block band bg-black/20 w-[52px] h-7 rounded-full"></div>
                      <div class="dot absolute left-[1.5px] top-[2px] bg-white w-6 h-6 rounded-full transition"></div>
                    </div>
                  </label>
                </div>
              </div>
            </div>
            <hr>
            <p class="text-gray-700 mt-2 text-base">
            <div v-for="group in area.groups">
              <div class="flex justify-between">
                <p><small>{{ group.name ?? '-' }} ({{ $page.props.currency }} {{ group.delivery_charge }})</small></p>
                <div class="flex gap-1">
                  <span title="Assign Area to group">
                    <ph-pencil class="font-bold text-sm cursor-pointer" @click.stop="editCityAreaPopup([area, group])"
                      title="Edit Area group" />
                  </span>
                  <span title="Delete Area Group">
                    <ph-trash class="font-bold text-sm cursor-pointer" @click.stop="removeAreaGroup(group)"
                      title="Delete Area Group" />
                  </span>
                </div>
              </div>
            </div>
            <p v-show="!area.groups.length" class="text-gray-400 text-xs">Currently using default charge</p>
            </p>
            <hr class="mt-2 mb-2">
            <span
              class="text-xs primary-text text-center bg-gray-100 rounded-md p-1 px-2 w-full font-semibold cursor-pointer inline-block hover:bg-gray-200"
              @click.stop="editCityAreaPopup([area, null])">
              <ph-arrow-square-out weight="bold" class="inline-block" /> Customize charge by area
            </span>


          </div>
        </div>
      </div>
    </div>
  </AuthenticatedLayout>
</template>


<style scoped>
input:checked+label {
  border-color: black;
}

.togglebutton input:checked~.band {
  background-color: green;
}
</style>
