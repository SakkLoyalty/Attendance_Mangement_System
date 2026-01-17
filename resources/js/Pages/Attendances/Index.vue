<script setup>
import SidebarLayout from '@/Layouts/SidebarLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { watch, computed } from 'vue';
import Pagination from '@/Components/Pagination.vue';

const props = defineProps({
  classes: {
    type: Object,
    required: true,
  },
  majors: {
    type: Array,
    default: () => [],
  },
  programs: {
    type: Array,
    default: () => [],
  },
  generations: {
    type: Array,
    default: () => [],
  },
  classList: {
    type: Array,
    default: () => [],
  },
  filters: {
    type: Object,
    default: () => ({}),
  },
});

// Filter form
const filterForm = useForm({
  search: props.filters.search || '',
  major_id: props.filters.major_id || '',
  program_id: props.filters.program_id || '',
  generation_id: props.filters.generation_id || '',
  class_id: props.filters.class_id || '',
  start_date: props.filters.start_date || '',
  end_date: props.filters.end_date || '',
  per_page: props.filters.per_page || 10,
});

// Apply filters
const applyFilters = () => {
  filterForm.get(route('attendances.index'), {
    preserveState: true,
    preserveScroll: true,
  });
};

// Reset filters
const resetFilters = () => {
  filterForm.search = '';
  filterForm.major_id = '';
  filterForm.program_id = '';
  filterForm.generation_id = '';
  filterForm.class_id = '';
  filterForm.start_date = '';
  filterForm.end_date = '';
  filterForm.per_page = 10;
  applyFilters();
};

// Watch for search input changes (debounced)
let searchTimeout;
watch(() => filterForm.search, () => {
  clearTimeout(searchTimeout);
  searchTimeout = setTimeout(() => {
    applyFilters();
  }, 500);
});

// Watch for filter changes
watch([
  () => filterForm.major_id,
  () => filterForm.program_id,
  () => filterForm.generation_id,
  () => filterForm.class_id,
  () => filterForm.start_date,
  () => filterForm.end_date,
  () => filterForm.per_page,
], () => {
  applyFilters();
});

// Check if any filters are active
const hasActiveFilters = () => {
  return filterForm.search || filterForm.major_id || filterForm.program_id ||
    filterForm.generation_id || filterForm.class_id;
};

// Filtered programs based on selected major
const filteredPrograms = computed(() => {
  if (!filterForm.major_id) return props.programs;
  return props.programs.filter(p => p.major_id == filterForm.major_id);
});

// Filtered generations based on selected program or major
const filteredGenerations = computed(() => {
  if (filterForm.program_id) {
    return props.generations.filter(g => g.program_id == filterForm.program_id);
  }
  if (filterForm.major_id) {
    return props.generations.filter(g => g.program?.major_id == filterForm.major_id);
  }
  return props.generations;
});

// Filtered classes based on generation or program
const filteredClasses = computed(() => {
  if (filterForm.generation_id) {
    return props.classList.filter(c => c.generation_id == filterForm.generation_id);
  }
  if (filterForm.program_id) {
    return props.classList.filter(c => c.generation?.program_id == filterForm.program_id);
  }
  return props.classList;
});

// Format date display
const formatDate = (date) => {
  return new Date(date).toLocaleDateString('en-US', {
    year: 'numeric',
    month: 'short',
    day: 'numeric'
  });
};

// Get attendance rate color
const getAttendanceRateColor = (present, total) => {
  if (total === 0) return 'text-gray-400';
  const rate = (present / total) * 100;
  if (rate >= 80) return 'text-green-600';
  if (rate >= 60) return 'text-yellow-600';
  return 'text-red-600';
};
</script>

<template>

  <Head title="Attendance" />

  <SidebarLayout>
    <template #header>
      <h2 class="text-xl font-semibold text-gray-800">
        Attendance Management
      </h2>
    </template>

    <div class="space-y-6">
      <!-- Stats Cards -->
      <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
        <div class="bg-white overflow-hidden shadow rounded-lg">
          <div class="p-5">
            <div class="flex items-center">
              <div class="flex-shrink-0">
                <svg class="h-6 w-6 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                </svg>
              </div>
              <div class="ml-5 w-0 flex-1">
                <dl>
                  <dt class="text-sm font-medium text-gray-500 truncate">Total Classes</dt>
                  <dd class="text-2xl font-semibold text-gray-900">{{ classes.total || 0 }}</dd>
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
                  <dt class="text-sm font-medium text-gray-500 truncate">Selected Date</dt>
                  <dd class="text-sm font-semibold text-gray-900">{{ formatDate(filterForm.date) }}</dd>
                </dl>
              </div>
            </div>
          </div>
        </div>

        <div class="bg-white overflow-hidden shadow rounded-lg">
          <div class="p-5">
            <div class="flex items-center">
              <div class="flex-shrink-0">
                <svg class="h-6 w-6 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                </svg>
              </div>
              <div class="ml-5 w-0 flex-1">
                <dl>
                  <dt class="text-sm font-medium text-gray-500 truncate">Total Students</dt>
                  <dd class="text-2xl font-semibold text-gray-900">
                    {{classes.data?.reduce((sum, c) => sum + (c.attendance_stats?.total_enrolled || 0), 0)}}
                  </dd>
                </dl>
              </div>
            </div>
          </div>
        </div>

        <div class="bg-white overflow-hidden shadow rounded-lg">
          <div class="p-5">
            <div class="flex items-center">
              <div class="flex-shrink-0">
                <svg class="h-6 w-6 text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                </svg>
              </div>
              <div class="ml-5 w-0 flex-1">
                <dl>
                  <dt class="text-sm font-medium text-gray-500 truncate">Attendance Marked</dt>
                  <dd class="text-2xl font-semibold text-gray-900">
                    {{classes.data?.reduce((sum, c) => sum + (c.attendance_stats?.total_marked || 0), 0)}}
                  </dd>
                </dl>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Main Content Card -->
      <div class="bg-white shadow-sm rounded-lg">
        <!-- Header -->
        <div class="px-6 py-4 border-b border-gray-200">
          <div>
            <h3 class="text-lg font-medium text-gray-900">Attendance by Class</h3>
            <p class="mt-1 text-sm text-gray-500">
              View attendance records for each class
              <span v-if="hasActiveFilters()" class="text-indigo-600 font-medium">(filtered)</span>
            </p>
          </div>
        </div>

        <!-- Filters Panel -->
        <div class="bg-gray-50 px-6 py-4 border-b border-gray-200">
          <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-6">
            <!-- Date -->
            <!-- <div>
              <label for="date" class="block text-sm font-medium text-gray-700 mb-1">Date</label>
              <input v-model="filterForm.date" type="date" id="date"
                class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
            </div> -->
            <!-- Start Date -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">Start Date</label>
              <input v-model="filterForm.start_date" type="date"
                class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm" />
            </div>

            <!-- End Date -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-1">End Date</label>
              <input v-model="filterForm.end_date" type="date"
                class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm" />
            </div>

            <!-- Search -->
            <div>
              <label for="search" class="block text-sm font-medium text-gray-700 mb-1">Search</label>
              <input v-model="filterForm.search" type="text" id="search" placeholder="Class name, code..."
                class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
            </div>

            <!-- Major -->
            <div>
              <label for="major" class="block text-sm font-medium text-gray-700 mb-1">Major</label>
              <select v-model="filterForm.major_id" id="major"
                class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                <option value="">All Majors</option>
                <option v-for="major in majors" :key="major.id" :value="major.id">{{ major.name }}</option>
              </select>
            </div>

            <!-- Program -->
            <div>
              <label for="program" class="block text-sm font-medium text-gray-700 mb-1">Program</label>
              <select v-model="filterForm.program_id" id="program"
                class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                <option value="">All Programs</option>
                <option v-for="program in filteredPrograms" :key="program.id" :value="program.id">
                  {{ program.name }}
                </option>
              </select>
            </div>

            <!-- Generation -->
            <div>
              <label for="generation" class="block text-sm font-medium text-gray-700 mb-1">Generation</label>
              <select v-model="filterForm.generation_id" id="generation"
                class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                <option value="">All Generations</option>
                <option v-for="gen in filteredGenerations" :key="gen.id" :value="gen.id">
                  Gen {{ gen.generation_number }} ({{ gen.year }})
                </option>
              </select>
            </div>

            <!-- Class -->
            <div>
              <label for="class" class="block text-sm font-medium text-gray-700 mb-1">Class</label>
              <select v-model="filterForm.class_id" id="class"
                class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                <option value="">All Classes</option>
                <option v-for="cls in filteredClasses" :key="cls.id" :value="cls.id">
                  {{ cls.name }} ({{ cls.code }})
                </option>
              </select>
            </div>
          </div>

          <!-- Filter Actions -->
          <div class="mt-4 flex items-center justify-between">
            <div class="flex items-center space-x-4">
              <label for="per_page" class="text-sm font-medium text-gray-700">Show:</label>
              <select v-model="filterForm.per_page" id="per_page"
                class="rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                <option :value="10">10</option>
                <option :value="25">25</option>
                <option :value="50">50</option>
              </select>
              <span class="text-sm text-gray-500">per page</span>
            </div>
            <button v-if="hasActiveFilters()" @click="resetFilters" type="button"
              class="inline-flex items-center rounded-md bg-white px-3 py-2 text-sm font-semibold text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 hover:bg-gray-50">
              <svg class="mr-1.5 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
              </svg>
              Clear Filters
            </button>
          </div>
        </div>

        <!-- Empty State -->
        <div v-if="classes.data.length === 0" class="text-center py-12 px-6">
          <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
              d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
          </svg>
          <h3 class="mt-2 text-sm font-semibold text-gray-900">No classes found</h3>
          <p class="mt-1 text-sm text-gray-500">
            {{ hasActiveFilters() ? 'Try adjusting your filters' : 'No active classes for selected date' }}
          </p>
        </div>

        <!-- Table -->
        <div v-else class="overflow-x-auto">
          <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
              <tr>
                <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                  Class
                </th>
                <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                  Program / Generation
                </th>
                <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                  Schedules Today
                </th>
                <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                  Students
                </th>
                <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                  Present
                </th>
                <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                  Late
                </th>
                <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                  Absent
                </th>
                <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                  Rate
                </th>
                <th scope="col" class="px-6 py-3 text-right text-xs font-medium uppercase tracking-wider text-gray-500">
                  Actions
                </th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 bg-white">
              <tr v-for="classItem in classes.data" :key="classItem.id" class="hover:bg-gray-50">
                <td class="px-6 py-4">
                  <div class="text-sm font-medium text-gray-900">{{ classItem.name }}</div>
                  <div class="text-sm text-gray-500">{{ classItem.code }}</div>
                </td>
                <td class="px-6 py-4">
                  <div class="text-sm text-gray-900">{{ classItem.generation?.program?.name }}</div>
                  <div class="text-sm text-gray-500">
                    Gen {{ classItem.generation?.generation_number }} ({{ classItem.generation?.year }})
                  </div>
                </td>
                <td class="px-6 py-4 text-sm text-gray-900">
                  {{ classItem.schedules?.length || 0 }} session(s)
                </td>
                <td class="px-6 py-4 text-sm font-medium text-gray-900">
                  {{ classItem.attendance_stats?.total_enrolled || 0 }}
                </td>
                <td class="px-6 py-4">
                  <span
                    class="inline-flex items-center rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-medium text-green-800">
                    {{ classItem.attendance_stats?.total_present || 0 }}
                  </span>
                </td>
                <td class="px-6 py-4">
                  <span
                    class="inline-flex items-center rounded-full bg-yellow-100 px-2.5 py-0.5 text-xs font-medium text-yellow-800">
                    {{ classItem.attendance_stats?.total_late || 0 }}
                  </span>
                </td>
                <td class="px-6 py-4">
                  <span
                    class="inline-flex items-center rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-medium text-red-800">
                    {{ classItem.attendance_stats?.total_absent || 0 }}
                  </span>
                </td>
                <td class="px-6 py-4">
                  <span class="text-sm font-semibold"
                    :class="getAttendanceRateColor(classItem.attendance_stats?.total_present, classItem.attendance_stats?.total_marked)">
                    {{
                      classItem.attendance_stats?.total_marked > 0
                        ? Math.round((classItem.attendance_stats.total_present / classItem.attendance_stats.total_marked) *
                          100)
                        : 0
                    }}%
                  </span>
                </td>
                <td class="px-6 py-4 text-right text-sm font-medium">
                  <Link :href="route('attendances.show', { id: classItem.id, date: filterForm.date })"
                    class="inline-flex items-center text-indigo-600 hover:text-indigo-900">
                    View Details
                    <svg class="ml-1 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                    </svg>
                  </Link>
                </td>
              </tr>
            </tbody>
          </table>
        </div>

        <!-- Pagination -->
        <Pagination v-if="classes.data.length > 0" :data="classes" :preserve-query="filters" />
      </div>
    </div>
  </SidebarLayout>
</template>