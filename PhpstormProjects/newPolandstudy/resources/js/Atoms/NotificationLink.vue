<script setup>

import {Link} from '@inertiajs/vue3';

defineProps({
    notification: {
        type: Object,
    },
});
</script>
<template>
    <Link
        v-if="notification.url"
        :class="[!notification.is_read ? 'bg-green-100' : '']"
        :href="notification.url"

        class="w-full flex justify-between items-center text-left text-sm text-small hover:bg-gray-100 p-2"
        method="get">
        <div class="">
            <p>
                {{ notification.message }}
            </p>
            <span class="text-xs text-gray-500">
                {{ notification.formatted_created_at }}
            </span>
        </div>
    </Link>
    <div v-else
         :class="[!notification.is_read ? 'bg-green-100' : '']"
         class="w-full text-left text-sm text-small hover:bg-gray-100 p-2">
        <p>
            {{ notification.message }}
        </p>
        <span class="text-xs text-gray-500">
            {{ notification.formatted_created_at }}
        </span>
    </div>
</template>

<style scoped>

</style>
