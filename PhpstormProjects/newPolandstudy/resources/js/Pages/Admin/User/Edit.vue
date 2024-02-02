<script setup>

import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import {Head, Link, useForm} from '@inertiajs/vue3';
import {onMounted, provide, ref, watch} from 'vue';
import ModelDataDisplay from '@/Organisms/ModelDataDisplay.vue';
import DropdownInput from '@/Atoms/DropdownInput.vue';
import Button from '@/Atoms/Button.vue';
import Modal from '@/Molecules/Modal.vue';

// Define props for the component
const props = defineProps({
    userLogs: {
        type: Object,
    },
    userInfo: {
        type: Object,
    },
    packages: {
        type: Object,
    },
    roles: {
        type: Object,
    },
});

// Initialize reactive form items with default values
const formItems = ref({
    formItems: {},
    package_id: null,
    role_id: null,
    user_id: props.userInfo.id,
});

// Create a form instance using the reactive form items
const form = useForm(formItems.value);

// Reactive variables to track changes in package and role
const isPackageChanged = ref(null);
const isRoleChanged = ref(null);

// Watch for changes in form items and update form values accordingly
watch(formItems.value.formItems, function(value, oldValue) {
    const userRole = value.userRole;
    const userPackage = value.userPackage;

    if (userRole) {
        isRoleChanged.value = props.userInfo.role_id.toString() !== userRole.value;
        form.role_id = isRoleChanged.value ? userRole.value : form.role_id;
    }
    if (userPackage) {
        isPackageChanged.value = props.userInfo.package_id.toString() !== userPackage.value;
        form.package_id = isPackageChanged.value ? userPackage.value : form.package_id;
    }
});

// Provide formItems globally using the 'provide' function
provide('formItems', formItems);

// Function to change user package
const changeUserPackage = () => {
    form.post('/admin/users/change-user-package', {
        onSuccess: () => {
            isPackageChanged.value = false;
        },
    });
};

// Function to change user role
const changeUserRole = () => {
    form.post('/admin/users/change-user-role', {
        onSuccess: () => {
            isRoleChanged.value = false;
        },
    });
};

const verifyUser = () => {
    useForm({
        user_id: props.userInfo.id,
    }).post('/admin/users/verify-user', {});
};
const detachUser = () => {
    useForm({
        user_id: props.userInfo.id,
    }).post('/admin/users/detach-user', {});
};

const openVerifyModal = ref(false);

const openDetachModal = ref(false);

onMounted(() => {
    console.log(props.userInfo);
});

</script>


<template>
    <Head title="Edit user"/>
    <AuthenticatedLayout>
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">User Profile</h2>
        </template>

        <div class="mt-20">
            <div class="mx-auto bg-white rounded-xl shadow-md overflow-hidden">
                <div class="bg-white overflow-hidden dark:bg-gray-800  shadow-sm sm:rounded-lg">
                    <div class="p-6 text-gray-900 dark:text-gray-100">
                        <div class="flex justify-between flex-wrap">
                            <h1 class="text-2xl font-bold mb-4">Student - {{
                                    userInfo.first_name + ' ' + userInfo.last_name
                                }}</h1>
                            <Link :href="route('showUser')">
                                <Button icon-name="back">Go Back</Button>
                            </Link>
                        </div>
                        <DropdownInput
                            :options="props.packages"
                            :selected-item="props.userInfo.package_id"
                            input-name="userPackage"
                            label="Users package"
                        />
                        <Button v-if="isPackageChanged" class="mt-3" @click="changeUserPackage">Change Package</Button>
                        <div class="mt-5"></div>
                        <DropdownInput
                            :options="props.roles"
                            :selected-item="props.userInfo.role_id"
                            input-name="userRole"
                            label="Users roles"
                        />
                        <Button v-if="isRoleChanged" class="mt-3" icon-name="edit" @click="changeUserRole">Change Role
                        </Button>
                        <div v-if="props.userInfo.email_verified_at === null">
                            <h3 class="h3 font-bold mt-4 mb-0">User verification</h3>
                            <Button type="warning" @click="openVerifyModal = true">
                                Verify User
                            </Button>
                            <Modal v-if="openVerifyModal" @close="openVerifyModal = false">
                                <template v-slot:modalTitle>
                                    Are you sure you want to verify user?
                                </template>
                                <template v-slot:modalContent>
                                    <p>By verifying the user he won't need to go to it's email to verify his
                                        account.</p>
                                </template>
                                <template v-slot:modalFooter>
                                    <Button class="me-3" type="muted" @click="openVerifyModal = false">
                                        Cancel
                                    </Button>
                                    <Button type="danger" @click="verifyUser">
                                        Verify User
                                    </Button>
                                </template>
                            </Modal>
                        </div>
                        <div v-if="props.userInfo.agent_id !== null">
                            <h3 class="h3 font-bold mt-4 mb-0">Company</h3>
                            <Button type="warning" @click="openDetachModal = true">
                                Detach user from company
                            </Button>

                            <Modal v-if="openDetachModal" @close="openDetachModal = false">
                                <template v-slot:modalTitle>
                                    Are you sure you want to detach user?
                                </template>
                                <template v-slot:modalContent>
                                    <p>After you detach an user, he won't be able to be accessed by current company that
                                        he 's currently in.</p>
                                </template>
                                <template v-slot:modalFooter>
                                    <Button class="me-3" type="muted" @click="openDetachModal = false">
                                        Cancel
                                    </Button>
                                    <Button type="danger" @click="detachUser">
                                        Detach User
                                    </Button>
                                </template>
                            </Modal>
                        </div>
                        <h3 class="h3 font-bold mt-4 mb-0">User History</h3>
                        <ModelDataDisplay :data="props.userLogs"/>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>

<style scoped>

</style>
