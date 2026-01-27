<script setup>
import SidebarLayout from '@/Layouts/SidebarLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { computed, onMounted, ref } from 'vue';
import { Chart, registerables } from 'chart.js';

// Register Chart.js components
Chart.register(...registerables);

const props = defineProps({
    stats: {
        type: Object,
        required: true,
    },
    recentActivities: {
        type: Object,
        default: () => ({ classes: [], students: [] }),
    }
});

// Chart refs
const academicChartRef = ref(null);
const attendanceChartRef = ref(null);
let academicChart = null;
let attendanceChart = null;

// Calculate percentages for attendance
const attendancePercentages = computed(() => {
    const total = props.stats.totalAttendance;
    if (total === 0) return { present: 0, late: 0, absent: 0 };

    return {
        present: Math.round((props.stats.attendanceByStatus.present / total) * 100),
        late: Math.round((props.stats.attendanceByStatus.late / total) * 100),
        absent: Math.round((props.stats.attendanceByStatus.absent / total) * 100),
    };
});

// Format number with commas
const formatNumber = (num) => {
    return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ",");
};

// Initialize charts
onMounted(() => {
    initAcademicChart();
    initAttendanceChart();
});

// Academic Structure Chart (Grouped Bar Chart)
const initAcademicChart = () => {
    if (!academicChartRef.value) return;

    const ctx = academicChartRef.value.getContext('2d');
    const data = props.stats.academicStructureByMajor || [];

    academicChart = new Chart(ctx, {
        type: 'bar',
        data: {
            labels: data.map(item => item.major),
            datasets: [
                {
                    label: 'Programs',
                    data: data.map(item => item.programs),
                    backgroundColor: 'rgba(99, 102, 241, 0.8)', // Indigo
                    borderColor: 'rgb(99, 102, 241)',
                    borderWidth: 1
                },
                {
                    label: 'Subjects',
                    data: data.map(item => item.subjects),
                    backgroundColor: 'rgba(59, 130, 246, 0.8)', // Blue
                    borderColor: 'rgb(59, 130, 246)',
                    borderWidth: 1
                },
                {
                    label: 'Generations',
                    data: data.map(item => item.generations),
                    backgroundColor: 'rgba(16, 185, 129, 0.8)', // Green
                    borderColor: 'rgb(16, 185, 129)',
                    borderWidth: 1
                },
                {
                    label: 'Students',
                    data: data.map(item => item.students),
                    backgroundColor: 'rgba(245, 158, 11, 0.8)', // Amber
                    borderColor: 'rgb(245, 158, 11)',
                    borderWidth: 1
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'top',
                },
                title: {
                    display: true,
                    text: 'Academic Structure by Major',
                    font: {
                        size: 16,
                        weight: 'bold'
                    }
                },
                tooltip: {
                    mode: 'index',
                    intersect: false,
                }
            },
            scales: {
                x: {
                    grid: {
                        display: false
                    }
                },
                y: {
                    beginAtZero: true,
                    ticks: {
                        stepSize: 1
                    }
                }
            }
        }
    });
};

// Attendance Graph (Area Chart)
const initAttendanceChart = () => {
    if (!attendanceChartRef.value) return;

    const ctx = attendanceChartRef.value.getContext('2d');
    const data = props.stats.attendanceGraphData || [];

    attendanceChart = new Chart(ctx, {
        type: 'line',
        data: {
            labels: data.map(item => item.date),
            datasets: [
                {
                    label: 'Present',
                    data: data.map(item => item.present),
                    borderColor: 'rgb(16, 185, 129)',
                    backgroundColor: 'rgba(16, 185, 129, 0.2)',
                    tension: 0.4,
                    fill: true,
                    borderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 6,
                    pointBackgroundColor: 'rgb(16, 185, 129)',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2
                },
                {
                    label: 'Late',
                    data: data.map(item => item.late),
                    borderColor: 'rgb(245, 158, 11)',
                    backgroundColor: 'rgba(245, 158, 11, 0.2)',
                    tension: 0.4,
                    fill: true,
                    borderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 6,
                    pointBackgroundColor: 'rgb(245, 158, 11)',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2
                },
                {
                    label: 'Absent',
                    data: data.map(item => item.absent),
                    borderColor: 'rgb(239, 68, 68)',
                    backgroundColor: 'rgba(239, 68, 68, 0.2)',
                    tension: 0.4,
                    fill: true,
                    borderWidth: 2,
                    pointRadius: 4,
                    pointHoverRadius: 6,
                    pointBackgroundColor: 'rgb(239, 68, 68)',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2
                }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            interaction: {
                mode: 'index',
                intersect: false,
            },
            plugins: {
                legend: {
                    position: 'top',
                    labels: {
                        usePointStyle: true,
                        padding: 15
                    }
                },
                title: {
                    display: true,
                    text: 'Attendance Trend (Last 7 Days)',
                    font: {
                        size: 16,
                        weight: 'bold'
                    }
                },
                tooltip: {
                    mode: 'index',
                    intersect: false,
                    backgroundColor: 'rgba(0, 0, 0, 0.8)',
                    padding: 12,
                    titleFont: {
                        size: 14,
                        weight: 'bold'
                    },
                    bodyFont: {
                        size: 13
                    },
                    callbacks: {
                        footer: function (tooltipItems) {
                            let total = 0;
                            tooltipItems.forEach(function (tooltipItem) {
                                total += tooltipItem.parsed.y;
                            });
                            return 'Total: ' + total;
                        }
                    }
                }
            },
            scales: {
                x: {
                    grid: {
                        display: false
                    },
                    ticks: {
                        font: {
                            size: 12
                        }
                    }
                },
                y: {
                    beginAtZero: true,
                    ticks: {
                        stepSize: 1,
                        font: {
                            size: 12
                        }
                    },
                    grid: {
                        color: 'rgba(0, 0, 0, 0.05)'
                    }
                }
            }
        }
    });
};
</script>

<template>

    <Head title="Dashboard" />

    <SidebarLayout>
        <template #header>
            <h2 class="text-2xl font-bold text-gray-800">
                Dashboard Overview
            </h2>
        </template>

        <div class="space-y-6">
            <!-- Quick Stats Grid -->
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                <!-- Total Students -->
                <div class="bg-white overflow-hidden shadow rounded-lg">
                    <div class="p-5">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <div class="rounded-md bg-blue-500 p-3">
                                    <svg class="h-6 w-6 text-white" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
                                    </svg>
                                </div>
                            </div>
                            <div class="ml-5 w-0 flex-1">
                                <dl>
                                    <dt class="text-sm font-medium text-gray-500 truncate">
                                        Total Students
                                    </dt>
                                    <dd class="flex items-baseline">
                                        <div class="text-2xl font-semibold text-gray-900">
                                            {{ formatNumber(stats.totalStudents) }}
                                        </div>
                                        <div class="ml-2 text-sm text-green-600">
                                            {{ stats.activeStudents }} active
                                        </div>
                                    </dd>
                                </dl>
                            </div>
                        </div>
                    </div>
                    <div class="bg-gray-50 px-5 py-3">
                        <Link :href="route('students.index')" class="text-sm text-blue-600 hover:text-blue-900">
                            View all students →
                        </Link>
                    </div>
                </div>

                <!-- Total Teachers -->
                <div class="bg-white overflow-hidden shadow rounded-lg">
                    <div class="p-5">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <div class="rounded-md bg-green-500 p-3">
                                    <svg class="h-6 w-6 text-white" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                                    </svg>
                                </div>
                            </div>
                            <div class="ml-5 w-0 flex-1">
                                <dl>
                                    <dt class="text-sm font-medium text-gray-500 truncate">
                                        Total Teachers
                                    </dt>
                                    <dd class="flex items-baseline">
                                        <div class="text-2xl font-semibold text-gray-900">
                                            {{ formatNumber(stats.totalTeachers) }}
                                        </div>
                                    </dd>
                                </dl>
                            </div>
                        </div>
                    </div>
                    <div class="bg-gray-50 px-5 py-3">
                        <Link :href="route('teachers.index')" class="text-sm text-green-600 hover:text-green-900">
                            View all teachers →
                        </Link>
                    </div>
                </div>

                <!-- Active Classes -->
                <div class="bg-white overflow-hidden shadow rounded-lg">
                    <div class="p-5">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <div class="rounded-md bg-indigo-500 p-3">
                                    <svg class="h-6 w-6 text-white" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                                    </svg>
                                </div>
                            </div>
                            <div class="ml-5 w-0 flex-1">
                                <dl>
                                    <dt class="text-sm font-medium text-gray-500 truncate">
                                        Active Classes
                                    </dt>
                                    <dd class="flex items-baseline">
                                        <div class="text-2xl font-semibold text-gray-900">
                                            {{ formatNumber(stats.classesByStatus.active) }}
                                        </div>
                                        <div class="ml-2 text-sm text-gray-600">
                                            / {{ stats.totalClasses }}
                                        </div>
                                    </dd>
                                </dl>
                            </div>
                        </div>
                    </div>
                    <div class="bg-gray-50 px-5 py-3">
                        <Link :href="route('classes.index')" class="text-sm text-indigo-600 hover:text-indigo-900">
                            View all classes →
                        </Link>
                    </div>
                </div>

                <!-- Today's Attendance -->
                <div class="bg-white overflow-hidden shadow rounded-lg">
                    <div class="p-5">
                        <div class="flex items-center">
                            <div class="flex-shrink-0">
                                <div class="rounded-md bg-amber-500 p-3">
                                    <svg class="h-6 w-6 text-white" fill="none" stroke="currentColor"
                                        viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4" />
                                    </svg>
                                </div>
                            </div>
                            <div class="ml-5 w-0 flex-1">
                                <dl>
                                    <dt class="text-sm font-medium text-gray-500 truncate">
                                        Today's Attendance
                                    </dt>
                                    <dd class="flex items-baseline">
                                        <div class="text-2xl font-semibold text-gray-900">
                                            {{ formatNumber(stats.todayAttendance) }}
                                        </div>
                                        <div class="ml-2 text-sm text-green-600">
                                            {{ stats.todayPresent }} present
                                        </div>
                                    </dd>
                                </dl>
                            </div>
                        </div>
                    </div>
                    <div class="bg-gray-50 px-5 py-3">
                        <div class="text-sm text-gray-600">
                            {{ stats.weekAttendance }} this week
                        </div>
                    </div>
                </div>
            </div>

            <!-- Academic Structure Chart -->
            <div class="bg-white shadow rounded-lg">
                <div class="px-6 py-5 border-b border-gray-200">
                    <h3 class="text-lg font-medium text-gray-900">Academic Structure by Major</h3>
                    <p class="mt-1 text-sm text-gray-500">Programs, Subjects, Generations, and Students per Major
                    </p>
                </div>
                <div class="p-6">
                    <div class="h-80">
                        <canvas ref="academicChartRef"></canvas>
                    </div>
                    <div class="mt-5 pt-5 border-t border-gray-200">
                        <div class="flex gap-3 text-sm justify-center">
                            <div class="flex items-center">
                                <span class="h-3 w-3 rounded-full bg-indigo-500 mr-2"></span>
                                <span class="text-gray-600">{{ stats.totalPrograms }} Programs</span>
                            </div>
                            <div class="flex items-center">
                                <span class="h-3 w-3 rounded-full bg-blue-500 mr-2"></span>
                                <span class="text-gray-600">{{ stats.totalSubjects }} Subjects</span>
                            </div>
                            <div class="flex items-center">
                                <span class="h-3 w-3 rounded-full bg-green-500 mr-2"></span>
                                <span class="text-gray-600">{{ stats.totalGenerations }} Generations</span>
                            </div>
                            <div class="flex items-center">
                                <span class="h-3 w-3 rounded-full bg-amber-500 mr-2"></span>
                                <span class="text-gray-600">{{ stats.totalStudents }} Students</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Attendance Graph -->
            <div class="bg-white shadow rounded-lg">
                <div class="px-6 py-5 border-b border-gray-200">
                    <h3 class="text-lg font-medium text-gray-900">Attendance Trend</h3>
                    <p class="mt-1 text-sm text-gray-500">Daily attendance for the last 7 days</p>
                </div>
                <div class="p-6">
                    <div class="h-80">
                        <canvas ref="attendanceChartRef"></canvas>
                    </div>
                    <div class="mt-5 pt-5 border-t border-gray-200">
                        <div class="flex justify-center gap-3 text-sm">
                            <div class="flex items-center">
                                <span class="h-3 w-3 rounded-full bg-green-500 mr-2"></span>
                                <span class="text-gray-600">{{ formatNumber(stats.attendanceByStatus.present) }}
                                    Present</span>
                            </div>
                            <div class="flex items-center">
                                <span class="h-3 w-3 rounded-full bg-amber-500 mr-2"></span>
                                <span class="text-gray-600">{{ formatNumber(stats.attendanceByStatus.late) }}
                                    Late</span>
                            </div>
                            <div class="flex items-center">
                                <span class="h-3 w-3 rounded-full bg-red-500 mr-2"></span>
                                <span class="text-gray-600">{{ formatNumber(stats.attendanceByStatus.absent) }}
                                    Absent</span>
                            </div>
                        </div>
                        <div class="mt-3 text-center">
                            <span class="text-lg font-semibold text-gray-900">{{ stats.attendanceRate }}%</span>
                            <span class="text-sm text-gray-500 ml-2">Overall Rate</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Schedules & Classes Status -->
            <div class="grid grid-cols-1 gap-5 lg:grid-cols-2">
                <!-- Classes Status -->
                <div class="bg-white shadow rounded-lg">
                    <div class="px-6 py-5 border-b border-gray-200">
                        <h3 class="text-lg font-medium text-gray-900">Classes Status</h3>
                    </div>
                    <div class="p-6">
                        <dl class="space-y-3">
                            <div class="flex items-center justify-between">
                                <dt class="flex items-center text-sm font-medium text-gray-500">
                                    <span class="mr-2 h-3 w-3 rounded-full bg-blue-500 ring-2 ring-blue-200"></span>
                                    Upcoming
                                </dt>
                                <dd class="text-sm font-semibold text-gray-900">{{
                                    formatNumber(stats.classesByStatus.upcoming) }}</dd>
                            </div>
                            <div class="flex items-center justify-between">
                                <dt class="flex items-center text-sm font-medium text-gray-500">
                                    <span class="mr-2 h-3 w-3 rounded-full bg-green-500 ring-2 ring-green-200"></span>
                                    Active
                                </dt>
                                <dd class="text-sm font-semibold text-gray-900">{{
                                    formatNumber(stats.classesByStatus.active) }}</dd>
                            </div>
                            <div class="flex items-center justify-between">
                                <dt class="flex items-center text-sm font-medium text-gray-500">
                                    <span class="mr-2 h-3 w-3 rounded-full bg-gray-500 ring-2 ring-gray-200"></span>
                                    Completed
                                </dt>
                                <dd class="text-sm font-semibold text-gray-900">{{
                                    formatNumber(stats.classesByStatus.completed) }}</dd>
                            </div>
                            <div class="flex items-center justify-between">
                                <dt class="flex items-center text-sm font-medium text-gray-500">
                                    <span class="mr-2 h-3 w-3 rounded-full bg-red-500 ring-2 ring-red-200"></span>
                                    Cancelled
                                </dt>
                                <dd class="text-sm font-semibold text-gray-900">{{
                                    formatNumber(stats.classesByStatus.cancelled) }}</dd>
                            </div>
                        </dl>
                        <div class="mt-6 pt-5 border-t border-gray-200">
                            <Link :href="route('classes.index')"
                                class="text-sm font-medium text-blue-600 hover:text-blue-900">
                                View all classes →
                            </Link>
                        </div>
                    </div>
                </div>

                <!-- Schedules Status -->
                <div class="bg-white shadow rounded-lg">
                    <div class="px-6 py-5 border-b border-gray-200">
                        <h3 class="text-lg font-medium text-gray-900">Schedules Status</h3>
                    </div>
                    <div class="p-6">
                        <div class="space-y-6">
                            <div>
                                <div class="flex items-center justify-between mb-2">
                                    <span class="text-sm font-medium text-gray-700">Active Schedules</span>
                                    <span class="text-2xl font-bold text-green-600">{{
                                        formatNumber(stats.activeSchedules) }}</span>
                                </div>
                                <div class="w-full bg-gray-200 rounded-full h-2">
                                    <div class="bg-green-600 h-2 rounded-full"
                                        :style="{ width: stats.totalSchedules > 0 ? (stats.activeSchedules / stats.totalSchedules * 100) + '%' : '0%' }">
                                    </div>
                                </div>
                            </div>
                            <div>
                                <div class="flex items-center justify-between mb-2">
                                    <span class="text-sm font-medium text-gray-700">Inactive Schedules</span>
                                    <span class="text-2xl font-bold text-gray-600">{{
                                        formatNumber(stats.inactiveSchedules) }}</span>
                                </div>
                                <div class="w-full bg-gray-200 rounded-full h-2">
                                    <div class="bg-gray-600 h-2 rounded-full"
                                        :style="{ width: stats.totalSchedules > 0 ? (stats.inactiveSchedules / stats.totalSchedules * 100) + '%' : '0%' }">
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="mt-6 pt-5 border-t border-gray-200">
                            <div class="flex items-center justify-between">
                                <Link :href="route('schedules.index')"
                                    class="text-sm font-medium text-blue-600 hover:text-blue-900">
                                    View all schedules →
                                </Link>
                                <span class="text-sm text-gray-500">
                                    {{ formatNumber(stats.totalSchedules) }} total
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Activities -->
            <div v-if="recentActivities.classes.length > 0 || recentActivities.students.length > 0"
                class="bg-white shadow rounded-lg">
                <div class="px-6 py-5 border-b border-gray-200">
                    <h3 class="text-lg font-medium text-gray-900">Recent Activities (Last 7 days)</h3>
                </div>
                <div class="p-6">
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                        <!-- Recent Classes -->
                        <div v-if="recentActivities.classes.length > 0">
                            <h4 class="text-sm font-semibold text-gray-700 mb-3">New Classes Created</h4>
                            <ul class="space-y-3">
                                <li v-for="classItem in recentActivities.classes" :key="classItem.id"
                                    class="flex items-center justify-between py-2 px-3 bg-gray-50 rounded-lg">
                                    <div>
                                        <p class="text-sm font-medium text-gray-900">{{ classItem.name }}</p>
                                        <p class="text-xs text-gray-500">{{ classItem.generation?.program?.name }}</p>
                                    </div>
                                    <span :class="[
                                        'inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium',
                                        classItem.status === 'active' ? 'bg-green-100 text-green-800' :
                                            classItem.status === 'upcoming' ? 'bg-blue-100 text-blue-800' :
                                                'bg-gray-100 text-gray-800'
                                    ]">
                                        {{ classItem.status }}
                                    </span>
                                </li>
                            </ul>
                        </div>

                        <!-- Recent Students -->
                        <div v-if="recentActivities.students.length > 0">
                            <h4 class="text-sm font-semibold text-gray-700 mb-3">New Students Registered</h4>
                            <ul class="space-y-3">
                                <li v-for="student in recentActivities.students" :key="student.id"
                                    class="flex items-center justify-between py-2 px-3 bg-gray-50 rounded-lg">
                                    <div>
                                        <p class="text-sm font-medium text-gray-900">{{ student.name }}</p>
                                        <p class="text-xs text-gray-500">ID: {{ student.student_id }}</p>
                                    </div>
                                    <span :class="[
                                        'inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium',
                                        student.status === 'active' ? 'bg-green-100 text-green-800' : 'bg-gray-100 text-gray-800'
                                    ]">
                                        {{ student.status }}
                                    </span>
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div v-if="$page.props.auth.user.role === 'staff' || $page.props.auth.user.role === 'admin'"
                class="bg-white shadow rounded-lg">
                <div class="px-6 py-5 border-b border-gray-200">
                    <h3 class="text-lg font-medium text-gray-900">Quick Actions</h3>
                </div>
                <div class="p-6">
                    <div class="grid grid-cols-2 gap-4 sm:grid-cols-4">
                        <Link :href="route('students.create')"
                            class="flex flex-col items-center justify-center rounded-lg border-2 border-dashed border-gray-300 p-6 text-center hover:border-blue-500 transition-colors">
                            <svg class="h-8 w-8 text-gray-400 mb-2" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 4v16m8-8H4" />
                            </svg>
                            <span class="text-sm font-medium text-gray-900">Add Student</span>
                        </Link>

                        <Link :href="route('classes.create')"
                            class="flex flex-col items-center justify-center rounded-lg border-2 border-dashed border-gray-300 p-6 text-center hover:border-blue-500 transition-colors">
                            <svg class="h-8 w-8 text-gray-400 mb-2" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 4v16m8-8H4" />
                            </svg>
                            <span class="text-sm font-medium text-gray-900">Add Class</span>
                        </Link>

                        <Link :href="route('schedules.create')"
                            class="flex flex-col items-center justify-center rounded-lg border-2 border-dashed border-gray-300 p-6 text-center hover:border-blue-500 transition-colors">
                            <svg class="h-8 w-8 text-gray-400 mb-2" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 4v16m8-8H4" />
                            </svg>
                            <span class="text-sm font-medium text-gray-900">Add Schedule</span>
                        </Link>

                        <Link :href="route('teachers.create')"
                            class="flex flex-col items-center justify-center rounded-lg border-2 border-dashed border-gray-300 p-6 text-center hover:border-blue-500 transition-colors">
                            <svg class="h-8 w-8 text-gray-400 mb-2" fill="none" stroke="currentColor"
                                viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 4v16m8-8H4" />
                            </svg>
                            <span class="text-sm font-medium text-gray-900">Add Teacher</span>
                        </Link>
                    </div>
                </div>
            </div>
        </div>
    </SidebarLayout>
</template>