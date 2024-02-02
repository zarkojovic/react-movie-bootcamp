<template>
    <div :class="!is_active ? 'bg-gray-100' : ''"
         :field-id="'field_'+field_id"
         class="border mb-3 md:me-4 p-3 hover:cursor-grab active:cursor-grabbing sortable-item rounded-xl md:w-5/12 w-full">
        <div class="flex justify-between relative">
            <span :class="is_required ? 'text-orange-500' : '', !is_active ? 'line-through' : ''"
                  class="hover:cursor-grab active:cursor-grabbing select-none"> <!--:for="'field_check_'+field_id"-->
                {{ title }}
                <span v-if="props.custom_title" class="text-sm text-gray-400 italic">
                    / {{ props.custom_title }}
                </span>
                <span v-if="props.is_read_only" class="text-sm text-gray-400 italic">
                    <Icon class="inline ms-2" icon="tabler:edit-off" inline/>
                </span>

            </span>
            <div class="mb-field-settings-icon">
                <IconAdjustments :id="'icon_'+field_id" :data-field-name="title"
                                 class="cursor-pointer font-light select-none" @click="openModal = true"/>
            </div>
            <Modal v-if="openModal" @close="openModal=false">
                <template v-slot:modalTitle>Field "{{ title }}" configurations</template>
                <template v-slot:modalContent>
                    <div class="flex flex-col justify-center items-center">

                        <div class="">
                            <p class="mb-3">
                                Personalize the field by incorporating custom details and include a uniquely tailored
                                title.</p>
                            <div :id="'field_check_'+field_id" class="checkboxes">
                                <label :for="'active_'+field_id" class="flex items-center mb-1">
                                    <input :id="'active_'+field_id"
                                           v-model="is_active"
                                           :value="field_id"
                                           class="rounded dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-orange-500 focus:ring-0 focus:ring-offset-0 transition ease-in-out"
                                           name="fields[]"
                                           type="checkbox"/>
                                    <span class="ml-2">Active</span>
                                </label>
                                <label :for="'required_'+field_id"
                                       class="flex items-center mb-1">
                                    <input :id="'required_'+field_id"
                                           v-model="is_required"
                                           :disabled="!is_active"
                                           :value="field_id"
                                           class="rounded dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-orange-500 focus:ring-0 focus:ring-offset-0 transition ease-in-out"
                                           name="requiredFields[]"
                                           type="checkbox"/>
                                    <span :class="!is_active ? 'text-gray-200':''" class="ml-2">Required</span>
                                </label>
                                <label :for="'read_only_'+field_id"
                                       class="flex items-center">
                                    <input :id="'read_only_'+field_id"
                                           v-model="is_read_only"
                                           :value="field_id"
                                           class="rounded dark:bg-gray-900 border-gray-300 dark:border-gray-700 text-orange-500 focus:ring-0 focus:ring-offset-0 transition ease-in-out"
                                           name="requiredFields[]"
                                           type="checkbox"/>
                                    <span class="ml-2">Read Only</span>
                                </label>
                            </div>
                            <div class="flex  flex-col w-full mt-3">
                                <GenericInput v-model="customTitle"
                                              label="Custom Field Title"
                                              placeholder="Enter Custom Field Title"
                                              type="text"
                                              width-class="w-full"
                                />
                                <Button
                                    v-if="isCustomTitleChanged"
                                    class=" ms-3"
                                    @click="updateCustomTitle">Save
                                </Button>
                            </div>
                        </div>
                    </div>
                </template>
                <template v-slot:modalFooter>
                    <Button :type="'muted'" @click="openModal=false">Close</Button>
                </template>
            </Modal>
        </div>
    </div>
</template>
<script setup>
import {computed, defineEmits, defineProps, ref, watch} from 'vue';
import {IconAdjustments} from '@tabler/icons-vue';
import Modal from '@/Molecules/Modal.vue';
import Button from '@/Atoms/Button.vue';
import GenericInput from '@/Atoms/GenericInput.vue';
import toast from '@/Stores/toast.js';
import {useForm} from '@inertiajs/vue3';
import {Icon} from '@iconify/vue';

const props = defineProps({
    field_id: Number,
    title: String,
    custom_title: String,
    is_required: Boolean,
    catId: Number,
    is_read_only: Number,
});

const customTitle = ref(props.custom_title);
const openModal = ref(false);
const is_required = ref(props.is_required);
const is_read_only = ref(!!props.is_read_only);
const is_active = ref(!!props.catId);
const emit = defineEmits();

const formForCustomTitleUpdate = useForm({
    customTitle: customTitle.value,
    field_id: props.field_id,
});

const updateCustomTitle = () => {
    if (isCustomTitleChanged.value) {
        formForCustomTitleUpdate.customTitle = customTitle.value;
        formForCustomTitleUpdate.post('/admin/updateCustomTitle', {
            onSuccess: () => {
                toast.add({
                    message: 'Custom title updated!',
                    type: 'success',
                });
                openModal.value = false;
            },
            preserveScroll: true,
        });
    }
};

const isCustomTitleChanged = computed(() => {
    return customTitle.value !== props.custom_title;
});

watch(is_required, (newValue) => {
    emit('onIsRequiredChange', {field_id: props.field_id, is_required: newValue});
});

watch(is_read_only, (newValue) => {
    emit('onIsReadOnlyChange', {field_id: props.field_id, is_read_only: newValue});
});

watch(is_active, (newValue) => {
    if (!newValue) {
        // If the field is made inactive, uncheck the "Required" checkbox
        is_required.value = false;
    }
    emit('onIsActiveChange', {field_id: props.field_id, is_active: newValue});
});


</script>
