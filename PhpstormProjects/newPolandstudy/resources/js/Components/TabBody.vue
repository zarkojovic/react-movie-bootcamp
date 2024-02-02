<template>
    <div class="tab ">
        <div v-show="title === selectedTitle"
             class="tab-content bg-white border border-gray-200 sm:rounded-tr-lg rounded-b-lg w-full shadow p-10 pt-5">
            <form id="tab-form">
                <div class="tab-top mb-5 flex justify-between items-center">
                    <h2 class="inline font-semibold text-lg">{{ capitalize(title) }}'s pages</h2>
                    <Button
                        v-if="hasChanges"
                        :icon="'save'"
                        :type="'primary'"
                        @click="submitForm"
                    >Save
                    </Button>
                </div>
                <draggable
                    :component-data="{
                          tag: 'div',
                          type: 'transition-group',
                          name: !drag ? 'slide' : null,
                          pull: 'clone',
                        }"
                    :list="content"
                    item-key="page_name"
                    v-bind="dragOptions"
                    @change="() => reorderFields(content)"
                    @end="drag=false"
                    @start="drag=true">
                    <template #item="{ element }" class="tab-body ">
                        <div
                            :class="!drag ? 'hover:cursor-grab' : ''"
                            class="'flex items-center p-2 text-gray-900 mb-3 rounded-lg border active:cursor-grabbing select-none">
                            <Icon :icon="'tabler:'+element.icon" class="text-2xl me-2 inline"/>
                            <span>{{ element.page_name }}</span>
                        </div>
                    </template>
                </draggable>
            </form>
        </div>
    </div>
</template>

<script setup>
import {capitalize, computed, inject, ref, watchEffect} from 'vue';
import {Icon} from '@iconify/vue';
import draggable from 'vuedraggable';
import Button from '@/Atoms/Button.vue';
import {useForm} from '@inertiajs/vue3';
import toast from '@/Stores/toast';

// props
const props = defineProps({
    title: {
        type: String,
    },
    content: {
        type: Array,
    },
});

// refs
const drag = ref(false);
const hasChanges = ref(false);
const originalContent = ref(JSON.parse(JSON.stringify(props.content)));

// inertia form
const form = useForm({
    pagesOrders: props.content,
});

// computed
const makeChanges = computed(function() {
    return drag.value && JSON.stringify(props.content) !== JSON.stringify(originalContent.value);
});

const dragOptions = computed(() => {
    return {
        animation: 300,
        disabled: false,
        ghostClass: 'ghost',
    };
});

// inject
const selectedTitle = inject('selectedTitle');

// watchers
watchEffect(() => {
    if (makeChanges.value) {
        hasChanges.value = true;
    }
});

// functions
const submitForm = () => {
    // Handle save logic here
    try {
        form.post('/admin/pages/change-order', {preserveScroll: true});
    } catch {
        addToast({
            message: 'Saving your changes failed.',
            type: 'danger',
        });
    }

    // Reset originalContent and hasChanges after saving values
    originalContent.value = JSON.parse(JSON.stringify(props.content));
    hasChanges.value = false;
};

const reorderFields = (content) => {
    content.forEach((page, index) => {
        // Update the order property for each page in the content array
        const orderItem = form.pagesOrders.find(item => item.id === page.id);
        if (orderItem) {
            orderItem.order = index + 1;
        } else {
            addToast({
                message: 'We received a field that doesn\'t exist in this category.',
                type: 'danger',
            });
        }
    });
};

const addToast = (obj) => {
    toast.add(obj);
};
</script>

<style>
.slide-move {
    transition: transform 0.5s;
}

.no-move {
    transition: transform 0s;
}

.ghost {
    opacity: 0.5;
    background: #efefef;
}
</style>
