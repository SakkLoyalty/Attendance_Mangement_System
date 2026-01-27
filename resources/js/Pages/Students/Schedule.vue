<script setup>
import SidebarLayout from '@/Layouts/SidebarLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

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

// View mode toggle
const viewMode = ref('modern'); // 'classic' or 'modern'
const selectedDay = ref(null);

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

// Get current day
const currentDay = computed(() => {
  const days = ['sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday'];
  return days[new Date().getDay()];
});

// Initialize selected day to current day
if (!selectedDay.value) {
  selectedDay.value = currentDay.value;
}

// Organize schedules by day
const schedulesByDay = computed(() => {
  const organized = {};
  daysOfWeek.forEach(day => {
    organized[day.key] = props.classData.schedules?.filter(
      schedule => schedule.day_of_week === day.key
    ).sort((a, b) => a.start_time.localeCompare(b.start_time)) || [];
  });
  return organized;
});

// Get schedules for selected day
const selectedDaySchedules = computed(() => {
  return schedulesByDay.value[selectedDay.value] || [];
});

// Get all unique time slots
const timeSlots = computed(() => {
  const slots = new Set();
  props.classData.schedules?.forEach(schedule => {
    slots.add(`${schedule.start_time}-${schedule.end_time}`);
  });
  return Array.from(slots).sort();
});

// Format time display (12-hour format)
const formatTime = (time) => {
  if (!time) return '';
  const [hours, minutes] = time.split(':');
  const hour = parseInt(hours);
  const ampm = hour >= 12 ? 'PM' : 'AM';
  const hour12 = hour % 12 || 12;
  return `${hour12}:${minutes} ${ampm}`;
};

// Format time display (24-hour format)
const formatTime24 = (time) => {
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

// Format date with day name
const formatDateWithDay = (date) => {
  if (!date) return 'N/A';
  return new Date(date).toLocaleDateString('en-US', {
    weekday: 'long',
    year: 'numeric',
    month: 'long',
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

// Calculate days remaining
const daysRemaining = computed(() => {
  if (!props.classData.end_date) return null;
  
  const today = new Date();
  const endDate = new Date(props.classData.end_date);
  
  if (today > endDate) return 0;
  
  const diffTime = endDate - today;
  const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24));
  
  return diffDays;
});

// Calculate total weeks
const totalWeeks = computed(() => {
  if (!props.classData.start_date || !props.classData.end_date) return 0;
  
  const startDate = new Date(props.classData.start_date);
  const endDate = new Date(props.classData.end_date);
  
  const diffTime = endDate - startDate;
  const diffWeeks = Math.ceil(diffTime / (1000 * 60 * 60 * 24 * 7));
  
  return diffWeeks;
});

// Get total class hours per week
const weeklyHours = computed(() => {
  let totalMinutes = 0;
  
  props.classData.schedules?.forEach(schedule => {
    const [startHour, startMin] = schedule.start_time.split(':').map(Number);
    const [endHour, endMin] = schedule.end_time.split(':').map(Number);
    
    const startMinutes = startHour * 60 + startMin;
    const endMinutes = endHour * 60 + endMin;
    
    totalMinutes += (endMinutes - startMinutes);
  });
  
  const hours = Math.floor(totalMinutes / 60);
  const minutes = totalMinutes % 60;
  
  return { hours, minutes, total: totalMinutes };
});

// Check if current time falls within a schedule
const isCurrentlyActive = (schedule) => {
  const now = new Date();
  const currentDay = ['sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday'][now.getDay()];
  
  if (schedule.day_of_week !== currentDay) return false;
  
  const currentTime = `${String(now.getHours()).padStart(2, '0')}:${String(now.getMinutes()).padStart(2, '0')}`;
  
  return currentTime >= schedule.start_time && currentTime <= schedule.end_time;
};

// Get next upcoming class
const nextClass = computed(() => {
  const now = new Date();
  const currentDay = ['sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday'][now.getDay()];
  const currentTime = `${String(now.getHours()).padStart(2, '0')}:${String(now.getMinutes()).padStart(2, '0')}`;
  
  // Check today's remaining classes
  const todaySchedules = schedulesByDay.value[currentDay] || [];
  for (const schedule of todaySchedules) {
    if (schedule.start_time > currentTime) {
      return { ...schedule, day: currentDay };
    }
  }
  
  // Check upcoming days
  const dayOrder = ['sunday', 'monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday'];
  const currentDayIndex = dayOrder.indexOf(currentDay);
  
  for (let i = 1; i <= 7; i++) {
    const nextDayIndex = (currentDayIndex + i) % 7;
    const nextDay = dayOrder[nextDayIndex];
    const nextDaySchedules = schedulesByDay.value[nextDay] || [];
    
    if (nextDaySchedules.length > 0) {
      return { ...nextDaySchedules[0], day: nextDay };
    }
  }
  
  return null;
});

// Get subject color
const getSubjectColor = (index) => {
  const colors = [
    { bg: 'bg-blue-50', border: 'border-blue-200', text: 'text-blue-700', badge: 'bg-blue-100' },
    { bg: 'bg-purple-50', border: 'border-purple-200', text: 'text-purple-700', badge: 'bg-purple-100' },
    { bg: 'bg-green-50', border: 'border-green-200', text: 'text-green-700', badge: 'bg-green-100' },
    { bg: 'bg-orange-50', border: 'border-orange-200', text: 'text-orange-700', badge: 'bg-orange-100' },
    { bg: 'bg-pink-50', border: 'border-pink-200', text: 'text-pink-700', badge: 'bg-pink-100' },
    { bg: 'bg-indigo-50', border: 'border-indigo-200', text: 'text-indigo-700', badge: 'bg-indigo-100' },
  ];
  return colors[index % colors.length];
};

// Count total classes per week
const totalClassesPerWeek = computed(() => {
  return props.classData.schedules?.length || 0;
});
</script>

<template>
  <Head :title="`Schedule: ${classData.name}`" />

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
          <div>
            <h2 class="text-xl font-semibold text-gray-800">
              {{ classData.name }}
            </h2>
            <p class="text-sm text-gray-500 mt-0.5">{{ classData.code }} • Year {{ classData.year_level }}</p>
          </div>
        </div>
        
        <!-- View Mode Toggle -->
        <div class="flex items-center space-x-2 bg-gray-100 rounded-lg p-1">
          <button @click="viewMode = 'modern'" :class="[
            'px-4 py-2 text-sm font-medium rounded-md transition-all',
            viewMode === 'modern'
              ? 'bg-white text-gray-900 shadow-sm'
              : 'text-gray-600 hover:text-gray-900'
          ]">
            <div class="flex items-center space-x-2">
              <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
              </svg>
              <span>Modern</span>
            </div>
          </button>
          <button @click="viewMode = 'classic'" :class="[
            'px-4 py-2 text-sm font-medium rounded-md transition-all',
            viewMode === 'classic'
              ? 'bg-white text-gray-900 shadow-sm'
              : 'text-gray-600 hover:text-gray-900'
          ]">
            <div class="flex items-center space-x-2">
              <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M3 10h18M3 14h18m-9-4v8m-7 0h14a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z" />
              </svg>
              <span>Classic</span>
            </div>
          </button>
        </div>
      </div>
    </template>

    <div class="space-y-6">
      <!-- Stats Overview -->
      <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <!-- Class Period -->
        <div class="bg-gradient-to-br from-blue-500 to-blue-600 rounded-xl shadow-lg p-6 text-white">
          <div class="flex items-center justify-between mb-4">
            <div class="bg-white/20 rounded-lg p-3">
              <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
              </svg>
            </div>
            <span class="text-xs font-medium bg-white/20 px-3 py-1 rounded-full">
              {{ classData.status }}
            </span>
          </div>
          <div>
            <p class="text-sm font-medium text-blue-100 mb-1">Class Period</p>
            <p class="text-2xl font-bold">{{ totalWeeks }} Weeks</p>
            <p class="text-xs text-blue-100 mt-2">
              {{ formatDate(classData.start_date) }} - {{ formatDate(classData.end_date) }}
            </p>
          </div>
        </div>

        <!-- Progress -->
        <div class="bg-gradient-to-br from-purple-500 to-purple-600 rounded-xl shadow-lg p-6 text-white">
          <div class="flex items-center justify-between mb-4">
            <div class="bg-white/20 rounded-lg p-3">
              <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
              </svg>
            </div>
          </div>
          <div>
            <p class="text-sm font-medium text-purple-100 mb-1">Progress</p>
            <p class="text-2xl font-bold">{{ classProgress }}%</p>
            <div class="w-full bg-white/20 rounded-full h-2 mt-3">
              <div class="bg-white h-2 rounded-full transition-all duration-500" :style="{ width: `${classProgress}%` }">
              </div>
            </div>
          </div>
        </div>

        <!-- Days Remaining -->
        <div class="bg-gradient-to-br from-green-500 to-green-600 rounded-xl shadow-lg p-6 text-white">
          <div class="flex items-center justify-between mb-4">
            <div class="bg-white/20 rounded-lg p-3">
              <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
              </svg>
            </div>
          </div>
          <div>
            <p class="text-sm font-medium text-green-100 mb-1">Days Remaining</p>
            <p class="text-2xl font-bold">{{ daysRemaining }}</p>
            <p class="text-xs text-green-100 mt-2">
              Until {{ formatDate(classData.end_date) }}
            </p>
          </div>
        </div>

        <!-- Weekly Hours -->
        <div class="bg-gradient-to-br from-orange-500 to-orange-600 rounded-xl shadow-lg p-6 text-white">
          <div class="flex items-center justify-between mb-4">
            <div class="bg-white/20 rounded-lg p-3">
              <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" />
              </svg>
            </div>
          </div>
          <div>
            <p class="text-sm font-medium text-orange-100 mb-1">Weekly Hours</p>
            <p class="text-2xl font-bold">{{ weeklyHours.hours }}h {{ weeklyHours.minutes }}m</p>
            <p class="text-xs text-orange-100 mt-2">
              {{ totalClassesPerWeek }} classes per week
            </p>
          </div>
        </div>
      </div>

      <!-- Next Class Notification -->
      <div v-if="nextClass && classData.status === 'active'"
        class="bg-gradient-to-r from-indigo-50 to-purple-50 border-l-4 border-indigo-500 rounded-lg p-6">
        <div class="flex items-start">
          <div class="flex-shrink-0">
            <div class="bg-indigo-500 rounded-full p-2">
              <svg class="h-6 w-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
              </svg>
            </div>
          </div>
          <div class="ml-4 flex-1">
            <div class="flex items-center justify-between">
              <div>
                <h3 class="text-lg font-semibold text-gray-900">Next Class</h3>
                <p class="text-sm text-gray-600 mt-1">
                  {{ nextClass.subject?.name || 'No Subject' }} with {{ nextClass.teacher?.name || 'No Teacher' }}
                </p>
              </div>
              <div class="text-right">
                <p class="text-sm font-medium text-gray-900">
                  {{ daysOfWeek.find(d => d.key === nextClass.day)?.label }}
                </p>
                <p class="text-lg font-bold text-indigo-600">
                  {{ formatTime(nextClass.start_time) }}
                </p>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Modern View -->
      <div v-if="viewMode === 'modern'" class="space-y-6">
        <!-- Day Selector -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200 p-4">
          <div class="grid grid-cols-7 gap-2">
            <button v-for="day in daysOfWeek" :key="day.key" @click="selectedDay = day.key" :class="[
              'px-3 py-3 rounded-lg text-center transition-all',
              selectedDay === day.key
                ? 'bg-indigo-600 text-white shadow-lg scale-105'
                : 'bg-gray-50 text-gray-700 hover:bg-gray-100',
              currentDay === day.key && selectedDay !== day.key
                ? 'ring-2 ring-indigo-300'
                : ''
            ]">
              <div class="text-xs font-medium mb-1">{{ day.short }}</div>
              <div class="text-lg font-bold">
                {{ schedulesByDay[day.key]?.length || 0 }}
              </div>
              <div v-if="currentDay === day.key" class="text-[10px] mt-1">Today</div>
            </button>
          </div>
        </div>

        <!-- Selected Day Schedule -->
        <div class="bg-white rounded-xl shadow-sm border border-gray-200">
          <div class="px-6 py-4 border-b border-gray-200 bg-gradient-to-r from-indigo-50 to-purple-50">
            <div class="flex items-center justify-between">
              <div>
                <h3 class="text-lg font-semibold text-gray-900">
                  {{ daysOfWeek.find(d => d.key === selectedDay)?.label }}'s Schedule
                </h3>
                <p class="text-sm text-gray-600 mt-1">
                  {{ selectedDaySchedules.length }} {{ selectedDaySchedules.length === 1 ? 'class' : 'classes' }}
                  scheduled
                </p>
              </div>
              <div v-if="selectedDay === currentDay"
                class="bg-green-100 text-green-800 px-3 py-1 rounded-full text-xs font-medium">
                Today
              </div>
            </div>
          </div>

          <div v-if="selectedDaySchedules.length > 0" class="p-6 space-y-4">
            <div v-for="(schedule, index) in selectedDaySchedules" :key="schedule.id" :class="[
              'rounded-xl p-6 border-2 transition-all hover:shadow-lg',
              isCurrentlyActive(schedule)
                ? 'bg-gradient-to-r from-green-50 to-emerald-50 border-green-300 ring-2 ring-green-200'
                : getSubjectColor(index).bg + ' ' + getSubjectColor(index).border
            ]">
              <div class="flex items-start justify-between">
                <div class="flex-1">
                  <!-- Time Badge -->
                  <div class="flex items-center space-x-3 mb-3">
                    <span :class="[
                      'inline-flex items-center px-4 py-2 rounded-lg text-sm font-bold',
                      isCurrentlyActive(schedule)
                        ? 'bg-green-500 text-white'
                        : getSubjectColor(index).badge + ' ' + getSubjectColor(index).text
                    ]">
                      <svg class="h-4 w-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                      </svg>
                      {{ formatTime(schedule.start_time) }} - {{ formatTime(schedule.end_time) }}
                    </span>
                    <span v-if="isCurrentlyActive(schedule)"
                      class="inline-flex items-center px-3 py-1 rounded-full text-xs font-medium bg-green-500 text-white animate-pulse">
                      <span class="h-2 w-2 bg-white rounded-full mr-2"></span>
                      In Progress
                    </span>
                  </div>

                  <!-- Subject Name -->
                  <h4 class="text-xl font-bold text-gray-900 mb-2">
                    {{ schedule.subject?.name || 'No Subject' }}
                  </h4>

                  <!-- Teacher Info -->
                  <div class="flex items-center text-gray-700 mb-3">
                    <div class="bg-gray-200 rounded-full p-2 mr-3">
                      <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                      </svg>
                    </div>
                    <div>
                      <p class="text-sm font-medium">{{ schedule.teacher?.name || 'No Teacher' }}</p>
                      <p class="text-xs text-gray-500">Instructor</p>
                    </div>
                  </div>

                  <!-- Additional Info -->
                  <div class="flex items-center space-x-4 text-sm text-gray-600">
                    <div class="flex items-center">
                      <svg class="h-4 w-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                      </svg>
                      <span>{{ classData.room || 'Room TBA' }}</span>
                    </div>
                    <div class="flex items-center">
                      <svg class="h-4 w-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                      </svg>
                      <span>Late tolerance: {{ schedule.late_tolerance }}min</span>
                    </div>
                  </div>
                </div>

                <!-- Duration Badge -->
                <div class="text-right">
                  <div :class="[
                    'inline-flex flex-col items-center px-4 py-3 rounded-xl',
                    isCurrentlyActive(schedule)
                      ? 'bg-green-100'
                      : 'bg-white border-2 ' + getSubjectColor(index).border
                  ]">
                    <span class="text-2xl font-bold text-gray-900">
                      {{
                        Math.round(
                          (new Date(`2000-01-01T${schedule.end_time}`) -
                            new Date(`2000-01-01T${schedule.start_time}`)) /
                          (1000 * 60)
                        )
                      }}
                    </span>
                    <span class="text-xs text-gray-600">minutes</span>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Empty State -->
          <div v-else class="text-center py-16 px-6">
            <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-gray-100 mb-4">
              <svg class="h-8 w-8 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" />
              </svg>
            </div>
            <h3 class="text-lg font-semibold text-gray-900 mb-2">No classes scheduled</h3>
            <p class="text-sm text-gray-500">
              There are no classes scheduled for {{ daysOfWeek.find(d => d.key === selectedDay)?.label }}.
            </p>
          </div>
        </div>
      </div>

      <!-- Classic Grid View -->
      <div v-if="viewMode === 'classic'" class="bg-white rounded-xl shadow-sm border border-gray-200">
        <div class="px-6 py-4 border-b border-gray-200 bg-gradient-to-r from-indigo-50 to-purple-50">
          <h3 class="text-lg font-semibold text-gray-900">Weekly Timetable</h3>
          <p class="mt-1 text-sm text-gray-600">Complete schedule overview for all days</p>
        </div>

        <div v-if="classData.schedules && classData.schedules.length > 0" class="p-6">
          <!-- Timetable Grid -->
          <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200 border-2 border-gray-200 rounded-lg overflow-hidden">
              <thead class="bg-gradient-to-r from-gray-50 to-gray-100">
                <tr>
                  <th scope="col"
                    class="sticky left-0 z-10 bg-gradient-to-r from-gray-50 to-gray-100 px-6 py-4 text-left text-xs font-bold uppercase tracking-wider text-gray-700 border-r-2 border-gray-200">
                    <div class="flex items-center">
                      <svg class="h-4 w-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                      </svg>
                      Time
                    </div>
                  </th>
                  <th v-for="day in daysOfWeek" :key="day.key" scope="col" :class="[
                    'px-4 py-4 text-center text-xs font-bold uppercase tracking-wider border-r-2 border-gray-200 last:border-r-0 min-w-[160px]',
                    currentDay === day.key
                      ? 'bg-indigo-100 text-indigo-900'
                      : 'text-gray-700'
                  ]">
                    <div class="flex flex-col items-center">
                      <span>{{ day.label }}</span>
                      <span v-if="currentDay === day.key"
                        class="mt-1 text-[10px] bg-indigo-600 text-white px-2 py-0.5 rounded-full">
                        Today
                      </span>
                    </div>
                  </th>
                </tr>
              </thead>
              <tbody class="divide-y divide-gray-200 bg-white">
                <tr v-for="(timeSlot, rowIndex) in timeSlots" :key="timeSlot"
                  class="hover:bg-gray-50 transition-colors">
                  <td :class="[
                    'sticky left-0 z-10 px-6 py-4 text-sm font-semibold border-r-2 border-gray-200 whitespace-nowrap',
                    rowIndex % 2 === 0 ? 'bg-gray-50' : 'bg-white'
                  ]">
                    <div class="text-center">
                      <div class="text-sm font-bold text-gray-900">
                        {{ formatTime(timeSlot.split('-')[0]) }}
                      </div>
                      <div class="text-xs text-gray-400 my-1">to</div>
                      <div class="text-sm font-bold text-gray-900">
                        {{ formatTime(timeSlot.split('-')[1]) }}
                      </div>
                    </div>
                  </td>
                  <td v-for="day in daysOfWeek" :key="day.key"
                    class="px-3 py-3 text-sm border-r-2 border-gray-200 last:border-r-0">
                    <div v-if="getScheduleForSlot(day.key, timeSlot)" :class="[
                      'rounded-lg p-4 transition-all hover:shadow-md hover:scale-105 cursor-pointer',
                      isCurrentlyActive(getScheduleForSlot(day.key, timeSlot))
                        ? 'bg-gradient-to-br from-green-100 to-emerald-100 border-2 border-green-400 ring-2 ring-green-200'
                        : 'bg-gradient-to-br from-blue-50 to-indigo-50 border-2 border-blue-200'
                    ]">
                      <div class="font-bold text-gray-900 mb-2 text-sm leading-tight">
                        {{ getScheduleForSlot(day.key, timeSlot).subject?.name || 'No Subject' }}
                      </div>
                      <div class="flex items-center text-xs text-gray-600 mb-2">
                        <svg class="h-3 w-3 mr-1 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                        </svg>
                        <span class="truncate">
                          {{ getScheduleForSlot(day.key, timeSlot).teacher?.name || 'No Teacher' }}
                        </span>
                      </div>
                      <div class="flex items-center justify-between text-xs">
                        <span class="text-gray-500 flex items-center">
                          <svg class="h-3 w-3 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                              d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                          </svg>
                          {{ getScheduleForSlot(day.key, timeSlot).late_tolerance }}min late
                        </span>
                        <span v-if="isCurrentlyActive(getScheduleForSlot(day.key, timeSlot))"
                          class="inline-flex items-center text-green-700 font-medium">
                          <span class="h-2 w-2 bg-green-500 rounded-full mr-1 animate-pulse"></span>
                          Live
                        </span>
                      </div>
                    </div>
                    <div v-else class="text-center text-gray-300 py-8 text-xs font-medium">
                      <svg class="h-6 w-6 mx-auto mb-1 opacity-50" fill="none" stroke="currentColor"
                        viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M20 13V6a2 2 0 00-2-2H6a2 2 0 00-2 2v7m16 0v5a2 2 0 01-2 2H6a2 2 0 01-2-2v-5m16 0h-2.586a1 1 0 00-.707.293l-2.414 2.414a1 1 0 01-.707.293h-3.172a1 1 0 01-.707-.293l-2.414-2.414A1 1 0 006.586 13H4" />
                      </svg>
                      No class
                    </div>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <!-- Legend -->
          <div class="mt-6 flex items-center justify-between">
            <div class="flex items-center space-x-6 text-xs">
              <div class="flex items-center">
                <div class="w-4 h-4 rounded bg-gradient-to-br from-blue-50 to-indigo-50 border-2 border-blue-200 mr-2">
                </div>
                <span class="text-gray-600">Scheduled Class</span>
              </div>
              <div class="flex items-center">
                <div
                  class="w-4 h-4 rounded bg-gradient-to-br from-green-100 to-emerald-100 border-2 border-green-400 mr-2">
                </div>
                <span class="text-gray-600">Currently Active</span>
              </div>
            </div>
            <div class="text-xs text-gray-500">
              Total: {{ totalClassesPerWeek }} classes per week
            </div>
          </div>
        </div>

        <!-- Empty State -->
        <div v-else class="text-center py-16 px-6">
          <div class="inline-flex items-center justify-center w-20 h-20 rounded-full bg-gradient-to-br from-gray-100 to-gray-200 mb-4">
            <svg class="h-10 w-10 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
            </svg>
          </div>
          <h3 class="text-xl font-semibold text-gray-900 mb-2">No schedule available</h3>
          <p class="text-sm text-gray-500 max-w-md mx-auto">
            This class doesn't have any scheduled sessions yet. Schedules will appear here once they're added to the
            system.
          </p>
        </div>
      </div>
    </div>
  </SidebarLayout>
</template>

<style scoped>
@keyframes pulse {
  0%,
  100% {
    opacity: 1;
  }

  50% {
    opacity: 0.5;
  }
}

.animate-pulse {
  animation: pulse 2s cubic-bezier(0.4, 0, 0.6, 1) infinite;
}
</style>