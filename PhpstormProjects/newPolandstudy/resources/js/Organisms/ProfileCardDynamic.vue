<script setup>
import {Link, useForm, usePage} from '@inertiajs/vue3';
import {computed, ref} from 'vue';
import Modal from '@/Molecules/Modal.vue';
import Button from '@/Atoms/Button.vue';
import PackageIndicator from '@/Atoms/PackageIndicator.vue';
import {Icon} from '@iconify/vue';

const props = defineProps({
    userInfo: Object,
});

const showModal = ref(false);
const imagePreview = ref(false); // Store the image preview URL

const page = usePage();

const form = useForm({
    profileImage: null,
    userId: props.userInfo.user_id ?? null,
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


</script>

<template>
    <div class="py-6 ">
        <div class="mx-auto bg-white rounded-3xl shadow-md overflow-hidden p-5 lg:px-8">
            <div class="flex justify-between">
                <h2 class="text-center font-semibold mb-5 text-lg md:text-left md:text-xl">{{
                        props.userInfo.roleName === 'student'
                            ? 'Student Profile'
                            : 'Company Profile'
                    }}
                </h2>
                <Link v-if="props.userInfo.agent_id !== null && page.props.auth.user_role === 'company'"
                      :href="route('companyStudentApplications',{id:props.userInfo.user_id})">
                    <Button :icon-name="'search'" :outline="true">
                        Applications
                    </Button>
                </Link>
            </div>
            <div class="md:flex md:justify-left">
                <div class="mx-auto md:mx-0 w-32">
                    <div class="w-full flex justify-center items-center mt-4 sm:mt-0">
                        <div class="relative  cursor-pointer" @click="openProfilePictureModal">
                            <label :class="labelProgressClasses"
                                   class="profile-image-label cursor-pointer text-center md:text-left align-bottom mt-3"
                            >
                                <div
                                    class="bg-orange-500 hover:bg-orange-600 transition rounded-full w-8 h-8 flex justify-center items-center absolute bottom-0 right-0 mb-2 me-2">
                                    <Icon class="text-white" icon="tabler:edit"/>
                                </div>
                            </label>
                            <div class="mx-auto w-32">
                                <img :src="props.userInfo.profile_image" alt="Student profile image"
                                     class="h-auto max-w-full rounded-full"/>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="grid grid-col-1 md:ml-8 content-between">
                    <div class="">
                        <p class="text-lg capitalize tracking-wide font-semibold text-neutral-800 text-center md:text-left self-center">
                            {{ props.userInfo.first_name }} {{ props.userInfo.last_name }}</p>
                        <p class="text-md leading-tight font-medium text-gray-400 text-center md:text-left my-1">
                            {{ props.userInfo.email }}</p>
                        <div v-if="props.userInfo.roleName === 'student'"
                             class="w-full flex justify-center md:justify-start">
                            <PackageIndicator :package-id="props.userInfo.package_id"/>
                        </div>
                    </div>
                    <Link
                        :href="route(props.userInfo.agent_id !== null && page.props.auth.user_role === 'company' ? 'companyStudentSettings' : 'settings', {id: props.userInfo.user_id})"
                        class="w-full flex justify-center md:justify-start">
                        <div
                            class="border border-gray-300 rounded-full w-32 h-8 font-medium flex items-center justify-center mt-3 shadow-sm text-gray-500 hover:bg-orange-200 hover:text-orange-500 hover:border-orange-300 transition-colors duration-200 ease-in-out">
                            <Icon class="me-1 text-lg" icon="tabler:settings"/>
                            Settings
                        </div>
                    </Link>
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
            </div>
        </div>
    </div>
</template>

