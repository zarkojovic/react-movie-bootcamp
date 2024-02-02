<script setup>
import TabsWrapper from '@/Molecules/TabsWrapper.vue';
import {Head, Link} from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import {defineProps, onMounted} from 'vue';
import TabBody from '@/Components/TabBody.vue';
import Button from '@/Atoms/Button.vue';

const props = defineProps({
    arrayOfTabs: {
        type: Array,
    },
});

onMounted(() => {
    console.log(props.arrayOfTabs);
});

</script>

<template>
    <Head title="Reorder Pages"/>
    <AuthenticatedLayout>
        <div class="flex mt-16 justify-between items-center">
            <h1 class=" text-2xl font-bold">Reorder Pages</h1>
            <Link :href="route('showPage')">
                <Button icon-name="back">Back</Button>
            </Link>
        </div>
        <TabsWrapper :tabs="arrayOfTabs" class="mt-5">
            <template #tab> <!-- # is v-slot -->
                <TabBody v-for="tab in arrayOfTabs" :key="tab.title" :content="tab.content" :title="tab.title"
                />
            </template>
        </TabsWrapper>
    </AuthenticatedLayout>
</template>
