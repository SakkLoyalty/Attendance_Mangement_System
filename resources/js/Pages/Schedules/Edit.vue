<script setup>
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import SearchableSelect from '@/Components/SearchableSelect.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import SidebarLayout from '@/Layouts/SidebarLayout.vue';
import { computed, watch } from 'vue';

const props = defineProps({
    schedule: {
        type: Object,
        required: true,
    },
    classes: {
        type: Array,
        required: true,
    },
    teachers: {
        type: Array,
        required: true,
    },
    subjects: {
        type: Array,
        required: true,
    },
});

const form = useForm({
    class_id: props.schedule.class_id,
    subject_id: props.schedule.subject_id || '',
    teacher_id: props.schedule.teacher_id,
    day_of_week: props.schedule.day_of_week,
    start_time: props.schedule.start_time.substring(0, 5), // Strip seconds
    end_time: props.schedule.end_time.substring(0, 5),
    late_tolerance: props.schedule.late_tolerance || 15,
    status: props.schedule.status || 'active',
});

const daysOfWeek = [
    { value: 'monday', label: 'Monday' },
    { value: 'tuesday', label: 'Tuesday' },
    { value: 'wednesday', label: 'Wednesday' },
    { value: 'thursday', label: 'Thursday' },
    { value: 'friday', label: 'Friday' },
    { value: 'saturday', label: 'Saturday' },
    { value: 'sunday', label: 'Sunday' },
];

// Transform classes for SearchableSelect
const classOptions = computed(() => {
    return props.classes.map(cls => ({
        value: cls.id,
        label: `${cls.name} (${cls.code})`,
        sublabel: `${cls.generation?.program?.name || 'N/A'} • Gen ${cls.generation?.generation_number || 'N/A'} • ${cls.room || 'No room'}`
    }));
});

// Transform teachers for SearchableSelect
const teacherOptions = computed(() => {
    return props.teachers.map(teacher => ({
        value: teacher.id,
        label: teacher.name,
        sublabel: teacher.email
    }));
});

// Get selected class's program ID
const selectedClassProgramId = computed(() => {
    if (!form.class_id) return null;
    const selectedClass = props.classes.find(c => c.id === form.class_id);
    return selectedClass?.generation?.program?.id || null;
});

// Filter subjects based on selected class's program
const filteredSubjects = computed(() => {
    if (!selectedClassProgramId.value) {
        return [];
    }
    return props.subjects.filter(subject => subject.program_id === selectedClassProgramId.value);
});

// Transform filtered subjects for SearchableSelect
const subjectOptions = computed(() => {
    return filteredSubjects.value.map(subject => ({
        value: subject.id,
        label: `${subject.code} - ${subject.name}`,
        sublabel: subject.description || 'No description'
    }));
});

// Watch for class changes and reset subject if it's not in the new program
watch(() => form.class_id, (newClassId, oldClassId) => {
    if (newClassId !== oldClassId && form.subject_id) {
        // Check if current subject belongs to new program
        const isSubjectValid = filteredSubjects.value.some(s => s.id === form.subject_id);
        if (!isSubjectValid) {
            form.subject_id = '';
        }
    }
});

const submit = () => {
    form.put(route('schedules.update', props.schedule.id));
};
</script>

<template>

    <Head title="Edit Schedule" />

    <SidebarLayout>
        <template #header>
            <div class="flex items-center space-x-4">
                <Link :href="route('schedules.index')"
                    class="inline-flex items-center text-gray-500 hover:text-gray-700 transition-colors">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                    </svg>
                </Link>
                <div>
                    <h2 class="text-xl font-semibold text-gray-800">
                        Edit Schedule
                    </h2>
                </div>
            </div>
        </template>

        <div class="w-full flex justify-center">
            <div class="bg-white shadow-sm rounded-lg w-10/12">
                <!-- Schedule Info Banner -->
                <div class="px-6 py-4 bg-indigo-50 border-b border-indigo-200">
                    <div class="flex items-start">
                        <div class="flex-shrink-0">
                            <svg class="h-5 w-5 text-indigo-400" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z"
                                    clip-rule="evenodd" />
                            </svg>
                        </div>
                        <div class="ml-3 flex-1">
                            <h3 class="text-sm font-medium text-indigo-800">
                                Editing Schedule
                            </h3>
                            <div class="mt-1 text-sm text-indigo-700">
                                <p>Class: {{ schedule.class?.name }}</p>
                                <p v-if="schedule.subject">Subject: {{ schedule.subject.code }} - {{
                                    schedule.subject.name }}
                                </p>
                                <p>Teacher: {{ schedule.teacher?.name }}</p>
                                <p class="capitalize">{{ schedule.day_of_week }} | {{ schedule.start_time }} - {{
                                    schedule.end_time }}</p>
                            </div>
                        </div>
                        <span v-if="schedule.status === 'active'"
                            class="inline-flex items-center rounded-full bg-green-100 px-2.5 py-0.5 text-xs font-medium text-green-800">
                            Active
                        </span>
                        <span v-else
                            class="inline-flex items-center rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-800">
                            Inactive
                        </span>
                    </div>
                </div>

                <!-- Form Header -->
                <div class="px-6 py-4 border-b border-gray-200">
                    <h3 class="text-lg font-medium text-gray-900">Schedule Information</h3>
                    <p class="mt-1 text-sm text-gray-500">
                        Update the details below to modify this schedule
                    </p>
                </div>

                <!-- Form Body -->
                <form @submit.prevent="submit" class="px-6 py-6 space-y-6">
                    <!-- Class Selection (Searchable) -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2 required">
                            Class
                        </label>
                        <SearchableSelect v-model="form.class_id" :options="classOptions" :error="form.errors.class_id"
                            placeholder="Search or select a class..." :required="true" />
                        <InputError class="mt-2" :message="form.errors.class_id" />
                        <p class="mt-2 text-sm text-gray-500">
                            Changing class will affect available subjects
                        </p>
                    </div>

                    <!-- Subject Selection (Searchable - Dynamic based on class) -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Subject (Optional)
                        </label>
                        <div v-if="!form.class_id" class="rounded-md bg-yellow-50 p-4">
                            <div class="flex">
                                <svg class="h-5 w-5 text-yellow-400" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                </svg>
                                <div class="ml-3">
                                    <p class="text-sm text-yellow-800">
                                        Please select a class first to see available subjects
                                    </p>
                                </div>
                            </div>
                        </div>
                        <div v-else-if="filteredSubjects.length === 0" class="rounded-md bg-blue-50 p-4">
                            <div class="flex">
                                <svg class="h-5 w-5 text-blue-400" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                                <div class="ml-3">
                                    <p class="text-sm text-blue-800">
                                        No subjects available for this program. You can leave this field empty.
                                    </p>
                                </div>
                            </div>
                        </div>
                        <SearchableSelect v-else v-model="form.subject_id" :options="subjectOptions"
                            :error="form.errors.subject_id" placeholder="Search or select a subject..."
                            :required="false" />
                        <InputError class="mt-2" :message="form.errors.subject_id" />
                        <p v-if="form.class_id && filteredSubjects.length > 0" class="mt-2 text-sm text-gray-500">
                            Showing {{ filteredSubjects.length }} subject(s) for this program
                        </p>
                    </div>

                    <!-- Teacher Selection (Searchable) -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2 required">
                            Teacher
                        </label>
                        <SearchableSelect v-model="form.teacher_id" :options="teacherOptions"
                            :error="form.errors.teacher_id" placeholder="Search or select a teacher..."
                            :required="true" />
                        <InputError class="mt-2" :message="form.errors.teacher_id" />
                        <p class="mt-2 text-sm text-gray-500">
                            Type to search by teacher name or email
                        </p>
                    </div>

                    <!-- Day of Week -->
                    <div>
                        <label for="day_of_week" class="block text-sm font-medium text-gray-700 required">
                            Day of Week
                        </label>
                        <select id="day_of_week" v-model="form.day_of_week"
                            class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 transition-colors"
                            :class="{ 'border-red-300 focus:border-red-500 focus:ring-red-500': form.errors.day_of_week }"
                            required>
                            <option value="">Select a day</option>
                            <option v-for="day in daysOfWeek" :key="day.value" :value="day.value">
                                {{ day.label }}
                            </option>
                        </select>
                        <InputError class="mt-2" :message="form.errors.day_of_week" />
                    </div>

                    <!-- Time Range -->
                    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                        <!-- Start Time -->
                        <div>
                            <InputLabel for="start_time" value="Start Time" class="required" />
                            <input id="start_time" v-model="form.start_time" type="time"
                                class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 transition-colors"
                                :class="{ 'border-red-300 focus:border-red-500 focus:ring-red-500': form.errors.start_time }"
                                required />
                            <InputError class="mt-2" :message="form.errors.start_time" />
                        </div>

                        <!-- End Time -->
                        <div>
                            <InputLabel for="end_time" value="End Time" class="required" />
                            <input id="end_time" v-model="form.end_time" type="time"
                                class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 transition-colors"
                                :class="{ 'border-red-300 focus:border-red-500 focus:ring-red-500': form.errors.end_time }"
                                required />
                            <InputError class="mt-2" :message="form.errors.end_time" />
                        </div>
                    </div>

                    <!-- Late Tolerance -->
                    <div>
                        <InputLabel for="late_tolerance" value="Late Tolerance (Minutes)" class="required" />
                        <TextInput id="late_tolerance" v-model="form.late_tolerance" type="number"
                            class="mt-2 block w-full" required min="0" max="60" placeholder="e.g., 15" />
                        <InputError class="mt-2" :message="form.errors.late_tolerance" />
                        <p class="mt-2 text-sm text-gray-500">
                            How many minutes after start time students can still check in
                        </p>
                    </div>

                    <!-- Status -->
                    <div>
                        <label for="status" class="block text-sm font-medium text-gray-700 required">
                            Status
                        </label>
                        <select id="status" v-model="form.status"
                            class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 transition-colors"
                            :class="{ 'border-red-300 focus:border-red-500 focus:ring-red-500': form.errors.status }">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                        <InputError class="mt-2" :message="form.errors.status" />
                        <p class="mt-2 text-sm text-gray-500">
                            Only active schedules are available for attendance
                        </p>
                    </div>

                    <!-- Duration Info -->
                    <div v-if="form.start_time && form.end_time" class="rounded-md bg-blue-50 p-4">
                        <div class="flex">
                            <svg class="h-5 w-5 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <div class="ml-3">
                                <p class="text-sm text-blue-800">
                                    <strong>Class Schedule:</strong> {{ form.start_time }} - {{ form.end_time }}
                                </p>
                                <p class="text-sm text-blue-700 mt-1">
                                    <strong>Check-in Window:</strong> {{ form.start_time }} - {{ form.start_time }} + {{
                                    form.late_tolerance }} min
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Form Actions -->
                    <div class="flex items-center justify-end gap-3 pt-6 border-t border-gray-200">
                        <Link :href="route('schedules.index')"
                            class="inline-flex items-center rounded-md px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition-colors">
                            Cancel
                        </Link>
                        <button type="submit" :disabled="form.processing"
                            class="inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed transition-colors">
                            <svg v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" fill="none"
                                viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                    stroke-width="4">
                                </circle>
                                <path class="opacity-75" fill="currentColor"
                                    d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                                </path>
                            </svg>
                            <svg v-else class="mr-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M5 13l4 4L19 7" />
                            </svg>
                            {{ form.processing ? 'Updating...' : 'Update Schedule' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </SidebarLayout>
</template>

<style scoped>
.required::after {
    content: " *";
    color: #ef4444;
}
</style>