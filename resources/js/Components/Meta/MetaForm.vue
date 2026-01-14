<!-- MetaForm.vue -->
<template>
    <form class="meta-form" @submit.prevent="onSubmit">
        <div class="row">
            <label>Title</label>
            <input v-model="local.title" type="text" placeholder="Page title" />
        </div>


        <div class="row">
            <label>Keywords (comma separated)</label>
            <input v-model="local.keywords" type="text" placeholder="e.g. vue,meta,seo" />
        </div>


        <div class="row">
            <label>Description</label>
            <textarea v-model="local.description" rows="4" placeholder="Short description"></textarea>
        </div>


        <div class="row">
            <label>Image URL</label>
            <input v-model="local.image" type="url" placeholder="https://.../og-image.png" />
        </div>


        <div class="actions">
            <button type="submit">Save Meta</button>
            <button type="button" @click="$emit('cancel')">Cancel</button>
        </div>


        <div class="preview">
            <h4>Preview</h4>
            <MetaDisplay :meta="local" />
        </div>
    </form>
</template>


<script setup>
import { reactive, watch, toRefs } from 'vue'
import MetaDisplay from './MetaDisplay.vue'


const props = defineProps({
    initial: {
        type: Object,
        default: () => ({ title: '', keywords: '', description: '', image: '' })
    }
})
const emit = defineEmits(['save', 'cancel'])


// local reactive copy so form edits don't mutate parent until save
const local = reactive({
    title: props.initial.title || '',
    keywords: Array.isArray(props.initial.keywords) ? props.initial.keywords.join(', ') : (props.initial.keywords || ''),
    description: props.initial.description || '',
    image: props.initial.image || ''
})


function normalizeKeywords(raw) {
    if (!raw) return []
    return raw.split(',').map(s => s.trim()).filter(Boolean)
}


function validate() {
    // simple validation: title required
    return local.title.trim().length > 0
}


function onSubmit() {
    if (!validate()) {
        alert('Title is required')
        return
    }


    emit('save', {
        title: local.title.trim(),
        keywords: normalizeKeywords(local.keywords),
        description: local.description.trim(),
        image: local.image.trim() || null
    })
}
</script>


<style scoped>
.meta-form {
    max-width: 720px;
    padding: 12px;
    border-radius: 8px;
    background: #fafafa
}

.row {
    margin-bottom: 10px;
    display: flex;
    flex-direction: column
}

.row label {
    font-weight: 600;
    margin-bottom: 6px
}

.row input,
.row textarea {
    padding: 8px;
    border-radius: 6px;
    border: 1px solid #ddd
}
</style>