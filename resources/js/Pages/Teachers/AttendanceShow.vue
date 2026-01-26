<script setup>
import SidebarLayout from '@/Layouts/SidebarLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, computed, watch } from 'vue';

const props = defineProps({
    classData: {
        type: Object,
        required: true,
    },
    students: {
        type: Array,
        default: () => [],
    },
    statistics: {
        type: Object,
        required: true,
    },
    startDate: {
        type: String,
        required: true,
    },
    endDate: {
        type: String,
        required: true,
    },
    selectedSchedule: {
        type: Object,
        default: null,
    },
    schedulesByDay: {
        type: Object,
        default: () => ({}),
    },
});

const searchQuery = ref('');
const statusFilter = ref('all');
const sortBy = ref('name');
const selectedStudent = ref(null);
const showStudentModal = ref(false);

// Day order
const dayOrder = ['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'];

// Watch for route changes to update filters
watch(() => props.selectedSchedule, () => {
    searchQuery.value = '';
    statusFilter.value = 'all';
}, { immediate: false });

// Format time
const formatTime = (time) => {
    if (!time) return 'N/A';
    
    let date;
    if (time.includes('T')) {
        date = new Date(time);
    } else {
        const [h, m] = time.split(':');
        date = new Date();
        date.setHours(parseInt(h), parseInt(m), 0);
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
        'absent': 'bg-red-100 text-red-800 border-red-300',
        'missed': 'bg-red-100 text-red-800 border-red-300',
        'pending': 'bg-gray-100 text-gray-600 border-gray-300',
    };
    return classes[status] || classes['pending'];
};

// Get status icon
const getStatusIcon = (status) => {
    const icons = {
        'present': '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />',
        'late': '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />',
        'absent': '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" />',
        'missed': '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" />',
    };
    return icons[status] || '';
};

// Get status text
const getStatusText = (status) => {
    if (!status) return 'Not Marked';
    return status.charAt(0).toUpperCase() + status.slice(1);
};

// Filtered and sorted students
const filteredStudents = computed(() => {
    let filtered = [...props.students];

    // Search filter
    if (searchQuery.value) {
        const query = searchQuery.value.toLowerCase();
        filtered = filtered.filter(student => 
            student.name.toLowerCase().includes(query) ||
            student.student_id.toLowerCase().includes(query) ||
            student.email.toLowerCase().includes(query)
        );
    }

    // Status filter
    if (statusFilter.value !== 'all') {
        if (statusFilter.value === 'not_marked') {
            filtered = filtered.filter(student => !student.has_attended);
        } else {
            filtered = filtered.filter(student => 
                student.attendance && student.attendance.status === statusFilter.value
            );
        }
    }

    // Sort
    if (sortBy.value === 'name') {
        filtered.sort((a, b) => a.name.localeCompare(b.name));
    } else if (sortBy.value === 'status') {
        filtered.sort((a, b) => {
            const statusA = a.attendance?.status || 'zzz';
            const statusB = b.attendance?.status || 'zzz';
            return statusA.localeCompare(statusB);
        });
    }

    return filtered;
});

// Calculate attendance percentage
const attendancePercentage = computed(() => {
    if (props.statistics.total_students === 0) return 0;
    return Math.round((props.statistics.students_attended / props.statistics.total_students) * 100);
});

// Get attendance rate color
const getAttendanceRateColor = computed(() => {
    const rate = attendancePercentage.value;
    if (rate >= 80) return 'text-green-600';
    if (rate >= 60) return 'text-yellow-600';
    return 'text-red-600';
});

// Get day name
const getDayName = (day) => {
    return day.charAt(0).toUpperCase() + day.slice(1);
};

// Select schedule
const selectSchedule = (scheduleId) => {
    router.get(route('teacher.studentAttendance.show'), {
        class: props.classData.id,
        schedule_id: scheduleId,
        start_date: props.startDate,
        end_date: props.endDate,
    }, {
        preserveState: false,
        preserveScroll: false,
    });
};

// Format date
const formatDate = (date) => {
    if (!date) return '';
    const d = new Date(date);
    return d.toLocaleDateString('en-US', {
        weekday: 'long',
        month: 'long',
        day: 'numeric',
        year: 'numeric'
    });
};

// View student details
const viewStudentDetails = (student) => {
    selectedStudent.value = student;
    showStudentModal.value = true;
};

// Close modal
const closeModal = () => {
    showStudentModal.value = false;
    selectedStudent.value = null;
};

// View full student attendance history
const viewStudentHistory = (studentId) => {
    router.visit(route('teacher.student.attendance', studentId));
};

// Clear filters
const clearFilters = () => {
    searchQuery.value = '';
    statusFilter.value = 'all';
    sortBy.value = 'name';
};

// Active filters count
const activeFiltersCount = computed(() => {
    let count = 0;
    if (searchQuery.value) count++;
    if (statusFilter.value !== 'all') count++;
    return count;
});
</script>

<template>
    <Head :title="`Attendance - ${classData.name}`" />

    <SidebarLayout>
        <template #header>
            <div class="flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <Link :href="route('teacher.teaching.history')" class="text-gray-400 hover:text-gray-600 transition-colors">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                        </svg>
                    </Link>
                    <div>
                        <h2 class="text-xl font-semibold text-gray-800">
                            {{ classData.name }} - Attendance
                        </h2>
                        <p class="mt-1 text-sm text-gray-600">
                            {{ classData.code }} • {{ classData.generation?.program?.name }}
                        </p>
                    </div>
                </div>
            </div>
        </template>

        <div class="space-y-6">
            <!-- Statistics Cards -->
            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <div class="bg-white rounded-lg shadow-sm p-5 border-l-4 border-indigo-500">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-600">Total Students</p>
                            <p class="text-3xl font-bold text-gray-900 mt-2">{{ statistics.total_students }}</p>
                        </div>
                        <div class="h-12 w-12 bg-indigo-100 rounded-full flex items-center justify-center">
                            <svg class="h-6 w-6 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                            </svg>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow-sm p-5 border-l-4 border-green-500">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-600">Marked</p>
                            <p class="text-3xl font-bold text-green-600 mt-2">{{ statistics.students_attended }}</p>
                            <p class="text-xs text-gray-500 mt-1">P: {{ statistics.total_present }} • L: {{ statistics.total_late }}</p>
                        </div>
                        <div class="h-12 w-12 bg-green-100 rounded-full flex items-center justify-center">
                            <svg class="h-6 w-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow-sm p-5 border-l-4 border-orange-500">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-600">Not Marked</p>
                            <p class="text-3xl font-bold text-orange-600 mt-2">{{ statistics.students_not_attended }}</p>
                        </div>
                        <div class="h-12 w-12 bg-orange-100 rounded-full flex items-center justify-center">
                            <svg class="h-6 w-6 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                    </div>
                </div>

                <div class="bg-white rounded-lg shadow-sm p-5 border-l-4 border-purple-500">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-600">Attendance Rate</p>
                            <p :class="['text-3xl font-bold mt-2', getAttendanceRateColor]">{{ attendancePercentage }}%</p>
                        </div>
                        <div class="h-12 w-12 bg-purple-100 rounded-full flex items-center justify-center">
                            <svg class="h-6 w-6 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                            </svg>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Schedule Selection -->
            <div class="bg-white shadow-sm rounded-lg p-6">
                <div class="flex items-center justify-between mb-4">
                    <h3 class="text-lg font-medium text-gray-900">Select Schedule</h3>
                    <p class="text-sm text-gray-500">{{ formatDate(startDate) }}</p>
                </div>
                
                <div class="space-y-4">
                    <div v-for="day in dayOrder" :key="day" v-show="schedulesByDay[day]">
                        <h4 class="text-sm font-semibold text-gray-700 mb-3 flex items-center">
                            <span class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-gray-100 text-gray-600 mr-2 text-xs font-bold">
                                {{ getDayName(day).substring(0, 3) }}
                            </span>
                            {{ getDayName(day) }}
                        </h4>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 ml-10">
                            <button
                                v-for="schedule in schedulesByDay[day]"
                                :key="schedule.id"
                                @click="selectSchedule(schedule.id)"
                                :class="[
                                    'text-left p-4 rounded-lg border-2 transition-all hover:shadow-md',
                                    selectedSchedule && selectedSchedule.id === schedule.id
                                        ? 'border-indigo-600 bg-indigo-50 shadow-md'
                                        : 'border-gray-200 hover:border-indigo-300 hover:bg-gray-50'
                                ]"
                            >
                                <div class="flex items-start justify-between">
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center gap-2 mb-2">
                                            <div class="text-sm font-bold text-gray-900 truncate">
                                                {{ schedule.subject.name }}
                                            </div>
                                            <svg
                                                v-if="selectedSchedule && selectedSchedule.id === schedule.id"
                                                class="h-5 w-5 text-indigo-600 flex-shrink-0"
                                                fill="currentColor"
                                                viewBox="0 0 20 20"
                                            >
                                                <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                                            </svg>
                                        </div>
                                        <div class="space-y-1">
                                            <div class="flex items-center text-xs text-gray-600">
                                                <svg class="h-3 w-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                </svg>
                                                {{ formatTime(schedule.start_time) }} - {{ formatTime(schedule.end_time) }}
                                            </div>
                                            <div class="text-xs text-gray-500">
                                                {{ schedule.subject.code }}
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Students List -->
            <div v-if="selectedSchedule" class="bg-white shadow-sm rounded-lg">
                <!-- Header -->
                <div class="px-6 py-4 border-b border-gray-200 bg-gradient-to-r from-indigo-50 to-purple-50">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                        <div>
                            <h3 class="text-lg font-bold text-gray-900">{{ selectedSchedule.subject.name }}</h3>
                            <p class="text-sm text-gray-600 mt-1">
                                {{ selectedSchedule.subject.code }} • {{ formatTime(selectedSchedule.start_time) }} - {{ formatTime(selectedSchedule.end_time) }}
                            </p>
                        </div>
                        <div class="flex items-center gap-3">
                            <div class="text-right">
                                <p class="text-sm text-gray-600">Attendance</p>
                                <p class="text-2xl font-bold text-indigo-600">{{ statistics.students_attended }}/{{ statistics.total_students }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Search and Filters -->
                    <div class="mt-4 grid grid-cols-1 sm:grid-cols-12 gap-3">
                        <!-- Search -->
                        <div class="sm:col-span-6 relative">
                            <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                <svg class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                </svg>
                            </div>
                            <input
                                v-model="searchQuery"
                                type="text"
                                placeholder="Search by name, ID, or email..."
                                class="block w-full pl-10 pr-3 py-2 border border-gray-300 rounded-lg leading-5 bg-white placeholder-gray-500 focus:outline-none focus:placeholder-gray-400 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm"
                            />
                        </div>

                        <!-- Status Filter -->
                        <div class="sm:col-span-3">
                            <select
                                v-model="statusFilter"
                                class="block w-full pl-3 pr-10 py-2 text-base border-gray-300 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm rounded-lg"
                            >
                                <option value="all">All Status</option>
                                <option value="present">Present</option>
                                <option value="late">Late</option>
                                <option value="absent">Absent</option>
                                <option value="not_marked">Not Marked</option>
                            </select>
                        </div>

                        <!-- Sort -->
                        <div class="sm:col-span-2">
                            <select
                                v-model="sortBy"
                                class="block w-full pl-3 pr-10 py-2 text-base border-gray-300 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm rounded-lg"
                            >
                                <option value="name">By Name</option>
                                <option value="status">By Status</option>
                            </select>
                        </div>

                        <!-- Clear Filters -->
                        <div class="sm:col-span-1">
                            <button
                                v-if="activeFiltersCount > 0"
                                @click="clearFilters"
                                class="w-full inline-flex items-center justify-center px-3 py-2 border border-gray-300 shadow-sm text-sm font-medium rounded-lg text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500"
                                title="Clear filters"
                            >
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <!-- Active Filters Badge -->
                    <div v-if="activeFiltersCount > 0" class="mt-3 flex items-center gap-2">
                        <span class="text-xs text-gray-600">Active filters:</span>
                        <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-medium bg-indigo-100 text-indigo-800">
                            {{ activeFiltersCount }} filter{{ activeFiltersCount > 1 ? 's' : '' }} applied
                        </span>
                    </div>
                </div>

                <!-- Empty State -->
                <div v-if="filteredStudents.length === 0" class="text-center py-12 px-6">
                    <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                    </svg>
                    <h3 class="mt-2 text-sm font-semibold text-gray-900">No students found</h3>
                    <p class="mt-1 text-sm text-gray-500">Try adjusting your search or filters</p>
                    <button
                        @click="clearFilters"
                        class="mt-4 inline-flex items-center px-4 py-2 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-indigo-600 hover:bg-indigo-700"
                    >
                        Clear Filters
                    </button>
                </div>

                <!-- Students Grid -->
                <div v-else class="p-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        <div
                            v-for="student in filteredStudents"
                            :key="student.id"
                            @click="viewStudentDetails(student)"
                            class="bg-white border-2 border-gray-200 rounded-lg p-4 hover:border-indigo-500 hover:shadow-lg transition-all cursor-pointer group"
                        >
                            <div class="flex items-start">
                                <div class="flex-shrink-0">
                                    <div class="h-12 w-12 rounded-full bg-indigo-100 flex items-center justify-center group-hover:bg-indigo-600 transition-colors">
                                        <span class="text-indigo-700 group-hover:text-white font-semibold text-lg transition-colors">
                                            {{ student.name.charAt(0).toUpperCase() }}
                                        </span>
                                    </div>
                                </div>
                                <div class="ml-4 flex-1 min-w-0">
                                    <div class="flex items-start justify-between mb-2">
                                        <div class="flex-1 min-w-0">
                                            <h4 class="text-sm font-bold text-gray-900 truncate group-hover:text-indigo-600 transition-colors">
                                                {{ student.name }}
                                            </h4>
                                            <p class="text-xs text-gray-500 mt-0.5">
                                                {{ student.student_id }}
                                            </p>
                                        </div>
                                    </div>
                                    
                                    <!-- Status Badge -->
                                    <div class="mt-2">
                                        <span
                                            v-if="student.attendance"
                                            :class="[
                                                'inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium border',
                                                getStatusClass(student.attendance.status)
                                            ]"
                                        >
                                            <svg class="h-3 w-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24" v-html="getStatusIcon(student.attendance.status)"></svg>
                                            {{ getStatusText(student.attendance.status) }}
                                        </span>
                                        <span v-else class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-medium bg-gray-100 text-gray-600 border border-gray-300">
                                            Not Marked
                                        </span>
                                    </div>

                                    <!-- Check-in Time -->
                                    <div v-if="student.attendance && student.attendance.check_in_time" class="mt-2 text-xs text-gray-600">
                                        <svg class="h-3 w-3 inline mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                        {{ formatTime(student.attendance.check_in_time) }}
                                    </div>

                                    <!-- Location -->
                                    <div v-if="student.attendance" class="mt-1 text-xs">
                                        <span v-if="student.attendance.is_valid_location" class="text-green-600 font-medium">
                                            ✓ Valid Location
                                        </span>
                                        <span v-else class="text-red-600 font-medium">
                                            ✗ Invalid Location
                                        </span>
                                        <span class="text-gray-500 ml-1">({{ student.attendance.distance_from_class }}m)</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Summary Footer -->
                <div class="px-6 py-4 bg-gray-50 border-t border-gray-200">
                    <div class="flex items-center justify-between text-sm">
                        <span class="text-gray-700">
                            Showing <span class="font-medium text-indigo-600">{{ filteredStudents.length }}</span> of <span class="font-medium">{{ students.length }}</span> students
                        </span>
                        <div class="flex items-center gap-6">
                            <span class="text-gray-600">
                                Present: <span class="font-semibold text-green-600">{{ statistics.total_present }}</span>
                            </span>
                            <span class="text-gray-600">
                                Late: <span class="font-semibold text-yellow-600">{{ statistics.total_late }}</span>
                            </span>
                            <span class="text-gray-600">
                                Pending: <span class="font-semibold text-orange-600">{{ statistics.students_not_attended }}</span>
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- No Schedule Selected -->
            <div v-else class="bg-white shadow-sm rounded-lg p-12 text-center">
                <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-indigo-100 mb-4">
                    <svg class="h-8 w-8 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                </div>
                <h3 class="text-lg font-semibold text-gray-900">Select a Schedule</h3>
                <p class="mt-2 text-sm text-gray-500">Choose a schedule from above to view student attendance details</p>
            </div>
        </div>

        <!-- Student Detail Modal -->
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
                    v-if="showStudentModal && selectedStudent"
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
                            <div class="relative bg-white rounded-lg shadow-2xl max-w-lg w-full">
                                <!-- Header -->
                                <div class="bg-gradient-to-r from-indigo-600 to-purple-600 px-6 py-4 text-white rounded-t-lg">
                                    <div class="flex items-start justify-between">
                                        <div class="flex items-center">
                                            <div class="h-12 w-12 rounded-full bg-white bg-opacity-20 flex items-center justify-center mr-3">
                                                <span class="text-white font-bold text-lg">
                                                    {{ selectedStudent.name.charAt(0).toUpperCase() }}
                                                </span>
                                            </div>
                                            <div>
                                                <h3 class="text-lg font-bold">{{ selectedStudent.name }}</h3>
                                                <p class="text-sm opacity-90">{{ selectedStudent.student_id }}</p>
                                            </div>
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
                                <div class="px-6 py-4 space-y-4">
                                    <!-- Contact Info -->
                                    <div>
                                        <h4 class="text-sm font-medium text-gray-500 mb-2">Contact Information</h4>
                                        <div class="space-y-2">
                                            <div class="flex items-center text-sm">
                                                <svg class="h-4 w-4 text-gray-400 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                                </svg>
                                                <span class="text-gray-900">{{ selectedStudent.email }}</span>
                                            </div>
                                            <div v-if="selectedStudent.phone" class="flex items-center text-sm">
                                                <svg class="h-4 w-4 text-gray-400 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                                                </svg>
                                                <span class="text-gray-900">{{ selectedStudent.phone }}</span>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Attendance Status -->
                                    <div>
                                        <h4 class="text-sm font-medium text-gray-500 mb-2">Attendance Status</h4>
                                        <div v-if="selectedStudent.attendance" class="space-y-3">
                                            <div>
                                                <span :class="['inline-flex items-center px-3 py-1.5 rounded-full text-sm font-medium border', getStatusClass(selectedStudent.attendance.status)]">
                                                    <svg class="h-4 w-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" v-html="getStatusIcon(selectedStudent.attendance.status)"></svg>
                                                    {{ getStatusText(selectedStudent.attendance.status) }}
                                                </span>
                                            </div>
                                            <div class="bg-gray-50 rounded-lg p-3 space-y-2">
                                                <div class="flex justify-between text-sm">
                                                    <span class="text-gray-600">Check-in Time:</span>
                                                    <span class="font-medium text-gray-900">{{ formatTime(selectedStudent.attendance.check_in_time) }}</span>
                                                </div>
                                                <div class="flex justify-between text-sm">
                                                    <span class="text-gray-600">Location Status:</span>
                                                    <span v-if="selectedStudent.attendance.is_valid_location" class="font-medium text-green-600">
                                                        ✓ Valid
                                                    </span>
                                                    <span v-else class="font-medium text-red-600">
                                                        ✗ Invalid
                                                    </span>
                                                </div>
                                                <div class="flex justify-between text-sm">
                                                    <span class="text-gray-600">Distance:</span>
                                                    <span class="font-medium text-gray-900">{{ selectedStudent.attendance.distance_from_class }}m</span>
                                                </div>
                                            </div>
                                        </div>
                                        <div v-else class="bg-orange-50 border border-orange-200 rounded-lg p-4 text-center">
                                            <svg class="h-8 w-8 text-orange-400 mx-auto mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                            </svg>
                                            <p class="text-sm font-medium text-orange-900">Not Marked</p>
                                            <p class="text-xs text-orange-700 mt-1">This student hasn't checked in yet</p>
                                        </div>
                                    </div>
                                </div>

                                <!-- Footer -->
                                <div class="px-6 py-4 bg-gray-50 border-t border-gray-200 rounded-b-lg flex gap-3">
                                    <button
                                        @click="closeModal"
                                        class="flex-1 px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 transition-colors"
                                    >
                                        Close
                                    </button>
                                    <button
                                        @click="viewStudentHistory(selectedStudent.id)"
                                        class="flex-1 px-4 py-2 text-sm font-medium text-white bg-indigo-600 border border-transparent rounded-lg hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 transition-colors"
                                    >
                                        View Full History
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