<template>
    <Teleport to="body">
        <Transition enter-active-class="transition duration-200 ease-out" enter-from-class="opacity-0"
            enter-to-class="opacity-100" leave-active-class="transition duration-150 ease-in"
            leave-from-class="opacity-100" leave-to-class="opacity-0">
            <div v-if="isOpen" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50"
                @click.self="close">
                <Transition enter-active-class="transition duration-300 ease-out" enter-from-class="scale-95 opacity-0"
                    enter-to-class="scale-100 opacity-100" leave-active-class="transition duration-200 ease-in"
                    leave-from-class="scale-100 opacity-100" leave-to-class="scale-95 opacity-0">
                    <div class="w-full max-w-2xl max-h-screen overflow-y-auto rounded-xl bg-white shadow-2xl"
                        @click.stop>
                        <div class="p-6">
                            <!-- Upload Form -->
                            <form @submit.prevent="uploadCsv" class="space-y-6">

                                <!-- File Input -->
                                <div class="space-y-2">
                                    <div class="flex items-center gap-2">
                                        <label class="block text-sm font-medium text-gray-800">Upload CSV File</label>
                                        <span class="font-semibold text-md border border-black/20 p-2 rounded-full">#{{
                                            props.userName
                                            }}</span>
                                    </div>

                                    <div class="flex items-center justify-center w-full">
                                        <label class="flex flex-col items-center justify-center w-full p-6 border-2 border-dashed rounded-xl cursor-pointer 
                       bg-white hover:bg-gray-50 transition
                       border-gray-300 hover:border-blue-500">

                                            <div
                                                class="flex flex-col items-center justify-center text-center pointer-events-none">
                                                <svg xmlns="http://www.w3.org/2000/svg"
                                                    class="w-10 h-10 text-gray-500 mb-2" fill="none" viewBox="0 0 24 24"
                                                    stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        stroke-width="2"
                                                        d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6H16a4 4 0 010 8h-1" />
                                                    <path stroke-linecap="round" stroke-linejoin="round"
                                                        stroke-width="2" d="M12 12v9m0 0l-3-3m3 3l3-3" />
                                                </svg>

                                                <p class="text-sm text-gray-600">
                                                    Click to upload or drag & drop your CSV
                                                </p>
                                                <p class="text-xs text-gray-600 mt-1">Only CSV files are supported.</p>
                                            </div>

                                            <input type="file" accept=".csv,text/csv" @change="onFileChange"
                                                :disabled="uploading" class="hidden" />
                                        </label>
                                    </div>
                                </div>

                                <p v-if="selectedFileName" class="text-sm text-black bg-black/10 p-2 text-center mt-2">
                                    Selected: <span class="font-medium">{{ selectedFileName }}</span>
                                </p>

                                <!-- Buttons -->
                                <div class="flex justify-end gap-3">

                                    <button type="button" @click="close"
                                        class="px-5 py-2.5 rounded-lg font-medium text-gray-700 bg-gray-200 hover:bg-gray-300 transition">
                                        Cancel
                                    </button>

                                    <button type="submit" :disabled="uploading" class="px-6 py-2.5 rounded-lg font-medium text-white primary-bg
                   hover:bg-blue-700 disabled:opacity-50 disabled:cursor-not-allowed 
                   flex items-center gap-2 transition">

                                        <span v-if="uploading" class="flex items-center gap-2">
                                            <svg class="w-4 h-4 animate-spin" viewBox="0 0 24 24">
                                                <circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"
                                                    fill="none" opacity="0.3" />
                                                <path fill="currentColor" d="M4 12a8 8 0 018-8v8z" />
                                            </svg>
                                            Uploading…
                                        </span>

                                        <span v-else>Upload CSV</span>
                                    </button>
                                </div>
                            </form>

                            <!-- Import History -->
                            <div>
                                <h3 class="mb-4 text-lg font-semibold text-gray-800">Import History</h3>

                                <div v-if="imports.length === 0" class="py-8 text-center text-gray-500">
                                    No imports yet.
                                </div>

                                <div v-else class="space-y-3 max-h-96 overflow-y-auto">
                                    <div v-for="item in imports" :key="item.id"
                                        class="flex items-center justify-between p-4 bg-gray-50 rounded-lg hover:bg-gray-100 transition">
                                        <div class="min-w-0 flex-1">
                                            <p class="font-medium text-gray-900 truncate">{{ item.name }}</p>
                                            <p class="text-sm text-gray-500">
                                                {{ formatDate(item.created_at) }}
                                                <span class="mx-2">•</span>
                                                <span class="capitalize">{{ item.status }}</span>
                                            </p>
                                        </div>

                                        <button @click="downloadCsv(item.id)"
                                            class="ml-4 text-sm font-medium text-blue-600 hover:text-blue-800 hover:underline transition">
                                            Download
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </Transition>
            </div>
        </Transition>
    </Teleport>
</template>

<script setup>
import { ref, watch, onMounted } from 'vue'
import axios from 'axios'

// ——— State ———
const props = defineProps({
    isOpen: { type: Boolean, default: false },
    userId: { type: [Number, String], default: null },
    userName: { type: String, default: '' }
})

const emit = defineEmits(['update:isOpen'])

const isOpen = ref(props.isOpen)
const uploading = ref(false)
const imports = ref([])
const adminToken = ref('') // ← will hold the Bearer token
const selectedFileName = ref('')

const form = ref({
    name: '',
    file: null
})

// ——— Axios instance with auth interceptor ———
const api = axios.create({
    baseURL: '/', // Laravel base URL
    withCredentials: true // Important for Sanctum cookies
})

// Automatically add Bearer token if we have one
api.interceptors.request.use(config => {
    if (adminToken.value) {
        config.headers.Authorization = `Bearer ${adminToken.value}`
    }
    return config
})

// ——— Modal lifecycle ———
const close = () => {
    emit('update:isOpen', false)
    form.value = { name: '', file: null }
}

// When modal opens → get token + load history
watch(
    () => props.isOpen,
    async (newVal) => {
        isOpen.value = newVal
        if (newVal) {
            // await fetchAdminToken()   // ← Get token first
            await loadHistory()
        }
    },
    { immediate: true }
)

// ——— File handling ———
const onFileChange = (e) => {
    const file = e.target.files?.[0]
    if (file) {
        if (!file.name.toLowerCase().endsWith('.csv')) {
            alert('Please select a valid CSV file.')
            e.target.value = '' // clear input
            selectedFileName.value = ''
            form.value.file = null
            return
        }

        form.value.file = file
        selectedFileName.value = file.name
    } else {
        selectedFileName.value = ''
        form.value.file = null
    }
}

// ——— Upload CSV using authenticated api instance ———
const uploadCsv = async () => {
    if (!form.value.file) return

    uploading.value = true

    const formData = new FormData()
    formData.append('csv_file', form.value.file)

    // Only append user_id if it's available
    if (props.userId) {
        formData.append('user_id', props.userId)
    }

    try {
        const { data } = await axios.post(route("admin.csv.import"), formData);
        console.log("object" + data);

        // await loadHistory()
    } catch (error) {
        const msg = error.response?.data?.message || error.message || 'Upload failed'
        alert('Error: ' + msg)
    } finally {
        uploading.value = false
    }
}

// ——— Load import history ———
const loadHistory = async () => {
    try {
        const { payload } = await axios.get(route("admin.csv.history"));
        console.log('Import history:', payload);
        // imports.value = history.data.payload || []
    } catch (error) {
        console.error('Failed to load import history:', error)
        imports.value = []
    }
}

// ——— Download CSV ———
// const downloadCsv = async (importId) => {
//     try {
//         const { data } = await api.get(route('csv.download', importId), {
//             responseType: 'blob'
//         })

//         const url = URL.createObjectURL(new Blob([data]))
//         const link = document.createElement('a')
//         link.href = url
//         link.download = `import-${importId}.csv`
//         document.body.appendChild(link)
//         link.click()
//         document.body.removeChild(link)
//         URL.revokeObjectURL(url)
//     } catch (err) {
//         alert('Failed to download file')
//     }
// }

// ——— Helpers ———
const formatDate = (dateString) => {
    return new Date(dateString).toLocaleDateString(undefined, {
        year: 'numeric',
        month: 'short',
        day: 'numeric',
        hour: '2-digit',
        minute: '2-digit'
    })
}
</script>

<style scoped>
/* Optional: better scrollbars */
.max-h-96::-webkit-scrollbar {
    width: 6px;
}

.max-h-96::-webkit-scrollbar-thumb {
    background-color: rgba(0, 0, 0, 0.2);
    border-radius: 3px;
}
</style>