<script setup>
import SidebarLayout from '@/Layouts/SidebarLayout.vue';
import { Head } from '@inertiajs/vue3';

defineProps({
    message: {
        type: String,
        default: 'Welcome! Your account has limited access.',
    },
});
</script>

<template>

    <Head title="Guest Dashboard" />

    <SidebarLayout>
        <template #header>
            <h2 class="text-2xl font-bold text-gray-800">
                Welcome, Guest
            </h2>
        </template>

        <div class="space-y-6">
            <!-- Welcome Message -->
            <div class="bg-blue-50 border border-blue-200 rounded-lg p-6">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <svg class="h-6 w-6 text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                    <div class="ml-3 flex-1">
                        <h3 class="text-sm font-medium text-blue-800">Guest Access</h3>
                        <div class="mt-2 text-sm text-blue-700">
                            <p>{{ message }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Access Information -->
            <div class="bg-white shadow rounded-lg overflow-hidden">
                <div class="px-6 py-5 border-b border-gray-200">
                    <h3 class="text-lg font-medium text-gray-900">Access Information</h3>
                </div>
                <div class="px-6 py-5">
                    <dl class="space-y-4">
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Current Role</dt>
                            <dd class="mt-1 flex items-center">
                                <span
                                    class="inline-flex items-center rounded-full bg-gray-100 px-3 py-0.5 text-sm font-medium text-gray-800">
                                    Guest
                                </span>
                            </dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Access Level</dt>
                            <dd class="mt-1 text-sm text-gray-900">Limited - View only</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">What you can do</dt>
                            <dd class="mt-1 text-sm text-gray-900">
                                <ul class="list-disc list-inside space-y-1">
                                    <li>View your profile</li>
                                    <li>Update your personal information</li>
                                    <li>Change your password</li>
                                </ul>
                            </dd>
                        </div>
                    </dl>
                </div>
            </div>

            <!-- Contact Admin -->
            <div class="bg-white shadow rounded-lg overflow-hidden">
                <div class="px-6 py-5 border-b border-gray-200">
                    <h3 class="text-lg font-medium text-gray-900">Need Full Access?</h3>
                </div>
                <div class="px-6 py-5">
                    <p class="text-sm text-gray-600 mb-4">
                        If you believe you should have more access privileges, please contact the system administrator.
                    </p>
                    <div class="rounded-md bg-amber-50 p-4">
                        <div class="flex">
                            <div class="flex-shrink-0">
                                <svg class="h-5 w-5 text-amber-400" viewBox="0 0 20 20" fill="currentColor">
                                    <path fill-rule="evenodd"
                                        d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z"
                                        clip-rule="evenodd" />
                                </svg>
                            </div>
                            <div class="ml-3">
                                <h3 class="text-sm font-medium text-amber-800">Contact Information</h3>
                                <div class="mt-2 text-sm text-amber-700">
                                    <p>Please reach out to the administration team to request access upgrades or report
                                        any
                                        issues.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Links -->
            <div class="bg-white shadow rounded-lg overflow-hidden">
                <div class="px-6 py-5 border-b border-gray-200">
                    <h3 class="text-lg font-medium text-gray-900">Quick Links</h3>
                </div>
                <div class="px-6 py-5">
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <a :href="route('profile.edit')"
                            class="flex items-center p-4 bg-gray-50 rounded-lg hover:bg-gray-100 transition-colors">
                            <svg class="h-6 w-6 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                            </svg>
                            <div class="ml-3">
                                <p class="text-sm font-medium text-gray-900">Profile Settings</p>
                                <p class="text-xs text-gray-500">Update your information</p>
                            </div>
                        </a>

                        <div class="flex items-center p-4 bg-gray-50 rounded-lg opacity-50">
                            <svg class="h-6 w-6 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                    d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                            </svg>
                            <div class="ml-3">
                                <p class="text-sm font-medium text-gray-500">Limited Access</p>
                                <p class="text-xs text-gray-400">Contact admin for more</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </SidebarLayout>
</template>