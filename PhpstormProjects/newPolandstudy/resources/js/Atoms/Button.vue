<script setup>
import {computed, defineEmits, defineProps} from 'vue';
import {Icon} from '@iconify/vue';

const props = defineProps({
    type: {
        type: String,
        default: 'primary',
    },
    outline: {
        type: Boolean,
        default: false,
    },
    size: {
        type: String,
        default: 'medium',
    },
    iconName: {
        type: String,
        default: null,
    },
    width: {
        type: Number,
        default: 0,
    },
    disabled: {
        type: Boolean,
        default: false,
    },
    isLoading: {
        type: Boolean,
        default: false,
    },
    margin: {
        type: String,
        default: 'ms-1',
    },
});

// Define emits for custom events
const emits = defineEmits(['click']);

const btnStyleClass = computed(() => {
    switch (props.outline) {
        case false:
            switch
                (props.type) {
                case 'primary':
                    return 'justify-around px-5 rounded-r-2xl rounded-b-2xl rounded-edit bg-orange-500 text-white hover:bg-orange-700 focus:bg-orange-700 focus:ring-orange-300';
                case 'danger':
                    return 'inline-flex px-3 rounded-2xl bg-red-500 text-white hover:bg-red-700  focus:bg-red-700 focus:ring-red-300';
                case 'success':
                    return 'inline-flex px-3 rounded-2xl bg-green-500 text-white hover:bg-green-700  focus:bg-green-700 focus:ring-green-300';
                case 'info':
                    return 'inline-flex px-3 rounded-2xl bg-blue-500 text-white hover:bg-blue-700  focus:bg-blue-700 focus:ring-blue-300';
                case 'warning':
                    return 'inline-flex px-3 rounded-2xl bg-yellow-500 text-white hover:bg-yellow-700  focus:bg-yellow-700 focus:ring-yellow-300';
                case 'muted':
                    return 'inline-flex px-3 rounded-2xl bg-gray-500 text-white hover:bg-gray-700 focus:bg-gray-700 focus:ring-gray-300';
                default :
                    return 'bg-orange-500 text-white hover:bg-orange-700 focus:bg-orange-700 focus:ring-orange-300';
            }
            break;
        case true:
            switch (props.type) {
                case 'primary':
                    return ' border-orange-500 rounded-2xl px-3 text-orange-500 hover:bg-orange-500 hover:text-white focus:ring-orange-300 border';
                case 'danger':
                    return 'border border-red-500 rounded-2xl px-3 text-red-500  hover:bg-red-500 hover:text-white focus:ring-red-300';
                case 'success':
                    return 'border border-green-500 rounded-2xl px-3 text-green-500 hover:bg-green-500 hover:text-white focus:ring-green-300';
                case 'info':
                    return 'border border-blue-500 rounded-2xl px-3 text-blue-500 hover:bg-blue-500 hover:text-white focus:ring-blue-300';
                case 'warning':
                    return 'border border-yellow-500 rounded-2xl px-3 text-yellow-500 hover:bg-yellow-500 hover:text-white focus:ring-yellow-300';
                case 'muted':
                    return 'border border-gray-500 rounded-2xl px-3 text-gray-500 hover:bg-gray-500 hover:text-white focus:ring-gray-300';
                default :
                    return 'border border-orange-500 rounded-2xl px-3 text-orange-500 hover:bg-orange-500 hover:text-white focus:ring-orange-300';
            }
            break;
    }

});

const btnWidthClass = computed(() => {
    switch (props.width) {
        case 0:
            return '';
        case 50:
            return 'w-1/2';
        case 32:
            return 'w-32';
        default :
            return 'w-full';
    }
});

const btnIconClass = computed(() => {
    switch (props.iconName) {
        case 'save':
            return 'device-floppy';
        case 'close':
            return 'x';
        case 'edit':
            return 'edit';
        case 'delete':
            return 'trash';
        case 'add':
            return 'plus';
        case 'search':
            return 'search';
        case 'back':
            return 'arrow-back-up';
        default :
            return null;
    }
});

// Handle button click
const handleClick = () => {
    if (!props.disabled || !props.isLoading) {
        emits('click');
    }
};
</script>

<template>
    <button
        :class="[btnStyleClass,btnWidthClass]"
        :disabled="props.disabled || props.isLoading"
        class="items-center py-2 dark:bg-gray-200 border  font-medium text-xs dark:text-gray-800 uppercase tracking-widest dark:hover:bg-white dark:active:bg-gray-300 focus:outline-none focus:ring-2  focus:ring-offset-2 transition ease-in-out duration-150 disabled:opacity-50 disabled:pointer-events-none flex"
        type="button"
        @click="handleClick"
    >
        <span v-if="props.isLoading" class="spinner"></span>
        <span v-else class="flex justify-center items-center">
            <slot/>
            <Icon v-if="btnIconClass" :class="'text-lg ' + props.margin" :icon="'tabler:'+btnIconClass" inline/>
        </span>
    </button>
</template>

<style scoped>
/* Add your button styling here */
</style>




