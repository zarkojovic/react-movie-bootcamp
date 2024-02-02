<script setup>
// props
import {inject} from 'vue';
import CategorySection from '@/Organisms/CategorySection.vue';

const props = defineProps({
    title: {
        type: String,
    },
    content: {
        type: Object,
    },
});

// inject
const selectedTitle = inject('selectedTitle');
</script>

<template>
    <div v-if="props.title === selectedTitle" class="tab">
        <CategorySection
            :category-info="content"
            :is-company-page="true"
            :user-id="content.user_id"
        />
    </div>
</template>

<style scoped>

</style>
