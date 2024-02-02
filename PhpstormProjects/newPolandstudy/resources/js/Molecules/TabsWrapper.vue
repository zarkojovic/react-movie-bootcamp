<script setup>
import {capitalize, defineProps, provide, ref} from 'vue';

// props
const props = defineProps({
    tabs: {
        type: Array,
    },
});

// refs
const tabTitles = ref(props.tabs.map((tab) => tab.title));
const selectedTitle = ref(tabTitles.value[0]);

// provide
provide('selectedTitle', selectedTitle);

</script>

<template>
    <div class="tabs w-full">
        <ul class="tabs_header list-none flex justify-start items-center w-fit max-w-full">
            <li
                v-for="(title) in tabTitles"
                :key="title"
                :class="selectedTitle === title ? 'text-white bg-orange-600' : 'bg-white'"
                class="py-2 px-5 cursor-pointer rounded-t-lg border border-gray-200 border-b-0 text-lg transition duration-200 ease-in-out"
                @click="selectedTitle = title">
                {{ capitalize(title) }}
            </li>
        </ul>

        <slot name="tab"/>
    </div>
</template>

<style>
.tabs_header {
    overflow-x: scroll;
    white-space: nowrap;
    scrollbar-width: thin;
}
.tabs_header::-webkit-scrollbar {
    height: 0; /* Specify scrollbar width for Webkit browsers (Chrome, Safari, etc.) */
}
.tabs_header li {
    margin-right: 1px;
}
</style>
