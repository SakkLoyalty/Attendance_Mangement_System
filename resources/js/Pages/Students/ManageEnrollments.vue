<script setup>
import SidebarLayout from '@/Layouts/SidebarLayout.vue';
import { Head, Link, useForm, router } from '@inertiajs/vue3';
import { computed, watch } from 'vue';
import SearchableSelect from '@/Components/SearchableSelect.vue';
import Swal from 'sweetalert2';

const props = defineProps({
    student: {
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
    classes: {
        type: Array,
        default: () => [],
    },
});

// Enrollment form
const enrollmentForm = useForm({
    generation_id: '',
    class_id: '',
    major_id: '',
    program_id: '',
});

// Get selected program
const selectedProgramId = computed(() => {
    if (!enrollmentForm.generation_id) return null;
    const selectedGeneration = props.generations.find(g => g.id === enrollmentForm.generation_id);
    return selectedGeneration?.program_id || null;
});

// Filter programs based on selected major
const filteredPrograms = computed(() => {
    if (!enrollmentForm.major_id) return props.programs;
    return props.programs.filter(p => p.major_id == enrollmentForm.major_id);
});

// Filter generations based on selected program
const filteredGenerations = computed(() => {
    if (!enrollmentForm.program_id) return [];
    return props.generations.filter(g => g.program_id == enrollmentForm.program_id);
});

// Filter classes based on selected generation
const filteredClasses = computed(() => {
    if (!enrollmentForm.generation_id) return [];
    return props.classes.filter(c => c.generation_id == enrollmentForm.generation_id);
});

// Transform for SearchableSelect
const generationOptions = computed(() => {
    return filteredGenerations.value.map(gen => ({
        value: gen.id,
        label: `Gen ${gen.generation_number} (${gen.year})`,
        sublabel: gen.name || 'No name'
    }));
});

const classOptions = computed(() => {
    return filteredClasses.value.map(cls => ({
        value: cls.id,
        label: `${cls.name} (${cls.code})`,
        sublabel: `Year ${cls.year_level} • Room: ${cls.room || 'N/A'}`
    }));
});

// Watch for major change
watch(() => enrollmentForm.major_id, (newVal, oldVal) => {
    if (newVal !== oldVal) {
        enrollmentForm.program_id = '';
        enrollmentForm.generation_id = '';
        enrollmentForm.class_id = '';
    }
});

// Watch for program change
watch(() => enrollmentForm.program_id, (newVal, oldVal) => {
    if (newVal !== oldVal) {
        enrollmentForm.generation_id = '';
        enrollmentForm.class_id = '';
    }
});

// Watch for generation change
watch(() => enrollmentForm.generation_id, (newVal, oldVal) => {
    if (newVal !== oldVal) {
        enrollmentForm.class_id = '';
    }
});

const submitEnrollment = () => {
    enrollmentForm.post(route('students.enroll', props.student.id), {
        preserveScroll: true,
        onSuccess: () => {
            enrollmentForm.reset();
            Swal.fire({
                title: 'Success!',
                text: 'Student enrolled successfully.',
                icon: 'success',
                confirmButtonColor: '#2563eb',
                timer: 2000,
                timerProgressBar: true
            });
        },
        onError: (errors) => {
            Swal.fire({
                title: 'Error!',
                text: errors.message || 'Failed to enroll student.',
                icon: 'error',
                confirmButtonColor: '#dc2626'
            });
        }
    });
};

const unenroll = (enrollmentId, className) => {
    Swal.fire({
        title: 'Are you sure?',
        text: `Remove student from "${className}"?`,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#dc2626',
        cancelButtonColor: '#6b7280',
        confirmButtonText: 'Yes, remove!',
        cancelButtonText: 'Cancel',
        reverseButtons: true
    }).then((result) => {
        if (result.isConfirmed) {
            router.delete(route('students.unenroll', props.student.id), {
                data: { enrollment_id: enrollmentId },
                preserveScroll: true,
                onSuccess: () => {
                    Swal.fire({
                        title: 'Removed!',
                        text: 'Student has been unenrolled.',
                        icon: 'success',
                        confirmButtonColor: '#2563eb',
                        timer: 2000,
                        timerProgressBar: true
                    });
                }
            });
        }
    });
};
</script>

<template>
    <Head :title="`Manage Enrollments - ${student.name}`" />

    <SidebarLayout>
        <template #header>
            <div class="flex items-center space-x-4">
                <Link :href="route('students.index')"
                    class="inline-flex items-center text-gray-500 hover:text-gray-700 transition-colors">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                    </svg>
                </Link>
                <div>
                    <h2 class="text-xl font-semibold text-gray-800">
                        Manage Enrollments
                    </h2>
                </div>
            </div>
        </template>

        <div class="space-y-6">
            <!-- Student Info Card -->
            <div class="bg-white shadow-sm rounded-lg p-6">
                <div class="flex items-start">
                    <div class="h-16 w-16 rounded-full bg-indigo-600 flex items-center justify-center">
                        <span class="text-white font-semibold text-2xl">
                            {{ student.name.charAt(0).toUpperCase() }}
                        </span>
                    </div>
                    <div class="ml-4 flex-1">
                        <h3 class="text-lg font-medium text-gray-900">{{ student.name }}</h3>
                        <p class="text-sm text-gray-500">{{ student.email }}</p>
                        <p class="text-sm text-gray-500">Student ID: {{ student.student_id }}</p>
                    </div>
                    <span v-if="student.status === 'active'"
                        class="inline-flex items-center rounded-full bg-green-100 px-3 py-1 text-sm font-medium text-green-800">
                        Active
                    </span>
                    <span v-else
                        class="inline-flex items-center rounded-full bg-gray-100 px-3 py-1 text-sm font-medium text-gray-800">
                        Inactive
                    </span>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                <!-- Enroll Form -->
                <div class="bg-white shadow-sm rounded-lg">
                    <div class="px-6 py-4 border-b border-gray-200">
                        <h3 class="text-lg font-medium text-gray-900">Enroll in Class</h3>
                        <p class="mt-1 text-sm text-gray-500">Add student to a new class</p>
                    </div>

                    <form @submit.prevent="submitEnrollment" class="px-6 py-6 space-y-4">
                        <!-- Major Selection -->
                        <div>
                            <label for="major" class="block text-sm font-medium text-gray-700 mb-1">Major</label>
                            <select v-model="enrollmentForm.major_id" id="major"
                                class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm">
                                <option value="">Select a major</option>
                                <option v-for="major in majors" :key="major.id" :value="major.id">
                                    {{ major.name }}
                                </option>
                            </select>
                        </div>

                        <!-- Program Selection -->
                        <div>
                            <label for="program" class="block text-sm font-medium text-gray-700 mb-1">Program</label>
                            <select v-model="enrollmentForm.program_id" id="program"
                                :disabled="!enrollmentForm.major_id"
                                class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:text-sm disabled:bg-gray-100">
                                <option value="">Select a program</option>
                                <option v-for="program in filteredPrograms" :key="program.id" :value="program.id">
                                    {{ program.name }}
                                </option>
                            </select>
                            <p v-if="!enrollmentForm.major_id" class="mt-1 text-xs text-gray-500">
                                Select a major first
                            </p>
                        </div>

                        <!-- Generation Selection -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Generation</label>
                            <SearchableSelect
                                v-if="enrollmentForm.program_id"
                                v-model="enrollmentForm.generation_id"
                                :options="generationOptions"
                                :error="enrollmentForm.errors.generation_id"
                                placeholder="Select a generation..."
                                :required="true"
                            />
                            <select v-else disabled
                                class="block w-full rounded-md border-gray-300 bg-gray-100 shadow-sm sm:text-sm">
                                <option value="">Select program first</option>
                            </select>
                        </div>

                        <!-- Class Selection -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Class</label>
                            <SearchableSelect
                                v-if="enrollmentForm.generation_id"
                                v-model="enrollmentForm.class_id"
                                :options="classOptions"
                                :error="enrollmentForm.errors.class_id"
                                placeholder="Select a class..."
                                :required="true"
                            />
                            <select v-else disabled
                                class="block w-full rounded-md border-gray-300 bg-gray-100 shadow-sm sm:text-sm">
                                <option value="">Select generation first</option>
                            </select>
                        </div>

                        <button type="submit" :disabled="enrollmentForm.processing || !enrollmentForm.class_id"
                            class="w-full inline-flex justify-center items-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed transition-colors">
                            <svg v-if="enrollmentForm.processing" class="mr-2 h-4 w-4 animate-spin" fill="none"
                                viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4">
                                </circle>
                                <path class="opacity-75" fill="currentColor"
                                    d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                                </path>
                            </svg>
                            {{ enrollmentForm.processing ? 'Enrolling...' : 'Enroll Student' }}
                        </button>
                    </form>
                </div>

                <!-- Current Enrollments -->
                <div class="bg-white shadow-sm rounded-lg">
                    <div class="px-6 py-4 border-b border-gray-200">
                        <h3 class="text-lg font-medium text-gray-900">Current Enrollments</h3>
                        <p class="mt-1 text-sm text-gray-500">
                            {{ student.enrollments?.length || 0 }} enrollment(s)
                        </p>
                    </div>

                    <div v-if="!student.enrollments || student.enrollments.length === 0" class="px-6 py-12 text-center">
                        <svg class="mx-auto h-12 w-12 text-gray-400" fill="none" stroke="currentColor"
                            viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                        </svg>
                        <p class="mt-2 text-sm text-gray-500">No enrollments yet</p>
                    </div>

                    <div v-else class="px-6 py-4 space-y-3">
                        <div v-for="enrollment in student.enrollments" :key="enrollment.id"
                            class="border border-gray-200 rounded-lg p-4 hover:border-indigo-300 transition-colors">
                            <div class="flex items-start justify-between">
                                <div class="flex-1">
                                    <h4 class="text-sm font-medium text-gray-900">
                                        {{ enrollment.class?.name || 'N/A' }}
                                    </h4>
                                    <p class="text-sm text-gray-500">
                                        {{ enrollment.class?.code || 'N/A' }} • Year {{ enrollment.class?.year_level || 'N/A' }}
                                    </p>
                                    <div class="mt-2 flex items-center space-x-2">
                                        <span
                                            class="inline-flex items-center rounded-full bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-800">
                                            Gen {{ enrollment.generation?.generation_number }} ({{ enrollment.generation?.year }})
                                        </span>
                                        <span
                                            class="inline-flex items-center rounded-full bg-indigo-100 px-2 py-0.5 text-xs font-medium text-indigo-800">
                                            {{ enrollment.generation?.program?.name || 'N/A' }}
                                        </span>
                                    </div>
                                </div>
                                <button @click="unenroll(enrollment.id, enrollment.class?.name)"
                                    class="ml-4 text-red-600 hover:text-red-900 transition-colors" title="Remove">
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </SidebarLayout>
</template>