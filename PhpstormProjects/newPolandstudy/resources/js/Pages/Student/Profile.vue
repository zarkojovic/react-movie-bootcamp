<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import {Head} from '@inertiajs/vue3';
import CategorySection from '@/Organisms/CategorySection.vue';
import {provide} from 'vue';
import ProfileCardDynamic from '@/Organisms/ProfileCardDynamic.vue';

defineProps({
    userInfo: Object,
    categoriesWithFields: {
        type: Object,
    },
});

provide('navBtnType', 'studentProfile');

</script>

<template>
    <Head title="Profile"/>

    <AuthenticatedLayout>

        <ProfileCardDynamic :user-info="userInfo" class="mt-6"/>
        <CategorySection
            v-for="(category,key) in categoriesWithFields"
            :key="key"
            :category-info="category"
        />


    </AuthenticatedLayout>
</template>
