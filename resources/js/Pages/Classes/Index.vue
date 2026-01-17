<script setup>
import SidebarLayout from '@/Layouts/SidebarLayout.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { watch, computed } from 'vue';
import Swal from 'sweetalert2';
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
  year_level: props.filters.year_level || '',
  status: props.filters.status || '',
  per_page: props.filters.per_page || 10,
});

// Apply filters
const applyFilters = () => {
  filterForm.get(route('classes.index'), {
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
  filterForm.year_level = '';
  filterForm.status = '';
  filterForm.per_page = 10;

  filterForm.get(route('classes.index'), {
    preserveState: true,
    preserveScroll: true,
  });
};

// Watch for search input changes (debounced)
let searchTimeout;
watch(() => filterForm.search, (value) => {
  clearTimeout(searchTimeout);
  searchTimeout = setTimeout(() => {
    applyFilters();
  }, 500);
});

// Watch for major change - reset dependent filters
watch(() => filterForm.major_id, (newVal, oldVal) => {
  if (newVal !== oldVal) {
    filterForm.program_id = '';
    filterForm.generation_id = '';
    applyFilters();
  }
});

// Watch for program change - reset dependent filters
watch(() => filterForm.program_id, (newVal, oldVal) => {
  if (newVal !== oldVal) {
    filterForm.generation_id = '';
    applyFilters();
  }
});

// Watch for other filter changes
watch([
  () => filterForm.generation_id,
  () => filterForm.year_level,
  () => filterForm.status,
  () => filterForm.per_page,
], () => {
  applyFilters();
});

const deleteClass = (id, name) => {
  Swal.fire({
    title: 'Are you sure?',
    text: `You are about to delete "${name}". This action cannot be undone!`,
    icon: 'warning',
    showCancelButton: true,
    confirmButtonColor: '#dc2626',
    cancelButtonColor: '#6b7280',
    confirmButtonText: 'Yes, delete it!',
    cancelButtonText: 'Cancel',
    reverseButtons: true
  }).then((result) => {
    if (result.isConfirmed) {
      router.delete(route('classes.destroy', id), {
        preserveScroll: true,
        onSuccess: () => {
          Swal.fire({
            title: 'Deleted!',
            text: 'Class has been deleted successfully.',
            icon: 'success',
            confirmButtonColor: '#2563eb',
            timer: 2000,
            timerProgressBar: true
          });
        },
        onError: () => {
          Swal.fire({
            title: 'Error!',
            text: 'Failed to delete class. Please try again.',
            icon: 'error',
            confirmButtonColor: '#dc2626'
          });
        }
      });
    }
  });
};

// Calculate stats
const totalClasses = props.classes.total || 0;
const classesWithGPS = props.classes.data?.filter(c => c.latitude && c.longitude).length || 0;

// Check if any filters are active
const hasActiveFilters = () => {
  return filterForm.search || filterForm.major_id || filterForm.program_id ||
    filterForm.generation_id || filterForm.year_level || filterForm.status;
};

// Filtered programs based on selected major
const filteredPrograms = computed(() => {
  if (!filterForm.major_id) {
    return props.programs;
  }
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
</script>

<template>

  <Head title="Classes" />

  <SidebarLayout>
    <template #header>
      <h2 class="text-xl font-semibold text-gray-800">
        Classes Management
      </h2>
    </template>

    <div class="space-y-6">
      <!-- Stats Cards -->
      <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
        <div class="bg-white overflow-hidden shadow rounded-lg">
          <div class="p-5">
            <div class="flex items-center">
              <div class="flex-shrink-0">
                <svg class="h-6 w-6 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                </svg>
              </div>
              <div class="ml-5 w-0 flex-1">
                <dl>
                  <dt class="text-sm font-medium text-gray-500 truncate">
                    Total Classes
                  </dt>
                  <dd class="text-2xl font-semibold text-gray-900">
                    {{ totalClasses }}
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
                <svg class="h-6 w-6 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
              </div>
              <div class="ml-5 w-0 flex-1">
                <dl>
                  <dt class="text-sm font-medium text-gray-500 truncate">
                    With GPS
                  </dt>
                  <dd class="text-2xl font-semibold text-gray-900">
                    {{ classesWithGPS }}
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
                <svg class="h-6 w-6 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                </svg>
              </div>
              <div class="ml-5 w-0 flex-1">
                <dl>
                  <dt class="text-sm font-medium text-gray-500 truncate">
                    Programs
                  </dt>
                  <dd class="text-2xl font-semibold text-gray-900">
                    {{ programs.length }}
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
                <svg class="h-6 w-6 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                </svg>
              </div>
              <div class="ml-5 w-0 flex-1">
                <dl>
                  <dt class="text-sm font-medium text-gray-500 truncate">
                    Majors
                  </dt>
                  <dd class="text-2xl font-semibold text-gray-900">
                    {{ majors.length }}
                  </dd>
                </dl>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Main Content Card -->
      <div class="bg-white shadow-sm rounded-lg">
        <!-- Table Header with Add Button -->
        <div class="px-6 py-4 border-b border-gray-200">
          <div class="flex items-center justify-between">
            <div>
              <h3 class="text-lg font-medium text-gray-900">All Classes</h3>
              <p class="mt-1 text-sm text-gray-500">
                A list of all classes in the system
                <span v-if="hasActiveFilters()" class="text-indigo-600 font-medium">
                  (filtered)
                </span>
              </p>
            </div>
            <Link :href="route('classes.create')"
              class="inline-flex items-center rounded-md bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition-colors">
              <svg class="mr-2 h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
              </svg>
              Add Class
            </Link>
          </div>
        </div>

        <!-- Filters Panel - Always Visible -->
        <div class="bg-gray-50 px-6 py-4 border-b border-gray-200">
          <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-7">
            <!-- Search -->
            <div class="lg:col-span-2">
              <label for="search" class="block text-sm font-medium text-gray-700 mb-1">Search</label>
              <input v-model="filterForm.search" type="text" id="search" placeholder="Name, code, room..."
                class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
            </div>

            <!-- Major -->
            <div>
              <label for="major" class="block text-sm font-medium text-gray-700 mb-1">Major</label>
              <select v-model="filterForm.major_id" id="major"
                class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                <option value="">All Majors</option>
                <option v-for="major in majors" :key="major.id" :value="major.id">
                  {{ major.name }}
                </option>
              </select>
            </div>

            <!-- Program -->
            <div>
              <label for="program" class="block text-sm font-medium text-gray-700 mb-1">Program</label>
              <select v-model="filterForm.program_id" id="program"
                :disabled="!filterForm.major_id && programs.length > 20"
                class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm disabled:bg-gray-100 disabled:cursor-not-allowed">
                <option value="">All Programs</option>
                <option v-for="program in filteredPrograms" :key="program.id" :value="program.id">
                  {{ program.name }}
                </option>
              </select>
              <p v-if="!filterForm.major_id && programs.length > 20" class="mt-1 text-xs text-gray-500">
                Select a major first
              </p>
            </div>

            <!-- Generation -->
            <div>
              <label for="generation" class="block text-sm font-medium text-gray-700 mb-1">Generation</label>
              <select v-model="filterForm.generation_id" id="generation"
                :disabled="!filterForm.program_id && !filterForm.major_id && generations.length > 20"
                class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm disabled:bg-gray-100 disabled:cursor-not-allowed">
                <option value="">All Generations</option>
                <option v-for="gen in filteredGenerations" :key="gen.id" :value="gen.id">
                  Gen {{ gen.generation_number }} ({{ gen.year }})
                </option>
              </select>
              <p v-if="!filterForm.program_id && !filterForm.major_id && generations.length > 20"
                class="mt-1 text-xs text-gray-500">
                Select major or program first
              </p>
            </div>

            <!-- Year Level -->
            <div>
              <label for="year_level" class="block text-sm font-medium text-gray-700 mb-1">Year Level</label>
              <select v-model="filterForm.year_level" id="year_level"
                class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                <option value="">All Years</option>
                <option :value="1">Year 1</option>
                <option :value="2">Year 2</option>
                <option :value="3">Year 3</option>
                <option :value="4">Year 4</option>
                <option :value="5">Year 5</option>
                <option :value="6">Year 6</option>
                <option :value="7">Year 7</option>
                <option :value="8">Year 8</option>
              </select>
            </div>

            <!-- Status -->
            <div>
              <label for="status" class="block text-sm font-medium text-gray-700 mb-1">Status</label>
              <select v-model="filterForm.status" id="status"
                class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                <option value="">All Statuses</option>
                <option value="active">Active</option>
                <option value="upcoming">Upcoming</option>
                <option value="completed">Completed</option>
                <option value="cancelled">Cancelled</option>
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
                <option :value="100">100</option>
              </select>
              <span class="text-sm text-gray-500">per page</span>
            </div>
            <button v-if="hasActiveFilters()" @click="resetFilters" type="button"
              class="inline-flex items-center rounded-md bg-white px-3 py-2 text-sm font-semibold text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 hover:bg-gray-50 transition-colors">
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
              d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
          </svg>
          <h3 class="mt-2 text-sm font-semibold text-gray-900">
            {{ hasActiveFilters() ? 'No classes found' : 'No classes' }}
          </h3>
          <p class="mt-1 text-sm text-gray-500">
            <span v-if="hasActiveFilters()">
              Try adjusting your filters to find what you're looking for.
            </span>
            <span v-else>
              Get started by creating a new class.
            </span>
          </p>
          <div class="mt-6">
            <button v-if="hasActiveFilters()" @click="resetFilters" type="button"
              class="inline-flex items-center rounded-md bg-white px-3 py-2 text-sm font-semibold text-gray-900 shadow-sm ring-1 ring-inset ring-gray-300 hover:bg-gray-50 mr-3">
              Clear Filters
            </button>
            <Link :href="route('classes.create')"
              class="inline-flex items-center rounded-md bg-indigo-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-500">
              <svg class="mr-1.5 h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
              </svg>
              New Class
            </Link>
          </div>
        </div>

        <!-- Table -->
        <div v-else class="overflow-x-auto">
          <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
              <tr>
                <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                  #
                </th>
                <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                  Class Name
                </th>
                <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                  Code
                </th>
                <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                  Year Level
                </th>
                <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                  Generation
                </th>
                <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                  Program
                </th>
                <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                  Major
                </th>
                <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                  Room
                </th>
                <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                  Period
                </th>
                <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                  Status
                </th>
                <th scope="col" class="px-6 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">
                  GPS
                </th>
                <th scope="col" class="px-6 py-3 text-right text-xs font-medium uppercase tracking-wider text-gray-500">
                  Actions
                </th>
              </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 bg-white">
              <tr v-for="(classItem, index) in classes.data" :key="classItem.id"
                class="hover:bg-gray-50 transition-colors">
                <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-900">
                  {{ classes.from + index }}
                </td>
                <td class="px-6 py-4 text-sm font-medium text-gray-900">
                  {{ classItem.name }}
                </td>
                <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-500">
                  <span
                    class="inline-flex items-center rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-800">
                    {{ classItem.code }}
                  </span>
                </td>
                <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-500">
                  <span
                    class="inline-flex items-center rounded-full bg-purple-100 px-2.5 py-0.5 text-xs font-medium text-purple-800">
                    Year {{ classItem.year_level }}
                  </span>
                </td>
                <td class="whitespace-nowrap px-6 py-4 text-sm">
                  <span v-if="classItem.generation"
                    class="inline-flex items-center rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-medium text-amber-800">
                    Gen {{ classItem.generation.generation_number }} ({{ classItem.generation.year }})
                  </span>
                  <span v-else class="text-gray-400 italic">N/A</span>
                </td>
                <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-500">
                  <span
                    class="inline-flex items-center rounded-full bg-indigo-100 px-2.5 py-0.5 text-xs font-medium text-indigo-800">
                    {{ classItem.generation?.program?.name || 'N/A' }}
                  </span>
                </td>
                <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-500">
                  <span
                    class="inline-flex items-center rounded-full bg-blue-100 px-2.5 py-0.5 text-xs font-medium text-blue-800">
                    {{ classItem.generation?.program?.major?.name || 'N/A' }}
                  </span>
                </td>
                <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-500">
                  {{ classItem.room || 'N/A' }}
                </td>
                <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-500">
                  <div v-if="classItem.start_date && classItem.end_date" class="text-xs">
                    <div class="font-medium text-gray-700">{{ classItem.start_date.split('T')[0] }}</div>
                    <div class="text-gray-400">to</div>
                    <div class="font-medium text-gray-700">{{ classItem.end_date.split('T')[0] }}</div>
                  </div>
                  <span v-else class="text-gray-400">Not set</span>
                </td>
                <td class="whitespace-nowrap px-6 py-4 text-sm">
                  <span v-if="classItem.status === 'active'"
                    class="inline-flex items-center rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-medium text-green-800">
                    🟢 Active
                  </span>
                  <span v-else-if="classItem.status === 'upcoming'"
                    class="inline-flex items-center rounded-full bg-blue-100 px-2.5 py-0.5 text-xs font-medium text-blue-800">
                    🔵 Upcoming
                  </span>
                  <span v-else-if="classItem.status === 'completed'"
                    class="inline-flex items-center rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-800">
                    ⚫ Completed
                  </span>
                  <span v-else-if="classItem.status === 'cancelled'"
                    class="inline-flex items-center rounded-full bg-red-100 px-2.5 py-0.5 text-xs font-medium text-red-800">
                    🔴 Cancelled
                  </span>
                </td>
                <td class="whitespace-nowrap px-6 py-4 text-sm text-gray-500">
                  <span v-if="classItem.latitude && classItem.longitude"
                    class="inline-flex items-center text-green-700">
                    <svg class="mr-1 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    Set
                  </span>
                  <span v-else class="inline-flex items-center text-gray-400">
                    <svg class="mr-1 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                    Not Set
                  </span>
                </td>
                <td class="whitespace-nowrap px-6 py-4 text-right text-sm font-medium space-x-3">
                  <Link :href="route('classes.show', classItem.id)"
                    class="inline-flex items-center text-blue-600 hover:text-blue-900 transition-colors"
                    title="View Details">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                    </svg>
                  </Link>
                  <Link :href="route('classes.edit', classItem.id)"
                    class="inline-flex items-center text-indigo-600 hover:text-indigo-900 transition-colors"
                    title="Edit">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                    </svg>
                  </Link>
                  <button @click="deleteClass(classItem.id, classItem.name)"
                    class="inline-flex items-center text-red-600 hover:text-red-900 transition-colors" title="Delete">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                      <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                        d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                    </svg>
                  </button>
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