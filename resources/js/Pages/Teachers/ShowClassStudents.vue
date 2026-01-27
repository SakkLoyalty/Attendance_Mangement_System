<script setup>
// import SidebarLayout from '@/Layouts/SidebarLayout.vue';
// import { Head, Link } from '@inertiajs/vue3';
// import { computed } from 'vue';
import SidebarLayout from '@/Layouts/SidebarLayout.vue';
import Pagination from '@/Components/Pagination.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import { ref, watch, computed } from 'vue';
import Swal from 'sweetalert2';
import { debounce } from 'lodash';


const props = defineProps({
    teacher: Object,
    schoolClass: Object,
    students: Array
});

// Calculate attendance statistics for each student
const getStudentStats = (student) => {
    // This would typically come from the backend
    // For now, returning placeholder data
    return {
        totalSessions: 0,
        present: 0,
        late: 0,
        missed: 0,
        rate: 0,
    };
};
</script>

<template>
    <Head :title="`Students - ${schoolClass?.name}`" />
    <SidebarLayout>
        <template #header>
            <div class="flex items-center justify-between ">
                <div class="flex items-center space-x-4">
                    <Link :href="route('dashboard.teacher')"
                        class="inline-flex items-center text-gray-500 hover:text-gray-700 transition-colors">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                        </svg>
                    </Link>
                    <div>
                        <h2 class="text-xl font-semibold text-gray-800">
                            {{ schoolClass.name }}
                        </h2>
                        <p class="text-sm text-gray-600 mt-1">
                            {{ schoolClass.code }} • Year {{ schoolClass.year_level }}
                        </p>
                    </div>
                </div>
            </div>
        </template>

        <div class="space-y-6">
            <!-- Class Info Card -->
            <div class="bg-white rounded-xl shadow-sm p-6">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div>
                        <h3 class="text-sm font-medium text-gray-500">Program</h3>
                        <p class="mt-1 text-lg font-semibold text-gray-900">
                            {{ schoolClass.generation?.program?.name || 'N/A' }}
                        </p>
                        <p class="text-sm text-gray-600">
                            {{ schoolClass.generation?.program?.major?.name || 'N/A' }}
                        </p>
                    </div>
                    <div>
                        <h3 class="text-sm font-medium text-gray-500">Generation</h3>
                        <p class="mt-1 text-lg font-semibold text-gray-900">
                            Gen {{ schoolClass.generation?.generation_number || 'N/A' }}
                        </p>
                        <p class="text-sm text-gray-600">
                            {{ schoolClass.generation?.name || 'N/A' }}
                        </p>
                    </div>
                    <div>
                        <h3 class="text-sm font-medium text-gray-500">Total Students</h3>
                        <p class="mt-1 text-3xl font-bold text-indigo-600">
                            {{ students.length }}
                        </p>
                    </div>
                </div>
            </div>

            <!-- Students List -->
            <div class="bg-white rounded-xl shadow-sm">
                <div class="px-6 py-4 border-b border-gray-200">
                    <h3 class="text-lg font-semibold text-gray-900">Students</h3>
                    <p class="text-sm text-gray-600 mt-1">
                        Click on a student to view their attendance details
                    </p>
                </div>

                <!-- Empty State -->
                <div v-if="students.length === 0" class="text-center py-12 px-6">
                    <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                            d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                    </svg>
                    <h3 class="mt-2 text-sm font-semibold text-gray-900">No students enrolled</h3>
                    <p class="mt-1 text-sm text-gray-500">
                        There are no students enrolled in this class yet.
                    </p>
                </div>

                <!-- Students Grid -->
                <div v-else class="p-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                        <Link
                            v-for="student in students"
                            :key="student.id"
                            :href="route('teacher.student.attendance', student.id)"
                            class="bg-white border-2 border-gray-200 rounded-lg p-4 hover:border-indigo-500 hover:shadow-md transition-all cursor-pointer group"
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
                                    <div class="flex items-start justify-between">
                                        <div class="flex-1 min-w-0">
                                            <h4 class="text-sm font-semibold text-gray-900 truncate group-hover:text-indigo-600 transition-colors">
                                                {{ student.name }}
                                            </h4>
                                            <p class="text-xs text-gray-500 mt-1">
                                                ID: {{ student.student_id }}
                                            </p>
                                        </div>
                                        <svg class="h-5 w-5 text-gray-400 group-hover:text-indigo-600 transition-colors flex-shrink-0 ml-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                                        </svg>
                                    </div>
                                    <div class="mt-2 flex items-center text-xs text-gray-600">
                                        <svg class="h-4 w-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                        </svg>
                                        {{ student.email }}
                                    </div>
                                    <div v-if="student.phone" class="mt-1 flex items-center text-xs text-gray-600">
                                        <svg class="h-4 w-4 mr-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z" />
                                        </svg>
                                        {{ student.phone }}
                                    </div>
                                    
                                    <!-- Status Badge -->
                                    <div class="mt-3">
                                        <span v-if="student.status === 'active'" 
                                            class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-green-100 text-green-800">
                                            <svg class="mr-1 h-3 w-3" fill="currentColor" viewBox="0 0 8 8">
                                                <circle cx="4" cy="4" r="3" />
                                            </svg>
                                            Active
                                        </span>
                                        <span v-else
                                            class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-gray-100 text-gray-800">
                                            <svg class="mr-1 h-3 w-3" fill="currentColor" viewBox="0 0 8 8">
                                                <circle cx="4" cy="4" r="3" />
                                            </svg>
                                            Inactive
                                        </span>
                                    </div>
                                </div>
                            </div>
                        </Link>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <!-- <div class="bg-gradient-to-r from-indigo-50 to-purple-50 rounded-lg p-6">
                <div class="flex items-center justify-between">
                    <div>
                        <h3 class="text-lg font-semibold text-gray-900">Class Schedules</h3>
                        <p class="text-sm text-gray-600 mt-1">
                            View and manage schedules for this class
                        </p>
                    </div>
                    <Link
                        :href="route('teacher.student.attendance', schoolClass.id)"
                        class="inline-flex items-center px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition-colors text-sm font-medium"
                    >
                        <svg class="h-5 w-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                        </svg>
                        View Schedule
                    </Link>
                </div>
            </div> -->
        </div>
    </SidebarLayout>
</template>