<script setup>

import {onBeforeMount, ref} from 'vue';
import Button from '@/Atoms/Button.vue';

const cookieAccepted = ref(false);

onBeforeMount(() => {
    const storedCookieAccepted = localStorage.getItem('cookieAccepted');

    cookieAccepted.value = storedCookieAccepted === 'true';

});

const acceptCookies = () => {
    cookieAccepted.value = true;
    localStorage.setItem('cookieAccepted', true);
};

const declineCookies = () => {
    cookieAccepted.value = false;
    localStorage.setItem('cookieAccepted', false);
};

</script>

<template>
    <div v-if="!cookieAccepted" class="fixed bottom-0 w-full z-50 bg-white p-4 border-t border-gray-300">
        <div class="max-w-screen-xl mx-auto flex sm:flex-row flex-col items-center justify-between">
            <p class="text-sm">🍪 Click "Accept" to consent to the use of cookies for an optimal browsing experience.
            </p>
            <div class="flex items-center sm:mt-0 mt-3">
                <Button class="text-sm me-2" @click="acceptCookies">Accept All</Button>
                <Button :outline="true" class="text-sm" @click="acceptCookies">Accept Required</Button>
            </div>
        </div>
    </div>
</template>

<style scoped>

</style>
