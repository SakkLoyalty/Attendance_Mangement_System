<script setup>
import SidebarLayout from '@/Layouts/SidebarLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ref, computed, onMounted, onUnmounted } from 'vue';

const props = defineProps({
    teacher: Object,
    todaySchedules: Array,
    weeklySchedules: Object,
    stats: Object,
    todayAttendanceStats: Object,
    serverTime: String,
    serverTimestamp: Number,
    todayDate: String,
    currentDay: String,
});

const currentTime = ref(new Date());

// Format time
const formatTime = (time) => {
    if (!time) return 'N/A';
    const [hours, minutes] = time.split(':');
    const hour = parseInt(hours);
    const ampm = hour >= 12 ? 'PM' : 'AM';
    const hour12 = hour % 12 || 12;
    return `${hour12}:${minutes} ${ampm}`;
};

// Update current time
let timeInterval = null;
onMounted(() => {
    currentTime.value = new Date(props.serverTimestamp);
    timeInterval = setInterval(() => {
        currentTime.value = new Date(Date.now());
    }, 1000);
});

onUnmounted(() => {
    if (timeInterval) clearInterval(timeInterval);
});

const currentTimeDisplay = computed(() => {
    return currentTime.value.toLocaleTimeString('en-US', {
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit'
    });
});

// Check if schedule is currently active
const isCurrentlyActive = (schedule) => {
    const now = new Date();
    const currentDay = ['sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday'][now.getDay()];
    
    if (schedule.day_of_week !== currentDay) return false;
    
    const currentTime = `${String(now.getHours()).padStart(2, '0')}:${String(now.getMinutes()).padStart(2, '0')}`;
    
    return currentTime >= schedule.start_time && currentTime <= schedule.end_time;
};

const daysOfWeek = [
    { key: 'monday', label: 'Monday' },
    { key: 'tuesday', label: 'Tuesday' },
    { key: 'wednesday', label: 'Wednesday' },
    { key: 'thursday', label: 'Thursday' },
    { key: 'friday', label: 'Friday' },
    { key: 'saturday', label: 'Saturday' },
    { key: 'sunday', label: 'Sunday' },
];
</script>

<template>
    <Head title="Teacher Dashboard" />

    <SidebarLayout>
        <template #header>
            <div>
                <h2 class="text-xl font-semibold text-gray-800">
                    Welcome, {{ teacher.name }}
                </h2>
                <p class="mt-1 text-sm text-gray-600">
                    {{ currentDay }}, {{ todayDate }} • {{ currentTimeDisplay }}
                </p>
            </div>
        </template>

        <div class="space-y-6">
            <!-- Stats Overview -->
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <div class="bg-gradient-to-br from-blue-500 to-blue-600 rounded-xl shadow-lg p-6 text-white">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-blue-100">Classes</p>
                            <p class="text-3xl font-bold mt-2">{{ stats.classes }}</p>
                        </div>
                        <div class="bg-white/20 rounded-lg p-3">
                            <svg class="h-8 w-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                            </svg>
                        </div>
                    </div>
                </div>

                <div class="bg-gradient-to-br from-green-500 to-green-600 rounded-xl shadow-lg p-6 text-white">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-green-100">Students</p>
                            <p class="text-3xl font-bold mt-2">{{ stats.students }}</p>
                        </div>
                        <div class="bg-white/20 rounded-lg p-3">
                            <svg class="h-8 w-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                            </svg>
                        </div>
                    </div>
                </div>

                <div class="bg-gradient-to-br from-purple-500 to-purple-600 rounded-xl shadow-lg p-6 text-white">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-purple-100">Subjects</p>
                            <p class="text-3xl font-bold mt-2">{{ stats.subjects }}</p>
                        </div>
                        <div class="bg-white/20 rounded-lg p-3">
                            <svg class="h-8 w-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                            </svg>
                        </div>
                    </div>
                </div>

                <div class="bg-gradient-to-br from-orange-500 to-orange-600 rounded-xl shadow-lg p-6 text-white">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-orange-100">Today's Classes</p>
                            <p class="text-3xl font-bold mt-2">{{ stats.todaySchedules }}</p>
                        </div>
                        <div class="bg-white/20 rounded-lg p-3">
                            <svg class="h-8 w-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Today's Attendance Stats -->
            <div v-if="todayAttendanceStats.total > 0" class="bg-white rounded-xl shadow-sm p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Today's Attendance</h3>
                <div class="grid grid-cols-2 md:grid-cols-5 gap-4">
                    <div class="text-center">
                        <div class="text-2xl font-bold text-gray-900">{{ todayAttendanceStats.total }}</div>
                        <div class="text-sm text-gray-600 mt-1">Total</div>
                    </div>
                    <div class="text-center">
                        <div class="text-2xl font-bold text-green-600">{{ todayAttendanceStats.present }}</div>
                        <div class="text-sm text-gray-600 mt-1">Present</div>
                    </div>
                    <div class="text-center">
                        <div class="text-2xl font-bold text-yellow-600">{{ todayAttendanceStats.late }}</div>
                        <div class="text-sm text-gray-600 mt-1">Late</div>
                    </div>
                    <div class="text-center">
                        <div class="text-2xl font-bold text-red-600">{{ todayAttendanceStats.missed }}</div>
                        <div class="text-sm text-gray-600 mt-1">Missed</div>
                    </div>
                    <div class="text-center">
                        <div class="text-2xl font-bold text-indigo-600">{{ todayAttendanceStats.rate }}%</div>
                        <div class="text-sm text-gray-600 mt-1">Rate</div>
                    </div>
                </div>
            </div>

            <!-- Today's Schedule -->
            <div class="bg-white rounded-xl shadow-sm">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h3 class="text-lg font-semibold text-gray-900">Today's Schedule</h3>
                    <p class="text-sm text-gray-600 mt-1">{{ todaySchedules.length }} classes scheduled</p>
                </div>

                <div v-if="todaySchedules.length > 0" class="divide-y divide-gray-200">
                    <div
                        v-for="schedule in todaySchedules"
                        :key="schedule.id"
                        :class="[
                            'p-6 hover:bg-gray-50 transition-colors',
                            isCurrentlyActive(schedule) ? 'bg-green-50 border-l-4 border-green-500' : ''
                        ]"
                    >
                        <div class="flex items-start justify-between">
                            <div class="flex-1">
                                <div class="flex items-center gap-3 mb-2">
                                    <h4 class="text-lg font-semibold text-gray-900">
                                        {{ schedule.subject?.name || 'No Subject' }}
                                    </h4>
                                    <span v-if="isCurrentlyActive(schedule)" class="bg-green-500 text-white text-xs font-medium px-3 py-1 rounded-full animate-pulse">
                                        Live Now
                                    </span>
                                </div>
                                <div class="space-y-1 text-sm text-gray-600">
                                    <div class="flex items-center">
                                        <svg class="h-4 w-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                        {{ formatTime(schedule.start_time) }} - {{ formatTime(schedule.end_time) }}
                                    </div>
                                    <div class="flex items-center">
                                        <svg class="h-4 w-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                                        </svg>
                                        {{ schedule.class?.name || 'No Class' }}
                                    </div>
                                </div>
                            </div>
                            <Link
                                :href="route('teacher.class.students', schedule.class_id)"
                                class="px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 text-sm font-medium transition-colors"
                            >
                                View Students
                            </Link>
                        </div>
                    </div>
                </div>

                <div v-else class="text-center py-12 px-6">
                    <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                    <h3 class="mt-2 text-sm font-semibold text-gray-900">No classes today</h3>
                    <p class="mt-1 text-sm text-gray-500">Enjoy your day off!</p>
                </div>
            </div>

            <!-- Weekly Schedule Overview -->
            <div class="bg-white rounded-xl shadow-sm p-6">
                <h3 class="text-lg font-semibold text-gray-900 mb-4">Weekly Schedule</h3>
                <div class="space-y-3">
                    <div
                        v-for="day in daysOfWeek"
                        :key="day.key"
                        class="flex items-center justify-between p-4 bg-gray-50 rounded-lg hover:bg-gray-100 transition-colors"
                    >
                        <div class="flex items-center gap-3">
                            <div :class="[
                                'w-12 h-12 rounded-full flex items-center justify-center text-sm font-bold',
                                day.key === currentDay.toLowerCase() ? 'bg-indigo-600 text-white' : 'bg-gray-200 text-gray-600'
                            ]">
                                {{ day.label.substring(0, 3) }}
                            </div>
                            <div>
                                <div class="font-medium text-gray-900">{{ day.label }}</div>
                                <div class="text-sm text-gray-600">
                                    {{ weeklySchedules[day.key]?.length || 0 }} classes
                                </div>
                            </div>
                        </div>
                        <div v-if="weeklySchedules[day.key]?.length > 0" class="text-sm text-gray-600">
                            {{ formatTime(weeklySchedules[day.key][0].start_time) }} - {{ formatTime(weeklySchedules[day.key][weeklySchedules[day.key].length - 1].end_time) }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </SidebarLayout>
</template>