<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import {Head, Link, useForm, usePage} from '@inertiajs/vue3';
import {computed, ref} from 'vue';
import Modal from '@/Molecules/Modal.vue';
import Button from '@/Atoms/Button.vue';
import {Icon} from '@iconify/vue';
import GenericInput from '@/Atoms/GenericInput.vue';

const props = defineProps({
    img: String,
    first_name: String,
    last_name: String,
    email: String,
    phone: String,
    user_id: Number,
});

const firstName = ref(props.first_name);
const lastName = ref(props.last_name);
const email = ref(props.email);
const phone = ref(props.phone);

const showModal = ref(false);
const imagePreview = ref(false); // Store the image preview URL

const page = usePage();

const settingsForm = useForm({
    first_name: firstName.value,
    last_name: lastName.value,
    email: email.value,
    phone: phone.value,
    user_id: props.user_id,
});

const validateSettingsFields = () => {
    const phoneRegex = /\+\d[\d\s-]{7,15}\d/;

    if (firstName.value.length < 2) {
        settingsForm.errors.first_name = 'First Name needs to have at least 2 characters.';
        return false;
    }
    if (!isCompany.value) {
        if (lastName.value.length < 2) {
            settingsForm.errors.last_name = 'Company Name needs to have at least 2 characters.';
            return false;
        }
    }
    if (phone.value.length < 2) {
        settingsForm.errors.phone = 'Phone needs to have at least 2 digits.';
        return false;
    }
    return true;
};

const handleSettingsConfirmation = () => {
    settingsForm.first_name = firstName.value;
    if (!isCompany.value) {

        settingsForm.last_name = lastName.value;
    }
    settingsForm.phone = phone.value;
    if (validateSettingsFields()) {
        settingsForm.post('/settings/edit');
    }
};

const form = useForm({
    profileImage: null,
    userId: parseInt(props.user_id) ?? null,
});

const agreedToUsePicture = ref(false);

const isNotValidType = ref(false);

//Disabled if user didn't accept usage of picture or didn't upload picture
const isSubmitButtonDisabled = computed(() => {
    return !(agreedToUsePicture.value && imagePreview.value && !isNotValidType.value);
});
const openProfilePictureModal = () => {
    showModal.value = !showModal.value;
    imagePreview.value = false;
    agreedToUsePicture.value = false;
};
const submitForm = ($event) => {
    const type = $event.target.files[0].type;
    const allowedTypes = ['image/png', 'image/jpg', 'image/jpeg'];
    if (allowedTypes.includes(type)) {
        isNotValidType.value = false;
        form.profileImage = $event.target.files[0];
        if (form.profileImage) {
            imagePreview.value = URL.createObjectURL(form.profileImage);
        }
    } else {
        isNotValidType.value = true;
    }
};

// Handle the confirmation action
const handleConfirmation = () => {
    showModal.value = false;
    form.post('/image/edit');
    form.profileImage = null;
    isNotValidType.value = false;
};

// Handle the modal close action
const handleCloseModal = () => {
    showModal.value = false;
    form.profileImage = null;
    isNotValidType.value = false;
};

const labelProgressClasses = computed(() => ({
    'text-orange-500': !form.progress,
    'text-orange-200': form.progress,
    'cursor-not-allowed': form.progress,
    'select-none': form.progress,
}));

const isCompanyStudent = computed(() => {
    return page.props.current_route_uri.includes('company/student');
});

const isCompany = computed(() => {
    return page.props.current_route_uri === 'settings' && page.props.auth.user_role === 'company';
});

</script>

<template>
    <Head title="Settings"/>

    <AuthenticatedLayout>

        <div>
            <Link :href="route(isCompanyStudent ? 'companyStudentProfile' : 'home',{id:props.user_id})">
                <Button class="mt-16">
                    <Icon class="me-1" icon="lets-icons:back"/>
                    Back
                </Button>
            </Link>
        </div>
        <div class="bg-white rounded-3xl shadow-md mb-6 mt-4 pb-2">
            <div class="p-6 ">
                <div class="flex justify-between">
                    <div class="font-bold text-neutral-800 text-md sm:text-md md:text-lg mb-2">
                        Settings
                    </div>
                    <div>
                        <Button
                            :type="'success'"
                            class="me-0"
                            icon-name="save"
                            @click="handleSettingsConfirmation">
                            Save
                        </Button>
                    </div>
                </div>
                <div class="w-full flex items-center sm:flex-row flex-col sm:mt-0 px-4 sm:px-8 md:px-16 "
                >
                    <div class="relative hover:cursor-pointer mt-5" @click="openProfilePictureModal">
                        <label :class="labelProgressClasses"
                               class="profile-image-label cursor-pointer text-center md:text-left align-bottom mt-3 hover:cursor-pointer"
                        >
                            <div
                                class="bg-orange-500 hover:bg-orange-600 transition rounded-full w-8 h-8 flex justify-center items-center absolute bottom-0 right-0 mb-2 me-2">
                                <Icon class="text-white" icon="tabler:edit"/>
                            </div>
                        </label>
                        <div class="mx-auto w-32">
                            <img :src="img" alt="Student profile image"
                                 class="h-auto max-w-full rounded-full"/>
                        </div>
                    </div>
                    <div class="flex flex-col  ms-3 justify-center sm:mt-0 mt-3">
                        <div class="text-lg font-bold sm:text-left text-center">
                            {{ firstName }} {{ lastName }}
                        </div>
                        <div class="text-md  sm:text-left text-center">
                            {{ email }}
                        </div>
                    </div>
                </div>
                <div>
                    <form method="POST"
                          @submit.prevent>
                        <div
                            class="grid grid-cols-1 sm:grid-cols-2 lg:gap-8 md:gap-4 gap-2 px-4 sm:px-8 md:px-16 mt-10">
                            <GenericInput
                                v-model="firstName"
                                :error="settingsForm.errors.first_name"
                                :input-name="'first_name'"
                                :label="!isCompany ? 'First Name' : 'Company Name'"
                            />

                            <GenericInput
                                v-if="!isCompany"
                                v-model="lastName"
                                :error="settingsForm.errors.last_name"
                                :input-name="'last_name'"
                                :label="'Last Name'"
                            />

                            <GenericInput
                                v-model="phone"
                                :error="settingsForm.errors.phone"
                                :input-name="'phone'"
                                :label="'Phone'"

                            />
                            <div v-if="!isCompanyStudent">
                                <label class="text-slate-600 block text-sm font-medium dark:text-gray-300">
                                    Password
                                </label>
                                <Link :href="route('changePassword')">
                                    <Button class="mt-1">
                                        <Icon class="me-2 text-lg" icon="tabler:key"
                                        />
                                        <span class="text-2xs sm:text-xs">Change password</span>
                                    </Button>
                                </Link>
                            </div>
                        </div>

                    </form>
                </div>
            </div>

            <Modal v-if="showModal" :imagePreview="imagePreview" @close="handleCloseModal"
                   @confirmed="handleConfirmation">
                <template v-slot:modalTitle>
                    <h1 class="text-left text-lg py-3text-gray-800">Submit a
                        Profile
                        Picture</h1>
                </template>
                <template v-slot:modalContent>
                    <div class="flex justify-center flex-col ">
                        <form class="flex justify-center md:justify-start mt-5" enctype="multipart/form-data"
                              method="POST"
                              @submit.prevent>
                            <label class="w-full h-full" for="profile-image-input">
                                        <span v-if="!imagePreview"
                                              class="bg-gray-200 hover:bg-gray-100 sm:mx-8 md:mx-10 lg:mx-16 transition flex flex-col text-center cursor-pointer py-40 border-dashed border-2 border-gray-400">
                                            <span class="text-2xl font-bold">
                                                <span
                                                    class="text-orange-500">Choose a file</span><span
                                                class="text-gray-700"> to upload</span>

                                            </span>
                                            <span
                                                class="text-sm text-gray-500 mt-2">Maximum file size is 8MB. JPG, JPEG and PNG only. </span>
                                        <input id="profile-image-input" :disabled="form.progress !== null"
                                               class="hidden" name="profile-image" type="file"
                                               @change="submitForm($event)"/>
                                            </span>
                                <img v-if="imagePreview" :src="imagePreview" alt="Your profile image preview."
                                     class="max-h-96 object-fill mx-auto rounded-sm"/>

                            </label>

                        </form>
                        <div class="flex items-center bg-orange-100 mt-7 mb-3 py-3 rounded-lg">
                            <input
                                id="agreedToUsePicture"
                                v-model="agreedToUsePicture"
                                class="w-4 h-4 text-orange-500 bg-gray-100 border-gray-300 rounded focus:ring-0 transition focus:ring-offset-0 mx-3"
                                type="checkbox">

                            <label
                                class="text-left text-sm font-semibold  text-gray-600 "
                                for="agreedToUsePicture">I
                                agree that Poland Study can use this image for my university
                                applications.</label>
                        </div>
                        <div v-if="isNotValidType" class="text-red-500">Only jpeg and png formats are allowed!
                        </div>
                    </div>
                </template>
                <template v-slot:modalFooter>
                    <div class="flex w-full justify-between">
                        <Button :type="'danger'" class="text-gray-500"
                                @click="handleCloseModal">
                            Cancel
                        </Button>

                        <Button
                            :disabled="isSubmitButtonDisabled"
                            :type="'success'"
                            class="me-0"
                            @click="handleConfirmation">
                            Upload and
                            Save
                        </Button>
                    </div>
                </template>
            </Modal>
        </div>


    </AuthenticatedLayout>
</template>
