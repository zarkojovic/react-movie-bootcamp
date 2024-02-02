<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import {Head} from '@inertiajs/vue3';

const props = defineProps({
    userInfo: Object,
    categoriesWithFields: {
        type: Object,
    },
});


</script>

<template>
    <Head title="Profile"/>

    <AuthenticatedLayout>

    </AuthenticatedLayout>
</template>
