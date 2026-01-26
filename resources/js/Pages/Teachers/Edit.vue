<script setup>
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import SidebarLayout from '@/Layouts/SidebarLayout.vue';
import { ref } from 'vue';

const props = defineProps({
    teacher: {
        type: Object,
        required: true,
    },
});

const form = useForm({
    name: props.teacher.name,
    email: props.teacher.email,
    password: '',
    password_confirmation: '',
    phone: props.teacher.phone || '',
    address: props.teacher.address || '',
    bio: props.teacher.bio || '',
    status: props.teacher.status,
});

const showPassword = ref(false);
const showPasswordConfirmation = ref(false);

const submit = () => {
    form.put(route('teachers.update', props.teacher.id));
};
</script>

<template>
    <Head title="Edit Teacher" />

    <SidebarLayout>
        <template #header>
            <div class="flex items-center space-x-4">
                <Link :href="route('teachers.index')"
                    class="inline-flex items-center text-gray-500 hover:text-gray-700 transition-colors">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                    </svg>
                </Link>
                <div>
                    <h2 class="text-xl font-semibold text-gray-800">
                        Edit Teacher
                    </h2>
                </div>
            </div>
        </template>

        <div class="w-full flex justify-center">
            <div class="bg-white shadow-sm rounded-lg w-10/12">
                <!-- Teacher Info Banner -->
                <div class="px-6 py-4 bg-indigo-50 border-b border-indigo-200">
                    <div class="flex items-start">
                        <div class="flex-shrink-0">
                            <div class="h-10 w-10 rounded-full bg-indigo-600 flex items-center justify-center">
                                <span class="text-white font-semibold">
                                    {{ teacher.name.charAt(0).toUpperCase() }}
                                </span>
                            </div>
                        </div>
                        <div class="ml-3 flex-1">
                            <h3 class="text-sm font-medium text-indigo-800">
                                Editing: {{ teacher.name }}
                            </h3>
                            <div class="mt-1 text-sm text-indigo-700">
                                <p>{{ teacher.email }}</p>
                            </div>
                        </div>
                        <span v-if="teacher.status === 'active'"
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
                    <h3 class="text-lg font-medium text-gray-900">Teacher Information</h3>
                    <p class="mt-1 text-sm text-gray-500">
                        Update the details below to modify this teacher account
                    </p>
                </div>

                <!-- Form Body -->
                <form @submit.prevent="submit" class="px-6 py-6 space-y-6">
                    <!-- Personal Information Section -->
                    <div class="space-y-6">
                        <div class="border-b border-gray-200 pb-4">
                            <h4 class="text-base font-medium text-gray-900">Personal Information</h4>
                            <p class="mt-1 text-sm text-gray-500">Basic details about the teacher</p>
                        </div>

                        <!-- Name -->
                        <div>
                            <InputLabel for="name" value="Full Name" class="required" />
                            <TextInput id="name" v-model="form.name" type="text" class="mt-2 block w-full" required
                                placeholder="e.g., John Smith" />
                            <InputError class="mt-2" :message="form.errors.name" />
                        </div>

                        <!-- Email -->
                        <div>
                            <InputLabel for="email" value="Email Address" class="required" />
                            <TextInput id="email" v-model="form.email" type="email" class="mt-2 block w-full" required
                                placeholder="e.g., john.smith@example.com" />
                            <p class="mt-1 text-sm text-gray-500">This email is used for login</p>
                            <InputError class="mt-2" :message="form.errors.email" />
                        </div>

                        <!-- Phone -->
                        <div>
                            <InputLabel for="phone" value="Phone Number (Optional)" />
                            <TextInput id="phone" v-model="form.phone" type="text" class="mt-2 block w-full"
                                placeholder="e.g., +1234567890" />
                            <InputError class="mt-2" :message="form.errors.phone" />
                        </div>

                        <!-- Address -->
                        <div>
                            <InputLabel for="address" value="Address (Optional)" />
                            <textarea id="address" v-model="form.address"
                                class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 transition-colors"
                                rows="3" placeholder="Enter teacher's address..."></textarea>
                            <InputError class="mt-2" :message="form.errors.address" />
                        </div>

                        <!-- Bio -->
                        <div>
                            <InputLabel for="bio" value="Bio (Optional)" />
                            <textarea id="bio" v-model="form.bio"
                                class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 transition-colors"
                                rows="4" placeholder="Brief description about the teacher..."></textarea>
                            <InputError class="mt-2" :message="form.errors.bio" />
                        </div>
                    </div>

                    <!-- Account Security Section -->
                    <div class="space-y-6 pt-6">
                        <div class="border-b border-gray-200 pb-4">
                            <h4 class="text-base font-medium text-gray-900">Account Security</h4>
                            <p class="mt-1 text-sm text-gray-500">Update password or account status</p>
                        </div>

                        <!-- Password Notice -->
                        <div class="rounded-md bg-yellow-50 p-4">
                            <div class="flex">
                                <div class="flex-shrink-0">
                                    <svg class="h-5 w-5 text-yellow-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                                    </svg>
                                </div>
                                <div class="ml-3">
                                    <h3 class="text-sm font-medium text-yellow-800">Password Change</h3>
                                    <div class="mt-2 text-sm text-yellow-700">
                                        <p>Leave password fields empty if you don't want to change the password.</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- New Password -->
                        <div>
                            <InputLabel for="password" value="New Password (Optional)" />
                            <div class="relative mt-2">
                                <TextInput 
                                    id="password" 
                                    v-model="form.password" 
                                    :type="showPassword ? 'text' : 'password'" 
                                    class="block w-full pr-10"
                                    placeholder="Enter new password (min. 8 characters)" 
                                    autocomplete="new-password"
                                />
                                <button
                                    type="button"
                                    @click="showPassword = !showPassword"
                                    class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600"
                                >
                                    <svg v-if="showPassword" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                                    </svg>
                                    <svg v-else class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                    </svg>
                                </button>
                            </div>
                            <p class="mt-1 text-sm text-gray-500">Leave empty to keep current password</p>
                            <InputError class="mt-2" :message="form.errors.password" />
                        </div>

                        <!-- Confirm New Password -->
                        <div>
                            <InputLabel for="password_confirmation" value="Confirm New Password" />
                            <div class="relative mt-2">
                                <TextInput 
                                    id="password_confirmation" 
                                    v-model="form.password_confirmation" 
                                    :type="showPasswordConfirmation ? 'text' : 'password'" 
                                    class="block w-full pr-10"
                                    placeholder="Re-enter new password"
                                    autocomplete="new-password"
                                />
                                <button
                                    type="button"
                                    @click="showPasswordConfirmation = !showPasswordConfirmation"
                                    class="absolute inset-y-0 right-0 pr-3 flex items-center text-gray-400 hover:text-gray-600"
                                >
                                    <svg v-if="showPasswordConfirmation" class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                                    </svg>
                                    <svg v-else class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                    </svg>
                                </button>
                            </div>
                            <InputError class="mt-2" :message="form.errors.password_confirmation" />
                        </div>

                        <!-- Status -->
                        <div>
                            <InputLabel for="status" value="Account Status" class="required" />
                            <select 
                                id="status" 
                                v-model="form.status"
                                class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 transition-colors"
                            >
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                            <p class="mt-1 text-sm text-gray-500">Inactive accounts cannot log in</p>
                            <InputError class="mt-2" :message="form.errors.status" />
                        </div>
                    </div>

                    <!-- Form Actions -->
                    <div class="flex items-center justify-end gap-3 pt-6 border-t border-gray-200">
                        <Link :href="route('teachers.index')"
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
                                    d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                            </svg>
                            <svg v-else class="mr-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M5 13l4 4L19 7" />
                            </svg>
                            {{ form.processing ? 'Updating...' : 'Update Teacher' }}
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