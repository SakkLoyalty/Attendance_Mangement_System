<script setup>
import SidebarLayout from '@/Layouts/SidebarLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ref, computed } from 'vue';

const props = defineProps({
    teacher: {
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
const sortBy = ref('date');
const showCompleted = ref(false); // Toggle to show/hide completed classes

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

const getStatusClass = (status) => {
    const classes = {
        'completed': 'bg-green-100 text-green-800 border-green-300',
        'incomplete': 'bg-orange-100 text-orange-800 border-orange-300',
        'in_progress': 'bg-blue-100 text-blue-800 border-blue-300',
        'pending': 'bg-gray-100 text-gray-600 border-gray-300',
    };
    return classes[status] || classes['pending'];
};

const getStatusIcon = (status) => {
    const icons = {
        'completed': '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />',
        'incomplete': '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />',
        'in_progress': '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />',
        'pending': '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />',
    };
    return icons[status] || icons['pending'];
};

const getStatusText = (status) => {
    const texts = {
        'completed': 'Completed',
        'incomplete': 'Incomplete',
        'in_progress': 'In Progress',
        'pending': 'Upcoming',
    };
    return texts[status] || 'Unknown';
};
const viewAttendanceDetails = (classId, scheduleId, date) => {
    console.log(date);
    window.location.href = route('teacher.studentAttendance.show', { 
        class: classId,
        schedule_id: scheduleId,
        start_date: date,
        end_date: date
    });
};

const openDetails = (schedule) => {
    selectedSchedule.value = schedule;
    showDetailsModal.value = true;
};

const closeModal = () => {
    showDetailsModal.value = false;
    selectedSchedule.value = null;
};

const getCompletionRate = (stats) => {
    const completed = stats.total - stats.pending;
    if (completed === 0) return 0;
    return Math.round((stats.completed / completed) * 100);
};

const getFilteredRecords = (records) => {
    if (filterStatus.value === 'all') return records;
    return records.filter(r => r.status === filterStatus.value);
};

// Filter history by class completion status
const filteredHistory = computed(() => {
    let filtered = props.attendanceHistory;
    
    if (!showCompleted.value) {
        filtered = filtered.filter(item => item.class_period.is_ongoing);
    }
    
    return filtered;
});

const sortedHistory = computed(() => {
    let history = filteredHistory.value;
    
    if (sortBy.value === 'subject') {
        return [...history].sort((a, b) => 
            a.subject.name.localeCompare(b.subject.name)
        );
    }
    return history;
});

const getProgressBarWidth = (stats) => {
    if (stats.total === 0) return { completed: 0, incomplete: 0 };
    return {
        completed: (stats.completed / stats.total) * 100,
        incomplete: (stats.incomplete / stats.total) * 100,
    };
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

const formatFullDate = (date) => {
    if (!date) return '';
    const d = new Date(date);
    return d.toLocaleDateString('en-US', {
        month: 'short',
        day: 'numeric',
        year: 'numeric'
    });
};

// Count ongoing vs completed classes
const classCounts = computed(() => {
    return {
        ongoing: props.attendanceHistory.filter(item => item.class_period.is_ongoing).length,
        completed: props.attendanceHistory.filter(item => item.class_period.is_completed).length,
    };
});
</script>

<template>
    <Head title="Attendance History" />

    <SidebarLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <div>
                    <div class="flex items-center gap-3">
                        <!-- <Link :href="route('teacher.attendance')" class="text-gray-400 hover:text-gray-600">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                            </svg>
                        </Link> -->
                        <div>
                            <h2 class="text-xl font-semibold text-gray-800">
                                Teaching History
                            </h2>
                            <p class="mt-1 text-sm text-gray-600">
                                Complete attendance records for {{ teacher.name }}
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
                        <div class="text-3xl font-bold">{{ overallStatistics.total_sessions }}</div>
                        <div class="text-sm opacity-90 mt-1">Total Sessions</div>
                    </div>
                    <div class="text-center">
                        <div class="text-3xl font-bold text-green-200">{{ overallStatistics.completed_sessions }}</div>
                        <div class="text-sm opacity-90 mt-1">Completed</div>
                    </div>
                    <div class="text-center">
                        <div class="text-3xl font-bold text-orange-200">{{ overallStatistics.incomplete_sessions }}</div>
                        <div class="text-sm opacity-90 mt-1">Incomplete</div>
                    </div>
                    <div class="text-center">
                        <div class="text-3xl font-bold text-gray-200">{{ overallStatistics.pending_sessions }}</div>
                        <div class="text-sm opacity-90 mt-1">Pending</div>
                    </div>
                    <div class="text-center">
                        <div class="text-3xl font-bold">{{ overallStatistics.completion_rate }}%</div>
                        <div class="text-sm opacity-90 mt-1">Completion Rate</div>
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
                            <option value="completed">Completed Only</option>
                            <option value="incomplete">Incomplete Only</option>
                            <option value="in_progress">In Progress</option>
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

                    <div class="flex items-center gap-2 ml-auto">
                        <label class="flex items-center cursor-pointer">
                            <input 
                                v-model="showCompleted" 
                                type="checkbox" 
                                class="rounded border-gray-300 text-indigo-600 shadow-sm focus:border-indigo-300 focus:ring focus:ring-indigo-200 focus:ring-opacity-50"
                            />
                            <span class="ml-2 text-sm text-gray-700">Show completed classes ({{ classCounts.completed }})</span>
                        </label>
                    </div>
                </div>

                <div class="mt-2 flex items-center gap-4 text-xs text-gray-600">
                    <span>Ongoing Classes: <span class="font-semibold text-indigo-600">{{ classCounts.ongoing }}</span></span>
                    <span>Completed Classes: <span class="font-semibold text-gray-600">{{ classCounts.completed }}</span></span>
                </div>
            </div>

            <!-- Empty State -->
            <div v-if="sortedHistory.length === 0 && !showCompleted" class="bg-white shadow-sm rounded-lg p-12 text-center">
                <svg class="mx-auto h-16 w-16 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                </svg>
                <h3 class="mt-4 text-lg font-semibold text-gray-900">No Ongoing Classes</h3>
                <p class="mt-2 text-sm text-gray-500">All your classes have been completed.</p>
                <button
                    @click="showCompleted = true"
                    class="mt-4 inline-flex items-center px-4 py-2 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-indigo-600 hover:bg-indigo-700"
                >
                    Show Completed Classes
                </button>
            </div>

            <div v-else-if="sortedHistory.length === 0" class="bg-white shadow-sm rounded-lg p-12 text-center">
                <svg class="mx-auto h-16 w-16 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                </svg>
                <h3 class="mt-4 text-lg font-semibold text-gray-900">No Teaching Records</h3>
                <p class="mt-2 text-sm text-gray-500">You don't have any scheduled classes yet.</p>
            </div>

            <!-- Attendance by Subject -->
            <div v-else class="space-y-4">
                <div
                    v-for="(item, index) in sortedHistory"
                    :key="item.unique_key"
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
                                    <div class="flex-1">
                                        <div class="flex items-center gap-3">
                                            <h3 class="text-lg font-bold text-gray-900">{{ item.subject.name }}</h3>
                                            <span 
                                                v-if="item.class_period.is_completed"
                                                class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800 border border-gray-300"
                                            >
                                                Class Ended
                                            </span>
                                            <span 
                                                v-else
                                                class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800 border border-green-300"
                                            >
                                                Ongoing
                                            </span>
                                        </div>
                                        <div class="flex flex-col sm:flex-row sm:items-center sm:gap-4 items-start gap-1 mt-1 text-sm text-gray-600">
                                            <span>{{ item.subject.code }}</span>
                                            <span>{{ item.class.name }} - {{ item.class.room }}</span>
                                            <span>{{ item.schedule.day_of_week }} • {{ formatTime(item.schedule.start_time) }} - {{ formatTime(item.schedule.end_time) }}</span>
                                        </div>
                                        <div class="mt-1 text-xs text-gray-500">
                                            Period: {{ formatFullDate(item.class_period.start_date) }} - {{ formatFullDate(item.class_period.end_date) }}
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
                                <span class="hidden sm:inline">View Details</span>
                            </button>
                              <!-- <button
                                @click="viewAttendanceDetails(item.class.id, item.schedule.id)"
                                type="button"
                                class="flex-1 px-4 py-2 text-sm font-medium text-white bg-indigo-600 border border-transparent rounded-md hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 transition-colors">
                                View Students
                            </button> -->
                        </div>
                    </div>

                    <!-- Statistics Bar -->
                    <div class="px-6 py-3 bg-gray-50 border-b border-gray-200">
                        <div class="flex items-center justify-between text-sm">
                            <div class="flex items-center gap-6">
                                <div class="flex items-center gap-2">
                                    <div class="h-3 w-3 rounded-full bg-green-500"></div>
                                    <span class="text-gray-600">Completed: {{ item.statistics.completed }}</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <div class="h-3 w-3 rounded-full bg-orange-500"></div>
                                    <span class="text-gray-600">Incomplete: {{ item.statistics.incomplete }}</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <div class="h-3 w-3 rounded-full bg-gray-400"></div>
                                    <span class="text-gray-600">Pending: {{ item.statistics.pending }}</span>
                                </div>
                            </div>
                            <div>
                                <span class="text-gray-600">Completion Rate:</span>
                                <span class="ml-2 font-bold text-lg" :class="{
                                    'text-green-600': getCompletionRate(item.statistics) >= 80,
                                    'text-yellow-600': getCompletionRate(item.statistics) >= 60 && getCompletionRate(item.statistics) < 80,
                                    'text-red-600': getCompletionRate(item.statistics) < 60
                                }">{{ getCompletionRate(item.statistics) }}%</span>
                            </div>
                        </div>

                        <!-- Progress Bar -->
                        <div class="mt-3 h-2 bg-gray-200 rounded-full overflow-hidden flex">
                            <div 
                                class="bg-green-500 h-full transition-all" 
                                :style="{ width: getProgressBarWidth(item.statistics).completed + '%' }"
                            ></div>
                            <div 
                                class="bg-orange-500 h-full transition-all" 
                                :style="{ width: getProgressBarWidth(item.statistics).incomplete + '%' }"
                            ></div>
                        </div>
                    </div>

                    <!-- Records Grid -->
                    <div class="p-6">
                        <div 
                        class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-6 xl:grid-cols-8 gap-2">
                            <div 
                                @click="viewAttendanceDetails(item.class.id, item.schedule.id, record.date)"
                                v-for="(record, idx) in getFilteredRecords(item.records)"
                                :key="idx"
                                :class="[
                                    'p-3 rounded-lg border-2 transition-all cursor-default hover:shadow-lg hover:cursor-pointer',
                                    getStatusClass(record.status),
                                    record.is_today ? 'ring-2 ring-blue-500 ring-offset-2' : '',
                                ]"
                                :title="`${record.formatted_date} - ${getStatusText(record.status)} - Teacher: ${record.teacher_checked_in ? 'Checked In' : 'Not Checked In'}`"
                            >  
                                <div class="text-xs font-bold text-center mb-1">
                                    {{ formatDate(record.date) }}
                                </div>
                                <div class="text-xs text-center opacity-75 mb-2">
                                    {{ record.day_name.substring(0, 3) }}
                                </div>
                                <div class="flex justify-center mb-2">
                                    <svg
                                        class="h-5 w-5"
                                        fill="none"
                                        stroke="currentColor"
                                        viewBox="0 0 24 24"
                                        v-html="getStatusIcon(record.status)"
                                    ></svg>
                                </div>
                                <!-- Teacher Status Indicator -->
                                <div class="text-center mb-1">
                                    <span v-if="record.teacher_checked_in" class="text-xs font-bold">✓</span>
                                    <span v-else-if="!record.is_future" class="text-xs font-bold">✗</span>
                                </div>
                                <div class="text-xs text-center">
                                    <div class="font-medium">{{ record.total_marked }}/{{ record.total_students }}</div>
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
                                                {{ selectedSchedule.subject.code }} • {{ selectedSchedule.class.name }}
                                            </p>
                                            <p class="text-xs opacity-75 mt-1">
                                                {{ formatFullDate(selectedSchedule.class_period.start_date) }} - {{ formatFullDate(selectedSchedule.class_period.end_date) }}
                                                <span 
                                                    v-if="selectedSchedule.class_period.is_completed"
                                                    class="ml-2 px-2 py-0.5 bg-white bg-opacity-20 rounded"
                                                >
                                                    Completed
                                                </span>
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
                                                        Teacher
                                                    </th>
                                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                        Students
                                                    </th>
                                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                        Present
                                                    </th>
                                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">
                                                        Late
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
                                                    <td class="px-4 py-3 whitespace-nowrap text-sm">
                                                        <span v-if="record.teacher_checked_in" class="text-green-600 font-semibold">
                                                            ✓ {{ record.teacher_check_in_time ? formatTime(record.teacher_check_in_time) : 'Checked' }}
                                                        </span>
                                                        <span v-else-if="!record.is_future" class="text-red-600 font-semibold">
                                                            ✗ Not Checked In
                                                        </span>
                                                        <span v-else class="text-gray-400">
                                                            —
                                                        </span>
                                                    </td>
                                                    <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-600">
                                                        {{ record.total_marked }} / {{ record.total_students }}
                                                    </td>
                                                    <td class="px-4 py-3 whitespace-nowrap text-sm text-green-600 font-medium">
                                                        {{ record.present }}
                                                    </td>
                                                    <td class="px-4 py-3 whitespace-nowrap text-sm text-yellow-600 font-medium">
                                                        {{ record.late }}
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