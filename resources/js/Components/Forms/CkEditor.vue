<template>
    <div>
        <ckeditor :editor="editor" v-model="editorData" :config="editorConfig" v-bind="$attrs"></ckeditor>
        <div class="text-gray-500 text-sm mt-1">
            {{ charCount }} Characters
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
    ImageUpload,
    Image,
    ImageCaption,
    ImageResize,
    ImageStyle,
    ImageToolbar,
    ListProperties,
    Table,
    TableToolbar,
    TableCaption,
    TableColumnResize,
    Heading,
    MediaEmbed,
    BlockQuote,
    Alignment,
    SimpleUploadAdapter, PictureEditing,
    WordCount,
    Font,
    SourceEditing,
    HtmlEmbed,
} from "ckeditor5";
import { Ckeditor } from '@ckeditor/ckeditor5-vue';

import 'ckeditor5/ckeditor5.css';


export default {
    components: {
        ckeditor: Ckeditor,
    },
    data() {
        return {
            editor: ClassicEditor,
            charCount: 0,
            editorData: "",
            editorConfig: {
                plugins: [
                    Essentials,
                    Italic,
                    Link,
                    Paragraph,
                    ImageUpload,
                    Image,
                    ImageToolbar,
                    ImageCaption,
                    ImageStyle,
                    ImageResize,
                    PictureEditing,
                    ListProperties,
                    Table,
                    TableToolbar,
                    Bold,
                    TableColumnResize,
                    TableCaption,
                    Heading,
                    MediaEmbed,
                    BlockQuote,
                    Alignment,
                    SourceEditing,
                    HtmlEmbed,
                    Font,
                    WordCount
                ],
                extraPlugins: [SimpleUploadAdapter],
                simpleUpload: {
                    uploadUrl: route("upload.ckeditor.image"),
                    withCredentials: true,
                },
                wordCount: {
                    onUpdate: (stats) => {
                        this.charCount = stats.characters; // Update character count
                    },
                },

                toolbar: [
                    "heading",
                    "|",
                    "bold",
                    "italic",
                    "|",
                    "link",
                    'fontColor',
                    "insertImage",
                    "mediaEmbed",
                    "insertTable",
                    "|",
                    "alignment",
                    "bulletedList",
                    "numberedList",
                    "blockQuote",
                    "|",
                    "undo",
                    "redo",
                    'sourceEditing',
                    'htmlEmbed',
                ],
                heading: {
                    options: [
                        { model: 'paragraph', title: 'Paragraph', class: 'ck-heading_paragraph' },
                        { model: 'heading1', view: 'h1', title: 'Heading 1', class: 'ck-heading_heading1' },
                        { model: 'heading2', view: 'h2', title: 'Heading 2', class: 'ck-heading_heading2' },
                        { model: 'heading3', view: 'h3', title: 'Heading 3', class: 'ck-heading_heading3' },
                        { model: 'heading4', view: 'h4', title: 'Heading 4', class: 'ck-heading_heading4' },
                        { model: 'heading5', view: 'h5', title: 'Heading 5', class: 'ck-heading_heading5' },
                        { model: 'heading6', view: 'h6', title: 'Heading 6', class: 'ck-heading_heading6' }
                    ]
                },
                list: {
                    properties: {
                        styles: true,
                        startIndex: true,
                        reversed: true,
                    },
                },
                table: {
                    contentToolbar: [
                        "tableColumn",
                        "tableRow",
                        "mergeTableCells",
                        "toggleTableCaption",
                    ],
                },
                image: {
                    insert: {
                        type: "auto",
                    },
                    toolbar: [
                        'imageStyle:inline',
                        'imageStyle:block',
                        'imageStyle:side',
                        "|",
                        "toggleImageCaption",
                        "imageTextAlternative",
                    ],
                },
            },
        };
    },
};
</script>
