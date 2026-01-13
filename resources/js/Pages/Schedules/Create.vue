<script setup>
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import SidebarLayout from '@/Layouts/SidebarLayout.vue';

const props = defineProps({
    classes: {
        type: Array,
        required: true,
    },
    teachers: {
        type: Array,
        required: true,
    },
});

const form = useForm({
    class_id: '',
    teacher_id: '',
    day_of_week: '',
    start_time: '',
    end_time: '',
    status: 'active',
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

const submit = () => {
    form.post(route('schedules.store'), {
        onSuccess: () => {
            form.reset();
        }
    });
};
</script>

<template>
    <Head title="Create Schedule" />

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
                        Create New Schedule
                    </h2>
                </div>
            </div>
        </template>

        <div class="w-full flex justify-center">
            <div class="bg-white shadow-sm rounded-lg w-10/12">
                <!-- Form Header -->
                <div class="px-6 py-4 border-b border-gray-200">
                    <h3 class="text-lg font-medium text-gray-900">Schedule Information</h3>
                    <p class="mt-1 text-sm text-gray-500">
                        Fill in the details below to create a new schedule
                    </p>
                </div>

                <!-- Form Body -->
                <form @submit.prevent="submit" class="px-6 py-6 space-y-6">
                    <!-- Class Selection -->
                    <div>
                        <label for="class_id" class="block text-sm font-medium text-gray-700 required">
                            Class
                        </label>
                        <select id="class_id" v-model="form.class_id"
                            class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 transition-colors"
                            :class="{ 'border-red-300 focus:border-red-500 focus:ring-red-500': form.errors.class_id }">
                            <option value="">Select a class</option>
                            <option v-for="classItem in classes" :key="classItem.id" :value="classItem.id">
                                {{ classItem.name }} ({{ classItem.code }}) - {{ classItem.program?.name }}
                            </option>
                        </select>
                        <p v-if="form.errors.class_id" class="mt-2 text-sm text-red-600">
                            {{ form.errors.class_id }}
                        </p>
                    </div>

                    <!-- Teacher Selection -->
                    <div>
                        <label for="teacher_id" class="block text-sm font-medium text-gray-700 required">
                            Teacher
                        </label>
                        <select id="teacher_id" v-model="form.teacher_id"
                            class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 transition-colors"
                            :class="{ 'border-red-300 focus:border-red-500 focus:ring-red-500': form.errors.teacher_id }">
                            <option value="">Select a teacher</option>
                            <option v-for="teacher in teachers" :key="teacher.id" :value="teacher.id">
                                {{ teacher.name }} ({{ teacher.email }})
                            </option>
                        </select>
                        <p v-if="form.errors.teacher_id" class="mt-2 text-sm text-red-600">
                            {{ form.errors.teacher_id }}
                        </p>
                    </div>

                    <!-- Day of Week -->
                    <div>
                        <label for="day_of_week" class="block text-sm font-medium text-gray-700 required">
                            Day of Week
                        </label>
                        <select id="day_of_week" v-model="form.day_of_week"
                            class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 transition-colors"
                            :class="{ 'border-red-300 focus:border-red-500 focus:ring-red-500': form.errors.day_of_week }">
                            <option value="">Select a day</option>
                            <option v-for="day in daysOfWeek" :key="day.value" :value="day.value">
                                {{ day.label }}
                            </option>
                        </select>
                        <p v-if="form.errors.day_of_week" class="mt-2 text-sm text-red-600">
                            {{ form.errors.day_of_week }}
                        </p>
                    </div>

                    <!-- Time Range -->
                    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                        <!-- Start Time -->
                        <div>
                            <InputLabel for="start_time" value="Start Time" class="required" />
                            <input id="start_time" v-model="form.start_time" type="time"
                                class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 transition-colors"
                                required />
                            <InputError class="mt-2" :message="form.errors.start_time" />
                        </div>

                        <!-- End Time -->
                        <div>
                            <InputLabel for="end_time" value="End Time" class="required" />
                            <input id="end_time" v-model="form.end_time" type="time"
                                class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 transition-colors"
                                required />
                            <InputError class="mt-2" :message="form.errors.end_time" />
                        </div>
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
                                    Class duration: {{ form.start_time }} - {{ form.end_time }}
                                </p>
                            </div>
                        </div>
                    </div>

                    <!-- Status -->
                    <div>
                        <InputLabel for="status" value="Status" class="required" />
                        <select id="status" v-model="form.status"
                            class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 transition-colors">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                        <InputError class="mt-2" :message="form.errors.status" />
                        <p class="mt-2 text-sm text-gray-500">
                            Only active schedules will be available for attendance
                        </p>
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
                            {{ form.processing ? 'Creating...' : 'Create Schedule' }}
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