<template>
    <div class="meta-card">
        <h3>{{ meta.title || '—' }}</h3>
        <p class="keywords"><strong>Keywords:</strong> {{ meta.keywords && meta.keywords.length ?
            meta.keywords.join(',') : '—' }}</p>
        <p class="description"><strong>Description:</strong> {{ meta.description || '—' }}</p>
        <div v-if="meta.image" class="image-wrap">
            <img :src="meta.image" alt="meta image" />
        </div>
    </div>
</template>


<script setup>
import { watch, onMounted } from 'vue'


const props = defineProps({
    meta: {
        type: Object,
        default: () => ({ title: '', keywords: [], description: '', image: null })
    },
    applyToHead: {
        type: Boolean,
        default: true
    }
})


// Helper to update or create a meta tag in document head
function setMetaTag(name, content, attr = 'name') {
    if (!content && content !== '') return
    const selector = `meta[${attr}="${name}"]`
    let el = document.head.querySelector(selector)
    if (!el) {
        el = document.createElement('meta')
        el.setAttribute(attr, name)
        document.head.appendChild(el)
    }
    el.setAttribute('content', content || '')
}


function applyHead(m) {
    if (!props.applyToHead) return
    if (m.title) document.title = m.title
    setMetaTag('description', m.description || '', 'name')
    setMetaTag('keywords', Array.isArray(m.keywords) ? m.keywords.join(', ') : (m.keywords || ''), 'name')
    setMetaTag('og:title', m.title || '', 'property')
    setMetaTag('og:description', m.description || '', 'property')
    setMetaTag('og:image', m.image || '', 'property')
}


onMounted(() => applyHead(props.meta))


watch(() => props.meta, (newVal) => applyHead(newVal), { deep: true })
</script>


<style scoped>
.meta-card {
    padding: 12px;
    border-radius: 8px;
    background: #fff;
    box-shadow: 0 1px 2px rgba(0, 0, 0, 0.03)
}

.image-wrap img {
    max-width: 100%;
    height: auto;
    border-radius: 6px;
    margin-top: 8px
}

.keywords,
.description {
    margin: 6px 0
}
</style>