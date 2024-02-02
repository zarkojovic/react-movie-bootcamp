<template>
    <Head title="Manage Fields"/>
    <AuthenticatedLayout>
        <h1 class="mt-16 text-2xl ms-4 font-bold">Manage fields</h1>
        <TabsWrapper :tabs="categories" class="sm:mt-10 mt-5">
            <template #tab> <!-- # is v-slot -->
                <AdminFieldCategory v-for="category in categories" :key="category.title" :content="category.content"
                                    :title="category.title"/>
            </template>
        </TabsWrapper>
    </AuthenticatedLayout>
</template>

<script>
import {Head} from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import {provide} from 'vue';
import AdminFieldCategory from '@/Organisms/AdminFieldCategory.vue';
import TabBody from '@/Components/TabBody.vue';
import TabsWrapper from '@/Molecules/TabsWrapper.vue';

export default {
    name: 'Fields',
    components: {
        TabsWrapper, TabBody,
        AdminFieldCategory,
        AuthenticatedLayout,
        Head,
    },
    props: {
        categories: Array,
    },
    provide() {
        return {
            navBtnType: 'adminFields',
        };
    },
};
</script>


