<script setup>
import SidebarLayout from '@/Layouts/SidebarLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ref, computed } from 'vue';

const props = defineProps({
    teacher: {
        type: Object,
        required: true,
    },
    schedulesByDay: {
        type: Object,
        default: () => ({}),
    },
    allSchedules: {
        type: Array,
        default: () => [],
    },
    statistics: {
        type: Object,
        required: true,
    },
    classes: {
        type: Array,
        default: () => [],
    },
    subjects: {
        type: Array,
        default: () => [],
    },
    currentDay: {
        type: String,
        required: true,
    },
});

// Filters
const selectedView = ref('week'); // 'week' or 'list'
const selectedClass = ref(null);
const selectedSubject = ref(null);
const selectedDay = ref('all');

// Day order for display
const dayOrder = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];

// Filtered schedules
const filteredSchedules = computed(() => {
    let filtered = props.allSchedules;

    if (selectedClass.value) {
        filtered = filtered.filter(s => s.class_id === selectedClass.value);
    }

    if (selectedSubject.value) {
        filtered = filtered.filter(s => s.subject_id === selectedSubject.value);
    }

    if (selectedDay.value !== 'all') {
        filtered = filtered.filter(s => s.day_of_week === selectedDay.value);
    }

    return filtered;
});

// Filtered schedules by day
const filteredSchedulesByDay = computed(() => {
    const grouped = {};
    filteredSchedules.value.forEach(schedule => {
        const day = schedule.day_of_week;
        if (!grouped[day]) {
            grouped[day] = [];
        }
        grouped[day].push(schedule);
    });
    return grouped;
});

// Format time
const formatTime = (time) => {
    if (!time) return 'N/A';
    
    const [h, m] = time.split(':');
    let hours = parseInt(h);
    const minutes = m;
    const ampm = hours >= 12 ? 'PM' : 'AM';
    hours = hours % 12 || 12;
    return `${hours}:${minutes} ${ampm}`;
};

// Get day display name
const getDayName = (day) => {
    return day.charAt(0).toUpperCase() + day.slice(1);
};

// Check if day is today
const isToday = (day) => {
    return day === props.currentDay;
};

// Clear filters
const clearFilters = () => {
    selectedClass.value = null;
    selectedSubject.value = null;
    selectedDay.value = 'all';
};

// Calculate duration
const getDuration = (startTime, endTime) => {
    const start = new Date(`2000-01-01T${startTime}`);
    const end = new Date(`2000-01-01T${endTime}`);
    const minutes = (end - start) / 1000 / 60;
    const hours = Math.floor(minutes / 60);
    const mins = minutes % 60;
    
    if (hours > 0 && mins > 0) {
        return `${hours}h ${mins}m`;
    } else if (hours > 0) {
        return `${hours}h`;
    } else {
        return `${mins}m`;
    }
};

// Get time slot position for visual schedule
const getTimeSlotPosition = (startTime) => {
    const [hours, minutes] = startTime.split(':').map(Number);
    const totalMinutes = hours * 60 + minutes;
    const startOfDay = 7 * 60; // 7 AM
    const position = ((totalMinutes - startOfDay) / 60) * 80; // 80px per hour
    return Math.max(0, position);
};

// Get time slot height
const getTimeSlotHeight = (startTime, endTime) => {
    const start = new Date(`2000-01-01T${startTime}`);
    const end = new Date(`2000-01-01T${endTime}`);
    const minutes = (end - start) / 1000 / 60;
    return (minutes / 60) * 80; // 80px per hour
};

// Color for each subject
const getSubjectColor = (index) => {
    const colors = [
        'bg-blue-100 text-blue-800 border-blue-300',
        'bg-green-100 text-green-800 border-green-300',
        'bg-purple-100 text-purple-800 border-purple-300',
        'bg-pink-100 text-pink-800 border-pink-300',
        'bg-orange-100 text-orange-800 border-orange-300',
        'bg-teal-100 text-teal-800 border-teal-300',
        'bg-indigo-100 text-indigo-800 border-indigo-300',
        'bg-red-100 text-red-800 border-red-300',
    ];
    return colors[index % colors.length];
};

// Active filters count
const activeFiltersCount = computed(() => {
    let count = 0;
    if (selectedClass.value) count++;
    if (selectedSubject.value) count++;
    if (selectedDay.value !== 'all') count++;
    return count;
});
</script>

<template>
    <Head title="My Schedule" />

    <SidebarLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <div>
                    <h2 class="text-xl font-semibold text-gray-800">
                        My Teaching Schedule
                    </h2>
                    <p class="mt-1 text-sm text-gray-600">
                        View and manage your weekly teaching schedule
                    </p>
                </div>
                <!-- <Link :href="route('dashboard.teacher')"
                    class="inline-flex items-center gap-2 px-4 py-2 bg-white border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50 transition-colors shadow-sm">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
                    </svg>
                    Dashboard
                </Link> -->
            </div>
        </template>

        <div class="space-y-6">
            <!-- Statistics Cards -->
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                <div class="bg-white overflow-hidden shadow rounded-lg">
                    <div class="p-5">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <svg class="h-6 w-6 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                            </div>
                            <div class="ml-5 w-0 flex-1">
                                <dl>
                                    <dt class="text-sm font-medium text-gray-500 truncate">
                                        Total Classes
                                    </dt>
                                    <dd class="text-2xl font-semibold text-gray-900">
                                        {{ statistics.total_schedules }}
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
                                <svg class="h-6 w-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </div>
                            <div class="ml-5 w-0 flex-1">
                                <dl>
                                    <dt class="text-sm font-medium text-gray-500 truncate">
                                        Hours/Week
                                    </dt>
                                    <dd class="text-2xl font-semibold text-gray-900">
                                        {{ statistics.total_hours_per_week }}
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
                                <svg class="h-6 w-6 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                                </svg>
                            </div>
                            <div class="ml-5 w-0 flex-1">
                                <dl>
                                    <dt class="text-sm font-medium text-gray-500 truncate">
                                        Subjects
                                    </dt>
                                    <dd class="text-2xl font-semibold text-gray-900">
                                        {{ statistics.total_subjects }}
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
                                <svg class="h-6 w-6 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                                </svg>
                            </div>
                            <div class="ml-5 w-0 flex-1">
                                <dl>
                                    <dt class="text-sm font-medium text-gray-500 truncate">
                                        Classes
                                    </dt>
                                    <dd class="text-2xl font-semibold text-gray-900">
                                        {{ statistics.total_classes }}
                                    </dd>
                                </dl>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Filters and View Toggle -->
            <div class="bg-white shadow-sm rounded-lg p-4">
                <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                    <div class="flex flex-wrap items-center gap-3">
                        <!-- View Toggle -->
                        <div class="inline-flex rounded-md shadow-sm" role="group">
                            <button
                                @click="selectedView = 'week'"
                                :class="[
                                    'px-4 py-2 text-sm font-medium border rounded-l-lg',
                                    selectedView === 'week'
                                        ? 'bg-indigo-600 text-white border-indigo-600'
                                        : 'bg-white text-gray-700 border-gray-300 hover:bg-gray-50'
                                ]"
                            >
                                <svg class="h-5 w-5 inline mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                </svg>
                                Week View
                            </button>
                            <button
                                @click="selectedView = 'list'"
                                :class="[
                                    'px-4 py-2 text-sm font-medium border rounded-r-lg',
                                    selectedView === 'list'
                                        ? 'bg-indigo-600 text-white border-indigo-600'
                                        : 'bg-white text-gray-700 border-gray-300 hover:bg-gray-50'
                                ]"
                            >
                                <svg class="h-5 w-5 inline mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 10h16M4 14h16M4 18h16" />
                                </svg>
                                List View
                            </button>
                        </div>

                        <!-- Filters -->
                        <select v-model="selectedClass" class="rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                            <option :value="null">All Classes</option>
                            <option v-for="cls in classes" :key="cls.id" :value="cls.id">{{ cls.name }}</option>
                        </select>

                        <select v-model="selectedSubject" class="rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                            <option :value="null">All Subjects</option>
                            <option v-for="subject in subjects" :key="subject.id" :value="subject.id">{{ subject.name }}</option>
                        </select>

                        <select v-model="selectedDay" class="rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                            <option value="all">All Days</option>
                            <option value="monday">Monday</option>
                            <option value="tuesday">Tuesday</option>
                            <option value="wednesday">Wednesday</option>
                            <option value="thursday">Thursday</option>
                            <option value="friday">Friday</option>
                            <option value="saturday">Saturday</option>
                            <option value="sunday">Sunday</option>
                        </select>

                        <button
                            v-if="activeFiltersCount > 0"
                            @click="clearFilters"
                            class="inline-flex items-center px-3 py-2 border border-gray-300 shadow-sm text-sm font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500"
                        >
                            <svg class="h-4 w-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                            </svg>
                            Clear ({{ activeFiltersCount }})
                        </button>
                    </div>

                    <div class="text-sm text-gray-500">
                        Showing {{ filteredSchedules.length }} of {{ allSchedules.length }} classes
                    </div>
                </div>
            </div>

            <!-- Empty State -->
            <div v-if="filteredSchedules.length === 0" class="bg-white shadow-sm rounded-lg p-12 text-center">
                <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                </svg>
                <h3 class="mt-2 text-sm font-semibold text-gray-900">No schedules found</h3>
                <p class="mt-1 text-sm text-gray-500">Try adjusting your filters</p>
                <button
                    @click="clearFilters"
                    class="mt-4 inline-flex items-center px-4 py-2 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-indigo-600 hover:bg-indigo-700"
                >
                    Clear Filters
                </button>
            </div>

            <!-- Week View -->
            <div v-else-if="selectedView === 'week'" class="space-y-4">
                <div
                    v-for="day in dayOrder"
                    :key="day"
                    v-show="filteredSchedulesByDay[day]"
                    class="bg-white shadow-sm rounded-lg overflow-hidden"
                >
                    <div :class="[
                        'px-6 py-3 border-b',
                        isToday(day) ? 'bg-indigo-600 text-white' : 'bg-gray-50 text-gray-700'
                    ]">
                        <div class="flex items-center justify-between">
                            <h3 class="text-lg font-semibold">
                                {{ getDayName(day) }}
                                <span v-if="isToday(day)" class="ml-2 text-sm font-normal">(Today)</span>
                            </h3>
                            <span :class="[
                                'text-sm font-medium',
                                isToday(day) ? 'text-indigo-100' : 'text-gray-500'
                            ]">
                                {{ filteredSchedulesByDay[day]?.length || 0 }} {{ filteredSchedulesByDay[day]?.length === 1 ? 'class' : 'classes' }}
                            </span>
                        </div>
                    </div>

                    <div class="p-6">
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                            <div
                                v-for="(schedule, idx) in filteredSchedulesByDay[day]"
                                :key="schedule.id"
                                :class="[
                                    'border-2 rounded-lg p-4 hover:shadow-md transition-all cursor-pointer',
                                    getSubjectColor(idx)
                                ]"
                                @click="$inertia.visit(route('teacher.class.students', schedule.class_id))"
                            >
                                <div class="flex items-start justify-between mb-3">
                                    <div class="flex-1 min-w-0">
                                        <h4 class="text-sm font-bold truncate">
                                            {{ schedule.subject.name }}
                                        </h4>
                                        <p class="text-xs opacity-75 mt-1">
                                            {{ schedule.subject.code }}
                                        </p>
                                    </div>
                                    <svg class="h-5 w-5 flex-shrink-0 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                    </svg>
                                </div>

                                <div class="space-y-2 text-xs">
                                    <div class="flex items-center">
                                        <svg class="h-4 w-4 mr-2 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                        <span class="font-medium">{{ formatTime(schedule.start_time) }} - {{ formatTime(schedule.end_time) }}</span>
                                    </div>
                                    <div class="flex items-center">
                                        <svg class="h-4 w-4 mr-2 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                                        </svg>
                                        <span class="truncate">{{ schedule.class.name }}</span>
                                    </div>
                                    <div class="flex items-center">
                                        <svg class="h-4 w-4 mr-2 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                        </svg>
                                        <span class="truncate">{{ schedule.class.room || 'No room' }}</span>
                                    </div>
                                    <div class="flex items-center justify-between mt-3 pt-2 border-t border-current opacity-50">
                                        <span>Duration: {{ getDuration(schedule.start_time, schedule.end_time) }}</span>
                                        <span>{{ schedule.class.generation?.program?.name }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- List View -->
            <div v-else class="bg-white shadow-sm rounded-lg overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Day
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Time
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Subject
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Class
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Room
                                </th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Duration
                                </th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 uppercase tracking-wider">
                                    Actions
                                </th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <tr
                                v-for="schedule in filteredSchedules"
                                :key="schedule.id"
                                :class="isToday(schedule.day_of_week) ? 'bg-indigo-50' : 'hover:bg-gray-50'"
                            >
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center">
                                        <span :class="[
                                            'inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium',
                                            isToday(schedule.day_of_week) ? 'bg-indigo-600 text-white' : 'bg-gray-100 text-gray-800'
                                        ]">
                                            {{ getDayName(schedule.day_of_week) }}
                                        </span>
                                        <span v-if="isToday(schedule.day_of_week)" class="ml-2 text-xs font-medium text-indigo-600">
                                            Today
                                        </span>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                    <div class="font-medium">{{ formatTime(schedule.start_time) }}</div>
                                    <div class="text-gray-500">{{ formatTime(schedule.end_time) }}</div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="text-sm font-medium text-gray-900">{{ schedule.subject.name }}</div>
                                    <div class="text-sm text-gray-500">{{ schedule.subject.code }}</div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="text-sm font-medium text-gray-900">{{ schedule.class.name }}</div>
                                    <div class="text-sm text-gray-500">{{ schedule.class.generation?.program?.name }}</div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    {{ schedule.class.room || 'N/A' }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                                    {{ getDuration(schedule.start_time, schedule.end_time) }}
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                    <Link
                                        :href="route('teacher.class.students', schedule.class_id)"
                                        class="text-indigo-600 hover:text-indigo-900"
                                    >
                                        View Class
                                    </Link>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </SidebarLayout>
</template>