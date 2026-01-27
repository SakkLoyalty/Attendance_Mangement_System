<script setup>
import SidebarLayout from '@/Layouts/SidebarLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ref, computed } from 'vue';

const props = defineProps({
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
const filterStatus = ref('all');
const sortBy = ref('date'); // 'date', 'subject'

// Format time
const formatTime = (time) => {
    if (!time) return 'N/A';
    
    let date;
    if (time.includes('T')) {
        date = new Date(time);
    } else {
        const [h, m, s = '0'] = time.split(':');
        date = new Date();
        date.setHours(parseInt(h), parseInt(m), parseInt(s));
    }

    let hours = date.getHours();
    const minutes = date.getMinutes().toString().padStart(2, '0');
    const ampm = hours >= 12 ? 'PM' : 'AM';
    hours = hours % 12 || 12;
    return `${hours}:${minutes} ${ampm}`;
};

// Get status badge class
const getStatusClass = (status) => {
    const classes = {
        'present': 'bg-green-100 text-green-800 border-green-300',
        'late': 'bg-yellow-100 text-yellow-800 border-yellow-300',
        'missed' : 'bg-red-100 text-red-800 border-red-300',
        'absent' : 'bg-red-100 text-red-800 border-red-300',
        'pending': 'bg-gray-100 text-gray-600 border-gray-300',
    };
    return classes[status] || classes['pending'];
};

// Get status icon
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

// Get status text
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

// Open details modal
const openDetails = (schedule) => {
    selectedSchedule.value = schedule;
    showDetailsModal.value = true;
};

// Close modal
const closeModal = () => {
    showDetailsModal.value = false;
    selectedSchedule.value = null;
};

// Calculate attendance percentage for a schedule
const getAttendanceRate = (stats) => {
    const completed = stats.total - stats.pending;
    if (completed === 0) return 0;
    const attended = stats.present + stats.late;
    return Math.round((attended / completed) * 100);
};

// Filter records by status
const getFilteredRecords = (records) => {
    if (filterStatus.value === 'all') return records;
    return records.filter(r => r.status === filterStatus.value);
};

// Sort schedules
const sortedHistory = computed(() => {
    if (sortBy.value === 'subject') {
        return [...props.attendanceHistory].sort((a, b) => 
            a.subject.name.localeCompare(b.subject.name)
        );
    }
    return props.attendanceHistory; // Default order
});

// Get progress bar width
const getProgressBarWidth = (stats) => {
    if (stats.total === 0) return { present: 0, late: 0, missed: 0 };
    return {
        present: (stats.present / stats.total) * 100,
        late: (stats.late / stats.total) * 100,
        missed: (stats.missed / stats.total) * 100,
    };
};

const formatDate = (date) => {
  if (!date) return ''
  const d = new Date(date)
  return d.toLocaleDateString('en-GB', {
    day: '2-digit',
    month: 'short',
    year: '2-digit'
  })
}

</script>

<template>
    <Head title="Attendance History" />

    <SidebarLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <div>
                    <div class="flex items-center gap-3">
                        <Link :href="route('student.attendance')" class="text-gray-400 hover:text-gray-600">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                            </svg>
                        </Link>
                        <div>
                            <h2 class="text-xl font-semibold text-gray-800">
                                Attendance History
                            </h2>
                            <p class="mt-1 text-sm text-gray-600">
                                Complete record for {{ student.name }}
                            </p>
                        </div>
                    </div>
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

            <!-- Filters and Sort -->
            <div class="bg-white rounded-lg shadow-sm p-4">
                <div class="flex flex-wrap items-center gap-4">
                    <div class="flex items-center gap-2">
                        <label class="text-sm font-medium text-gray-700">Filter:</label>
                        <select v-model="filterStatus" class="rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                            <option value="all">All Status</option>
                            <option value="present">Present Only</option>
                            <option value="late">Late Only</option>
                            <option value="missed">Missed Only</option>
                            <option value="pending">Upcoming Only</option>
                        </select>
                    </div>
                    
                    <div class="flex items-center gap-2">
                        <label class="text-sm font-medium text-gray-700">Sort:</label>
                        <select v-model="sortBy" class="rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm">
                            <option value="date">By Date</option>
                            <option value="subject">By Subject</option>
                        </select>
                    </div>
                </div>
            </div>

            <!-- Empty State -->
            <div v-if="attendanceHistory.length === 0" class="bg-white shadow-sm rounded-lg p-12 text-center">
                <svg class="mx-auto h-16 w-16 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                </svg>
                <h3 class="mt-4 text-lg font-semibold text-gray-900">No Attendance Records</h3>
                <p class="mt-2 text-sm text-gray-500">You are not enrolled in any classes yet.</p>
            </div>

            <!-- Attendance by Subject -->
            <div v-else class="space-y-4">
                <div
                    v-for="(item, index) in sortedHistory"
                    :key="index"
                    class="bg-white rounded-lg shadow-sm overflow-hidden hover:shadow-md transition-shadow"
                >
                    <!-- Subject Header -->
                    <div class="bg-gradient-to-r from-gray-50 to-gray-100 px-6 py-4 border-b border-gray-200">
                        <div class="flex items-center justify-between">
                            <div class="flex-1">
                                <div class="flex items-center gap-3 min-w-32">
                                    <div class="bg-indigo-600 text-white rounded-lg p-3">
                                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
                                        </svg>
                                    </div>
                                    <div>
                                        <h3 class="text-lg font-bold text-gray-900">{{ item.subject.name }}</h3>
                                        <div class="flex flex-col sm:flex-row sm:items-center sm:gap-4 items-start gap-1 mt-1 text-sm text-gray-600">
                                            <span class="inline-flex items-center">
                                                <svg class="h-4 w-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 20l4-16m2 16l4-16M6 9h14M4 15h14" />
                                                </svg>
                                                {{ item.subject.code }}
                                            </span>
                                            <span class="inline-flex items-center">
                                                <svg class="h-4 w-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                                </svg>
                                                {{ item.teacher.name }}
                                            </span>
                                            <span class="inline-flex items-center">
                                                <svg class="h-4 w-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                                </svg>
                                                <div class="flex flex-col md:flex-row ">
                                                    <span>{{ item.schedule.day_of_week }}</span>
                                                    <span class="hidden md:inline mx-1"> • </span>
                                                    <span>{{ formatTime(item.schedule.start_time) }} - {{ formatTime(item.schedule.end_time) }}</span>
                                                </div>
                                                
                                            </span>
                                        </div>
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
                                <span class="hidden sm:inline min-w-14">View Details</span>

                            </button>
                        </div>
                    </div>

                    <!-- Statistics Bar -->
                    <div class="px-6 py-3 bg-gray-50 border-b border-gray-200">
                        <div class="flex items-center gap-4 overflow-x-auto sm:overflow-visible whitespace-nowrap hide-scrollbar" 
                            style="scrollbar-width: none; -ms-overflow-style: none;">

                            <div class="flex items-center gap-6 text-sm">
                                <div class="flex items-center gap-2">
                                    <div class="h-3 w-3 rounded-full bg-green-500"></div>
                                    <span class="text-gray-600">Present:</span>
                                    <span class="font-semibold text-gray-900">{{ item.statistics.present }}</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <div class="h-3 w-3 rounded-full bg-yellow-500"></div>
                                    <span class="text-gray-600">Late:</span>
                                    <span class="font-semibold text-gray-900">{{ item.statistics.late }}</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <div class="h-3 w-3 rounded-full bg-red-500"></div>
                                    <span class="text-gray-600">Missed:</span>
                                    <span class="font-semibold text-gray-900">{{ item.statistics.missed }}</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <div class="h-3 w-3 rounded-full bg-gray-400"></div>
                                    <span class="text-gray-600">Upcoming:</span>
                                    <span class="font-semibold text-gray-900">{{ item.statistics.pending }}</span>
                                </div>
                            </div>
                            <div class="text-sm">
                                <span class="text-gray-600">Attendance Rate:</span>
                                <span class="ml-2 font-bold text-lg" :class="{
                                    'text-green-600': getAttendanceRate(item.statistics) >= 80,
                                    'text-yellow-600': getAttendanceRate(item.statistics) >= 60 && getAttendanceRate(item.statistics) < 80,
                                    'text-red-600': getAttendanceRate(item.statistics) < 60
                                }">{{ getAttendanceRate(item.statistics) }}%</span>
                            </div>
                        </div>

                        <!-- Progress Bar -->
                        <div class="mt-3 h-2 bg-gray-200 rounded-full overflow-hidden flex">
                            <div 
                                class="bg-green-500 h-full transition-all" 
                                :style="{ width: getProgressBarWidth(item.statistics).present + '%' }"
                            ></div>
                            <div 
                                class="bg-yellow-500 h-full transition-all" 
                                :style="{ width: getProgressBarWidth(item.statistics).late + '%' }"
                            ></div>
                            <div 
                                class="bg-red-500 h-full transition-all" 
                                :style="{ width: getProgressBarWidth(item.statistics).missed + '%' }"
                            ></div>
                        </div>
                    </div>

                    <!-- Records Grid -->
                    <div class="p-6">
                        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 xl:grid-cols-8 gap-2">
                            <div
                                v-for="(record, idx) in getFilteredRecords(item.records)"
                                :key="idx"
                                :class="[
                                    'p-3 rounded-lg border-2 transition-all cursor-default',
                                    getStatusClass(record.status),
                                    record.is_today ? 'ring-2 ring-blue-500 ring-offset-2' : '',
                                ]"
                                :title="`${record.formatted_date} - ${getStatusText(record.status)}`"
                            >
                                <div class="text-xs font-bold text-center mb-1">
                                    {{ formatDate(record.date) }}
                                </div>
                                <div class="text-xs text-center opacity-75 mb-2">
                                    {{ record.day_name }}
                                </div>
                                <div class="flex justify-center">
                                    <svg
                                        class="h-5 w-5"
                                        fill="none"
                                        stroke="currentColor"
                                        viewBox="0 0 24 24"
                                        v-html="getStatusIcon(record.status)"
                                    ></svg>
                                </div>
                                <div v-if="record.check_in_time" class="text-xs text-center mt-1 font-medium">
                                    {{ formatTime(record.check_in_time) }}
                                </div>
                                <div v-if="record.is_today" class="text-xs text-center mt-1 font-bold text-blue-600">
                                    TODAY
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Details Modal -->
        <Teleport to="body">
            <Transition
                enter-active-class="transition ease-out duration-200"
                enter-from-class="opacity-0"
                enter-to-class="opacity-100"
                leave-active-class="transition ease-in duration-150"
                leave-from-class="opacity-100"
                leave-to-class="opacity-0"
            >
                <div
                    v-if="showDetailsModal && selectedSchedule"
                    class="fixed inset-0 z-50 overflow-y-auto"
                    @click.self="closeModal"
                >
                    <div class="flex min-h-screen items-center justify-center p-4">
                        <div class="fixed inset-0 bg-gray-900 bg-opacity-50 transition-opacity"></div>

                        <Transition
                            enter-active-class="transition ease-out duration-200"
                            enter-from-class="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                            enter-to-class="opacity-100 translate-y-0 sm:scale-100"
                            leave-active-class="transition ease-in duration-150"
                            leave-from-class="opacity-100 translate-y-0 sm:scale-100"
                            leave-to-class="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                        >
                            <div class="relative bg-white rounded-lg shadow-2xl max-w-4xl w-full max-h-[90vh] overflow-hidden">
                                <!-- Header -->
                                <div class="sticky top-0 bg-gradient-to-r from-indigo-600 to-purple-600 px-6 py-4 text-white z-10">
                                    <div class="flex items-start justify-between">
                                        <div>
                                            <h3 class="text-xl font-bold">
                                                {{ selectedSchedule.subject.name }}
                                            </h3>
                                            <p class="text-sm opacity-90 mt-1">
                                                {{ selectedSchedule.subject.code }} • {{ selectedSchedule.teacher.name }}
                                            </p>
                                        </div>
                                        <button
                                            @click="closeModal"
                                            class="text-white hover:text-gray-200 transition-colors"
                                        >
                                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                            </svg>
                                        </button>
                                    </div>
                                </div>

                                <!-- Body -->
                                <div class="px-6 py-4 overflow-y-auto max-h-[calc(90vh-200px)]">
                                    <div class="overflow-x-auto">
                                        <table class="min-w-full divide-y divide-gray-200">
                                            <thead class="bg-gray-50 sticky top-0">
                                                <tr>
                                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                        Date
                                                    </th>
                                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                        Status
                                                    </th>
                                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                        Check-in Time
                                                    </th>
                                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                        Location
                                                    </th>
                                                </tr>
                                            </thead>
                                            <tbody class="bg-white divide-y divide-gray-200">
                                                <tr
                                                    v-for="(record, idx) in selectedSchedule.records"
                                                    :key="idx"
                                                    :class="record.is_today ? 'bg-blue-50' : ''"
                                                >
                                                    <td class="px-4 py-3 whitespace-nowrap text-sm">
                                                        <div class="font-medium text-gray-900">{{ record.formatted_date }}</div>
                                                        <div class="text-gray-500">{{ record.day_name }}</div>
                                                    </td>
                                                    <td class="px-4 py-3 whitespace-nowrap">
                                                        <span :class="getStatusClass(record.status)" class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium border">
                                                            {{ getStatusText(record.status) }}
                                                        </span>
                                                    </td>
                                                    <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-600">
                                                        {{ record.check_in_time ? formatTime(record.check_in_time) : '—' }}
                                                    </td>
                                                    <td class="px-4 py-3 whitespace-nowrap text-sm">
                                                        <span v-if="record.is_valid_location === true" class="text-green-600 font-medium">
                                                            ✓ Valid ({{ record.distance }}m)
                                                        </span>
                                                        <span v-else-if="record.is_valid_location === false" class="text-red-600 font-medium">
                                                            ✗ Invalid ({{ record.distance }}m)
                                                        </span>
                                                        <span v-else class="text-gray-400">
                                                            —
                                                        </span>
                                                    </td>
                                                </tr>
                                            </tbody>
                                        </table>
                                    </div>
                                </div>

                                <!-- Footer -->
                                <div class="sticky bottom-0 bg-gray-50 px-6 py-4 border-t border-gray-200">
                                    <button
                                        @click="closeModal"
                                        class="w-full px-4 py-2 text-sm font-medium text-white bg-indigo-600 rounded-md hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 transition-colors"
                                    >
                                        Close
                                    </button>
                                </div>
                            </div>
                        </Transition>
                    </div>
                </div>
            </Transition>
        </Teleport>
    </SidebarLayout>
</template>