<script setup>

import Button from '@/Atoms/Button.vue';
import {Link, usePage} from '@inertiajs/vue3';
import PackageIndicator from '@/Atoms/PackageIndicator.vue';

const props = defineProps({
    companyStudent: {
        type: Object,
    },
});

const page = usePage();

</script>

<template>
    <div class="p-4 border-b">
        <div class="flex items-center justify-between">
            <div class="flex items-center">
                <div class="mx-auto md:mx-0 w-28">
                    <img :src="page.props.thumbnail_root + companyStudent.profile_image"
                         alt="Student profile image"
                         class="h-auto max-w-full rounded-full"/>
                </div>
                <div class="ms-3">
                    <h2 class="text-xl font-bold">{{ companyStudent.first_name + ' ' + companyStudent.last_name }}</h2>
                    <p class="text-gray-600">{{ companyStudent.email }}</p>
                    <p class="text-gray-600">{{ companyStudent.phone ?? '' }}</p>
                </div>
            </div>
            <div class="flex flex-col items-center">
                <Link :href="route('companyStudentProfile', companyStudent.user_id)"
                      class="mb-1"
                >
                    <Button :outline="true" type="primary">
                        View Profile
                    </Button>
                </Link>
                <PackageIndicator :package-id="companyStudent.package_id"/>
            </div>
        </div>
    </div>
</template>

<style scoped>

</style>
