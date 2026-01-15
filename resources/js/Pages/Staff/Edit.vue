<script setup>
import SidebarLayout from '@/Layouts/SidebarLayout.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';

const props = defineProps({
  staff: Object
});

const form = useForm({
  name: props.staff.name,
  email: props.staff.email,
  password: '',
  password_confirmation: '',
});

const submit = () => {
  form.put(route('staff.update', props.staff.id), {
    preserveScroll: true,
  });
};
</script>

<template>

  <Head title="Edit Staff Member" />

  <SidebarLayout>
    <template #header>
      <div class="flex items-center justify-between">
        <h2 class="text-xl font-semibold text-gray-800">
          Edit Staff Member
        </h2>
        <Link :href="route('staff.index')" class="inline-flex items-center text-sm text-gray-600 hover:text-gray-900">
          <svg class="mr-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18" />
          </svg>
          Back to Staff List
        </Link>
      </div>
    </template>

    <div class="max-w-2xl">
      <div class="bg-white shadow-sm rounded-lg">
        <form @submit.prevent="submit" class="p-6 space-y-6">
          <!-- Name -->
          <div>
            <InputLabel for="name" value="Full Name" />
            <TextInput id="name" v-model="form.name" type="text" class="mt-1 block w-full" required autofocus />
            <InputError class="mt-2" :message="form.errors.name" />
          </div>

          <!-- Email -->
          <div>
            <InputLabel for="email" value="Email Address" />
            <TextInput id="email" v-model="form.email" type="email" class="mt-1 block w-full" required />
            <InputError class="mt-2" :message="form.errors.email" />
          </div>

          <div class="border-t border-gray-200 pt-6">
            <h3 class="text-sm font-medium text-gray-900 mb-4">Change Password (Optional)</h3>
            <p class="text-sm text-gray-500 mb-4">Leave blank to keep current password.</p>

            <!-- Password -->
            <div class="mb-4">
              <InputLabel for="password" value="New Password" />
              <TextInput id="password" v-model="form.password" type="password" class="mt-1 block w-full" />
              <InputError class="mt-2" :message="form.errors.password" />
            </div>

            <!-- Confirm Password -->
            <div>
              <InputLabel for="password_confirmation" value="Confirm New Password" />
              <TextInput id="password_confirmation" v-model="form.password_confirmation" type="password"
                class="mt-1 block w-full" />
              <InputError class="mt-2" :message="form.errors.password_confirmation" />
            </div>
          </div>

          <!-- Submit Button -->
          <div class="flex items-center justify-end space-x-3 pt-4">
            <Link :href="route('staff.index')"
              class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 disabled:opacity-25 transition ease-in-out duration-150">
              Cancel
            </Link>
            <button type="submit" :disabled="form.processing"
              class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 focus:bg-indigo-700 active:bg-indigo-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition ease-in-out duration-150">
              <svg v-if="form.processing" class="animate-spin -ml-1 mr-3 h-4 w-4 text-white"
                xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor"
                  d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                </path>
              </svg>
              Update Staff Member
            </button>
          </div>
        </form>
      </div>
    </div>
  </SidebarLayout>
</template>