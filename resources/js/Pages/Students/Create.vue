<script setup>
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import SearchableSelect from '@/Components/SearchableSelect.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import SidebarLayout from '@/Layouts/SidebarLayout.vue';
import { computed } from 'vue';

const props = defineProps({
    generations: {
        type: Array,
        required: true,
    },
});

const form = useForm({
    name: '',
    email: '',
    password: '',
    password_confirmation: '',
    student_id: '',
    generation_id: '',
    phone: '',
    address: '',
    status: 'active',
});

// Transform generations for SearchableSelect component
const generationOptions = computed(() => {
    return props.generations.map(gen => ({
        value: gen.id,
        label: `${gen.program?.name || 'Unknown Program'} - Gen ${gen.generation_number}`,
        sublabel: `Year ${gen.year} • ${gen.name || 'No name'} • ${gen.status}`
    }));
});

const submit = () => {
    form.post(route('students.store'), {
        onSuccess: () => {
            form.reset();
        }
    });
};
</script>

<template>
    <Head title="Create Student" />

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
                        Create New Student
                    </h2>
                </div>
            </div>
        </template>

        <div class="w-full flex justify-center">
            <div class="bg-white shadow-sm rounded-lg w-10/12">
                <!-- Form Header -->
                <div class="px-6 py-4 border-b border-gray-200">
                    <h3 class="text-lg font-medium text-gray-900">Student Information</h3>
                    <p class="mt-1 text-sm text-gray-500">
                        Fill in the details below to create a new student account
                    </p>
                </div>

                <!-- Form Body -->
                <form @submit.prevent="submit" class="px-6 py-6 space-y-6">
                    <!-- Account Information Section -->
                    <div class="border-b border-gray-200 pb-6">
                        <h4 class="text-base font-medium text-gray-900 mb-4">Account Information</h4>

                        <!-- Full Name -->
                        <div class="mb-6">
                            <InputLabel for="name" value="Full Name" class="required" />
                            <TextInput id="name" v-model="form.name" type="text" class="mt-2 block w-full" required
                                autofocus placeholder="e.g., John Doe" />
                            <InputError class="mt-2" :message="form.errors.name" />
                        </div>

                        <!-- Email -->
                        <div class="mb-6">
                            <InputLabel for="email" value="Email Address" class="required" />
                            <TextInput id="email" v-model="form.email" type="email" class="mt-2 block w-full" required
                                placeholder="e.g., john.doe@example.com" />
                            <InputError class="mt-2" :message="form.errors.email" />
                            <p class="mt-2 text-sm text-gray-500">
                                Used for login and notifications
                            </p>
                        </div>

                        <!-- Password Fields -->
                        <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                            <!-- Password -->
                            <div>
                                <InputLabel for="password" value="Password" class="required" />
                                <TextInput id="password" v-model="form.password" type="password"
                                    class="mt-2 block w-full" required placeholder="Min. 8 characters" />
                                <InputError class="mt-2" :message="form.errors.password" />
                            </div>

                            <!-- Confirm Password -->
                            <div>
                                <InputLabel for="password_confirmation" value="Confirm Password" class="required" />
                                <TextInput id="password_confirmation" v-model="form.password_confirmation"
                                    type="password" class="mt-2 block w-full" required
                                    placeholder="Re-enter password" />
                                <InputError class="mt-2" :message="form.errors.password_confirmation" />
                            </div>
                        </div>
                    </div>

                    <!-- Student Information Section -->
                    <div class="border-b border-gray-200 pb-6">
                        <h4 class="text-base font-medium text-gray-900 mb-4">Student Details</h4>

                        <!-- Student ID -->
                        <div class="mb-6">
                            <InputLabel for="student_id" value="Student ID" class="required" />
                            <TextInput id="student_id" v-model="form.student_id" type="text" class="mt-2 block w-full"
                                required placeholder="e.g., STU2024001" />
                            <InputError class="mt-2" :message="form.errors.student_id" />
                            <p class="mt-2 text-sm text-gray-500">
                                Unique identifier for the student
                            </p>
                        </div>

                        <!-- Generation Selection (Searchable) -->
                        <div class="mb-6">
                            <label class="block text-sm font-medium text-gray-700 mb-2 required">
                                Generation
                            </label>
                            <SearchableSelect
                                v-model="form.generation_id"
                                :options="generationOptions"
                                :error="form.errors.generation_id"
                                placeholder="Search or select a generation..."
                                :required="true"
                            />
                            <InputError class="mt-2" :message="form.errors.generation_id" />
                            <p class="mt-2 text-sm text-gray-500">
                                Type to search by program name, year, or generation number
                            </p>
                        </div>
                    </div>

                    <!-- Contact Information Section -->
                    <div class="border-b border-gray-200 pb-6">
                        <h4 class="text-base font-medium text-gray-900 mb-4">Contact Information</h4>

                        <!-- Phone -->
                        <div class="mb-6">
                            <InputLabel for="phone" value="Phone Number (Optional)" />
                            <TextInput id="phone" v-model="form.phone" type="tel" class="mt-2 block w-full"
                                placeholder="e.g., +855 12 345 678" />
                            <InputError class="mt-2" :message="form.errors.phone" />
                        </div>

                        <!-- Address -->
                        <div>
                            <InputLabel for="address" value="Address (Optional)" />
                            <textarea id="address" v-model="form.address" rows="3"
                                class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 transition-colors"
                                placeholder="Full address..."></textarea>
                            <InputError class="mt-2" :message="form.errors.address" />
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
                            Only active students can log in and mark attendance
                        </p>
                    </div>

                    <!-- Form Actions -->
                    <div class="flex items-center justify-end gap-3 pt-6 border-t border-gray-200">
                        <Link :href="route('students.index')"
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
                            {{ form.processing ? 'Creating...' : 'Create Student' }}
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