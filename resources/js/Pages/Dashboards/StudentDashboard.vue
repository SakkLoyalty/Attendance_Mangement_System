<script setup>
import SidebarLayout from '@/Layouts/SidebarLayout.vue';
import { Head } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    stats: {
        type: Object,
        default: null,
    },
    student: {
        type: Object,
        default: null,
    },
    message: {
        type: String,
        default: null,
    },
});

// Calculate attendance percentage
const attendanceRate = computed(() => {
    if (!props.stats?.myAttendance) return 0;
    const total = props.stats.myAttendance.total;
    if (total === 0) return 0;
    return Math.round((props.stats.myAttendance.present / total) * 100);
});

// Format time
const formatTime = (time) => {
    if (!time) return '';
    return time.substring(0, 5); // Remove seconds
};

// Get day name
const getDayName = (day) => {
    return day.charAt(0).toUpperCase() + day.slice(1);
};
</script>

<template>

    <Head title="Student Dashboard" />

    <SidebarLayout>
        <template #header>
            <h2 class="text-2xl font-bold text-gray-800">
                Welcome, {{ student?.name }}!
            </h2>
        </template>

        <!-- Error Message if no student profile -->
        <div v-if="message" class="rounded-md bg-yellow-50 p-4 mb-6">
            <div class="flex">
                <div class="flex-shrink-0">
                    <svg class="h-5 w-5 text-yellow-400" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd"
                            d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z"
                            clip-rule="evenodd" />
                    </svg>
                </div>
                <div class="ml-3">
                    <h3 class="text-sm font-medium text-yellow-800">{{ message }}</h3>
                </div>
            </div>
        </div>

        <div v-else class="space-y-6">
            <!-- Student Info Card -->
            <div class="bg-white shadow rounded-lg p-6">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Student Information</h3>
                <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <div>
                        <dt class="text-sm font-medium text-gray-500">Student ID</dt>
                        <dd class="mt-1 text-sm text-gray-900">{{ student.student_id }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm font-medium text-gray-500">Email</dt>
                        <dd class="mt-1 text-sm text-gray-900">{{ student.email }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm font-medium text-gray-500">Phone</dt>
                        <dd class="mt-1 text-sm text-gray-900">{{ student.phone || 'Not provided' }}</dd>
                    </div>
                    <div>
                        <dt class="text-sm font-medium text-gray-500">Status</dt>
                        <dd class="mt-1">
                            <span :class="[
                                'inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium',
                                student.status === 'active' ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'
                            ]">
                                {{ student.status }}
                            </span>
                        </dd>
                    </div>
                </dl>
            </div>

            <!-- Attendance Overview -->
            <div class="bg-white shadow rounded-lg">
                <div class="px-6 py-5 border-b border-gray-200">
                    <h3 class="text-lg font-medium text-gray-900">My Attendance Overview</h3>
                    <p class="mt-1 text-sm text-gray-500">Your overall attendance rate: {{ attendanceRate }}%</p>
                </div>
                <div class="p-6">
                    <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
                        <!-- Present -->
                        <div class="bg-green-50 overflow-hidden rounded-lg px-4 py-5">
                            <dt class="text-sm font-medium text-green-600 truncate">Present</dt>
                            <dd class="mt-1 text-3xl font-semibold text-green-900">
                                {{ stats.myAttendance.present }}
                            </dd>
                        </div>

                        <!-- Late -->
                        <div class="bg-amber-50 overflow-hidden rounded-lg px-4 py-5">
                            <dt class="text-sm font-medium text-amber-600 truncate">Late</dt>
                            <dd class="mt-1 text-3xl font-semibold text-amber-900">
                                {{ stats.myAttendance.late }}
                            </dd>
                        </div>

                        <!-- Absent -->
                        <div class="bg-red-50 overflow-hidden rounded-lg px-4 py-5">
                            <dt class="text-sm font-medium text-red-600 truncate">Absent</dt>
                            <dd class="mt-1 text-3xl font-semibold text-red-900">
                                {{ stats.myAttendance.absent }}
                            </dd>
                        </div>
                    </div>

                    <!-- Progress Bar -->
                    <div class="mt-6">
                        <div class="flex items-center justify-between mb-2">
                            <span class="text-sm font-medium text-gray-700">Overall Attendance</span>
                            <span class="text-sm font-semibold text-gray-900">{{ attendanceRate }}%</span>
                        </div>
                        <div class="w-full bg-gray-200 rounded-full h-4">
                            <div class="bg-green-600 h-4 rounded-full transition-all duration-500"
                                :style="{ width: attendanceRate + '%' }"></div>
                        </div>
                    </div>

                    <!-- Total -->
                    <div class="mt-6 pt-5 border-t border-gray-200 text-center">
                        <div class="text-3xl font-bold text-gray-900">
                            {{ stats.myAttendance.total }}
                        </div>
                        <div class="text-sm text-gray-500">Total attendance records</div>
                    </div>
                </div>
            </div>

            <!-- Today's Status -->
            <div v-if="stats.todayAttendance" class="bg-white shadow rounded-lg p-6">
                <h3 class="text-lg font-medium text-gray-900 mb-4">Today's Attendance</h3>
                <div class="flex items-center">
                    <div class="flex-shrink-0">
                        <svg v-if="stats.todayAttendance.status === 'present'" class="h-12 w-12 text-green-500"
                            fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <svg v-else-if="stats.todayAttendance.status === 'late'" class="h-12 w-12 text-amber-500"
                            fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <svg v-else class="h-12 w-12 text-red-500" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <div class="ml-4">
                        <p class="text-sm text-gray-500">Status</p>
                        <p class="text-xl font-semibold capitalize" :class="{
                            'text-green-600': stats.todayAttendance.status === 'present',
                            'text-amber-600': stats.todayAttendance.status === 'late',
                            'text-red-600': stats.todayAttendance.status === 'absent'
                        }">
                            {{ stats.todayAttendance.status }}
                        </p>
                        <p class="text-sm text-gray-500 mt-1">
                            Check-in time: {{ formatTime(stats.todayAttendance.check_in_time) }}
                        </p>
                    </div>
                </div>
            </div>

            <!-- Upcoming Schedules -->
            <div v-if="stats.upcomingSchedules && stats.upcomingSchedules.length > 0"
                class="bg-white shadow rounded-lg">
                <div class="px-6 py-5 border-b border-gray-200">
                    <h3 class="text-lg font-medium text-gray-900">My Upcoming Classes</h3>
                </div>
                <div class="divide-y divide-gray-200">
                    <div v-for="schedule in stats.upcomingSchedules" :key="schedule.id"
                        class="px-6 py-4 hover:bg-gray-50 transition-colors">
                        <div class="flex items-center justify-between">
                            <div class="flex-1">
                                <div class="flex items-center">
                                    <span
                                        class="inline-flex items-center rounded-full bg-blue-100 px-2.5 py-0.5 text-xs font-medium text-blue-800 capitalize">
                                        {{ getDayName(schedule.day_of_week) }}
                                    </span>
                                    <span class="ml-2 text-sm font-medium text-gray-900">
                                        {{ formatTime(schedule.start_time) }} - {{ formatTime(schedule.end_time) }}
                                    </span>
                                </div>
                                <div class="mt-2">
                                    <p class="text-sm font-medium text-gray-900">
                                        {{ schedule.subject?.name || 'No subject' }}
                                        <span v-if="schedule.subject" class="text-gray-500">({{ schedule.subject.code
                                        }})</span>
                                    </p>
                                    <p class="text-sm text-gray-500">
                                        Teacher: {{ schedule.teacher?.name || 'TBA' }}
                                    </p>
                                    <p class="text-sm text-gray-500">
                                        Class: {{ schedule.class?.name || 'N/A' }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- No Schedules Message -->
            <div v-else class="bg-white shadow rounded-lg p-6 text-center">
                <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                </svg>
                <h3 class="mt-2 text-sm font-medium text-gray-900">No upcoming schedules</h3>
                <p class="mt-1 text-sm text-gray-500">Check back later for your class schedule.</p>
            </div>
        </div>
    </SidebarLayout>
</template>