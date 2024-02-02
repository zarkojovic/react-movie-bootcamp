<script setup>

import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import {Head, Link, useForm} from '@inertiajs/vue3';
import {onMounted, provide, ref, watch} from 'vue';
import DropdownInput from '@/Atoms/DropdownInput.vue';
import DisplayStage from '@/Atoms/DisplayStage.vue';
import Button from '@/Atoms/Button.vue';

const props = defineProps({
    dealInfo: {
        type: Object,
    },
    stages: {
        type: Array,
    },
});

const formItems = ref({
    formItems: {},
    stage_id: null,
    deal_id: props.dealInfo.id,
});

const form = useForm(formItems.value);

provide('formItems', formItems);

onMounted(() => {
    // console.log(props.dealInfo);
});

const isStageChanged = ref(null);

watch(formItems.value.formItems, function(value, oldValue) {

    if (props.dealInfo.stage_id.toString() === value.dealStage.value) {
        isStageChanged.value = false;
    } else {
        form.stage_id = value.dealStage.value;
        isStageChanged.value = true;
    }
});

const changeDealStage = () => {
    form.post('/admin/applications/change-deal-stage', {
        onSuccess: () => {
            isStageChanged.value = false;
        },

    });
};

</script>


<template>
    <Head title="Edit Application"/>
    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">Application</h2>
        </template>

        <div class="mt-20">
            <div class="mx-auto bg-white rounded-xl shadow-md overflow-hidden">
                <div class="bg-white overflow-hidden dark:bg-gray-800  shadow-sm sm:rounded-lg">
                    <div class="p-6 text-gray-900 dark:text-gray-100">
                        <div class="flex justify-between">
                            <h1 class="text-2xl">Student:
                                <Link :href="route('editUser',{id:props.dealInfo.user_id})"
                                      class="text-orange-500">{{
                                        props.dealInfo.first_name + ' ' + props.dealInfo.last_name
                                    }}
                                </Link>
                            </h1>
                            <Link :href="route('showApplication')">
                                <Button icon-name="back">Go back</Button>
                            </Link>
                        </div>
                        <hr class="my-3">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div class="mb-4">
                                <p class="text-sm font-bold text-gray-600">Status</p>
                                <h3 v-if="props.dealInfo.active" class="text-lg text-green-500">Active</h3>
                                <h3 v-else class="text-lg text-red-500">Inactive</h3>
                            </div>

                            <div class="mb-4">
                                <p class="text-sm font-bold text-gray-600">Stage</p>
                                <h3 class="text-lg mb-2">
                                    <DisplayStage :stage-name="props.dealInfo.stage_name"/>
                                </h3>
                            </div>

                            <div class="mb-4">
                                <p class="text-sm font-bold text-gray-600">Program</p>
                                <h3 class="text-lg">{{ props.dealInfo.program }}</h3>
                            </div>

                            <div class="mb-4">
                                <p class="text-sm font-bold text-gray-600">Degree</p>
                                <h3 class="text-lg">{{ props.dealInfo.degree }}</h3>
                            </div>

                            <div class="mb-4">
                                <p class="text-sm font-bold text-gray-600">Intake</p>
                                <h3 class="text-lg">{{ props.dealInfo.intake }}</h3>
                            </div>

                            <div class="mb-4">
                                <p class="text-sm font-bold text-gray-600">University</p>
                                <h3 class="text-lg">{{ props.dealInfo.university }}</h3>
                            </div>

                            <div class="mb-4">
                                <p class="text-sm font-bold text-gray-600">Created at</p>
                                <h3 class="text-lg">{{ props.dealInfo.created_at }}</h3>
                            </div>
                        </div>

                        <div v-if="props.dealInfo.active">
                            <h2 class="text-2xl mt-5">
                                Change Stage for this deal:
                            </h2>

                            <DropdownInput
                                :options="props.stages"
                                :selected-item="props.dealInfo.stage_id"
                                input-name="dealStage"
                                label="Deal Stage"
                            />
                            <Button v-if="isStageChanged" class="mt-3" icon-name="save" type="success"
                                    @click="changeDealStage">Change
                                Stage
                            </Button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>

</style>
