<script setup>
import SidebarLayout from '@/Layouts/SidebarLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
  classData: {
    type: Object,
    required: true,
  },
  students: {
    type: Array,
    required: true,
  },
  statistics: {
    type: Object,
    required: true,
  },
  startDate: { type: String, required: true },
  endDate: { type: String, required: true },
  selectedSchedule: {
    type: Object,
    default: null,
  },
  schedulesByDay: {
    type: Object,
    required: true,
  },
});

// Date picker form
const rangeForm = useForm({
  start_date: props.startDate,
  end_date: props.endDate,
  schedule_id: props.selectedSchedule?.id || null,
});

const applyRange = () => {
  rangeForm.get(route('attendances.show', props.classData.id), {
    preserveState: true,
    preserveScroll: true,
  });
};


// Change date
const changeDate = () => {
  dateForm.get(route('attendances.show', props.classData.id), {
    preserveState: true,
  });
};

// View schedule attendance
const viewScheduleAttendance = (scheduleId) => {
  rangeForm.schedule_id = scheduleId;

  rangeForm.get(route('attendances.show', props.classData.id), {
    preserveState: false,
    preserveScroll: true,
  });
};

// Clear schedule selection
const clearScheduleSelection = () => {
  rangeForm.schedule_id = null;

  rangeForm.get(route('attendances.show', props.classData.id), {
    preserveState: false,
    preserveScroll: true,
  });
};


// Days of the week in order
const daysOfWeek = [
  { key: 'monday', label: 'Monday' },
  { key: 'tuesday', label: 'Tuesday' },
  { key: 'wednesday', label: 'Wednesday' },
  { key: 'thursday', label: 'Thursday' },
  { key: 'friday', label: 'Friday' },
  { key: 'saturday', label: 'Saturday' },
  { key: 'sunday', label: 'Sunday' },
];

// Get all unique time slots from all schedules
const timeSlots = computed(() => {
  const slots = new Set();
  props.classData.schedules?.forEach(schedule => {
    slots.add(`${schedule.start_time}-${schedule.end_time}`);
  });
  return Array.from(slots).sort();
});

// Get schedule for a specific day and time slot
const getScheduleForSlot = (day, timeSlot) => {
  return props.schedulesByDay[day]?.find(schedule => {
    return `${schedule.start_time}-${schedule.end_time}` === timeSlot;
  });
};

// Format time
const formatTime = (time) => {
  if (!time) return '';
  return time.substring(0, 5); // HH:MM
};

// Format date
const formatDate = (date) => {
  return new Date(date).toLocaleDateString('en-US', {
    weekday: 'long',
    year: 'numeric',
    month: 'long',
    day: 'numeric'
  });
};

// Get status badge class
const getStatusClass = (status) => {
  const classes = {
    present: 'bg-green-100 text-green-800',
    late: 'bg-yellow-100 text-yellow-800',
    absent: 'bg-red-100 text-red-800',
  };
  return classes[status] || 'bg-gray-100 text-gray-800';
};

// Get status icon
const getStatusIcon = (status) => {
  const icons = {
    present: '✓',
    late: '⚠',
    absent: '✕',
  };
  return icons[status] || '?';
};
</script>

<template>

  <Head :title="`Attendance - ${classData.name}`" />

  <SidebarLayout>
    <template #header>
      <div class="flex items-center justify-between">
        <div class="flex items-center space-x-4">
          <Link :href="route('attendances.index')" class="inline-flex items-center text-gray-600 hover:text-gray-900">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
            </svg>
          </Link>
          <h2 class="text-xl font-semibold text-gray-800">
            {{ classData.name }}
          </h2>
        </div>
      </div>
    </template>

    <div class="space-y-6">
      <!-- Class Info Card -->
      <div class="bg-white shadow rounded-lg p-6">
        <div class="flex items-center justify-between">
          <div>
            <h3 class="text-lg font-semibold text-gray-900">{{ classData.name }}</h3>
            <p class="text-sm text-gray-500 mt-1">
              {{ classData.code }} • Room {{ classData.room || 'N/A' }}
            </p>
            <p class="text-sm text-gray-600 mt-1">
              {{ classData.generation?.program?.name }} -
              Gen {{ classData.generation?.generation_number }} ({{ classData.generation?.year }})
            </p>
          </div>
          <div class="text-right">
            <p class="text-sm font-medium text-gray-500">Selected Date</p>
            <p class="text-lg font-semibold text-gray-900">
              {{ formatDate(startDate) }} → {{ formatDate(endDate) }}
            </p>
          </div>
        </div>
      </div>

      <!-- Statistics Cards -->
      <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
        <div class="bg-white overflow-hidden shadow rounded-lg">
          <div class="p-5">
            <div class="flex items-center">
              <div class="flex-shrink-0">
                <svg class="h-6 w-6 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                </svg>
              </div>
              <div class="ml-5 w-0 flex-1">
                <dl>
                  <dt class="text-sm font-medium text-gray-500 truncate">Total Students</dt>
                  <dd class="text-2xl font-semibold text-gray-900">{{ statistics.total_students }}</dd>
                </dl>
              </div>
            </div>
          </div>
        </div>

        <div class="bg-white overflow-hidden shadow rounded-lg">
          <div class="p-5">
            <div class="flex items-center">
              <div class="flex-shrink-0">
                <svg class="h-6 w-6 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
              </div>
              <div class="ml-5 w-0 flex-1">
                <dl>
                  <dt class="text-sm font-medium text-gray-500 truncate">Present</dt>
                  <dd class="text-2xl font-semibold text-green-600">{{ statistics.total_present }}</dd>
                </dl>
              </div>
            </div>
          </div>
        </div>

        <div class="bg-white overflow-hidden shadow rounded-lg">
          <div class="p-5">
            <div class="flex items-center">
              <div class="flex-shrink-0">
                <svg class="h-6 w-6 text-yellow-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
              </div>
              <div class="ml-5 w-0 flex-1">
                <dl>
                  <dt class="text-sm font-medium text-gray-500 truncate">Late</dt>
                  <dd class="text-2xl font-semibold text-yellow-600">{{ statistics.total_late }}</dd>
                </dl>
              </div>
            </div>
          </div>
        </div>

        <div class="bg-white overflow-hidden shadow rounded-lg">
          <div class="p-5">
            <div class="flex items-center">
              <div class="flex-shrink-0">
                <svg class="h-6 w-6 text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
              </div>
              <div class="ml-5 w-0 flex-1">
                <dl>
                  <dt class="text-sm font-medium text-gray-500 truncate">
                    {{ selectedSchedule ? 'Not Attended' : 'Not Marked' }}
                  </dt>
                  <dd class="text-2xl font-semibold text-red-600">
                    {{ selectedSchedule ? statistics.students_not_attended : statistics.students_not_attended }}
                  </dd>
                </dl>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Selected Schedule Info (if schedule is selected) -->
      <div v-if="selectedSchedule" class="bg-indigo-50 border border-indigo-200 rounded-lg p-4">
        <div class="flex items-center justify-between">
          <div class="flex items-center space-x-4">
            <div class="flex-shrink-0">
              <div class="w-12 h-12 bg-indigo-100 rounded-full flex items-center justify-center">
                <svg class="h-6 w-6 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                </svg>
              </div>
            </div>
            <div>
              <h4 class="text-lg font-semibold text-indigo-900">{{ selectedSchedule.subject?.name }}</h4>
              <p class="text-sm text-indigo-700">
                {{ selectedSchedule.teacher?.name }} •
                {{ formatTime(selectedSchedule.start_time) }} - {{ formatTime(selectedSchedule.end_time) }} •
                {{ selectedSchedule.day_of_week.charAt(0).toUpperCase() + selectedSchedule.day_of_week.slice(1) }}
              </p>
            </div>
          </div>
          <button @click="clearScheduleSelection"
            class="inline-flex items-center rounded-md bg-white px-3 py-2 text-sm font-semibold text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 hover:bg-gray-50">
            <svg class="mr-1.5 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
            </svg>
            View All Schedules
          </button>
        </div>
      </div>




      <!-- Weekly Timetable -->
      <div v-if="!selectedSchedule" class="bg-white shadow rounded-lg">
        <div class="px-6 py-4 border-b border-gray-200">
          <h3 class="text-lg font-semibold text-gray-900">Weekly Schedule</h3>
          <p class="text-sm text-gray-500 mt-1">Click on any schedule to view attendance for that session</p>
        </div>

        <div v-if="classData.schedules && classData.schedules.length > 0" class="p-6">
          <!-- Timetable Grid -->
          <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 border border-gray-200">
              <thead class="bg-gray-50">
                <tr>
                  <th scope="col"
                    class="sticky left-0 z-10 bg-gray-50 px-4 py-3 text-left text-xs font-semibold uppercase tracking-wider text-gray-700 border-r border-gray-200">
                    Time
                  </th>
                  <th v-for="day in daysOfWeek" :key="day.key" scope="col"
                    class="px-4 py-3 text-center text-xs font-semibold uppercase tracking-wider text-gray-700 border-r border-gray-200 last:border-r-0 min-w-[140px]">
                    {{ day.label }}
                  </th>
                </tr>
              </thead>
              <tbody class="divide-y divide-gray-200 bg-white">
                <tr v-for="timeSlot in timeSlots" :key="timeSlot" class="hover:bg-gray-50">
                  <td
                    class="sticky left-0 z-10 bg-white px-4 py-3 text-sm font-medium text-gray-900 border-r border-gray-200 whitespace-nowrap">
                    <div class="text-xs text-gray-600">
                      {{ formatTime(timeSlot.split('-')[0]) }}
                    </div>
                    <div class="text-xs text-gray-400">to</div>
                    <div class="text-xs text-gray-600">
                      {{ formatTime(timeSlot.split('-')[1]) }}
                    </div>
                  </td>
                  <td v-for="day in daysOfWeek" :key="day.key"
                    class="px-3 py-2 text-sm border-r border-gray-200 last:border-r-0">
                    <button v-if="getScheduleForSlot(day.key, timeSlot)"
                      @click="viewScheduleAttendance(getScheduleForSlot(day.key, timeSlot).id)"
                      class="w-full rounded-lg p-3 transition-all hover:shadow-md cursor-pointer bg-blue-50 border border-blue-200 hover:bg-blue-100 hover:border-blue-300">
                      <div class="font-semibold text-gray-900 mb-1 text-left">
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
                        Late: {{ getScheduleForSlot(day.key, timeSlot).late_tolerance }}min
                      </div>
                      <div class="mt-2 text-xs text-indigo-600 font-medium text-center">
                        Click to view →
                      </div>
                    </button>
                    <div v-else class="text-center text-gray-400 py-6 text-xs">
                      No class
                    </div>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <!-- Legend -->
          <div class="mt-4 flex items-center justify-end space-x-4 text-xs text-gray-500">
            <div class="flex items-center">
              <div class="w-4 h-4 rounded bg-blue-50 border border-blue-200 mr-2"></div>
              <span>Click to view attendance</span>
            </div>
          </div>
        </div>

        <!-- Empty State -->
        <div v-else class="text-center py-12 px-6">
          <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
              d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
          </svg>
          <h3 class="mt-2 text-sm font-semibold text-gray-900">No schedule</h3>
          <p class="mt-1 text-sm text-gray-500">This class has no scheduled sessions.</p>
        </div>
      </div>

      <!-- Date Range Filter -->
      <div class="bg-white shadow rounded-lg p-6">
        <h3 class="text-lg font-semibold text-gray-900 mb-4">Filter Attendance By Date Range</h3>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 items-end">
          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">Start Date</label>
            <input v-model="rangeForm.start_date" type="date"
              class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm" />
          </div>

          <div>
            <label class="block text-sm font-medium text-gray-700 mb-1">End Date</label>
            <input v-model="rangeForm.end_date" type="date"
              class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm" />
          </div>

          <div>
            <button @click="applyRange" type="button"
              class="w-full inline-flex justify-center items-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow hover:bg-indigo-700">
              Apply
            </button>
          </div>
        </div>
      </div>

      <!-- Student Attendance List (shown only when a schedule is selected) -->
      <div v-if="selectedSchedule" class="bg-white shadow rounded-lg">
        <div class="px-6 py-4 border-b border-gray-200">
          <h3 class="text-lg font-semibold text-gray-900">Student Attendance for {{ selectedSchedule.subject?.name }}
          </h3>
          <p class="text-sm text-gray-500 mt-1">
            {{ statistics.students_attended }} of {{ statistics.total_students }} students have marked attendance
          </p>
        </div>
        <div class="overflow-x-auto">
          <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
              <tr>
                <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                  Student
                </th>
                <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                  Student ID
                </th>
                <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                  Status
                </th>
                <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                  Check-in Time
                </th>
                <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                  Location
                </th>
                <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                  Notes
                </th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 bg-white">
              <tr v-for="student in students" :key="student.id"
                :class="{ 'bg-red-50': !student.has_attended, 'hover:bg-gray-50': student.has_attended }">
                <td class="px-6 py-4">
                  <div class="text-sm font-medium text-gray-900">{{ student.name }}</div>
                  <div class="text-sm text-gray-500">{{ student.email }}</div>
                </td>
                <td class="px-6 py-4 text-sm text-gray-900">
                  {{ student.student_id }}
                </td>
                <td class="px-6 py-4">
                  <span v-if="student.attendance" :class="getStatusClass(student.attendance.status)"
                    class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-medium">
                    {{ getStatusIcon(student.attendance.status) }} {{ student.attendance.status }}
                  </span>
                  <span v-else
                    class="inline-flex items-center rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-800">
                    ⚠️ Not Marked
                  </span>
                </td>
                <td class="px-6 py-4 text-sm text-gray-900">
                  <span v-if="student.attendance">{{ student.attendance.check_in_time }}</span>
                  <span v-else class="text-gray-400">-</span>
                </td>
                <td class="px-6 py-4 text-sm text-gray-900">
                  <div v-if="student.attendance">
                    <div class="flex items-center">
                      <svg v-if="student.attendance.is_valid_location" class="h-4 w-4 text-green-500 mr-1" fill="none"
                        stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                      </svg>
                      <svg v-else class="h-4 w-4 text-red-500 mr-1" fill="none" stroke="currentColor"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                      </svg>
                      <span class="text-xs">{{ Math.round(student.attendance.distance_from_class) }}m</span>
                    </div>
                    <span class="text-xs"
                      :class="student.attendance.is_valid_location ? 'text-green-600' : 'text-red-600'">
                      {{ student.attendance.is_valid_location ? 'Valid' : 'Out of range' }}
                    </span>
                  </div>
                  <span v-else class="text-gray-400">-</span>
                </td>
                <td class="px-6 py-4 text-sm text-gray-500">
                  <span v-if="student.attendance && student.attendance.notes">{{ student.attendance.notes }}</span>
                  <span v-else class="text-gray-400">-</span>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </SidebarLayout>
</template>