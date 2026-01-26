<script setup>
import SidebarLayout from '@/Layouts/SidebarLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref, computed, onMounted, onUnmounted } from 'vue';
import Swal from 'sweetalert2';

const props = defineProps({
    teacher: {
        type: Object,
        required: true,
    },
    todaySchedules: {
        type: Array,
        default: () => [],
    },
    serverTime: {
        type: String,
        required: true,
    },
    serverTimestamp: {
        type: Number,
        required: true,
    },
    todayDate: {
        type: String,
        required: true,
    },
    currentDay: {
        type: String,
        required: true,
    },
    timezone: {
        type: String,
        default: 'UTC +7',
    },
});

const selectedSchedule = ref(null);
const showScheduleModal = ref(false);
const userLocation = ref(null);
const locationError = ref(null);
const isLoadingLocation = ref(false);

// Initialize current time
const clientServerTimeDiff = ref(0);
const currentTime = ref(new Date());

// Inertia form for check-in
const form = useForm({
    schedule_id: null,
    latitude: null,
    longitude: null,
    notes: null,
});

let timeInterval = null;
onMounted(() => {
    const serverTime = new Date(props.serverTimestamp);
    const clientTime = new Date();
    clientServerTimeDiff.value = serverTime - clientTime;

    if (Math.abs(clientServerTimeDiff.value) > 2 * 60 * 1000) {
        return;
    }

    currentTime.value = new Date(props.serverTimestamp);
    
    timeInterval = setInterval(() => {
        currentTime.value = new Date(Date.now());
    }, 1000);
    
    // Request location permission on mount
    requestLocation();
});

onUnmounted(() => {
    if (timeInterval) clearInterval(timeInterval);
});

// Request user's location
const requestLocation = () => {
    if (!navigator.geolocation) {
        locationError.value = 'Geolocation is not supported by your browser';
        return;
    }

    isLoadingLocation.value = true;
    locationError.value = null;

    navigator.geolocation.getCurrentPosition(
        (position) => {
            userLocation.value = {
                latitude: position.coords.latitude,
                longitude: position.coords.longitude,
                accuracy: position.coords.accuracy,
            };
            isLoadingLocation.value = false;
        },
        (error) => {
            isLoadingLocation.value = false;
            switch (error.code) {
                case error.PERMISSION_DENIED:
                    locationError.value = 'Location access denied. Please enable location services.';
                    break;
                case error.POSITION_UNAVAILABLE:
                    locationError.value = 'Location information unavailable.';
                    break;
                case error.TIMEOUT:
                    locationError.value = 'Location request timed out.';
                    break;
                default:
                    locationError.value = 'An unknown error occurred.';
            }
        },
        {
            enableHighAccuracy: true,
            timeout: 10000,
            maximumAge: 0
        }
    );
};

// Calculate distance between two points
const calculateDistance = (lat1, lon1, lat2, lon2) => {
    const R = 6371000; // Earth's radius in meters
    const φ1 = lat1 * Math.PI / 180;
    const φ2 = lat2 * Math.PI / 180;
    const Δφ = (lat2 - lat1) * Math.PI / 180;
    const Δλ = (lon2 - lon1) * Math.PI / 180;

    const a = Math.sin(Δφ / 2) * Math.sin(Δφ / 2) +
        Math.cos(φ1) * Math.cos(φ2) *
        Math.sin(Δλ / 2) * Math.sin(Δλ / 2);
    const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));

    return R * c;
};

// Check if teacher is within class radius
const isWithinRadius = (schedule) => {
    if (!userLocation.value || !schedule.class_info) return false;
    
    const distance = calculateDistance(
        userLocation.value.latitude,
        userLocation.value.longitude,
        schedule.class_info.latitude,
        schedule.class_info.longitude
    );
    
    return distance <= schedule.class_info.radius;
};

// Get distance to class
const getDistanceToClass = (schedule) => {
    if (!userLocation.value || !schedule.class_info) return null;
    
    const distance = calculateDistance(
        userLocation.value.latitude,
        userLocation.value.longitude,
        schedule.class_info.latitude,
        schedule.class_info.longitude
    );
    
    return Math.round(distance);
};

// Parse time
const parseScheduleTime = (timeString) => {
    const [hours, minutes, seconds] = timeString.split(':');
    const dateStr = `${props.todayDate}T${hours}:${minutes}:${seconds || '00'}`;
    const date = new Date(dateStr);
    return new Date(date.getTime() + clientServerTimeDiff.value);
};

// Get time status
const getTimeStatus = (schedule) => {
    const now = currentTime.value;
    const scheduleStart = parseScheduleTime(schedule.start_time);
    const scheduleEnd = parseScheduleTime(schedule.end_time);
    const earlyWindow = new Date(scheduleStart.getTime() - (15 * 60 * 1000));
    const lateThreshold = new Date(scheduleStart.getTime() + (schedule.late_tolerance * 60 * 1000));
    
    return {
        now: now,
        isTooEarly: now > earlyWindow && now < scheduleStart,
        canCheckIn: now >= scheduleStart && now <= scheduleEnd,
        isLate: now < scheduleEnd && now >= lateThreshold,
        isMissed: now > scheduleEnd,
        isBeforeStart: now < scheduleStart,
        isAfterEnd: now > scheduleEnd,
        scheduleStart,
        scheduleEnd,
        earlyWindow,
        lateThreshold,
        timeUntilStart: now - earlyWindow,
        timeUntilEnd: scheduleEnd - now,
    };
};

// Check if teacher can check in
const canCheckIn = computed(() => (schedule) => {
    // Already checked in
    if (schedule.teacher_attendance) return false;
    
    // No location
    if (!userLocation.value) return false;
    
    // Out of range
    if (!isWithinRadius(schedule)) return false;
    
    // Check time window
    const timeStatus = getTimeStatus(schedule);
    return timeStatus.canCheckIn;
});

// Get schedule status
const getScheduleStatus = computed(() => (schedule) => {
    const timeStatus = getTimeStatus(schedule);
    const stats = schedule.attendance_stats;
    
    // Teacher's own attendance status
    if (schedule.teacher_attendance) {
        if (schedule.teacher_attendance.status === 'late') {
            return {
                text: 'Checked In (Late)',
                class: 'bg-yellow-100 text-yellow-800 border-yellow-200',
                icon: 'check-circle',
                description: `You checked in at ${formatTime(schedule.teacher_attendance.check_in_time)} (Late)`,
                teacherStatus: true
            };
        }
        return {
            text: 'Checked In',
            class: 'bg-green-100 text-green-800 border-green-200',
            icon: 'check-circle',
            description: `You checked in at ${formatTime(schedule.teacher_attendance.check_in_time)}`,
            teacherStatus: true
        };
    }
    
    // Class status
    if (timeStatus.isAfterEnd) {
        if (stats.total_marked === stats.total_students && schedule.teacher_attendance) {
            return {
                text: 'Completed',
                class: 'bg-green-100 text-green-800 border-green-200',
                icon: 'check-circle',
                description: `All ${stats.total_students} students marked`,
                teacherStatus: false
            };
        }
        return {
            text: 'Incomplete',
            class: 'bg-orange-100 text-orange-800 border-orange-200',
            icon: 'alert-circle',
            description: `${stats.total_marked}/${stats.total_students} students marked`,
            teacherStatus: false
        };
    }
    
    if (timeStatus.isLate) {
        return {
            text: 'Late',
            class: 'bg-yellow-100 text-yellow-800 border-yellow-200',
            icon: 'alert-triangle',
            description: 'You are late for check-in',
            teacherStatus: false
        };
    }
    
    if (timeStatus.isDuring) {
        return {
            text: 'In Progress',
            class: 'bg-blue-100 text-blue-800 border-blue-200',
            icon: 'clock',
            description: `${stats.total_marked}/${stats.total_students} students marked`,
            teacherStatus: false
        };
    }
    
    if (timeStatus.isTooEarly) {
        const minutes = Math.ceil((-timeStatus.timeUntilStart + (15 * 60 * 1000)) / 60000);
        return {
            text: 'Too Early',
            class: 'bg-gray-100 text-gray-800 border-gray-200',
            icon: 'clock',
            description: `Opens in ${minutes} minute${minutes !== 1 ? 's' : ''}`,
            teacherStatus: false
        };
    }
    
    // No location
    if (!userLocation.value) {
        return {
            text: 'Location Required',
            class: 'bg-yellow-100 text-yellow-800 border-yellow-200',
            icon: 'map-pin',
            description: 'Enable location to check in',
            teacherStatus: false
        };
    }
    
    // Out of range
    if (!isWithinRadius(schedule) && timeStatus.canCheckIn) {
        const distance = getDistanceToClass(schedule);
        return {
            text: 'Out of Range',
            class: 'bg-orange-100 text-orange-800 border-orange-200',
            icon: 'alert-circle',
            description: `${distance}m away (need ${schedule.class_info.radius}m)`,
            teacherStatus: false
        };
    }
    
    // Available to check in
    if (timeStatus.canCheckIn) {
        if (timeStatus.isLate) {
            return {
                text: 'Late - Check In Now',
                class: 'bg-yellow-100 text-yellow-800 border-yellow-200',
                icon: 'alert-triangle',
                description: 'You will be marked as late',
                teacherStatus: false
            };
        }
        return {
            text: 'Available',
            class: 'bg-blue-100 text-blue-800 border-blue-200',
            icon: 'check-circle',
            description: 'Ready to check in',
            teacherStatus: false
        };
    }
    
    return {
        text: 'Upcoming',
        class: 'bg-gray-100 text-gray-800 border-gray-200',
        icon: 'clock',
        description: 'Class not started yet',
        teacherStatus: false
    };
});

// Get time info
const getTimeInfo = (schedule) => {
    const timeStatus = getTimeStatus(schedule);
    
    if (schedule.teacher_attendance) {
        return `Checked in at ${formatTime(schedule.teacher_attendance.check_in_time)}`;
    }
    
    if (timeStatus.isMissed) {
        return 'Class ended';
    }
    
    if (timeStatus.isTooEarly) {
        const totalSeconds = Math.ceil((timeStatus.timeUntilStart - (15 * 60 * 1000)) / 1000);
        const minutes = Math.floor(totalSeconds / 60);
        const seconds = totalSeconds % 60;
        return `Opens in ${-minutes}m ${-seconds}s`;
    }
    
    if (timeStatus.canCheckIn) {
        const timeLeft = timeStatus.lateThreshold - currentTime.value;
        const totalSeconds = Math.ceil(timeLeft / 1000);
        const minutes = Math.floor(totalSeconds / 60);
        const seconds = totalSeconds % 60;
        
        if (timeStatus.isLate) {
            return `Late check-in: ${-minutes}m ${-seconds}s left`;
        }
        return `Check-in window: ${minutes}m ${seconds}s left`;
    }

    if (timeStatus.now < timeStatus.earlyWindow) return 'Opens soon';

    return `${formatTime(schedule.start_time)} - ${formatTime(schedule.end_time)}`;
};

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

const openScheduleModal = (schedule) => {
    selectedSchedule.value = schedule;
    showScheduleModal.value = true;
};

const closeModal = () => {
    showScheduleModal.value = false;
    selectedSchedule.value = null;
    form.reset();
};

// Teacher check-in
const checkIn = () => {
    if (!selectedSchedule.value || !userLocation.value) return;
    
    if (!canCheckIn.value(selectedSchedule.value)) {
        const status = getScheduleStatus.value(selectedSchedule.value);
        Swal.fire({
            title: 'Cannot Check In',
            text: status.description || 'You cannot check in at this time or location.',
            icon: 'warning',
            confirmButtonColor: '#3b82f6',
        });
        return;
    }
    
    // Set form data
    form.schedule_id = selectedSchedule.value.id;
    form.latitude = userLocation.value.latitude;
    form.longitude = userLocation.value.longitude;
    
    // Submit using Inertia
    form.post(route('teacher.attendance.checkIn'), {
        preserveScroll: true,
        onSuccess: () => {
            Swal.fire({
                title: 'Success!',
                text: 'You have successfully checked in',
                icon: 'success',
                confirmButtonColor: '#10b981',
                timer: 2000,
                timerProgressBar: true
            });
            closeModal();
        },
        onError: (errors) => {
            const errorMessage = Object.values(errors)[0] || 'Failed to check in';
            Swal.fire({
                title: 'Error',
                text: errorMessage,
                icon: 'error',
                confirmButtonColor: '#ef4444',
            });
        },
    });
};

const viewAttendanceDetails = (classId, scheduleId) => {
    window.location.href = route('teacher.studentAttendance.show', { 
        class: classId,
        schedule_id: scheduleId,
        start_date: props.todayDate,
        end_date: props.todayDate
    });
};

const getStatusIcon = (iconName) => {
    const icons = {
        'check-circle': '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />',
        'clock': '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />',
        'alert-circle': '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />',
        'map-pin': '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />',
        'alert-triangle': '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />',
    };
    return icons[iconName] || icons['clock'];
};

const currentTimeDisplay = computed(() => {
    return currentTime.value.toLocaleTimeString('en-US', { 
        hour: '2-digit', 
        minute: '2-digit',
        second: '2-digit'
    });
});
</script>

<template>
    <Head title="My Teaching Schedule" />

    <SidebarLayout>
        <template #header>
            <div>
                <h2 class="text-xl font-semibold text-gray-800">
                    My Teaching Attendance
                </h2>
                <p class="mt-1 text-sm text-gray-600">
                    {{ currentDay }}, {{ todayDate }}
                </p>
            </div>
        </template>

        <div class="space-y-6">
            <!-- Teacher Info Card -->
            <div class="bg-white shadow-sm rounded-lg p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-lg font-medium text-gray-900">{{ teacher.name }}</h3>
                        <p class="text-sm text-gray-500">{{ teacher.email }}</p>
                    </div>
                    <div class="text-right">
                        <p class="text-2xl font-semibold text-gray-900 font-mono">
                            {{ currentTimeDisplay }}
                        </p>
                        <p class="text-sm text-gray-500">Current Time ({{ timezone }})</p>
                    </div>
                </div>
            </div>

            <!-- Location Status -->
            <div v-if="locationError" class="bg-red-50 border border-red-200 rounded-lg p-4">
                <div class="flex items-start">
                    <svg class="h-5 w-5 text-red-400 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <div class="ml-3 flex-1">
                        <h3 class="text-sm font-medium text-red-800">Location Access Required</h3>
                        <p class="mt-1 text-sm text-red-700">{{ locationError }}</p>
                        <button @click="requestLocation" class="mt-2 text-sm font-medium text-red-800 hover:text-red-900">
                            Try Again →
                        </button>
                    </div>
                </div>
            </div>

            <div v-else-if="isLoadingLocation" class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                <div class="flex items-center">
                    <svg class="animate-spin h-5 w-5 text-blue-600" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    <span class="ml-3 text-sm text-blue-700">Getting your location...</span>
                </div>
            </div>

            <div v-else-if="userLocation" class="bg-green-50 border border-green-200 rounded-lg p-4">
                <div class="flex items-center">
                    <svg class="h-5 w-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span class="ml-3 text-sm text-green-700">
                        Location enabled (±{{ Math.round(userLocation.accuracy) }}m accuracy)
                    </span>
                </div>
            </div>

            <!-- Today's Schedules -->
            <div class="bg-white shadow-sm rounded-lg">
                <div class="flex items-center justify-between px-6 py-4 border-b border-gray-200">
                    <div>
                        <h3 class="text-lg font-medium text-gray-900">Today's Classes</h3>
                        <p class="mt-1 text-sm text-gray-500">
                            {{ todaySchedules.length }} {{ todaySchedules.length === 1 ? 'class' : 'classes' }} scheduled
                        </p>
                    </div>
                    <Link :href="route('teacher.teaching.history')"
                        class="inline-flex items-center gap-2 px-4 py-2 bg-white border border-gray-300 rounded-lg text-sm font-medium text-gray-700 hover:bg-gray-50 transition-colors shadow-sm">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span class="hidden sm:inline">View History</span>
                    </Link>
                </div>

                <!-- Empty State -->
                <div v-if="todaySchedules.length === 0" class="text-center py-12 px-6">
                    <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                    <h3 class="mt-2 text-sm font-semibold text-gray-900">No classes today</h3>
                    <p class="mt-1 text-sm text-gray-500">Enjoy your day off!</p>
                </div>

                <!-- Schedule Cards -->
                <div v-else class="divide-y divide-gray-200">
                    <div
                        v-for="schedule in todaySchedules"
                        :key="schedule.id"
                        @click="openScheduleModal(schedule)"
                        class="p-6 hover:bg-gray-50 cursor-pointer transition-colors"
                    >
                        <div class="flex items-start justify-between">
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center gap-3 mb-2">
                                    <h4 class="text-lg font-medium text-gray-900">
                                        {{ schedule.subject?.name || 'N/A' }}
                                    </h4>
                                    <span :class="getScheduleStatus(schedule).class" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium border">
                                        {{ getScheduleStatus(schedule).text }}
                                    </span>
                                </div>
                                
                                <div class="space-y-1 text-sm text-gray-600">
                                    <div class="flex items-center">
                                        <svg class="h-4 w-4 mr-2 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                        </svg>
                                        <span class="font-medium">{{ getTimeInfo(schedule) }}</span>
                                    </div>
                                    <div class="flex items-center text-gray-500">
                                        <svg class="h-4 w-4 mr-2 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                        </svg>
                                        {{ formatTime(schedule.start_time) }} - {{ formatTime(schedule.end_time) }}
                                    </div>
                                    <div class="flex items-center">
                                        <svg class="h-4 w-4 mr-2 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                                        </svg>
                                        {{ schedule.class_info?.name }} - {{ schedule.class_info?.room || 'No room' }}
                                    </div>
                                    <div v-if="userLocation && schedule.class_info" class="flex items-center">
                                        <svg class="h-4 w-4 mr-2 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                        </svg>
                                        <span :class="isWithinRadius(schedule) ? 'text-green-600 font-medium' : 'text-red-600 font-medium'">
                                            {{ getDistanceToClass(schedule) }}m
                                        </span>
                                        <span class="text-gray-500 ml-1">({{ schedule.class_info.radius }}m required)</span>
                                    </div>
                                    
                                    <!-- Attendance Stats -->
                                    <div class="mt-3 flex items-center gap-4 text-xs">
                                        <div class="flex items-center">
                                            <span class="font-medium text-gray-700">Present:</span>
                                            <span class="ml-1 text-green-600 font-semibold">{{ schedule.attendance_stats.present }}</span>
                                        </div>
                                        <div class="flex items-center">
                                            <span class="font-medium text-gray-700">Late:</span>
                                            <span class="ml-1 text-yellow-600 font-semibold">{{ schedule.attendance_stats.late }}</span>
                                        </div>
                                        <div class="flex items-center">
                                            <span class="font-medium text-gray-700">Pending:</span>
                                            <span class="ml-1 text-gray-600 font-semibold">{{ schedule.attendance_stats.pending }}</span>
                                        </div>
                                        <div class="flex items-center">
                                            <span class="font-medium text-gray-700">Total:</span>
                                            <span class="ml-1 text-indigo-600 font-semibold">{{ schedule.attendance_stats.total_students }}</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="ml-4">
                                <svg class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                </svg>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Schedule Detail Modal -->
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
                    v-if="showScheduleModal"
                    class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto"
                    @click.self="closeModal"
                >
                    <div class="flex min-h-screen items-center justify-center p-4 w-full">
                        <div class="fixed inset-0 bg-gray-500 bg-opacity-75 transition-opacity"></div>

                        <Transition
                            enter-active-class="transition ease-out duration-200"
                            enter-from-class="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                            enter-to-class="opacity-100 translate-y-0 sm:scale-100"
                            leave-active-class="transition ease-in duration-150"
                            leave-from-class="opacity-100 translate-y-0 sm:scale-100"
                            leave-to-class="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                        >
                            <div
                                v-if="selectedSchedule"
                                class="relative bg-white rounded-lg shadow-xl max-w-lg w-full"
                            >
                                <!-- Header -->
                                <div class="px-6 py-4 border-b border-gray-200">
                                    <div class="flex items-start justify-between">
                                        <div>
                                            <h3 class="text-lg font-semibold text-gray-900">
                                                {{ selectedSchedule.subject?.name || 'N/A' }}
                                            </h3>
                                            <p class="text-sm text-gray-500 mt-1">
                                                {{ selectedSchedule.subject?.code || 'N/A' }}
                                            </p>
                                        </div>
                                        <button
                                            @click="closeModal"
                                            class="text-gray-400 hover:text-gray-500 transition-colors"
                                        >
                                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                            </svg>
                                        </button>
                                    </div>
                                </div>

                                <!-- Body -->
                                <div class="px-6 py-4 space-y-4">
                                    <!-- Status Badge -->
                                    <div>
                                        <span :class="getScheduleStatus(selectedSchedule).class" class="inline-flex items-center px-3 py-1.5 rounded-full text-sm font-medium border">
                                            <svg class="h-4 w-4 mr-1.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" v-html="getStatusIcon(getScheduleStatus(selectedSchedule).icon)"></svg>
                                            {{ getScheduleStatus(selectedSchedule).text }}
                                        </span>
                                        <p class="text-sm text-gray-600 mt-2">
                                            {{ getScheduleStatus(selectedSchedule).description }}
                                        </p>
                                    </div>

                                    <!-- Real-time countdown -->
                                    <div v-if="!selectedSchedule.teacher_attendance && !getTimeStatus(selectedSchedule).isAfterEnd" class="bg-blue-50 border border-blue-200 rounded-lg p-3">
                                        <p class="text-sm font-medium text-blue-900">
                                            {{ getTimeInfo(selectedSchedule) }}
                                        </p>
                                    </div>

                                    <!-- Schedule Info -->
                                    <div class="space-y-3">
                                        <div class="flex items-start">
                                            <svg class="h-5 w-5 text-gray-400 mt-0.5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                                            </svg>
                                            <div class="flex-1">
                                                <p class="text-sm font-medium text-gray-900">Schedule Time</p>
                                                <p class="text-sm text-gray-600">
                                                    {{ formatTime(selectedSchedule.start_time) }} - {{ formatTime(selectedSchedule.end_time) }}
                                                </p>
                                                <p class="text-xs text-gray-500 mt-1">
                                                    Late tolerance: {{ selectedSchedule.late_tolerance }} minutes
                                                </p>
                                            </div>
                                        </div>

                                        <div class="flex items-start">
                                            <svg class="h-5 w-5 text-gray-400 mt-0.5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                                            </svg>
                                            <div class="flex-1">
                                                <p class="text-sm font-medium text-gray-900">Class & Location</p>
                                                <p class="text-sm text-gray-600">
                                                    {{ selectedSchedule.class_info?.name }}
                                                </p>
                                                <p class="text-sm text-gray-500">
                                                    Room: {{ selectedSchedule.class_info?.room || 'Not specified' }}
                                                </p>
                                            </div>
                                        </div>

                                        <!-- Location Info -->
                                        <div v-if="userLocation && selectedSchedule.class_info" class="flex items-start">
                                            <svg class="h-5 w-5 text-gray-400 mt-0.5 mr-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                            </svg>
                                            <div class="flex-1">
                                                <p class="text-sm font-medium text-gray-900">Your Distance</p>
                                                <p class="text-sm" :class="isWithinRadius(selectedSchedule) ? 'text-green-600 font-medium' : 'text-red-600 font-medium'">
                                                    {{ getDistanceToClass(selectedSchedule) }} meters
                                                    <span class="text-gray-500 font-normal">({{ selectedSchedule.class_info.radius }}m required)</span>
                                                </p>
                                                <p class="text-xs text-gray-500 mt-1">
                                                    {{ isWithinRadius(selectedSchedule) ? '✓ Within allowed range' : '✗ Too far from class location' }}
                                                </p>
                                            </div>
                                        </div>

                                        <!-- Teacher Attendance Info -->
                                        <div v-if="selectedSchedule.teacher_attendance" class="bg-green-50 border border-green-200 rounded-lg p-3">
                                            <div class="flex items-start">
                                                <svg class="h-5 w-5 text-green-600 mr-2 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                                </svg>
                                                <div class="flex-1">
                                                    <p class="text-sm font-medium text-green-900">You Have Checked In</p>
                                                    <p class="text-xs text-green-700 mt-1">
                                                        Status: <span class="font-medium capitalize">{{ selectedSchedule.teacher_attendance.status }}</span>
                                                    </p>
                                                    <p class="text-xs text-green-700">
                                                        Time: {{ formatTime(selectedSchedule.teacher_attendance.check_in_time) }}
                                                    </p>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Student Attendance Statistics -->
                                        <div class="bg-gray-50 border border-gray-200 rounded-lg p-4">
                                            <p class="text-sm font-medium text-gray-900 mb-3">Student Attendance</p>
                                            <div class="grid grid-cols-2 gap-3 text-sm">
                                                <div class="flex justify-between">
                                                    <span class="text-gray-600">Present:</span>
                                                    <span class="font-semibold text-green-600">{{ selectedSchedule.attendance_stats.present }}</span>
                                                </div>
                                                <div class="flex justify-between">
                                                    <span class="text-gray-600">Late:</span>
                                                    <span class="font-semibold text-yellow-600">{{ selectedSchedule.attendance_stats.late }}</span>
                                                </div>
                                                <div class="flex justify-between">
                                                    <span class="text-gray-600">Pending:</span>
                                                    <span class="font-semibold text-gray-600">{{ selectedSchedule.attendance_stats.pending }}</span>
                                                </div>
                                                <div class="flex justify-between">
                                                    <span class="text-gray-600">Total:</span>
                                                    <span class="font-semibold text-indigo-600">{{ selectedSchedule.attendance_stats.total_students }}</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Footer -->
                                <div class="px-6 py-4 border-t border-gray-200 bg-gray-50 rounded-b-lg">
                                    <div class="flex items-center justify-between gap-3">
                                        <button
                                            @click="closeModal"
                                            type="button"
                                            class="flex-1 px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-md hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 transition-colors"
                                        >
                                            Close
                                        </button>
                                        
                                        <!-- Teacher Check-in Button -->
                                        <button
                                            v-if="!selectedSchedule.teacher_attendance"
                                            @click="checkIn"
                                            :disabled="!canCheckIn(selectedSchedule) || form.processing"
                                            type="button"
                                            :class="[
                                                'flex-1 px-4 py-2 text-sm font-medium text-white border border-transparent rounded-md focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 transition-colors',
                                                canCheckIn(selectedSchedule) && !form.processing
                                                    ? 'bg-indigo-600 hover:bg-indigo-700 cursor-pointer'
                                                    : 'bg-gray-300 cursor-not-allowed'
                                            ]"
                                        >
                                            <span v-if="form.processing" class="flex items-center justify-center">
                                                <svg class="animate-spin -ml-1 mr-2 h-4 w-4 text-white" fill="none" viewBox="0 0 24 24">
                                                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                                </svg>
                                                Checking In...
                                            </span>
                                            <span v-else>
                                                Check In
                                            </span>
                                        </button>
                                        
                                        <!-- View Student Attendance Button -->
                                        <button
                                            v-else
                                            @click="viewAttendanceDetails(selectedSchedule.class_info.id, selectedSchedule.id)"
                                            type="button"
                                            class="flex-1 px-4 py-2 text-sm font-medium text-white bg-indigo-600 border border-transparent rounded-md hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 transition-colors"
                                        >
                                            View Students
                                        </button>
                                    </div>
                                    <p v-if="!canCheckIn(selectedSchedule) && !selectedSchedule.teacher_attendance" class="mt-2 text-xs text-center text-gray-500">
                                        {{ getScheduleStatus(selectedSchedule).description }}
                                    </p>
                                </div>
                            </div>
                        </Transition>
                    </div>
                </div>
            </Transition>
        </Teleport>
    </SidebarLayout>
</template>