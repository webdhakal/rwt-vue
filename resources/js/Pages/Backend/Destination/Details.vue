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
          <button v-for="tab in tabs" :key="tab" @click="activeTab = tab"
            :class="['pr-8 py-2 font-semibold', activeTab === tab ? 'border-b-2 border-blue-500 text-blue-500 underline underline-offset-4' : 'text-gray-500 border']">
            {{ tab }}
          </button>
        </div>

        <!-- Tab Content -->
        <div class="mt-4">
          <!-- Categories -->
          <div v-if="activeTab === 'Categories'" class="space-y-4">
            <h2 class="text-2xl font-semibold mb-4">Nominee Categories</h2>
            <Button @click="openModal('category')" name="Add Category"
              class="bg-blue-500 text-white px-4 py-2 rounded"></Button>
            <ul class="list-disc pl-5">
              <li v-for="category in props.event.eventcategories" :key="category.id" class="mb-2">
                {{ category.name }}
                <Button @click="editCategory(category)" class="text-blue-500 ml-2" name="Edit"></Button>
              </li>
            </ul>
          </div>

          <!-- Galleries -->
          <div v-if="activeTab === 'Galleries'" class="space-y-4">
            <h2 class="text-2xl font-semibold mb-4">Event Galleries</h2>
            <Button @click="openModal('gallery')" class="bg-blue-500 text-white px-4 py-2 rounded"
              name="Add Photo"></Button>
            <div class="grid grid-cols-3 gap-4">
              <div v-for="photo in props.event.eventgalleries" :key="photo.id" class="relative">
                <img :src="photo.photo" :alt="photo.caption" class="w-full h-40 object-cover rounded">
                <p class="mt-2">{{ photo.caption }}</p>
                <Button @click="editGallery(photo)" class="absolute top-2 right-2 bg-white p-1 rounded-full"
                  name="Edit">
                  <span class="sr-only">Edit</span>
                </Button>
              </div>
            </div>
          </div>

          <!-- Juries -->
          <div v-if="activeTab === 'Juries'" class="space-y-4">
            <h2 class="text-2xl font-semibold mb-4">Event Juries</h2>
            <Button @click="openModal('jury')" class="bg-blue-500 text-white px-4 py-2 rounded"
              name="Add Jury"></Button>
            <div class=" grid grid-cols-3 gap-4">
              <div v-for="jury in props.event.eventjuries" :key="jury.id" class="bg-white p-4 rounded-lg shadow">
                <img :src="jury.image" :alt="jury.name" class="w-24 h-24 rounded-full mx-auto mb-4">
                <h3 class="text-lg font-semibold text-center">{{ jury.name }}</h3>
                <p class="text-center text-gray-600">{{ jury.position }}</p>
                <div class="flex justify-center space-x-2 mt-4">
                  <a v-if="jury.facebook_url" :href="jury.facebook_url" target="_blank" class="text-blue-600"><span
                      class="sr-only">Facebook</span><i class="fab fa-facebook"></i></a>
                  <a v-if="jury.instagram_url" :href="jury.instagram_url" target="_blank" class="text-pink-600"><span
                      class="sr-only">Instagram</span><i class="fab fa-instagram"></i></a>
                  <a v-if="jury.youtube_url" :href="jury.youtube_url" target="_blank" class="text-red-600"><span
                      class="sr-only">YouTube</span><i class="fab fa-youtube"></i></a>
                  <a v-if="jury.twitter_url" :href="jury.twitter_url" target="_blank" class="text-blue-400"><span
                      class="sr-only">Twitter</span><i class="fab fa-twitter"></i></a>
                </div>
                <Button @click="editJury(jury)" class="mt-4 w-full bg-blue-500 text-white px-4 py-2 rounded"
                  name="Edit"></Button>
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
                    <th class="px-4 py-2">Category</th>
                    <th class="px-4 py-2">Rank</th>
                    <th class="px-4 py-2">Status</th>
                    <th class="px-4 py-2">Actions</th>
                  </tr>
                </thead>
                <tbody>
                  <tr v-for="participant in props.event.eventparticipants" :key="participant.id">
                    <td class="border px-4 py-2">{{ participant.name }}</td>
                    <td class="border px-4 py-2">{{ getCategoryName(participant.cat_id) }}</td>
                    <td class="border px-4 py-2">{{ participant.rank }}</td>
                    <td class="border px-4 py-2">{{ participant.status }}</td>
                    <td class="border px-4 py-2">
                      <Button @click="editParticipant(participant)" class="text-blue-500">Edit</Button>
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>

          <!-- Sponsors -->
          <div v-if="activeTab === 'Sponsors'" class="space-y-4">
            <h2 class="text-2xl font-semibold mb-4">Event Sponsors</h2>
            <Button @click="openModal('sponsor')" class="bg-blue-500 text-white px-4 py-2 rounded">Add Sponsor</Button>
            <div class="grid grid-cols-3 gap-4">
              <div v-for="sponsor in props.event.eventsponsors" :key="sponsor.id"
                class="bg-white p-4 rounded-lg shadow">
                <img :src="getSponsorLogo(sponsor.sponsor_id)" :alt="getSponsorName(sponsor.sponsor_id)"
                  class="w-32 h-32 object-contain mx-auto mb-4">
                <h3 class="text-lg font-semibold text-center">{{ getSponsorName(sponsor.sponsor_id) }}</h3>
                <p class="text-center text-gray-600">{{ sponsor.category }}</p>
                <Button @click="editSponsor(sponsor)"
                  class="mt-4 w-full bg-blue-500 text-white px-4 py-2 rounded">Edit</Button>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Modal for adding/editing items -->
      <div v-if="showModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center">
        <div class="bg-white p-8 rounded-lg w-1/2">
          <h2 class="text-2xl font-semibold mb-4">{{ modalTitle }}</h2>
          <!-- Dynamic form fields based on activeTab -->
          <!-- ... (form fields for each tab) ... -->
          <div class="mt-4 flex justify-end space-x-2">
            <button @click="closeModal" class="bg-gray-300 text-gray-800 px-4 py-2 rounded">Cancel</button>
            <button @click="saveItem" class="bg-blue-500 text-white px-4 py-2 rounded">Save</button>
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
  categories: Object,
  sponsors: Object,
});

const activeTab = ref('Categories');
const tabs = ['Categories', 'Galleries', 'Juries', 'Participants', 'Sponsors'];

const showModal = ref(false);
const modalTitle = ref('');
const editingItem = ref(null);

const openModal = (type) => {
  modalTitle.value = `Add ${type.charAt(0).toUpperCase() + type.slice(1)}`;
  editingItem.value = null;
  showModal.value = true;
};

const closeModal = () => {
  showModal.value = false;
  editingItem.value = null;
};

const saveItem = async () => {
  // Implement save logic based on activeTab
  // Use axios to send POST or PUT request
  await fetchRelatedData();
  closeModal();
};

const editCategory = (category) => {
  modalTitle.value = 'Edit Nominee Category';
  editingItem.value = category;
  showModal.value = true;
};

const editGallery = (photo) => {
  modalTitle.value = 'Edit Photo';
  editingItem.value = photo;
  showModal.value = true;
};

const editJury = (jury) => {
  modalTitle.value = 'Edit Jury';
  editingItem.value = jury;
  showModal.value = true;
};

const editParticipant = (participant) => {
  modalTitle.value = 'Edit Participant';
  editingItem.value = participant;
  showModal.value = true;
};

const editSponsor = (sponsor) => {
  modalTitle.value = 'Edit Sponsor';
  editingItem.value = sponsor;
  showModal.value = true;
};

const getCategoryName = (catId) => {
  const category = categories.value.find(c => c.id === catId);
  return category ? category.name : 'Unknown';
};

const getSponsorName = (sponsorId) => {
  const sponsor = sponsors.value.find(s => s.id === sponsorId);
  return sponsor ? sponsor.name : 'Unknown';
};

const getSponsorLogo = (sponsorId) => {
  const sponsor = sponsors.value.find(s => s.id === sponsorId);
  return sponsor ? sponsor.logo : '';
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
