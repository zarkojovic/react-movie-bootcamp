<script setup>
import {Link} from '@inertiajs/vue3';

const props = defineProps({
    notification: {
        type: Object,
    },
});

</script>

<template>

    <div :class="!props.notification.is_read ? 'bg-green-100' : ''" class="border-b pb-3 p-5 lg:px-8 ">
        <p>
            {{ props.notification.message }}
        </p>
        <span class="italic text-gray-500 text-sm">{{
                props.notification.formatted_created_at
            }}</span>
        <Link v-if="props.notification.url" :href="props.notification.url" class="text-orange-500 block mt-3">
            View Details
        </Link>
    </div>
</template>

<style scoped>

</style>
