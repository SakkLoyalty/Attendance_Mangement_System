<script setup>
import SidebarLayout from '@/Layouts/SidebarLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
  classData: {
    type: Object,
    required: true,
  },
  student: {
    type: Object,
    required: true,
  },
  attendanceStats: {
    type: Object,
    default: () => ({
      present: 0,
      late: 0,
      absent: 0,
      excused: 0,
      total: 0,
    }),
  },
  recentAttendances: {
    type: Array,
    default: () => [],
  },
});

// Days of the week
const daysOfWeek = [
  { key: 'monday', label: 'Monday', short: 'Mon' },
  { key: 'tuesday', label: 'Tuesday', short: 'Tue' },
  { key: 'wednesday', label: 'Wednesday', short: 'Wed' },
  { key: 'thursday', label: 'Thursday', short: 'Thu' },
  { key: 'friday', label: 'Friday', short: 'Fri' },
  { key: 'saturday', label: 'Saturday', short: 'Sat' },
  { key: 'sunday', label: 'Sunday', short: 'Sun' },
];

// Organize schedules by day
const schedulesByDay = computed(() => {
  const organized = {};
  daysOfWeek.forEach(day => {
    organized[day.key] = props.classData.schedules?.filter(
      schedule => schedule.day_of_week === day.key
    ) || [];
  });
  return organized;
});

// Get all unique time slots
const timeSlots = computed(() => {
  const slots = new Set();
  props.classData.schedules?.forEach(schedule => {
    slots.add(`${schedule.start_time}-${schedule.end_time}`);
  });
  return Array.from(slots).sort();
});

// Format time display
const formatTime = (time) => {
  if (!time) return '';
  return time.substring(0, 5); // HH:MM
};

// Format date display
const formatDate = (date) => {
  if (!date) return 'N/A';
  return new Date(date).toLocaleDateString('en-US', {
    year: 'numeric',
    month: 'short',
    day: 'numeric'
  });
};

// Get schedule for a specific day and time slot
const getScheduleForSlot = (day, timeSlot) => {
  return schedulesByDay.value[day]?.find(schedule => {
    return `${schedule.start_time}-${schedule.end_time}` === timeSlot;
  });
};

// Calculate class progress
const classProgress = computed(() => {
  if (!props.classData.start_date || !props.classData.end_date) return 0;

  const today = new Date();
  const startDate = new Date(props.classData.start_date);
  const endDate = new Date(props.classData.end_date);

  if (today < startDate) return 0;
  if (today > endDate) return 100;

  const totalDays = (endDate - startDate) / (1000 * 60 * 60 * 24);
  const elapsedDays = (today - startDate) / (1000 * 60 * 60 * 24);

  return Math.round((elapsedDays / totalDays) * 100);
});

// Calculate attendance percentage
const attendancePercentage = computed(() => {
  if (props.attendanceStats.total === 0) return 0;
  return Math.round((props.attendanceStats.present / props.attendanceStats.total) * 100);
});

// Get attendance status color
const getAttendanceStatusColor = (status) => {
  switch (status) {
    case 'present':
      return 'text-green-700 bg-green-100';
    case 'late':
      return 'text-yellow-700 bg-yellow-100';
    case 'absent':
      return 'text-red-700 bg-red-100';
    case 'excused':
      return 'text-blue-700 bg-blue-100';
    default:
      return 'text-gray-700 bg-gray-100';
  }
};

// Get attendance status icon
const getAttendanceStatusIcon = (status) => {
  switch (status) {
    case 'present':
      return '✓';
    case 'late':
      return '⏰';
    case 'absent':
      return '✗';
    case 'excused':
      return '📋';
    default:
      return '?';
  }
};
</script>

<template>
  <Head :title="`${classData.name} - Details`" />

  <SidebarLayout>
    <template #header>
      <div class="flex items-center justify-between">
        <div class="flex items-center space-x-4">
          <Link :href="route('students.my-class')"
            class="inline-flex items-center text-gray-600 hover:text-gray-900 transition-colors">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
            </svg>
          </Link>
          <div>
            <h2 class="text-xl font-semibold text-gray-800">
              {{ classData.name }}
            </h2>
            <p class="text-sm text-gray-500 mt-1">{{ classData.code }}</p>
          </div>
        </div>
      </div>
    </template>

    <div class="space-y-6">
      <!-- Stats Overview -->
      <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
        <div class="bg-gradient-to-br from-green-500 to-green-600 overflow-hidden shadow-lg rounded-xl">
          <div class="p-5">
            <div class="flex items-center">
              <div class="flex-shrink-0">
                <svg class="h-8 w-8 text-white/80" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
              </div>
              <div class="ml-5 w-0 flex-1">
                <dl>
                  <dt class="text-sm font-medium text-white/90 truncate">
                    Present
                  </dt>
                  <dd class="text-3xl font-bold text-white">
                    {{ attendanceStats.present }}
                  </dd>
                </dl>
              </div>
            </div>
          </div>
        </div>

        <div class="bg-gradient-to-br from-yellow-500 to-yellow-600 overflow-hidden shadow-lg rounded-xl">
          <div class="p-5">
            <div class="flex items-center">
              <div class="flex-shrink-0">
                <svg class="h-8 w-8 text-white/80" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
              </div>
              <div class="ml-5 w-0 flex-1">
                <dl>
                  <dt class="text-sm font-medium text-white/90 truncate">
                    Late
                  </dt>
                  <dd class="text-3xl font-bold text-white">
                    {{ attendanceStats.late }}
                  </dd>
                </dl>
              </div>
            </div>
          </div>
        </div>

        <div class="bg-gradient-to-br from-red-500 to-red-600 overflow-hidden shadow-lg rounded-xl">
          <div class="p-5">
            <div class="flex items-center">
              <div class="flex-shrink-0">
                <svg class="h-8 w-8 text-white/80" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
              </div>
              <div class="ml-5 w-0 flex-1">
                <dl>
                  <dt class="text-sm font-medium text-white/90 truncate">
                    Absent
                  </dt>
                  <dd class="text-3xl font-bold text-white">
                    {{ attendanceStats.absent }}
                  </dd>
                </dl>
              </div>
            </div>
          </div>
        </div>

        <div class="bg-gradient-to-br from-blue-500 to-blue-600 overflow-hidden shadow-lg rounded-xl">
          <div class="p-5">
            <div class="flex items-center">
              <div class="flex-shrink-0">
                <svg class="h-8 w-8 text-white/80" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                </svg>
              </div>
              <div class="ml-5 w-0 flex-1">
                <dl>
                  <dt class="text-sm font-medium text-white/90 truncate">
                    Attendance Rate
                  </dt>
                  <dd class="text-3xl font-bold text-white">
                    {{ attendancePercentage }}%
                  </dd>
                </dl>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Class Information and Progress -->
      <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <!-- Class Details Card -->
        <div class="bg-white shadow-lg rounded-xl p-6 lg:col-span-2">
          <h3 class="text-lg font-semibold text-gray-900 mb-4">Class Information</h3>
          <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
              <dt class="text-sm font-medium text-gray-500">Class Code</dt>
              <dd class="mt-1">
                <span class="inline-flex items-center rounded-full bg-gray-100 px-3 py-1 text-sm font-medium text-gray-800">
                  {{ classData.code }}
                </span>
              </dd>
            </div>
            <div>
              <dt class="text-sm font-medium text-gray-500">Year Level</dt>
              <dd class="mt-1">
                <span class="inline-flex items-center rounded-full bg-purple-100 px-3 py-1 text-sm font-medium text-purple-800">
                  Year {{ classData.year_level }}
                </span>
              </dd>
            </div>
            <div>
              <dt class="text-sm font-medium text-gray-500">Room</dt>
              <dd class="mt-1 text-sm text-gray-900 font-medium">{{ classData.room || 'Not assigned' }}</dd>
            </div>
            <div>
              <dt class="text-sm font-medium text-gray-500">Program</dt>
              <dd class="mt-1 text-sm text-gray-900 font-medium">
                {{ classData.generation?.program?.name || 'N/A' }}
              </dd>
            </div>
            <div>
              <dt class="text-sm font-medium text-gray-500">Major</dt>
              <dd class="mt-1 text-sm text-gray-900 font-medium">
                {{ classData.generation?.program?.major?.name || 'N/A' }}
              </dd>
            </div>
            <div>
              <dt class="text-sm font-medium text-gray-500">Generation</dt>
              <dd class="mt-1">
                <span v-if="classData.generation"
                  class="inline-flex items-center rounded-full bg-amber-100 px-3 py-1 text-sm font-medium text-amber-800">
                  Gen {{ classData.generation.generation_number }} ({{ classData.generation.year }})
                </span>
                <span v-else class="text-sm text-gray-400">N/A</span>
              </dd>
            </div>
            <div class="sm:col-span-2">
              <dt class="text-sm font-medium text-gray-500 mb-2">Class Period</dt>
              <dd class="flex items-center space-x-3">
                <div class="text-sm">
                  <span class="text-gray-500">From:</span>
                  <span class="font-medium text-gray-900 ml-1">{{ formatDate(classData.start_date) }}</span>
                </div>
                <svg class="h-4 w-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                </svg>
                <div class="text-sm">
                  <span class="text-gray-500">To:</span>
                  <span class="font-medium text-gray-900 ml-1">{{ formatDate(classData.end_date) }}</span>
                </div>
              </dd>
            </div>
          </dl>

          <!-- Progress Bar -->
          <div v-if="classData.status === 'active'" class="mt-6 pt-6 border-t border-gray-200">
            <dt class="text-sm font-medium text-gray-700 mb-3">Class Progress</dt>
            <div class="flex items-center justify-between mb-2">
              <span class="text-sm font-medium text-gray-700">{{ classProgress }}% Complete</span>
            </div>
            <div class="w-full bg-gray-200 rounded-full h-3">
              <div class="bg-gradient-to-r from-blue-500 to-blue-600 h-3 rounded-full transition-all duration-500"
                :style="{ width: `${classProgress}%` }">
              </div>
            </div>
          </div>
        </div>

        <!-- GPS Location & Student Info Card -->
        <div class="space-y-6">
          <div class="bg-white shadow-lg rounded-xl p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">GPS Location</h3>
            <dl class="space-y-3">
              <!-- <div>
                <dt class="text-sm font-medium text-gray-500">Latitude</dt>
                <dd class="mt-1 text-sm text-gray-900 font-mono bg-gray-50 px-3 py-2 rounded">
                  {{ classData.latitude || 'Not set' }}
                </dd>
              </div>
              <div>
                <dt class="text-sm font-medium text-gray-500">Longitude</dt>
                <dd class="mt-1 text-sm text-gray-900 font-mono bg-gray-50 px-3 py-2 rounded">
                  {{ classData.longitude || 'Not set' }}
                </dd>
              </div> -->
              <div>
                <dt class="text-sm font-medium text-gray-500">Check-in Radius</dt>
                <dd class="mt-1">
                  <span class="inline-flex items-center rounded-full bg-blue-100 px-3 py-1 text-sm font-medium text-blue-800">
                    {{ classData.radius }}m
                  </span>
                </dd>
              </div>
            </dl>
            <div class="mt-4 p-3 bg-blue-50 rounded-md">
              <p class="text-xs text-blue-700">
                <svg class="inline h-4 w-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                You must be within this radius to mark attendance
              </p>
            </div>
          </div>

          <!-- Student Info Card -->
          <div class="bg-gradient-to-br from-indigo-500 to-indigo-600 shadow-lg rounded-xl p-6 text-white">
            <h3 class="text-lg font-semibold mb-4">Your Information</h3>
            <dl class="space-y-3">
              <div>
                <dt class="text-sm font-medium text-white/80">Name</dt>
                <dd class="mt-1 text-base font-semibold">{{ student.name }}</dd>
              </div>
              <div>
                <dt class="text-sm font-medium text-white/80">Student ID</dt>
                <dd class="mt-1 text-base font-mono">{{ student.student_id }}</dd>
              </div>
              <div>
                <dt class="text-sm font-medium text-white/80">Email</dt>
                <dd class="mt-1 text-sm">{{ student.email }}</dd>
              </div>
            </dl>
          </div>
        </div>
      </div>

      <!-- Weekly Schedule -->
      <div class="bg-white shadow-lg rounded-xl overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200 bg-gradient-to-r from-blue-50 to-indigo-50">
          <h3 class="text-lg font-semibold text-gray-900">Weekly Schedule</h3>
          <p class="mt-1 text-sm text-gray-500">Your class timetable for the week</p>
        </div>

        <div v-if="classData.schedules && classData.schedules.length > 0" class="p-6">
          <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 border border-gray-200 rounded-lg">
              <thead class="bg-gray-50">
                <tr>
                  <th scope="col"
                    class="sticky left-0 z-10 bg-gray-50 px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-700 border-r border-gray-200">
                    Time
                  </th>
                  <th v-for="day in daysOfWeek" :key="day.key" scope="col"
                    class="px-4 py-3 text-center text-xs font-semibold uppercase tracking-wider text-gray-700 border-r border-gray-200 last:border-r-0 min-w-[160px]">
                    <div>{{ day.label }}</div>
                    <div class="text-gray-500 font-normal">{{ day.short }}</div>
                  </th>
                </tr>
              </thead>
              <tbody class="divide-y divide-gray-200 bg-white">
                <tr v-for="timeSlot in timeSlots" :key="timeSlot" class="hover:bg-gray-50">
                  <td
                    class="sticky left-0 z-10 bg-white px-4 py-3 text-sm font-medium text-gray-900 border-r border-gray-200 whitespace-nowrap">
                    <div class="text-xs text-gray-600 font-semibold">
                      {{ formatTime(timeSlot.split('-')[0]) }}
                    </div>
                    <div class="text-xs text-gray-400">to</div>
                    <div class="text-xs text-gray-600 font-semibold">
                      {{ formatTime(timeSlot.split('-')[1]) }}
                    </div>
                  </td>
                  <td v-for="day in daysOfWeek" :key="day.key"
                    class="px-3 py-2 text-sm border-r border-gray-200 last:border-r-0">
                    <div v-if="getScheduleForSlot(day.key, timeSlot)"
                      class="rounded-lg p-3 transition-all hover:shadow-md bg-gradient-to-br from-blue-50 to-indigo-50 border border-blue-200">
                      <div class="font-semibold text-gray-900 mb-2">
                        {{ getScheduleForSlot(day.key, timeSlot).subject?.name || 'No Subject' }}
                      </div>
                      <div class="flex items-center text-xs text-gray-600 mb-1">
                        <svg class="h-3 w-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                        {{ getScheduleForSlot(day.key, timeSlot).teacher?.name || 'No Teacher' }}
                      </div>
                      <div class="flex items-center text-xs text-gray-500">
                        <svg class="h-3 w-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        Late tolerance: {{ getScheduleForSlot(day.key, timeSlot).late_tolerance }}min
                      </div>
                    </div>
                    <div v-else class="text-center text-gray-400 py-8 text-xs">
                      No class
                    </div>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>

        <div v-else class="text-center py-12 px-6">
          <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
              d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
          </svg>
          <h3 class="mt-2 text-sm font-semibold text-gray-900">No schedule yet</h3>
          <p class="mt-1 text-sm text-gray-500">This class doesn't have any scheduled sessions.</p>
        </div>
      </div>

      <!-- Recent Attendance History -->
      <div class="bg-white shadow-lg rounded-xl overflow-hidden">
        <div class="px-6 py-4 border-b border-gray-200 bg-gradient-to-r from-green-50 to-emerald-50">
          <h3 class="text-lg font-semibold text-gray-900">Recent Attendance</h3>
          <p class="mt-1 text-sm text-gray-500">Your attendance record for this class</p>
        </div>

        <div v-if="recentAttendances.length > 0" class="divide-y divide-gray-200">
          <div v-for="attendance in recentAttendances" :key="attendance.id"
            class="px-6 py-4 hover:bg-gray-50 transition-colors">
            <div class="flex items-center justify-between">
              <div class="flex-1">
                <div class="flex items-center space-x-3">
                  <span :class="['inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold', 
                    getAttendanceStatusColor(attendance.status)]">
                    {{ getAttendanceStatusIcon(attendance.status) }} {{ attendance.status.charAt(0).toUpperCase() + attendance.status.slice(1) }}
                  </span>
                  <div class="text-sm font-medium text-gray-900">
                    {{ attendance.schedule?.subject?.name || 'N/A' }}
                  </div>
                </div>
                <div class="mt-2 text-xs text-gray-500 space-x-4">
                  <span>
                    📅 {{ formatDate(attendance.date) }}
                  </span>
                  <span v-if="attendance.check_in_time">
                    🕐 Check-in: {{ formatTime(attendance.check_in_time) }}
                  </span>
                  <span v-if="attendance.distance_from_class">
                    📍 Distance: {{ Math.round(attendance.distance_from_class) }}m
                  </span>
                </div>
              </div>
              <div v-if="attendance.notes" class="ml-4 text-xs text-gray-500 max-w-xs">
                {{ attendance.notes }}
              </div>
            </div>
          </div>
        </div>

        <div v-else class="text-center py-12 px-6">
          <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
              d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
          </svg>
          <h3 class="mt-2 text-sm font-semibold text-gray-900">No attendance records yet</h3>
          <p class="mt-1 text-sm text-gray-500">Your attendance history will appear here once classes begin.</p>
        </div>
      </div>
    </div>
  </SidebarLayout>
</template>