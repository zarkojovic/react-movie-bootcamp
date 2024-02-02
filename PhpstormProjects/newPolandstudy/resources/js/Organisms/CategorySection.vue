<script setup>

import toast from '@/Stores/toast.js';
import Button from '@/Atoms/Button.vue';
import {provide, ref} from 'vue';
import DisplayInfo from '@/Atoms/DisplayInfo.vue';
import {useForm, usePage} from '@inertiajs/vue3';
import FieldsForm from '@/Molecules/FieldsForm.vue';

const display = ref(true);

const props = defineProps({
    categoryInfo: {
        type: Object,
    },
    userId: {
        type: Number,
        default: null,
    },
    isCompanyPage: {
        type: Boolean,
        default: false,
    },
});

const categoryFieldForm = ref(null);

const formItems = ref({
    formItems: {},
    user_id: null,
    field_category_id: props.categoryInfo.field_category_id,
    categoryName: props.categoryInfo.category_name,
});

const form = useForm(formItems.value);

provide('formItems', formItems);
const page = usePage();

// Variable to store the timer ID
const timer = ref(null);

// Form for updating the category fields to Bitrix CRM
const bitrixForm = useForm({
    userId: null,
});

// Function with a delayed execution
const syncFields = (isCompany = false, userId = null) => {
    // Clear the previous timer if it exists
    if (timer.value) {
        clearTimeout(timer.value);
    }
    // Set the timer
    var seconds = 10;
    timer.value = setTimeout(() => {
        if (isCompany) {
            bitrixForm.post('/company/syncFields', {
                preserveScroll: true,
            });
        } else {
            if (userId !== null) {

                bitrixForm.userId = userId;
            } else {
                bitrixForm.userId = page.props.auth.user.id;
            }
            bitrixForm.post('/user/sync-deal-fields', {
                preserveScroll: true,
            });
        }
        // Clear the timer after execution if needed
        clearTimeout(timer.value);
    }, seconds * 1000);
};
const submitForm = () => {

    // Copy formItems value to form.dataValues

    form.dataValues = formItems.value;
    // Get the keys of formItems
    const keys = Object.keys(formItems.value.formItems);

    // Check if there are no changes
    if (keys.length === 0) {
        display.value = !display.value;
        // Display a warning toast if no changes are made
        toast.add({
            message: 'No changes made.',
            type: 'warning',
        });
        return;
    }

    // Create an array to store updated fields
    var arrayOfUpdateFields = [];

    // Iterate through the keys
    keys.forEach(el => {
        // Set the field_name property in each formItem
        formItems.value.formItems[el].field_name = el;
        // Push the formItem to the array
        arrayOfUpdateFields.push(formItems.value.formItems[el]);
    });

    // Update the form with the array of updated fields
    // if (props.userId !== null) {
    //     arrayOfUpdateFields['userId'] = props.userId;
    // }
    form.formItems = arrayOfUpdateFields;
    if (props.userId !== null) {
        form.user_id = props.userId;
    }
    // Send a POST request to update user fields
    form.post('/userFieldsUpdate', {
        onSuccess: () => {
            // Update the display value
            display.value = !display.value;

            // Display a success toast
            // toast.add({
            //     message: props.categoryInfo.category_name + ' category is updated!',
            //     type: 'success',
            // });

            // Reset formItems after successful update
            formItems.value = {formItems: {}};

            // Check if there are unsaved changes on the page and trigger the delayed function
            if (page.props.auth.user.unsaved_changes) {
                syncFields();
            } else if (props.userId) {
                syncFields(false, props.userId);
            } else if (page.props.auth.user_role === 'company') {
                syncFields(true);
            }
        },
        preserveScroll: true,
    });
};

</script>

<template>
    <div :class="props.isCompanyPage ? 'rounded-tl-none' :''" class="bg-white rounded-3xl shadow-md mb-6">
        <div class="p-6">
            <div class="flex justify-between items-center">
                <div class="font-bold text-neutral-800 text-md sm:text-md md:text-lg mb-2">
                    {{ props.categoryInfo.category_name }}
                </div>
                <div v-if="!props.categoryInfo.read_only">
                    <div v-if="display" class="flex">
                        <Button
                            icon-name="edit"
                            @click="display = !display"
                        >
                            <span class="pr-1">Edit</span>
                        </Button>
                    </div>

                    <div v-else>
                        <Button
                            :disabled="form.processing"
                            class="me-2"
                            icon-name="save"
                            type="success"
                            @click="submitForm"
                        >
                            Save
                        </Button>
                        <Button
                            :disabled="form.processing"
                            icon-name="close"
                            type="danger"
                            @click="display = !display"
                        >
                            Cancel
                        </Button>
                    </div>
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mt-3">
                <div class="grid col-span-3  grid-cols-1 lg:col-span-2 sm:grid-cols-2 gap-4">
                    <DisplayInfo
                        v-for="(field,key) in props.categoryInfo.fields"
                        v-if="display"
                        :key="key"
                        :field-info="field"
                    />
                    <FieldsForm v-else :items="props.categoryInfo.fields"/>
                </div>
                <!-- Third Column (Empty on smaller screens) -->
                <div class="col-span-1 md:col-span-0">
                    <!-- Empty column content -->
                </div>
            </div>

        </div>
    </div>

</template>

<style scoped>

</style>
