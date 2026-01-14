<template>
    <div class="editor-container">
        <ckeditor :editor="editor" v-model="editorData" @change="" :config="editorConfig" @ready="onReady"
            v-bind="$attrs"></ckeditor>
        <div class="char-count" :class="{ 'text-red-500': charCount > characterLimit }">
            {{ charCount }}/{{ characterLimit }} characters
        </div>
    </div>
</template>

<script>
import {
    ClassicEditor,
    Essentials,
    Bold,
    Italic,
    Link,
    Paragraph,
    ListProperties,
    Table,
    TableToolbar,
    TableCaption,
    TableColumnResize,
    Heading,
    BlockQuote,
    Alignment,
    WordCount
} from "ckeditor5";
import CKEditor from "@ckeditor/ckeditor5-vue";
import 'ckeditor5/ckeditor5.css';

export default {
    name: 'RichTextEditor',
    components: {
        ckeditor: CKEditor.component
    },
    props: {
        characterLimit: {
            type: Number,
            default: 400
        }
    },
    data() {
        return {
            editor: ClassicEditor,
            editorData: '',
            charCount: 0,
            editorConfig: {
                plugins: [
                    Essentials,
                    Bold,
                    Italic,
                    Link,
                    Paragraph,
                    ListProperties,
                    Table,
                    TableToolbar,
                    TableCaption,
                    TableColumnResize,
                    Heading,
                    BlockQuote,
                    Alignment,
                    WordCount
                ],
                toolbar: {
                    items: [
                        "heading",
                        "|",
                        "bold",
                        "italic",
                        "|",
                        "link",
                        "insertTable",
                        "|",
                        "alignment",
                        "bulletedList",
                        "numberedList",
                        "blockQuote",
                        "|",
                        "undo",
                        "redo",
                    ]
                },
                wordCount: {
                    onUpdate: stats => {
                        this.charCount = stats.characters;
                    }
                },
                list: {
                    properties: {
                        styles: true,
                        startIndex: true,
                        reversed: true
                    }
                },
                table: {
                    contentToolbar: [
                        'tableColumn',
                        'tableRow',
                        'mergeTableCells',
                        'toggleTableCaption'
                    ]
                }
            }
        };
    },
    methods: {
        onReady(editor) {
            editor.editing.view.change(writer => {
                writer.setStyle(
                    'min-height',
                    '200px',
                    editor.editing.view.document.getRoot()
                );
            });

            editor.model.document.on('change:data', () => {
                if (this.charCount > this.characterLimit) {
                    const truncatedText = plainText.substring(0, this.characterLimit);
                    editor.setData(`<p>${truncatedText}</p>`);
                }
            });
        }
    }
};
</script>

<style scoped>
.editor-container {
    position: relative;
    margin-bottom: 2rem;
}

.char-count {
    margin-top: 0.5rem;
    font-size: 0.875rem;
    color: #666;
    text-align: right;
}

:deep(.ck-editor__editable) {
    min-height: 200px;
}
</style>