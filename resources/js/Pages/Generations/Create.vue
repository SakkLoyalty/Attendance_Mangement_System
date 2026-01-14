<script setup>
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import SidebarLayout from '@/Layouts/SidebarLayout.vue';

const props = defineProps({
  programs: {
    type: Array,
    required: true,
  },
});

const form = useForm({
  program_id: '',
  year: new Date().getFullYear(),
  generation_number: 1,
  name: '',
  status: 'active',
});

const submit = () => {
  form.post(route('generations.store'), {
    onSuccess: () => {
      form.reset();
    }
  });
};
</script>

<template>

  <Head title="Create Generation" />

  <SidebarLayout>
    <template #header>
      <div class="flex items-center space-x-4">
        <Link :href="route('generations.index')"
          class="inline-flex items-center text-gray-500 hover:text-gray-700 transition-colors">
          <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
          </svg>
        </Link>
        <div>
          <h2 class="text-xl font-semibold text-gray-800">
            Create New Generation
          </h2>
        </div>
      </div>
    </template>

    <div class="w-full flex justify-center">
      <div class="bg-white shadow-sm rounded-lg w-10/12">
        <!-- Form Header -->
        <div class="px-6 py-4 border-b border-gray-200">
          <h3 class="text-lg font-medium text-gray-900">Generation Information</h3>
          <p class="mt-1 text-sm text-gray-500">
            Create a new academic year cohort for a program
          </p>
        </div>

        <!-- Form Body -->
        <form @submit.prevent="submit" class="px-6 py-6 space-y-6">
          <!-- Program Selection -->
          <div>
            <label for="program_id" class="block text-sm font-medium text-gray-700 required">
              Program
            </label>
            <select id="program_id" v-model="form.program_id"
              class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 transition-colors"
              :class="{ 'border-red-300 focus:border-red-500 focus:ring-red-500': form.errors.program_id }">
              <option value="">Select a program</option>
              <option v-for="program in programs" :key="program.id" :value="program.id">
                {{ program.name }} ({{ program.major?.name }})
              </option>
            </select>
            <p v-if="form.errors.program_id" class="mt-2 text-sm text-red-600">
              {{ form.errors.program_id }}
            </p>
            <p class="mt-2 text-sm text-gray-500">
              Select the academic program for this generation
            </p>
          </div>

          <!-- Year -->
          <div>
            <InputLabel for="year" value="Year" class="required" />
            <TextInput id="year" v-model="form.year" type="number" class="mt-2 block w-full" required min="2020"
              max="2050" placeholder="e.g., 2026" />
            <InputError class="mt-2" :message="form.errors.year" />
            <p class="mt-2 text-sm text-gray-500">
              Academic year for this generation (e.g., 2026)
            </p>
          </div>

          <!-- Generation Number -->
          <div>
            <InputLabel for="generation_number" value="Generation Number" class="required" />
            <TextInput id="generation_number" v-model="form.generation_number" type="number" class="mt-2 block w-full"
              required min="1" placeholder="e.g., 1" />
            <InputError class="mt-2" :message="form.errors.generation_number" />
            <p class="mt-2 text-sm text-gray-500">
              Sequential number for this program (1, 2, 3, ...)
            </p>
          </div>

          <!-- Name (Optional) -->
          <div>
            <InputLabel for="name" value="Name (Optional)" />
            <TextInput id="name" v-model="form.name" type="text" class="mt-2 block w-full"
              placeholder="e.g., Batch 2026, Cohort A" />
            <InputError class="mt-2" :message="form.errors.name" />
            <p class="mt-2 text-sm text-gray-500">
              Optional custom name for this generation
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
              <option value="graduated">Graduated</option>
            </select>
            <p v-if="form.errors.status" class="mt-2 text-sm text-red-600">
              {{ form.errors.status }}
            </p>
            <p class="mt-2 text-sm text-gray-500">
              Current status of this generation
            </p>
          </div>

          <!-- Form Actions -->
          <div class="flex items-center justify-end gap-3 pt-6 border-t border-gray-200">
            <Link :href="route('generations.index')"
              class="inline-flex items-center rounded-md px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 transition-colors">
              Cancel
            </Link>
            <button type="submit" :disabled="form.processing"
              class="inline-flex items-center rounded-md bg-indigo-600 px-4 py-2 text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed transition-colors">
              <svg v-if="form.processing" class="mr-2 h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4">
                </circle>
                <path class="opacity-75" fill="currentColor"
                  d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                </path>
              </svg>
              <svg v-else class="mr-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
              </svg>
              {{ form.processing ? 'Creating...' : 'Create Generation' }}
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