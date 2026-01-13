<script setup>
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import SidebarLayout from '@/Layouts/SidebarLayout.vue';

const props = defineProps({
    major: Object
});

const form = useForm({
    name: props.major.name,
    description: props.major.description || '',
});

const submit = () => {
    form.put(route('majors.update', props.major.id));
};
</script>

<template>

    <Head title="Edit Major" />

    <SidebarLayout>
        <template #header>
            <div class="flex items-center space-x-4">
                <Link :href="route('majors.index')"
                    class="inline-flex items-center text-gray-500 hover:text-gray-700 transition-colors">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                    </svg>
                </Link>
                <div>
                    <h2 class="text-xl font-semibold text-gray-800">
                        Edit Major
                    </h2>
                </div>
            </div>
        </template>

        <div class="w-full flex justify-center">
            <div class="bg-white shadow-sm rounded-lg w-10/12">
                <!-- Major Info Banner -->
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
                                Editing: {{ major.name }}
                            </h3>
                            <div class="mt-1 text-sm text-indigo-700">
                                <p>This major has {{ major.programs?.length || 0 }} associated program(s)</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Form Header -->
                <div class="px-6 py-4 border-b border-gray-200">
                    <h3 class="text-lg font-medium text-gray-900">Major Information</h3>
                    <p class="mt-1 text-sm text-gray-500">
                        Update the details below to modify this major
                    </p>
                </div>

                <!-- Form Body -->
                <form @submit.prevent="submit" class="px-6 py-6 space-y-6">
                    <!-- Name Field -->
                    <div>
                        <InputLabel for="name" value="Major Name" class="required" />
                        <TextInput id="name" v-model="form.name" type="text" class="mt-2 block w-full" required
                            autofocus placeholder="e.g., Computer Science" />
                        <InputError class="mt-2" :message="form.errors.name" />
                    </div>

                    <!-- Description Field -->
                    <div>
                        <InputLabel for="description" value="Description (Optional)" />
                        <textarea id="description" v-model="form.description"
                            class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 transition-colors"
                            rows="6" placeholder="Enter a brief description of the major..."></textarea>
                        <InputError class="mt-2" :message="form.errors.description" />
                        <p class="mt-2 text-sm text-gray-500">
                            Provide additional details about this major (optional)
                        </p>
                    </div>

                    <!-- Form Actions -->
                    <div class="flex items-center justify-end gap-3 pt-6 border-t border-gray-200">
                        <Link :href="route('majors.index')"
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
                            {{ form.processing ? 'Updating...' : 'Update Major' }}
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