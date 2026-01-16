<script setup>
import SidebarLayout from '@/Layouts/SidebarLayout.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import Swal from 'sweetalert2';
import Pagination from '@/Components/Pagination.vue';

const props = defineProps({
    schedules: {
        type: Object,
        required: true,
    },
    majors: {
        type: Array,
        default: () => [],
    },
    programs: {
        type: Array,
        default: () => [],
    },
    generations: {
        type: Array,
        default: () => [],
    },
    classes: {
        type: Array,
        default: () => [],
    },
    filters: {
        type: Object,
        default: () => ({}),
    },
});

// Filter form
const filterForm = useForm({
    search: props.filters.search || '',
    major_id: props.filters.major_id || '',
    program_id: props.filters.program_id || '',
    generation_id: props.filters.generation_id || '',
    class_id: props.filters.class_id || '',
    year_level: props.filters.year_level || '',
    day_of_week: props.filters.day_of_week || '',
    status: props.filters.status || '',
    per_page: props.filters.per_page || 10,
});

// Apply filters
const applyFilters = () => {
    filterForm.get(route('schedules.index'), {
        preserveState: true,
        preserveScroll: true,
    });
};

// Reset filters
const resetFilters = () => {
    filterForm.search = '';
    filterForm.major_id = '';
    filterForm.program_id = '';
    filterForm.generation_id = '';
    filterForm.class_id = '';
    filterForm.year_level = '';
    filterForm.day_of_week = '';
    filterForm.status = '';
    filterForm.per_page = 10;

    filterForm.get(route('schedules.index'), {
        preserveState: true,
        preserveScroll: true,
    });
};

// Watch for search input changes (debounced)
let searchTimeout;
watch(() => filterForm.search, (value) => {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        applyFilters();
    }, 500);
});

// Watch for major change - reset dependent filters
watch(() => filterForm.major_id, (newVal, oldVal) => {
    if (newVal !== oldVal) {
        filterForm.program_id = '';
        filterForm.generation_id = '';
        filterForm.class_id = '';
        applyFilters();
    }
});

// Watch for program change - reset dependent filters
watch(() => filterForm.program_id, (newVal, oldVal) => {
    if (newVal !== oldVal) {
        filterForm.generation_id = '';
        filterForm.class_id = '';
        applyFilters();
    }
});

// Watch for generation change - reset dependent filters
watch(() => filterForm.generation_id, (newVal, oldVal) => {
    if (newVal !== oldVal) {
        filterForm.class_id = '';
        applyFilters();
    }
});

// Watch for other filter changes
watch([
    () => filterForm.class_id,
    () => filterForm.year_level,
    () => filterForm.day_of_week,
    () => filterForm.status,
    () => filterForm.per_page,
], () => {
    applyFilters();
});

const deleteSchedule = (id, className) => {
    Swal.fire({
        title: 'Are you sure?',
        text: `You are about to delete schedule for "${className}". This action cannot be undone!`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc2626',
        cancelButtonColor: '#6b7280',
        confirmButtonText: 'Yes, delete it!',
        cancelButtonText: 'Cancel',
        reverseButtons: true
    }).then((result) => {
        if (result.isConfirmed) {
            router.delete(route('schedules.destroy', id), {
                preserveScroll: true,
                onSuccess: () => {
                    Swal.fire({
                        title: 'Deleted!',
                        text: 'Schedule has been deleted successfully.',
                        icon: 'success',
                        confirmButtonColor: '#2563eb',
                        timer: 2000,
                        timerProgressBar: true
                    });
                },
                onError: () => {
                    Swal.fire({
                        title: 'Error!',
                        text: 'Failed to delete schedule. Please try again.',
                        icon: 'error',
                        confirmButtonColor: '#dc2626'
                    });
                }
            });
        }
    });
};

// Calculate stats
const totalSchedules = props.schedules.total || 0;
const activeSchedules = props.schedules.data?.filter(s => s.status === 'active').length || 0;
const uniqueClasses = new Set(props.schedules.data?.map(s => s.class?.id).filter(Boolean)).size;

// Days of week
const daysOfWeek = [
    { value: 'monday', label: 'Monday' },
    { value: 'tuesday', label: 'Tuesday' },
    { value: 'wednesday', label: 'Wednesday' },
    { value: 'thursday', label: 'Thursday' },
    { value: 'friday', label: 'Friday' },
    { value: 'saturday', label: 'Saturday' },
    { value: 'sunday', label: 'Sunday' },
];

// Format time
const formatTime = (time) => {
    if (!time) return 'N/A';
    const [hours, minutes] = time.split(':');
    const hour = parseInt(hours);
    const ampm = hour >= 12 ? 'PM' : 'AM';
    const hour12 = hour % 12 || 12;
    return `${hour12}:${minutes} ${ampm}`;
};

// Check if any filters are active
const hasActiveFilters = () => {
    return filterForm.search || filterForm.major_id || filterForm.program_id ||
        filterForm.generation_id || filterForm.class_id || filterForm.year_level ||
        filterForm.day_of_week || filterForm.status;
};

// Filtered programs based on selected major
const filteredPrograms = computed(() => {
    if (!filterForm.major_id) {
        return props.programs;
    }
    return props.programs.filter(p => p.major_id == filterForm.major_id);
});

// Filtered generations based on selected program or major
const filteredGenerations = computed(() => {
    if (filterForm.program_id) {
        return props.generations.filter(g => g.program_id == filterForm.program_id);
    }
    if (filterForm.major_id) {
        return props.generations.filter(g => g.program?.major_id == filterForm.major_id);
    }
    return props.generations;
});

// Filtered classes based on selected generation/program/major
const filteredClasses = computed(() => {
    if (filterForm.generation_id) {
        return props.classes.filter(c => c.generation_id == filterForm.generation_id);
    }
    if (filterForm.program_id) {
        return props.classes.filter(c => c.generation?.program_id == filterForm.program_id);
    }
    if (filterForm.major_id) {
        return props.classes.filter(c => c.generation?.program?.major_id == filterForm.major_id);
    }
    return props.classes;
});
</script>

<template>

    <Head title="Schedules" />

    <SidebarLayout>
        <template #header>
            <h2 class="text-xl font-semibold text-gray-800">
                Schedules Management
            </h2>
        </template>

        <div class="space-y-6">
            <!-- Stats Cards -->
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-3">
                <div class="bg-white overflow-hidden shadow rounded-lg">
                    <div class="p-5">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <svg class="h-6 w-6 text-gray-400" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                            </div>
                            <div class="ml-5 w-0 flex-1">
                                <dl>
                                    <dt class="text-sm font-medium text-gray-500 truncate">
                                        Total Schedules
                                    </dt>
                                    <dd class="text-2xl font-semibold text-gray-900">
                                        {{ totalSchedules }}
                                    </dd>
                                </dl>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-white overflow-hidden shadow rounded-lg">
                    <div class="p-5">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <svg class="h-6 w-6 text-green-400" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>
                            <div class="ml-5 w-0 flex-1">
                                <dl>
                                    <dt class="text-sm font-medium text-gray-500 truncate">
                                        Active Schedules
                                    </dt>
                                    <dd class="text-2xl font-semibold text-gray-900">
                                        {{ activeSchedules }}
                                    </dd>
                                </dl>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="bg-white overflow-hidden shadow rounded-lg">
                    <div class="p-5">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <svg class="h-6 w-6 text-gray-400" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                                </svg>
                            </div>
                            <div class="ml-5 w-0 flex-1">
                                <dl>
                                    <dt class="text-sm font-medium text-gray-500 truncate">
                                        Classes Scheduled
                                    </dt>
                                    <dd class="text-2xl font-semibold text-gray-900">
                                        {{ uniqueClasses }}
                                    </dd>
                                </dl>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Main Content Card -->
            <div class="bg-white shadow-sm rounded-lg">
                <!-- Table Header with Add Button -->
                <div class="px-6 py-4 border-b border-gray-200">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-lg font-medium text-gray-900">All Schedules</h3>
                            <p class="mt-1 text-sm text-gray-500">
                                View and manage class schedules
                                <span v-if="hasActiveFilters()" class="text-indigo-600 font-medium">
                                    (filtered)
                                </span>
                            </p>
                        </div>
                        <Link :href="route('schedules.create')"
                            class="inline-flex items-center rounded-md bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition-colors whitespace-nowrap">
                            <svg class="mr-2 h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 4v16m8-8H4" />
                            </svg>
                            Add Schedule
                        </Link>
                    </div>
                </div>

                <!-- Filters Panel - Always Visible -->
                <div class="bg-gray-50 px-6 py-4 border-b border-gray-200">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-8">
                        <!-- Search -->
                        <div class="lg:col-span-2">
                            <label for="search" class="block text-sm font-medium text-gray-700 mb-1">Search</label>
                            <input v-model="filterForm.search" type="text" id="search"
                                placeholder="Class, subject, teacher..."
                                class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                        </div>

                        <!-- Major -->
                        <div>
                            <label for="major" class="block text-sm font-medium text-gray-700 mb-1">Major</label>
                            <select v-model="filterForm.major_id" id="major"
                                class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                                <option value="">All Majors</option>
                                <option v-for="major in majors" :key="major.id" :value="major.id">
                                    {{ major.name }}
                                </option>
                            </select>
                        </div>

                        <!-- Program -->
                        <div>
                            <label for="program" class="block text-sm font-medium text-gray-700 mb-1">Program</label>
                            <select v-model="filterForm.program_id" id="program"
                                :disabled="!filterForm.major_id && programs.length > 20"
                                class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm disabled:bg-gray-100 disabled:cursor-not-allowed">
                                <option value="">All Programs</option>
                                <option v-for="program in filteredPrograms" :key="program.id" :value="program.id">
                                    {{ program.name }}
                                </option>
                            </select>
                        </div>

                        <!-- Generation -->
                        <div>
                            <label for="generation"
                                class="block text-sm font-medium text-gray-700 mb-1">Generation</label>
                            <select v-model="filterForm.generation_id" id="generation"
                                :disabled="!filterForm.program_id && !filterForm.major_id && generations.length > 20"
                                class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm disabled:bg-gray-100 disabled:cursor-not-allowed">
                                <option value="">All Generations</option>
                                <option v-for="gen in filteredGenerations" :key="gen.id" :value="gen.id">
                                    Gen {{ gen.generation_number }} ({{ gen.year }})
                                </option>
                            </select>
                        </div>

                        <!-- Class -->
                        <div>
                            <label for="class" class="block text-sm font-medium text-gray-700 mb-1">Class</label>
                            <select v-model="filterForm.class_id" id="class"
                                :disabled="!filterForm.generation_id && !filterForm.program_id && !filterForm.major_id && classes.length > 20"
                                class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm disabled:bg-gray-100 disabled:cursor-not-allowed">
                                <option value="">All Classes</option>
                                <option v-for="cls in filteredClasses" :key="cls.id" :value="cls.id">
                                    {{ cls.name }} ({{ cls.code }})
                                </option>
                            </select>
                        </div>

                        <!-- Year Level -->
                        <div>
                            <label for="year_level" class="block text-sm font-medium text-gray-700 mb-1">Year</label>
                            <select v-model="filterForm.year_level" id="year_level"
                                class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                                <option value="">All Years</option>
                                <option :value="1">Year 1</option>
                                <option :value="2">Year 2</option>
                                <option :value="3">Year 3</option>
                                <option :value="4">Year 4</option>
                                <option :value="5">Year 5</option>
                                <option :value="6">Year 6</option>
                            </select>
                        </div>

                        <!-- Day of Week -->
                        <div>
                            <label for="day_of_week" class="block text-sm font-medium text-gray-700 mb-1">Day</label>
                            <select v-model="filterForm.day_of_week" id="day_of_week"
                                class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                                <option value="">All Days</option>
                                <option v-for="day in daysOfWeek" :key="day.value" :value="day.value">
                                    {{ day.label }}
                                </option>
                            </select>
                        </div>
                    </div>

                    <!-- Second Row -->
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-8 mt-4">
                        <!-- Status -->
                        <div>
                            <label for="status" class="block text-sm font-medium text-gray-700 mb-1">Status</label>
                            <select v-model="filterForm.status" id="status"
                                class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                                <option value="">All Statuses</option>
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                        </div>

                        <!-- Spacer -->
                        <div class="lg:col-span-5"></div>

                        <!-- Per Page and Actions -->
                        <div class="lg:col-span-2 flex items-end justify-end gap-3">
                            <div class="flex items-center space-x-2">
                                <label for="per_page" class="text-sm font-medium text-gray-700">Show:</label>
                                <select v-model="filterForm.per_page" id="per_page"
                                    class="rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                                    <option :value="10">10</option>
                                    <option :value="25">25</option>
                                    <option :value="50">50</option>
                                    <option :value="100">100</option>
                                </select>
                            </div>
                            <button v-if="hasActiveFilters()" @click="resetFilters" type="button"
                                class="inline-flex items-center rounded-md bg-white px-3 py-2 text-sm font-semibold text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 hover:bg-gray-50 transition-colors whitespace-nowrap">
                                <svg class="mr-1.5 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M6 18L18 6M6 6l12 12" />
                                </svg>
                                Clear
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Empty State -->
                <div v-if="schedules.data.length === 0" class="text-center py-12 px-6">
                    <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                    <h3 class="mt-2 text-sm font-semibold text-gray-900">
                        {{ hasActiveFilters() ? 'No schedules found' : 'No schedules' }}
                    </h3>
                    <p class="mt-1 text-sm text-gray-500">
                        <span v-if="hasActiveFilters()">
                            Try adjusting your filters to find what you're looking for.
                        </span>
                        <span v-else>
                            Get started by creating a new schedule.
                        </span>
                    </p>
                    <div class="mt-6">
                        <button v-if="hasActiveFilters()" @click="resetFilters" type="button"
                            class="inline-flex items-center rounded-md bg-white px-3 py-2 text-sm font-semibold text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 hover:bg-gray-50 mr-3">
                            Clear Filters
                        </button>
                        <Link :href="route('schedules.create')"
                            class="inline-flex items-center rounded-md bg-indigo-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">
                            <svg class="mr-1.5 h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 4v16m8-8H4" />
                            </svg>
                            New Schedule
                        </Link>
                    </div>
                </div>

                <!-- Table -->
                <div v-else class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th scope="col"
                                    class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                    #
                                </th>
                                <th scope="col"
                                    class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                    Class
                                </th>
                                <th scope="col"
                                    class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                    Subject
                                </th>
                                <th scope="col"
                                    class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                    Teacher
                                </th>
                                <th scope="col"
                                    class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                    Day
                                </th>
                                <th scope="col"
                                    class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                    Time
                                </th>
                                <th scope="col"
                                    class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                                    Status
                                </th>
                                <th scope="col"
                                    class="px-6 py-3 text-right text-xs font-medium uppercase tracking-wider text-gray-500">
                                    Actions
                                </th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200 bg-white">
                            <tr v-for="(schedule, index) in schedules.data" :key="schedule.id"
                                class="hover:bg-gray-50 transition-colors">
                                <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-900">
                                    {{ schedules.from + index }}
                                </td>
                                <td class="px-6 py-4">
                                    <div class="text-sm font-medium text-gray-900">
                                        {{ schedule.class?.name || 'N/A' }}
                                    </div>
                                    <div class="text-sm text-gray-500">
                                        {{ schedule.class?.code || '' }} • Year {{ schedule.class?.year_level || 'N/A'
                                        }}
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="text-sm">
                                        <span
                                            class="inline-flex items-center rounded-full bg-indigo-100 px-2.5 py-0.5 text-xs font-medium text-indigo-800">
                                            {{ schedule.subject?.code || 'N/A' }}
                                        </span>
                                        <div class="mt-1 text-gray-900">
                                            {{ schedule.subject?.name || 'N/A' }}
                                        </div>
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-500">
                                    {{ schedule.teacher?.name || 'N/A' }}
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-sm">
                                    <span
                                        class="inline-flex items-center rounded-full bg-blue-100 px-2.5 py-0.5 text-xs font-medium text-blue-800 capitalize">
                                        {{ schedule.day_of_week }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-500">
                                    {{ formatTime(schedule.start_time) }} - {{ formatTime(schedule.end_time) }}
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-sm">
                                    <span v-if="schedule.status === 'active'"
                                        class="inline-flex items-center rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-medium text-green-800">
                                        Active
                                    </span>
                                    <span v-else
                                        class="inline-flex items-center rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-800">
                                        Inactive
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-6 py-4 text-right text-sm font-medium space-x-3">
                                    <Link :href="route('schedules.edit', schedule.id)"
                                        class="inline-flex items-center text-indigo-600 hover:text-indigo-900 transition-colors"
                                        title="Edit">
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                        </svg>
                                    </Link>
                                    <button @click="deleteSchedule(schedule.id, schedule.class?.name)"
                                        class="inline-flex items-center text-red-600 hover:text-red-900 transition-colors"
                                        title="Delete">
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                        </svg>
                                    </button>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination -->
                <Pagination v-if="schedules.data.length > 0" :data="schedules" :preserve-query="filters" />
            </div>
        </div>
    </SidebarLayout>
</template>