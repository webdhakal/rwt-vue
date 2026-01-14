<template>
    <ckeditor :editor="editor" v-model="editorData" :config="editorConfig"></ckeditor>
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
    HtmlEmbed,
    HtmlEmbedEditing,
    FontSize,
    FontColor,
} from "ckeditor5";
import CKEditor from "@ckeditor/ckeditor5-vue";
import 'ckeditor5/ckeditor5.css';


export default {
    components: {
        ckeditor: CKEditor.component,
    },
    data() {
        return {
            editor: ClassicEditor,
            editorData: "",
            editorConfig: {
                plugins: [
                    Essentials,
                    Bold,
                    Italic,
                    Link,
                    Paragraph,
                    SimpleUploadAdapter,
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
                    HtmlEmbed,
                    HtmlEmbedEditing,
                    FontColor,
                ],
                simpleUpload: {
                    uploadUrl: route("upload.ckeditor.image"),
                    withCredentials: true,
                },

                toolbar: [
                    "heading",
                    "|",
                    "bold",
                    "italic",
                    "fontColor",
                    "|",
                    "link",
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
                    "htmlEmbed",
                ],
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
