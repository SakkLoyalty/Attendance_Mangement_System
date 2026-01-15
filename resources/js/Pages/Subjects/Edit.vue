<script setup>
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import SidebarLayout from '@/Layouts/SidebarLayout.vue';

const props = defineProps({
    subject: {
        type: Object,
        required: true,
    },
    programs: {
        type: Array,
        required: true,
    },
});

const form = useForm({
    program_id: props.subject.program_id,
    name: props.subject.name,
    code: props.subject.code,
    description: props.subject.description || '',
});

const submit = () => {
    form.put(route('subjects.update', props.subject.id));
};
</script>

<template>
    <Head title="Edit Subject" />

    <SidebarLayout>
        <template #header>
            <div class="flex items-center space-x-4">
                <Link :href="route('subjects.index')"
                    class="inline-flex items-center text-gray-500 hover:text-gray-700 transition-colors">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                    </svg>
                </Link>
                <div>
                    <h2 class="text-xl font-semibold text-gray-800">
                        Edit Subject
                    </h2>
                </div>
            </div>
        </template>

        <div class="w-full flex justify-center">
            <div class="bg-white shadow-sm rounded-lg w-10/12">
                <!-- Subject Info Banner -->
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
                                Editing Subject
                            </h3>
                            <div class="mt-1 text-sm text-indigo-700">
                                <p class="font-semibold">{{ subject.code }} - {{ subject.name }}</p>
                                <p class="text-xs mt-1">Program: {{ subject.program?.name }}</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Form Header -->
                <div class="px-6 py-4 border-b border-gray-200">
                    <h3 class="text-lg font-medium text-gray-900">Subject Details</h3>
                    <p class="mt-1 text-sm text-gray-500">
                        Update the information below to modify this subject
                    </p>
                </div>

                <!-- Form Body -->
                <form @submit.prevent="submit" class="px-6 py-6 space-y-6">
                    <!-- Program Selection -->
                    <div>
                        <InputLabel for="program_id" value="Program" class="required" />
                        <select id="program_id" v-model="form.program_id"
                            class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 transition-colors"
                            :class="{ 'border-red-300 focus:border-red-500 focus:ring-red-500': form.errors.program_id }"
                            required>
                            <option value="">Select a program</option>
                            <option v-for="program in programs" :key="program.id" :value="program.id">
                                {{ program.name }} - {{ program.major?.name }}
                            </option>
                        </select>
                        <InputError class="mt-2" :message="form.errors.program_id" />
                        <p class="mt-2 text-sm text-gray-500">
                            Select which program this subject belongs to
                        </p>
                    </div>

                    <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                        <!-- Subject Code -->
                        <div>
                            <InputLabel for="code" value="Subject Code" class="required" />
                            <TextInput id="code" v-model="form.code" type="text" class="mt-2 block w-full"
                                placeholder="e.g., JAVA101" required maxlength="50" />
                            <InputError class="mt-2" :message="form.errors.code" />
                            <p class="mt-2 text-sm text-gray-500">
                                Unique code for this subject (e.g., JAVA101, DB101)
                            </p>
                        </div>

                        <!-- Subject Name -->
                        <div>
                            <InputLabel for="name" value="Subject Name" class="required" />
                            <TextInput id="name" v-model="form.name" type="text" class="mt-2 block w-full"
                                placeholder="e.g., Java Programming" required maxlength="255" />
                            <InputError class="mt-2" :message="form.errors.name" />
                            <p class="mt-2 text-sm text-gray-500">
                                Full name of the subject
                            </p>
                        </div>
                    </div>

                    <!-- Description -->
                    <div>
                        <InputLabel for="description" value="Description (Optional)" />
                        <textarea id="description" v-model="form.description" rows="4"
                            class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 transition-colors"
                            placeholder="Enter subject description, objectives, or learning outcomes..."></textarea>
                        <InputError class="mt-2" :message="form.errors.description" />
                        <p class="mt-2 text-sm text-gray-500">
                            Brief description of what students will learn
                        </p>
                    </div>

                    <!-- Changes Preview Card -->
                    <div v-if="form.isDirty" class="rounded-md bg-amber-50 p-4 border border-amber-200">
                        <div class="flex">
                            <svg class="h-5 w-5 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                            </svg>
                            <div class="ml-3">
                                <h3 class="text-sm font-medium text-amber-800">
                                    You have unsaved changes
                                </h3>
                                <div class="mt-2 text-sm text-amber-700">
                                    <p>Make sure to save your changes before leaving this page.</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Current Values Display -->
                    <div class="rounded-md bg-gray-50 p-4 border border-gray-200">
                        <h4 class="text-sm font-medium text-gray-900 mb-2">Current Information:</h4>
                        <div class="space-y-2">
                            <div class="flex items-center text-sm">
                                <span class="font-medium text-gray-700 w-20">Code:</span>
                                <span
                                    class="inline-flex items-center rounded-full bg-gray-100 px-2.5 py-0.5 text-xs font-medium text-gray-800">
                                    {{ form.code }}
                                </span>
                            </div>
                            <div class="flex items-center text-sm">
                                <span class="font-medium text-gray-700 w-20">Name:</span>
                                <span class="text-gray-900">{{ form.name }}</span>
                            </div>
                            <div class="flex items-center text-sm">
                                <span class="font-medium text-gray-700 w-20">Program:</span>
                                <span class="text-gray-900">
                                    {{ programs.find(p => p.id == form.program_id)?.name || 'N/A' }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Form Actions -->
                    <div class="flex items-center justify-end gap-3 pt-6 border-t border-gray-200">
                        <Link :href="route('subjects.index')"
                            class="inline-flex items-center rounded-md px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition-colors">
                            Cancel
                        </Link>
                        <button type="submit" :disabled="form.processing"
                            class="inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed transition-colors">
                            <svg v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" fill="none"
                                viewBox="0 0 24 24">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor"
                                    stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor"
                                    d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                                </path>
                            </svg>
                            <svg v-else class="mr-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M5 13l4 4L19 7" />
                            </svg>
                            {{ form.processing ? 'Updating...' : 'Update Subject' }}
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