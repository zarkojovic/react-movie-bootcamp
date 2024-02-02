<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import {Head, Link, useForm, usePage} from '@inertiajs/vue3';
import {ref} from 'vue';
import Button from '@/Atoms/Button.vue';
import {Icon} from '@iconify/vue';
import GenericInput from '@/Atoms/GenericInput.vue';

const props = defineProps({
    email: String,
    user_id: Number,
});

const currentPassword = ref('');
const newPassword = ref('');
const newPasswordConfirmation = ref('');

const page = usePage();

const changePasswordForm = useForm({
    current_password: currentPassword.value,
    new_password: newPassword.value,
    new_password_confirmation: newPasswordConfirmation.value,
    user_id: props.user_id,
});

const validatePassword = (password, fieldName) => {
    const passwordRegex = /^(?=[A-Za-z0-9@#$%^&+!=]+$)^(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9])(?=.*[@#$%^&+!=])(?=.{8,}).*$/;

    if (!password) {
        changePasswordForm.errors[fieldName] = 'This field is required.';
        return false;
    }

    if (!passwordRegex.test(password)) {
        changePasswordForm.errors[fieldName] = 'Password must be at least 8 characters long and contain at least one uppercase letter, one lowercase letter, one number, and one special character from @#$%^&+!=';
        return false;
    }

    changePasswordForm.errors[fieldName] = null;
    return true;
};

const handleChangePasswordConfirmation = () => {
    // Validate passwords before submitting the form
    const isCurrentPasswordValid = validatePassword(currentPassword.value, 'current_password');
    const isNewPasswordValid = validatePassword(newPassword.value, 'new_password');
    const isNewPasswordConfirmationValid = validatePassword(newPasswordConfirmation.value, 'new_password_confirmation');

    if (isCurrentPasswordValid && isNewPasswordValid && isNewPasswordConfirmationValid) {
        // Proceed with form submission
        changePasswordForm.current_password = currentPassword.value;
        changePasswordForm.new_password = newPassword.value;
        changePasswordForm.new_password_confirmation = newPasswordConfirmation.value;
        changePasswordForm.post('/password/edit');
    }
};


</script>

<template>
    <Head title="Settings"/>

    <AuthenticatedLayout>
        <Link href="/settings">

            <Button class="mt-16">
                <Icon class="me-1" icon="lets-icons:back" style="font-size: 16px;"/>
                Back
            </Button>
        </Link>

        <div class="bg-white rounded-3xl shadow-md mb-6 mt-4 pb-2">
            <div class="p-6">
                <div class="flex justify-between items-center">
                    <div class="font-bold text-neutral-800 text-md sm:text-md md:text-lg mb-2">
                        Change password <p
                        class="text-sm leading-tight font-medium text-gray-400 text-center md:text-left my-1">
                        {{ email }}</p>
                    </div>
                    <div>
                        <Button
                            :type="'success'"
                            class="me-0"
                            @click="handleChangePasswordConfirmation">
                            <Icon class="sm:me-1" icon="dashicons:saved" style="font-size: 16px;"/>
                            <span>Save</span>
                        </Button>
                    </div>
                </div>
                <div>
                    <form method="POST"
                          @submit.prevent>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:gap-8 gap-2 px-4 sm:px-8 md:px-16 mt-10">
                            <GenericInput
                                v-model="currentPassword"
                                :error="changePasswordForm.errors.current_password"
                                :input-name="'current_password'"
                                :label="'Current Password'"
                                type="password"
                            />
                            <div>
                            </div>
                            <GenericInput
                                v-model="newPassword"
                                :error="changePasswordForm.errors.new_password"
                                :input-name="'new_password'"
                                :label="'New Password'"
                                type="password"
                            />

                            <GenericInput
                                v-model="newPasswordConfirmation"
                                :error="changePasswordForm.errors.new_password_confirmation"
                                :input-name="'new_password_confirmation'"
                                :label="'Confirm New Password'"
                                type="password"
                            />
                        </div>

                    </form>
                </div>
            </div>

        </div>


    </AuthenticatedLayout>
</template>
