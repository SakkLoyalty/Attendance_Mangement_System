<script setup>
import SidebarLayout from '@/Layouts/SidebarLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
  classData: {
    type: Object,
    required: true,
  },
  enrollmentCount: {
    type: Number,
    default: 0,
  },
});

// Days of the week
const daysOfWeek = [
  { key: 'monday', label: 'Monday' },
  { key: 'tuesday', label: 'Tuesday' },
  { key: 'wednesday', label: 'Wednesday' },
  { key: 'thursday', label: 'Thursday' },
  { key: 'friday', label: 'Friday' },
  { key: 'saturday', label: 'Saturday' },
  { key: 'sunday', label: 'Sunday' },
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
</script>

<template>

  <Head :title="`Class: ${classData.name}`" />

  <SidebarLayout>
    <template #header>
      <div class="flex items-center justify-between">
        <div class="flex items-center space-x-4">
          <Link :href="route('classes.index')"
            class="inline-flex items-center text-gray-600 hover:text-gray-900 transition-colors">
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
      <!-- Class Information Cards -->
      <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <!-- Main Info Card -->
        <div class="bg-white shadow rounded-lg p-6 lg:col-span-2">
          <h3 class="text-lg font-semibold text-gray-900 mb-4">Class Information</h3>
          <dl class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
              <dt class="text-sm font-medium text-gray-500">Class Code</dt>
              <dd class="mt-1 text-sm text-gray-900">
                <span
                  class="inline-flex items-center rounded-full bg-gray-100 px-3 py-1 text-sm font-medium text-gray-800">
                  {{ classData.code }}
                </span>
              </dd>
            </div>
            <div>
              <dt class="text-sm font-medium text-gray-500">Year Level</dt>
              <dd class="mt-1 text-sm text-gray-900">
                <span
                  class="inline-flex items-center rounded-full bg-purple-100 px-3 py-1 text-sm font-medium text-purple-800">
                  Year {{ classData.year_level }}
                </span>
              </dd>
            </div>
            <div>
              <dt class="text-sm font-medium text-gray-500">Room</dt>
              <dd class="mt-1 text-sm text-gray-900 font-medium">{{ classData.room || 'Not assigned' }}</dd>
            </div>
            <div>
              <dt class="text-sm font-medium text-gray-500">Status</dt>
              <dd class="mt-1">
                <span v-if="classData.status === 'active'"
                  class="inline-flex items-center rounded-full bg-green-100 px-3 py-1 text-sm font-medium text-green-800">
                  🟢 Active
                </span>
                <span v-else-if="classData.status === 'upcoming'"
                  class="inline-flex items-center rounded-full bg-blue-100 px-3 py-1 text-sm font-medium text-blue-800">
                  🔵 Upcoming
                </span>
                <span v-else-if="classData.status === 'completed'"
                  class="inline-flex items-center rounded-full bg-gray-100 px-3 py-1 text-sm font-medium text-gray-800">
                  ⚫ Completed
                </span>
                <span v-else-if="classData.status === 'cancelled'"
                  class="inline-flex items-center rounded-full bg-red-100 px-3 py-1 text-sm font-medium text-red-800">
                  🔴 Cancelled
                </span>
              </dd>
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
              <dd class="mt-1 text-sm text-gray-900 font-medium">
                <span v-if="classData.generation"
                  class="inline-flex items-center rounded-full bg-amber-100 px-3 py-1 text-sm font-medium text-amber-800">
                  Gen {{ classData.generation.generation_number }} ({{ classData.generation.year }})
                </span>
                <span v-else>N/A</span>
              </dd>
            </div>
            <div>
              <dt class="text-sm font-medium text-gray-500">Students Enrolled</dt>
              <dd class="mt-1 text-sm text-gray-900 font-semibold">{{ enrollmentCount }} students</dd>
            </div>
          </dl>
        </div>

        <!-- Period & GPS Info Card -->
        <div class="space-y-6">
          <!-- Period Card -->
          <div class="bg-white shadow rounded-lg p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">Class Period</h3>
            <dl class="space-y-3">
              <div>
                <dt class="text-sm font-medium text-gray-500">Start Date</dt>
                <dd class="mt-1 text-sm text-gray-900 font-medium">{{ formatDate(classData.start_date) }}</dd>
              </div>
              <div>
                <dt class="text-sm font-medium text-gray-500">End Date</dt>
                <dd class="mt-1 text-sm text-gray-900 font-medium">{{ formatDate(classData.end_date) }}</dd>
              </div>
              <div v-if="classData.status === 'active'" class="pt-2 border-t border-gray-200">
                <dt class="text-sm font-medium text-gray-500 mb-2">Progress</dt>
                <dd>
                  <div class="flex items-center justify-between mb-1">
                    <span class="text-sm font-medium text-gray-700">{{ classProgress }}%</span>
                  </div>
                  <div class="w-full bg-gray-200 rounded-full h-2">
                    <div class="bg-indigo-600 h-2 rounded-full transition-all" :style="{ width: `${classProgress}%` }">
                    </div>
                  </div>
                </dd>
              </div>
            </dl>
          </div>

          <!-- GPS Location Card -->
          <div class="bg-white shadow rounded-lg p-6">
            <h3 class="text-lg font-semibold text-gray-900 mb-4">GPS Location</h3>
            <dl class="space-y-3">
              <div>
                <dt class="text-sm font-medium text-gray-500">Latitude</dt>
                <dd class="mt-1 text-sm text-gray-900 font-mono">{{ classData.latitude }}</dd>
              </div>
              <div>
                <dt class="text-sm font-medium text-gray-500">Longitude</dt>
                <dd class="mt-1 text-sm text-gray-900 font-mono">{{ classData.longitude }}</dd>
              </div>
              <div>
                <dt class="text-sm font-medium text-gray-500">Check-in Radius</dt>
                <dd class="mt-1 text-sm text-gray-900 font-medium">{{ classData.radius }}m</dd>
              </div>
            </dl>
          </div>
        </div>
      </div>

      <!-- Weekly Schedule Timetable -->
      <div class="bg-white shadow rounded-lg">
        <div class="px-6 py-4 border-b border-gray-200">
          <h3 class="text-lg font-semibold text-gray-900">Weekly Schedule</h3>
          <p class="mt-1 text-sm text-gray-500">Class timetable showing all scheduled sessions</p>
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
                    <div v-if="getScheduleForSlot(day.key, timeSlot)"
                      class="rounded-lg p-3 transition-all hover:shadow-md" :class="{
                        'bg-blue-50 border border-blue-200': true,
                      }">
                      <div class="font-semibold text-gray-900 mb-1">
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
                    </div>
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
              <span>Scheduled Class</span>
            </div>
          </div>
        </div>

        <!-- Empty State -->
        <div v-else class="text-center py-12 px-6">
          <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
              d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
          </svg>
          <h3 class="mt-2 text-sm font-semibold text-gray-900">No schedule yet</h3>
          <p class="mt-1 text-sm text-gray-500">This class doesn't have any scheduled sessions.</p>
        </div>
      </div>
    </div>
  </SidebarLayout>
</template>