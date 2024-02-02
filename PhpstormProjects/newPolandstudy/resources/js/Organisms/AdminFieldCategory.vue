<template>
    <div v-show="title === selectedTitle"
         class="md:p-6 md:px-8 p-4 border bg-white xl:rounded-tr-lg rounded-b-lg shadow">
        <form class="field-category-form"> <!--@submit.prevent="submitForm"-->
            <div class="flex justify-between  mb-5 items-center">
                <h3 class="mx-2 text-lg font-bold">{{ title }} fields</h3>
                <Button
                    v-if="hasChanges"
                    :icon="'save'"
                    :type="'primary'"
                    @click="submitForm"
                >Save
                </Button>
            </div>
            <draggable
                v-if="content.fields.length"
                :component-data="{
                      tag: 'AdminField',
                      type: 'transition-group',
                      name: !drag ? 'slide' : null,
                      pull: 'clone',
                    }"
                :group="'fields_' + content.field_category_id"
                :list="content.fields"
                class="fields-container flex flex-wrap"
                item-key="field_id"
                v-bind="dragOptions"
                @change="reorderFields"
                @end="drag=false"
                @start="drag=true"
            >
                <template #item="{ element }">
                    <AdminField
                        :catId="element.field_category_id"
                        :custom_title="element.custom_title ?? ''"
                        :field_id="element.field_id"
                        :is_read_only="element.is_read_only"
                        :is_required="element.is_required === 1"
                        :title="element.title ?? element.field_name"
                        @onIsActiveChange="updateFieldCategoryId"
                        @onIsReadOnlyChange="updateIsReadOnlyValue"
                        @onIsRequiredChange="updateIsRequiredValue"
                    />
                </template>
            </draggable>
            <h3 v-else class="text-gray-400 mb-2">
                No fields added to this category.
            </h3>
            <hr class="mb-3"/>
            <AddNewField :catId="content.field_category_id" :order="highestOrder + 1"/>
        </form>
    </div>
</template>

<script setup>
import {computed, inject, provide, ref, watchEffect} from 'vue';
import AddNewField from '@/Molecules/AddNewField.vue';
import draggable from 'vuedraggable';
import AdminField from '@/Molecules/AdminField.vue';
import {useForm} from '@inertiajs/vue3';
import toast from '@/Stores/toast';
import Button from '@/Atoms/Button.vue';

const props = defineProps({
    title: {
        type: String,
    },
    content: {
        type: Object,
    },
});

// onMounted(() => {
//     console.log(props.content);
// });

const form = useForm({
    fieldsOrders: props.content.fields,
});

const hasChanges = ref(false);
const drag = ref(false);
const originalContent = ref(JSON.parse(JSON.stringify(props.content.fields)));
const selectedTitle = inject('selectedTitle');

const makeChanges = computed(function() {
    return drag.value && JSON.stringify(props.content.fields) !== JSON.stringify(originalContent.value);
});

watchEffect(() => {
    if (makeChanges.value) {
        hasChanges.value = true;
    }
});

const dragOptions = computed(() => {
    return {
        animation: 400,
        disabled: false,
        ghostClass: 'ghost',
    };
});

function updateFieldsOrders(field_id) {
    const fieldToAdd = props.content.fields.find(field => field.field_id === field_id);

    if (fieldToAdd) {
        form.fieldsOrders.push(fieldToAdd);
    } else {
        addToast({
            message: 'We received a field that doesn\'t exist in this category.',
            type: 'danger',
        });
    }
}

provide('fieldsOrders', updateFieldsOrders);

const reorderFields = () => {
    let reduceByInactive = 1;
    props.content.fields.forEach((field, index) => {
        // Update the order property for each field in **form.fieldsOrders** (not in props!) that's active (field_category_id !== 0)
        const orderItem = form.fieldsOrders.find(item => item.field_id === field.field_id);
        if (orderItem) {
            if (!orderItem.field_category_id) {
                reduceByInactive--;
                orderItem.order = null;
            } else {
                orderItem.order = index + reduceByInactive;
            }
        } else {
            addToast({
                message: 'We received a field that doesn\'t exist in this category.',
                type: 'danger',
            });
        }
    });
};

const updateIsRequiredValue = (event) => {
    const indexToUpdate = form.fieldsOrders.findIndex(field => field.field_id === event.field_id);

    // Update the existing object with the new is_required value
    if (indexToUpdate !== -1) {
        form.fieldsOrders[indexToUpdate].is_required = event.is_required;
        hasChanges.value = true;
    } else {
        addToast({
            message: 'You\'re trying to set a required field that doesn\'t exist.',
            type: 'danger',
        });
    }
};
const updateIsReadOnlyValue = (event) => {
    const indexToUpdate = form.fieldsOrders.findIndex(field => field.field_id === event.field_id);

    // Update the existing object with the new is_required value
    if (indexToUpdate !== -1) {
        form.fieldsOrders[indexToUpdate].is_read_only = event.is_read_only;
        hasChanges.value = true;
    } else {
        addToast({
            message: 'You\'re trying to set a read-only field that doesn\'t exist.',
            type: 'danger',
        });
    }
};

const updateFieldCategoryId = (event) => {
    const indexToUpdate = form.fieldsOrders.findIndex(field => field.field_id === event.field_id);

    if (indexToUpdate !== -1) {
        if (!event.is_active) {
            form.fieldsOrders[indexToUpdate].field_category_id = null;
            reorderFields();
            hasChanges.value = true;
        } else {
            form.fieldsOrders[indexToUpdate].field_category_id = props.content.field_category_id;
            reorderFields();
            hasChanges.value = true;
        }
    } else {
        addToast({
            message: 'You\'re trying to change the active setting for a field that does not exist.',
            type: 'danger',
        });
    }
};

const highestOrder = computed(() => {
    const orders = form.fieldsOrders.filter(field => field.field_category_id !== null).map(field => field.order);
    return Math.max(...orders, 0);
});

const submitForm = () => {
    try {
        form.post('/admin/fields-modify', {preserveScroll: true});
        form.fieldsOrders = form.fieldsOrders.filter(orderItem => orderItem.field_category_id !== null);
        hasChanges.value = false;
    } catch {
        addToast({
            message: 'Submitting your changes failed.',
            type: 'danger',
        });
    }
};

const addToast = (obj) => {
    toast.add(obj);
};
</script>

<style scoped>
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
