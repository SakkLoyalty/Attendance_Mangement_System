<script setup>
import { ref, computed } from 'vue';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import { Link, usePage } from '@inertiajs/vue3';

const page = usePage();
const sidebarOpen = ref(true);
const mobileMenuOpen = ref(false);

// Get page title from props or page component
const props = defineProps({
    title: {
        type: String,
        default: 'Student Management System'
    }
});

// Navigation items
const navigation = [
    {
        name: 'Dashboard',
        href: 'dashboard',
        icon: 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6',
        current: false
    },
    {
        name: 'Majors',
        href: 'majors.index',
        icon: 'M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253',
        current: false
    },
    {
        name: 'Programs',
        href: 'programs.index',
        icon: 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2',
        current: false
    },
    // {
    //     name: 'Teachers',
    //     href: 'teachers.index',
    //     icon: 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z',
    //     current: false
    // },
    // {
    //     name: 'Students',
    //     href: 'students.index',
    //     icon: 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z',
    //     current: false
    // },
    // {
    //     name: 'Classes',
    //     href: 'classes.index',
    //     icon: 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4',
    //     current: false
    // },
    // {
    //     name: 'Schedules',
    //     href: 'schedules.index',
    //     icon: 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z',
    //     current: false
    // },
    // {
    //     name: 'Attendance',
    //     href: 'attendance.index',
    //     icon: 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4',
    //     current: false
    // },
];

const isCurrentRoute = (routeName) => {
    return route().current(routeName + '*');
};

const toggleSidebar = () => {
    sidebarOpen.value = !sidebarOpen.value;
};

const toggleMobileMenu = () => {
    mobileMenuOpen.value = !mobileMenuOpen.value;
};
</script>

<template>
    <div class="min-h-screen bg-gray-100">
        <!-- Mobile menu button -->
        <div class="fixed top-0 left-0 right-0 z-40 flex items-center justify-between bg-white border-b border-gray-200 px-4 py-3 lg:hidden">
            <button
                @click="toggleMobileMenu"
                class="text-gray-500 hover:text-gray-600 focus:outline-none focus:text-gray-600"
            >
                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                </svg>
            </button>
            <ApplicationLogo class="h-8 w-auto fill-current text-gray-800" />
            <div class="w-6"></div>
        </div>

        <!-- Sidebar for desktop -->
        <aside
            :class="[
                'fixed inset-y-0 left-0 z-50 flex flex-col bg-white border-r border-gray-200 transition-all duration-300 ease-in-out',
                sidebarOpen ? 'w-64' : 'w-20',
                'hidden lg:flex'
            ]"
        >
            <!-- Logo -->
            <div class="flex h-16 items-center justify-between border-b border-gray-200 px-4">
                <Link :href="route('dashboard')" class="flex items-center">
                    <ApplicationLogo class="h-8 w-auto fill-current text-gray-800" />
                    <span v-show="sidebarOpen" class="ml-3 text-xl font-semibold text-gray-800">SMS</span>
                </Link>
            </div>

            <!-- Navigation -->
            <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4">
                <Link
                    v-for="item in navigation"
                    :key="item.name"
                    :href="route(item.href)"
                    :class="[
                        isCurrentRoute(item.href)
                            ? 'bg-indigo-50 text-indigo-600'
                            : 'text-gray-700 hover:bg-gray-50 hover:text-gray-900',
                        'group flex items-center rounded-md px-3 py-2 text-sm font-medium transition-colors',
                        !sidebarOpen && 'justify-center'
                    ]"
                >
                    <svg
                        :class="[
                            isCurrentRoute(item.href) ? 'text-indigo-600' : 'text-gray-400 group-hover:text-gray-500',
                            'h-6 w-6 flex-shrink-0'
                        ]"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                    >
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" :d="item.icon" />
                    </svg>
                    <span v-show="sidebarOpen" class="ml-3">{{ item.name }}</span>
                </Link>
            </nav>

            <!-- Toggle button -->
            <div class="border-t border-gray-200 p-4">
                <button
                    @click="toggleSidebar"
                    class="flex w-full items-center justify-center rounded-md px-3 py-2 text-sm font-medium text-gray-700 hover:bg-gray-50 hover:text-gray-900"
                >
                    <svg
                        :class="['h-6 w-6 transition-transform', !sidebarOpen && 'rotate-180']"
                        fill="none"
                        stroke="currentColor"
                        viewBox="0 0 24 24"
                    >
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 19l-7-7 7-7m8 14l-7-7 7-7" />
                    </svg>
                    <span v-show="sidebarOpen" class="ml-3">Collapse</span>
                </button>
            </div>
        </aside>

        <!-- Mobile sidebar -->
        <aside
            v-show="mobileMenuOpen"
            class="fixed inset-0 z-40 flex lg:hidden"
            @click="mobileMenuOpen = false"
        >
            <!-- Backdrop -->
            <div class="fixed inset-0 bg-gray-600 bg-opacity-75"></div>

            <!-- Sidebar panel -->
            <div
                class="relative flex w-full max-w-xs flex-1 flex-col bg-white"
                @click.stop
            >
                <!-- Close button -->
                <div class="absolute top-0 right-0 -mr-12 pt-2">
                    <button
                        @click="mobileMenuOpen = false"
                        class="ml-1 flex h-10 w-10 items-center justify-center rounded-full focus:outline-none focus:ring-2 focus:ring-inset focus:ring-white"
                    >
                        <svg class="h-6 w-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Logo -->
                <div class="flex h-16 items-center border-b border-gray-200 px-4">
                    <ApplicationLogo class="h-8 w-auto fill-current text-gray-800" />
                    <span class="ml-3 text-xl font-semibold text-gray-800">SMS</span>
                </div>

                <!-- Mobile Navigation -->
                <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4">
                    <Link
                        v-for="item in navigation"
                        :key="item.name"
                        :href="route(item.href)"
                        :class="[
                            isCurrentRoute(item.href)
                                ? 'bg-indigo-50 text-indigo-600'
                                : 'text-gray-700 hover:bg-gray-50 hover:text-gray-900',
                            'group flex items-center rounded-md px-3 py-2 text-sm font-medium'
                        ]"
                        @click="mobileMenuOpen = false"
                    >
                        <svg
                            :class="[
                                isCurrentRoute(item.href) ? 'text-indigo-600' : 'text-gray-400 group-hover:text-gray-500',
                                'mr-3 h-6 w-6 flex-shrink-0'
                            ]"
                            fill="none"
                            stroke="currentColor"
                            viewBox="0 0 24 24"
                        >
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" :d="item.icon" />
                        </svg>
                        {{ item.name }}
                    </Link>
                </nav>
            </div>
        </aside>

        <!-- Main content -->
        <div
            :class="[
                'transition-all duration-300 ease-in-out',
                sidebarOpen ? 'lg:ml-64' : 'lg:ml-20',
                'pt-16 lg:pt-0'
            ]"
        >
            <!-- Top bar -->
            <header class="bg-white shadow-sm border-b border-gray-200">
                <div class="flex h-16 items-center justify-between px-4 sm:px-6 lg:px-8">
                    <!-- Page heading - check for slot first, then use default -->
                    <div>
                        <slot name="header">
                            <h2 class="text-xl font-semibold text-gray-800">
                                {{ title }}
                            </h2>
                        </slot>
                    </div>

                    <!-- User dropdown -->
                    <div class="flex items-center">
                        <Dropdown align="right" width="48">
                            <template #trigger>
                                <button
                                    type="button"
                                    class="inline-flex items-center rounded-md border border-transparent bg-white px-3 py-2 text-sm font-medium leading-4 text-gray-500 transition duration-150 ease-in-out hover:text-gray-700 focus:outline-none"
                                >
                                    <div class="flex items-center">
                                        <div class="mr-3 h-8 w-8 rounded-full bg-indigo-600 flex items-center justify-center text-white font-semibold">
                                            {{ $page.props.auth.user.name.charAt(0).toUpperCase() }}
                                        </div>
                                        <span class="hidden sm:block">{{ $page.props.auth.user.name }}</span>
                                    </div>
                                    <svg
                                        class="ml-2 h-4 w-4"
                                        xmlns="http://www.w3.org/2000/svg"
                                        viewBox="0 0 20 20"
                                        fill="currentColor"
                                    >
                                        <path
                                            fill-rule="evenodd"
                                            d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"
                                            clip-rule="evenodd"
                                        />
                                    </svg>
                                </button>
                            </template>

                            <template #content>
                                <DropdownLink :href="route('profile.edit')">
                                    Profile
                                </DropdownLink>
                                <DropdownLink :href="route('logout')" method="post" as="button">
                                    Log Out
                                </DropdownLink>
                            </template>
                        </Dropdown>
                    </div>
                </div>
            </header>

            <!-- Page content -->
            <main class="p-4 sm:p-6 lg:p-8">
                <slot />
            </main>
        </div>
    </div>
</template>