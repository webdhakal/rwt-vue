<script setup>
import Input from "@/Components/Forms/Input.vue";
import { defineProps, ref } from "vue";
import axios from "axios";

defineProps({
    values: {
        type: Array,
        required: true,
    },
    barcodewait: {
        type: Number,
        required: false,
        default: 200,
    },
});

const search = ref(null);
/* For Barcode scan and manual search
 *************************************
 */
const barcode_mode = ref(null);
let scannerTimer = null;
// const barcodewait = 200;

function handleSearch(e) {
    if (barcode_mode.value.checked && e.key !== "Backspace") {
        // process barcode
        clearTimeout(scannerTimer);
        scannerTimer = setTimeout(getOrderDetails, props.barcodewait);
        return;
    }
    if (e.key === "Enter") {
        getOrderDetails();
    }
}

function getOrderDetails() {
    // Do nothing if search input is empty
    if (search.value.value == "") {
        return;
    }

    axios
        .get(route("order.search", search.value.value))
        .then(function (response) {
            if (response.status === 200 && response.data.length !== 0) {
                props.values.push(response.data[0]);
                props.values = props.values.filter((obj, index, self) => {
                    return index === self.findIndex((o) => o.id === obj.id);
                });
            }
            search.value.value = "";
        });
}
</script>

<template>
    <label for="barcode">
        <small> &nbsp;Barcode scan mode </small>
        <input
            v-bind="$attrs"
            type="checkbox"
            id="barcode"
            ref="barcode_mode"
            title="Search by OrderID"
            class="md:w-[510px] py-2s px-4 text-black border border-gray-200 rounded-lg placeholder:text-black/50 focus:border-indigo-500 focus:ring-0 focus:shadow-none;"
        />
    </label>
    <input
        @keyup="handleSearch"
        ref="search"
        id="search"
        type="text"
        placeholder="Enter order id or Scan bar code"
        class="lg:w-510 md:w-[510px] py-2s px-4 text-black border border-gray-200 rounded-lg placeholder:text-black/50 focus:border-indigo-500 focus:ring-0 focus:shadow-none;"
    />
</template>
