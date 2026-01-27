StudentAttendance<script setup>
import SidebarLayout from '@/Layouts/SidebarLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ref, computed } from 'vue';

const props = defineProps({
    teacher: {
        type: Object,
        required: true,
    },
    student: {
        type: Object,
        required: true,
    },
    attendanceHistory: {
        type: Array,
        default: () => [],
    },
    overallStatistics: {
        type: Object,
        required: true,
    },
});

const selectedSchedule = ref(null);
const showDetailsModal = ref(false);

const formatTime = (time) => {
    if (!time) return 'N/A';
    const [hours, minutes] = time.split(':');
    const hour = parseInt(hours);
    const ampm = hour >= 12 ? 'PM' : 'AM';
    const hour12 = hour % 12 || 12;
    return `${hour12}:${minutes} ${ampm}`;
};

const getStatusClass = (status) => {
    const classes = {
        'present': 'bg-green-100 text-green-800 border-green-300',
        'late': 'bg-yellow-100 text-yellow-800 border-yellow-300',
        'missed': 'bg-red-100 text-red-800 border-red-300',
        'absent': 'bg-red-100 text-red-800 border-red-300',
        'pending': 'bg-gray-100 text-gray-600 border-gray-300',
    };
    return classes[status] || classes['pending'];
};

const getStatusIcon = (status) => {
    const icons = {
        'present': '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />',
        'late': '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />',
        'missed': '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" />',
        'absent': '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" />',
        'pending': '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />',
    };
    return icons[status] || icons['pending'];
};

const getStatusText = (status) => {
    const texts = {
        'present': 'Present',
        'late': 'Late',
        'missed': 'Missed',
        'absent': 'Missed',
        'pending': 'Upcoming',
    };
    return texts[status] || 'Unknown';
};

const openDetails = (schedule) => {
    selectedSchedule.value = schedule;
    showDetailsModal.value = true;
};

const closeModal = () => {
    showDetailsModal.value = false;
    selectedSchedule.value = null;
};

const getAttendanceRate = (stats) => {
    const completed = stats.total - stats.pending;
    if (completed === 0) return 0;
    const attended = stats.present + stats.late;
    return Math.round((attended / completed) * 100);
};

const formatDate = (date) => {
    if (!date) return '';
    const d = new Date(date);
    return d.toLocaleDateString('en-GB', {
        day: '2-digit',
        month: 'short',
        year: '2-digit'
    });
};
</script>

<template>
    <Head :title="`Attendance - ${student.name}`" />

    <SidebarLayout>
        <template #header>
            <div class="flex items-center space-x-4">
                <button @click="$inertia.visit(route('dashboard.teacher'))"
                    class="inline-flex items-center text-gray-500 hover:text-gray-700 transition-colors">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                    </svg>
                </button>
                <div>
                    <h2 class="text-xl font-semibold text-gray-800">
                        Student Attendance
                    </h2>
                    <p class="text-sm text-gray-600 mt-1">
                        {{ student.name }} ({{ student.student_id }})
                    </p>
                </div>
            </div>
        </template>

        <div class="space-y-6">
            <!-- Overall Statistics Card -->
            <div class="bg-gradient-to-r from-indigo-500 to-purple-600 rounded-lg shadow-lg p-6 text-white">
                <h3 class="text-lg font-semibold mb-4">Overall Performance</h3>
                <div class="grid grid-cols-2 md:grid-cols-5 gap-4">
                    <div class="text-center">
                        <div class="text-3xl font-bold">{{ overallStatistics.completed_sessions }}</div>
                        <div class="text-sm opacity-90 mt-1">Completed</div>
                    </div>
                    <div class="text-center">
                        <div class="text-3xl font-bold text-green-200">{{ overallStatistics.present }}</div>
                        <div class="text-sm opacity-90 mt-1">Present</div>
                    </div>
                    <div class="text-center">
                        <div class="text-3xl font-bold text-yellow-200">{{ overallStatistics.late }}</div>
                        <div class="text-sm opacity-90 mt-1">Late</div>
                    </div>
                    <div class="text-center">
                        <div class="text-3xl font-bold text-red-200">{{ overallStatistics.missed }}</div>
                        <div class="text-sm opacity-90 mt-1">Missed</div>
                    </div>
                    <div class="text-center">
                        <div class="text-3xl font-bold">{{ overallStatistics.attendance_rate }}%</div>
                        <div class="text-sm opacity-90 mt-1">Rate</div>
                    </div>
                </div>
            </div>

            <!-- Empty State -->
            <div v-if="attendanceHistory.length === 0" class="bg-white shadow-sm rounded-lg p-12 text-center">
                <svg class="mx-auto h-16 w-16 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                </svg>
                <h3 class="mt-4 text-lg font-semibold text-gray-900">No Attendance Records</h3>
                <p class="mt-2 text-sm text-gray-500">This student doesn't have any attendance records yet.</p>
            </div>

            <!-- Attendance by Subject -->
            <div v-else class="space-y-4">
                <div
                    v-for="(item, index) in attendanceHistory"
                    :key="index"
                    class="bg-white rounded-lg shadow-sm overflow-hidden hover:shadow-md transition-shadow"
                >
                    <!-- Subject Header -->
                    <div class="bg-gradient-to-r from-gray-50 to-gray-100 px-6 py-4 border-b border-gray-200">
                        <div class="flex items-center justify-between">
                            <div class="flex-1">
                                <div class="flex items-center gap-3">
                                    <div class="bg-indigo-600 text-white rounded-lg p-3">
                                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                                        </svg>
                                    </div>
                                    <div>
                                        <h3 class="text-lg font-bold text-gray-900">{{ item.subject.name }}</h3>
                                        <p class="text-sm text-gray-600">{{ item.subject.code }}</p>
                                    </div>
                                </div>
                            </div>
                            <button @click="openDetails(item)"
                                class="flex items-center gap-2 px-4 py-2 bg-white hover:bg-gray-50 rounded-lg border border-gray-300 text-sm font-medium text-gray-700 transition-colors">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                </svg>
                                View Details
                            </button>
                        </div>
                    </div>

                    <!-- Statistics Bar -->
                    <div class="px-6 py-3 bg-gray-50 border-b border-gray-200">
                        <div class="flex items-center justify-between text-sm">
                            <div class="flex items-center gap-6">
                                <div class="flex items-center gap-2">
                                    <div class="h-3 w-3 rounded-full bg-green-500"></div>
                                    <span class="text-gray-600">Present: {{ item.statistics.present }}</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <div class="h-3 w-3 rounded-full bg-yellow-500"></div>
                                    <span class="text-gray-600">Late: {{ item.statistics.late }}</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <div class="h-3 w-3 rounded-full bg-red-500"></div>
                                    <span class="text-gray-600">Missed: {{ item.statistics.missed }}</span>
                                </div>
                            </div>
                            <div>
                                <span class="text-gray-600">Rate:</span>
                                <span class="ml-2 font-bold text-lg" :class="{
                                    'text-green-600': getAttendanceRate(item.statistics) >= 80,
                                    'text-yellow-600': getAttendanceRate(item.statistics) >= 60 && getAttendanceRate(item.statistics) < 80,
                                    'text-red-600': getAttendanceRate(item.statistics) < 60
                                }">{{ getAttendanceRate(item.statistics) }}%</span>
                            </div>
                        </div>
                    </div>

                    <!-- Recent Records Preview -->
                    <div class="p-6">
                        <div class="grid grid-cols-2 sm:grid-cols-4 md:grid-cols-6 lg:grid-cols-8 gap-2">
                            <div
                                v-for="(record, idx) in item.records.slice(0, 16)"
                                :key="idx"
                                :class="[
                                    'p-2 rounded-lg border text-center text-xs',
                                    getStatusClass(record.status)
                                ]"
                                :title="`${record.formatted_date} - ${getStatusText(record.status)}`"
                            >
                                <div class="font-bold">{{ formatDate(record.date) }}</div>
                                <div class="mt-1 opacity-75">{{ record.day_name.substring(0, 3) }}</div>
                            </div>
                        </div>
                        <p v-if="item.records.length > 16" class="text-xs text-gray-500 text-center mt-3">
                            Showing 16 of {{ item.records.length }} records. Click "View Details" to see all.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </SidebarLayout>
</template>