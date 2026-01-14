<template>
  <AuthenticatedLayout>

    <h1 class="text-lg font-bold mb-2">{{ event.title }}</h1>

    <!-- Event Details -->
    <div class="bg-white shadow-md rounded-lg p-6 mb-3">
      <img :src="event.feature_image_url" :alt="event.title" class="w-full h-64 object-cover rounded-lg mb-4">
      <p class="text-gray-600 mb-4" v-html="event.description"></p>
      <div class="grid grid-cols-2 gap-4">
        <div>
          <p><strong>Event Date:</strong> {{ moment(event.eventDate).format("YYYY-MM-DD") }}</p>
          <p><strong>Last Date:</strong> {{ moment(event.lastDate).format("YYYY-MM-DD") }}</p>
        </div>
        <div>

          <p><strong>Event Location:</strong> {{ event.address }}</p>
          <p><strong>Status:</strong> <span class="rounded-full text-xs px-2 py-0.5 text-white" :class="{
            'bg-lightred': event.status === 'inactive',
            'bg-green-500': event.status === 'active',
          }">{{ event.status }}</span></p>
        </div>
      </div>
    </div>


    <div class="bg-white p-4">
      <!-- Tabs for related information -->
      <div class="mb-8">
        <div class="flex border-b">
          <button v-for="tab in tabs" :key="tab" @click="setTab(tab)"
            :class="['pr-8 py-2 font-semibold', activeTab === tab ? 'border-b-2 border-blue-500 text-blue-500 underline underline-offset-4' : 'text-gray-500 border']">
            {{ tab }}
          </button>
        </div>

        <!-- Tab Content -->
        <div class="mt-4">
          <!-- Categories -->
          <div v-if="activeTab === 'Categories'" class="space-y-4">
            <h2 class="text-2xl font-semibold mb-4">Nominee Categories</h2>
            <ul class="list-disc pl-5">
              <li v-for="category in props.event.eventcategories" :key="category.id" class="mb-2">
                {{ category.name }}
              </li>
            </ul>
            <div v-if="!props.event.eventcategories?.length">
              No nominee categories added.
            </div>
          </div>

          <!-- Juries -->
          <div v-if="activeTab === 'Juries'" class="space-y-4">
            <h2 class="text-2xl font-semibold mb-4">Judge Panels</h2>
            <div class=" grid grid-cols-3 gap-4">
              <div v-for="jury in props.event.eventjuries" :key="jury.id" class="bg-white p-4 rounded-lg shadow">
                <img :src="jury.image_url" :alt="jury.name" class="w-24 h-24 rounded-full mx-auto mb-4">
                <h3 class="text-lg font-semibold text-center">{{ jury.name }}</h3>
                <p class="text-center text-gray-600">{{ jury.position }}</p>
                <div class="flex justify-center space-x-2 mt-4">
                  <a v-if="jury.facebook_url" :href="jury.facebook_url" target="_blank" class="text-blue-600"><span
                      class="sr-only">Facebook</span>
                    <PhFacebookLogo class="h-6 w-6 primary-text" />
                  </a>
                  <a v-if="jury.instagram_url" :href="jury.instagram_url" target="_blank" class="text-pink-600"><span
                      class="sr-only">Instagram</span>
                    <PhInstagramLogo class="h-6 w-6 primary-text" />
                  </a>
                  <a v-if="jury.youtube_url" :href="jury.youtube_url" target="_blank" class="text-red-600"><span
                      class="sr-only">YouTube</span>
                    <PhYoutubeLogo class="h-6 w-6 primary-text" />
                  </a>
                  <a v-if="jury.twitter_url" :href="jury.twitter_url" target="_blank" class="text-blue-400"><span
                      class="sr-only">Twitter</span>
                    <PhTwitterLogo class="h-6 w-6 primary-text" />
                  </a>
                </div>
              </div>
            </div>
            <div v-if="!props.event.eventjuries?.length">
              No juries added.
            </div>
          </div>
          <!-- Sponsors -->
          <div v-if="activeTab === 'Sponsors'" class="space-y-4">
            <h2 class="text-2xl font-semibold mb-4">Event Sponsors</h2>
            <div class="grid grid-cols-3 gap-4">
              <div v-for="sponsor in props.event.eventsponsors" :key="sponsor.id"
                class="bg-white p-4 rounded-lg shadow">
                <img :src="sponsor.logo_url" :alt="sponsor.name" class="w-32 h-32 object-contain mx-auto mb-4">
                <h3 class="text-lg font-semibold text-center">{{ sponsor.name }}</h3>
                <p class="text-center text-gray-600">{{ sponsor.website_url }}</p>
              </div>
              <div v-if="!props.event.eventsponsors?.length">
                No sponsors attached.
              </div>
            </div>
          </div>

          <!-- Participants -->
          <div v-if="activeTab === 'Participants'" class="space-y-4">
            <h2 class="text-2xl font-semibold mb-4">Event Participants</h2>
            <Button @click="openModal('participant')" class="bg-blue-500 text-white px-4 py-2 rounded">Add
              Participant</Button>
            <div class="overflow-x-auto">
              <table class="min-w-full bg-white">
                <thead>
                  <tr>
                    <th class="px-4 py-2">Name</th>
                    <th class="px-4 py-2">Phone</th>
                    <th class="px-4 py-2">Song Name</th>
                    <th class="px-4 py-2">Category</th>
                    <th class="px-4 py-2">Rank</th>
                    <th class="px-4 py-2">Status</th>
                    <th class="px-4 py-2">Actions</th>
                  </tr>
                </thead>
                <tbody v-if="props.event.eventparticipants?.length">
                  <tr v-for="participant in props.event.eventparticipants" :key="participant.id">
                    <td class="border px-4 py-2">
                      <img v-if="participant.photo" :src="participant.image_url" :alt="participant.name"
                        class="w-10 h-10 rounded-full mr-2 inline-block">
                      {{ participant.name }}
                    </td>
                    <td class="border px-4 py-2">{{ participant?.phone }}</td>

                    <td class="border px-4 py-2">{{ participant?.song_name }}</td>

                    <td class="border px-4 py-2">{{ participant?.category?.name }} - {{ participant?.category.type }}
                    </td>
                    <td class="border px-4 py-2">{{ participant.rank ?? '-' }}</td>
                    <td class="border px-4 py-2"
                      :class="{ 'text-red-600': participant.status == 0, 'text-green-900': participant.status == 1 }">
                      {{
                        participant.status == 2 ? 'Awaiting' : ((participant.status == 1) ? 'Accepted' : 'Rejected') }}
                    </td>
                    <td class="border px-4 py-2">
                      <Button @click="editParticipant(participant)" class="text-blue-500">Edit</Button>
                    </td>
                  </tr>
                </tbody>
                <tbody v-else>
                  <tr>
                    <td class="border px-4 py-2" colspan="5">No participants yet.</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
          <!-- Galleries -->
          <div v-if="activeTab === 'Galleries'" class="space-y-4">
            <h2 class="text-2xl font-semibold mb-4">Event Galleries</h2>
            <Button @click="openModal('gallery')" class="bg-blue-500 text-white px-4 py-2 rounded"
              name="Add Photo"></Button>
            <div class="grid grid-cols-3 gap-4">
              <div v-for="photo in props.event.eventgalleries" :key="photo.id" class="relative">
                <img :src="photo.gallery.img_url" :alt="photo.caption" class="w-full h-70 object-cover rounded">
                <p class="mt-2">{{ photo.gallery?.caption }}</p>
                <Button @click="deleteGallery(photo)" class="absolute top-2 right-2 bg-red  p-1 rounded-full">
                  <PhTrash class="w-6 h-6" />
                </Button>
              </div>
            </div>
            <div v-if="!props.event.eventgalleries?.length">
              No Photos Added.
            </div>
          </div>
        </div>
      </div>


      <!-- Modal for adding/editing items -->
      <div v-if="showModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center  justify-center">
        <div class="bg-white overflow-auto max-h-screen p-8 rounded-lg w-1/2">
          <div class="flex justify-between">
            <h2 class="text-2xl font-semibold mb-4">{{ modalTitle }}</h2>
            <ph-x @click="closeModal" class="w-6 h-6 cursor-pointer hover:opacity-85" />
          </div>

          <!-- Dynamic form fields based on activeTab -->
          <!-- Gallery Form -->
          <div v-if="activeTab === 'Galleries'">
            <div class="mb-4">
              <div class="mb-5">
                <InputLabel class="required mb-3">Photo</InputLabel>
                <div>
                  <FileUpload accept="image/*" mode="single" @handleFiles="pushFiles" @removePreview="removeFiles"
                    :error="form.errors.photo" :previewFiles="form.photo" />
                </div>
              </div>
            </div>
            <div class="mb-4">
              <label for="caption" class="block text-sm font-medium text-gray-700">Caption</label>
              <input type="text" v-model="form.caption" id="caption"
                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm" />
            </div>
            <div class="mb-4">
              <label for="status" class="block text-sm font-medium text-gray-700">Status</label>
              <select v-model="form.status" id="status" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
                <option value="1">Active</option>
                <option value="0">Inactive</option>
              </select>
            </div>
            <div class="mb-5">
              <input v-model="form.featured" :value="form.featured" type="checkbox"
                class="form-checkbox h-5 w-5 primary-text border border-gray-300 rounded" /> Show in Homepage
            </div>
          </div>

          <!-- Participant Form -->
          <div v-if="activeTab === 'Participants'">
            <div class="mb-4">
              <InputLabel class="required">Name</InputLabel>
              <Input :error="form.errors.name" type="text" placeholder="Enter your name" v-model="form.name"></Input>

            </div>
            <div class="mb-4">
              <InputLabel class="required">Phone</InputLabel>
              <Input :error="form.errors.phone" type="text" placeholder="Phone Number" v-model="form.phone"></Input>

            </div>
            <div class="mb-4">
              <label for="song_name" class="block text-sm font-medium text-gray-700">Song name</label>
              <input type="text" v-model="form.song_name" id="song_name"
                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm" />

            </div>

            <div class="mb-4 flex justify-between">
              <div>
                <InputLabel class="required mb-3">Photo</InputLabel>
                <div>
                  <FileUpload accept="image/*" mode="single" @handleFiles="pushFiles" @removePreview="removeFiles"
                    :error="form.errors.photo" :previewFiles="form.photo" />
                </div>
              </div>
              <div v-if="editingItem?.ref_code">
                <InputLabel class="mb-3">Payment Reference</InputLabel>
                <a :href="editingItem.ref_code_url" target="_blank">
                  <img :src="editingItem.ref_code_url" class="w-20 h-20 object-cover rounded-lg" alt="QR" />
                </a>
              </div>
            </div>

            <div class="mb-4">
              <label for="category" class="block text-sm font-medium text-gray-700">Category</label>
              <select v-model="form.cat_id" id="category"
                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
                <option v-for="category in props.event.eventcategories" :key="category.id" :value="category.id">
                  {{ category.name }} - {{ category.type }}
                </option>
              </select>
            </div>
            <div class="mb-4">
              <label for="rank" class="block text-sm font-medium text-gray-700">Rank</label>
              <input type="number" v-model="form.rank" id="rank"
                class="mt-1 block w-full border-gray-300 rounded-md shadow-sm" />
            </div>
            <div class="mb-4">
              <label for="status" class="block text-sm font-medium text-gray-700">Status</label>
              <select v-model="form.status" id="status" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm">
                <option value="2">Awaiting</option>
                <option value="1">Accepted</option>
                <option value="0">Rejected</option>
              </select>
            </div>
          </div>

          <div class="mt-4 flex justify-end space-x-2">
            <button @click="closeModal" class="bg-gray-300 text-gray-800 px-4 py-2 rounded">Cancel</button>
            <button @click="saveItem" class="bg-primary-400 text-white px-4 py-2 rounded">Save</button>
          </div>
        </div>
      </div>
    </div>
  </AuthenticatedLayout>
</template>
<script setup>
import { ref, defineProps } from 'vue';
import AuthenticatedLayout from "@/Pages/Layouts/AuthenticatedLayout.vue";
import Button from '@/Components/Button/Button.vue';
const props = defineProps({
  event: Object,
  filters: Object,
});

const activeTab = ref(props.filters?.tab ?? 'Categories');
const tabs = ['Categories', 'Juries', 'Sponsors', 'Participants', 'Galleries'];

const showModal = ref(false);
const modalTitle = ref('');
const editingItem = ref(null);

const form = useForm({
  photo: [],
  caption: '',
  name: '',
  song_name: '',
  featured: '',
  ref_code: '',
  event_id: props.event.id,
  cat_id: null,
  phone: '',
  rank: null,
  status: 1, // Default to 'Active' or 'Accepted'
});

// const onFileChange = (e) => {
//   const file = e.target.files[0];
//   if (file) {
//     const reader = new FileReader();
//     reader.onload = (e) => {
//       form.value.photo = e.target.result;
//     };
//     reader.readAsDataURL(file);
//   }
// };

const openModal = (type) => {
  modalTitle.value = `Add ${type.charAt(0).toUpperCase() + type.slice(1)}`;
  resetForm();
  showModal.value = true;
};

const closeModal = () => {
  showModal.value = false;
  editingItem.value = null;

};

const saveItem = async () => {
  // ajax call to save item
  if (activeTab.value === 'Galleries') {
    await createOrUpdateGallery();
  } else if (activeTab.value === 'Participants') {
    await createOrUpdateParticipant();
  }
  closeModal();
};

function reset() {
  form.reset();
  showModal.value = false;
}


function pushFiles(files, mode = 'multiple') {
  mode == 'multiple' ? form.photo.push(files) : form.photo[0] = files;
}

function removeFiles(photo, mode = 'multiple') {
  mode == 'multiple' ? form.photo = form.photo.filter((file) => file !== photo) : form.photo = [];
}

const createOrUpdateGallery = async () => {
  if (editingItem.value) {
    form.post(route("admin.gallery.store"), {
      onSuccess: reset,
    });
  } else {
    // create gallery
    form.post(route("admin.gallery.store"), {
      onSuccess: reset,
    });
  }
};

const createOrUpdateParticipant = async () => {
  form.post(route("admin.participant.store", editingItem.value?.id), {
    onSuccess: reset,
  });
};

const deleteGallery = (photo) => {
  form.delete(route("admin.gallery.destroy", photo.id), {
    onSuccess: reset,
  });
};

const editGallery = (photo) => {
  modalTitle.value = 'Edit Photo';
  form.photo = photo ? [{
    'url': photo?.gallery?.img_url ?? '',
  }] : [],
    form.caption = photo?.gallery?.caption;
  editingItem.value = photo;
  showModal.value = true;
};

const editParticipant = (participant) => {
  console.log(participant);
  modalTitle.value = 'Edit Participant';

  form.photo = participant ? [{
    'url': participant?.image_url ?? '',
  }] : [],
    form.name = participant.name;
  form.phone = participant.phone;
  form.song_name = participant.song_name;
  form.cat_id = participant.cat_id;
  form.rank = participant.rank;
  form.status = participant.status;
  editingItem.value = participant;
  showModal.value = true;
};

const setTab = (tab) => {
  activeTab.value = tab;
};

const resetForm = () => {
  form.value = {
    photo: null,
    caption: '',
    name: '',
    ref_code: '',
    cat_id: null,
    rank: null,
    status: 1, // Default to 'Active' or 'Accepted'
  };
};
</script>
<style scoped>
/* don't add "scoped"; note that this will also globalize the CSS for all editors in your project */
.ck-editor__editable {
  min-height: 5000px;
}
</style>
<script>
import ClassicEditor from '@ckeditor/ckeditor5-build-classic';
import CKEditor from "@/Components/Forms/CkEditor.vue";
import FileUpload from "@/Components/Forms/FileUpload.vue";
import moment from "moment";
import { PhFacebookLogo, PhInstagramLogo, PhTrash, PhTwitterLogo, PhYoutubeLogo } from '@phosphor-icons/vue';
import { filter } from 'lodash';
import { useForm } from '@inertiajs/vue3';
import Input from '@/Components/Forms/Input.vue';
import InputLabel from '@/Components/InputLabel.vue';

export default {
  data() {
    return {
      editor: ClassicEditor,
      editorData: '',
      editorConfig: {
        height: '500px'
      }
    };
  }
}
</script>
