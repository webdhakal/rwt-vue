<script setup>
import Editor from "@tinymce/tinymce-vue";

defineProps({
    modelValue: {
        type: String,
        required: true,
    },
    error: String,
});

defineEmits(["update:modelValue"]);
</script>

<template>
    <Editor
        @input="$emit('update:modelValue', modelValue)"
        v-bind="modelValue"
        api-key="no-api-key"
        :init="{
            height: 500,
            menubar: false,
            plugins: [
                'a11ychecker',
                'advlist',
                'advtable',
                'autolink',
                'checklist',
                'export',
                'lists',
                'link',
                'image',
                'charmap',
                'preview',
                'anchor',
                'searchreplace',
                'visualblocks',
                'powerpaste',
                'fullscreen',
                'formatpainter',
                'insertdatetime',
                'media',
                'table',
                'wordcount',
            ],
            toolbar:
                'undo redo | casechange blocks | bold italic | \
                  alignleft aligncenter alignright alignjustify | image | \
                  bullist numlst checklist outdent indent | removeformat | a11ycheck code table help',
        }"
    />
    <div v-if="error" class="form-error mt-1 text-red-600">{{ error }}</div>
</template>
