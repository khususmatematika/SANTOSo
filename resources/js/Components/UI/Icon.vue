<script setup>
defineProps({
    name: String,
});
</script>

<template>
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
        <template v-if="name === 'home'">
            <path d="M4 11.5 12 4l8 7.5" />
            <path d="M6 10v9h12v-9" />
            <path d="M10 19v-5h4v5" />
        </template>
        <template v-else-if="name === 'calendar'">
            <rect x="4" y="5" width="16" height="15" rx="2" />
            <path d="M4 10h16" />
            <path d="M8 3v4M16 3v4" />
        </template>
        <template v-else-if="name === 'users'">
            <circle cx="9" cy="8" r="3" />
            <path d="M3 20c0-3.3 2.7-6 6-6s6 2.7 6 6" />
            <circle cx="17" cy="9" r="2.3" />
            <path d="M15.5 14c2.6.3 4.5 2.5 4.5 6" />
        </template>
        <template v-else-if="name === 'book'">
            <path d="M5 5c0-1 .8-1.5 2-1.5h11.5V18H7c-1.2 0-2 .5-2 1.5" />
            <path d="M5 5v14.5" />
            <path d="M9 8h6" />
        </template>
        <template v-else-if="name === 'cap'">
            <path d="M2 9l10-4 10 4-10 4-10-4Z" />
            <path d="M6 11v4c0 1.5 2.7 3 6 3s6-1.5 6-3v-4" />
            <path d="M22 9v6" />
        </template>
        <template v-else-if="name === 'building'">
            <rect x="5" y="3" width="14" height="18" rx="1" />
            <path d="M9 7h1M14 7h1M9 11h1M14 11h1M9 15h1M14 15h1" />
            <path d="M10 21v-4h4v4" />
        </template>
        <template v-else-if="name === 'clipboard'">
            <rect x="5" y="4" width="14" height="17" rx="2" />
            <rect x="9" y="2.5" width="6" height="3" rx="1" />
            <path d="M8.5 11h7M8.5 14.5h7M8.5 18h4" />
        </template>
        <template v-else-if="name === 'table'">
            <rect x="3.5" y="4.5" width="17" height="15" rx="1.5" />
            <path d="M3.5 9.5h17M9.5 4.5v15M15.5 4.5v15" />
        </template>
        <template v-else-if="name === 'printer'">
            <path d="M6 9V4h12v5" />
            <rect x="4" y="9" width="16" height="8" rx="1.5" />
            <path d="M7 14h10v6H7z" />
        </template>
        <template v-else-if="name === 'bell'">
            <path d="M6 10a6 6 0 1 1 12 0c0 4 1.5 5.5 1.5 5.5H4.5S6 14 6 10Z" />
            <path d="M10 19a2 2 0 0 0 4 0" />
        </template>
        <template v-else-if="name === 'shield'">
            <path d="M12 3l7 3v6c0 4.5-3 7.5-7 9-4-1.5-7-4.5-7-9V6l7-3Z" />
            <path d="M9 12l2 2 4-4" />
        </template>
        <template v-else-if="name === 'chart'">
            <path d="M4 20V10M10 20V4M16 20v-7M22 20H2" />
        </template>
        <template v-else-if="name === 'user'">
            <circle cx="12" cy="8" r="3.5" />
            <path d="M4.5 20c0-4.1 3.4-7.5 7.5-7.5s7.5 3.4 7.5 7.5" />
        </template>
        <template v-else-if="name === 'logout'">
            <path d="M9 4H5a1 1 0 0 0-1 1v14a1 1 0 0 0 1 1h4" />
            <path d="M16 17l5-5-5-5" />
            <path d="M21 12H9" />
        </template>
        <template v-else-if="name === 'menu'">
            <path d="M3 6h18M3 12h18M3 18h18" />
        </template>
        <template v-else-if="name === 'close'">
            <path d="M6 6l12 12M18 6L6 18" />
        </template>
        <template v-else-if="name === 'gauge'">
            <path d="M4 15a8 8 0 1 1 16 0" />
            <path d="M12 15l4-5" />
            <circle cx="12" cy="15" r="1" />
        </template>
    </svg>
</template>
