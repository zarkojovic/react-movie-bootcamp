<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import {Head, Link} from '@inertiajs/vue3';
import ProfileCardDynamic from '@/Organisms/ProfileCardDynamic.vue';
import Button from '@/Atoms/Button.vue';
import {computed} from 'vue';
import TabsWrapper from '@/Molecules/TabsWrapper.vue';
import TabCategoryBody from '@/Components/TabCategoryBody.vue';

const props = defineProps({
    userInfo: Object,
    categoriesWithFields: {
        type: Object,
    },
});

const itemTitles = computed(() => {
    return props.categoriesWithFields.map((item) => {
        return {title: item.category_name};
    });
});

const categoriesWithUserId = computed(() => {
    return props.categoriesWithFields.map((item) => {
        return {...item, user_id: props.userInfo.user_id};
    });
});

</script>

<template>
    <Head :title="userInfo.first_name + ' ' + userInfo.last_name"/>

    <AuthenticatedLayout>

        <div class="py-6 mt-3">
            <div class="flex justify-end md:mt-3 mt-6">
                <Link :href="route('CompanyStudents')">
                    <Button :outline="true" icon-name="back">
                        All students
                    </Button>
                </Link>
            </div>
            <ProfileCardDynamic :user-info="props.userInfo"/>

            <TabsWrapper :tabs="itemTitles">
                <template #tab> <!-- # is v-slot -->
                    <TabCategoryBody v-for="tab in categoriesWithUserId" :key="tab.category_name" :content="tab"
                                     :title="tab.category_name"/>
                </template>
            </TabsWrapper>

        </div>
    </AuthenticatedLayout>
</template>
