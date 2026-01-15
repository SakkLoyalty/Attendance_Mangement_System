<script setup>
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import SidebarLayout from '@/Layouts/SidebarLayout.vue';
import { ref } from 'vue';
import { computed } from 'vue';
import SearchableSelect from '@/Components/SearchableSelect.vue';

const props = defineProps({
  classData: {
    type: Object,
    required: true,
  },
  generations: {
    type: Array,
    required: true,
  },
});

const form = useForm({
  generation_id: props.classData.generation_id || '',
  name: props.classData.name,
  code: props.classData.code,
  room: props.classData.room || '',
  start_date: props.classData.start_date ? props.classData.start_date.substring(0, 10) : '',
  end_date: props.classData.end_date ? props.classData.end_date.substring(0, 10) : '',
  status: props.classData.status || 'upcoming',
  latitude: props.classData.latitude || '11.588006290042003',
  longitude: props.classData.longitude || '104.93023729383336',
});

const gettingLocation = ref(false);
const locationError = ref('');

const getCurrentLocation = () => {
  if (!navigator.geolocation) {
    locationError.value = 'Geolocation is not supported by your browser';
    return;
  }

  gettingLocation.value = true;
  locationError.value = '';

  navigator.geolocation.getCurrentPosition(
    (position) => {
      form.latitude = position.coords.latitude.toFixed(6);
      form.longitude = position.coords.longitude.toFixed(6);
      gettingLocation.value = false;
    },
    (error) => {
      gettingLocation.value = false;
      switch (error.code) {
        case error.PERMISSION_DENIED:
          locationError.value = 'Please allow location access to get GPS coordinates';
          break;
        case error.POSITION_UNAVAILABLE:
          locationError.value = 'Location information is unavailable';
          break;
        case error.TIMEOUT:
          locationError.value = 'Location request timed out';
          break;
        default:
          locationError.value = 'An unknown error occurred';
          break;
      }
    },
    {
      enableHighAccuracy: true,
      timeout: 10000,
      maximumAge: 0
    }
  );
};

// Transform generations for SearchableSelect component
const generationOptions = computed(() => {
  return props.generations.map(gen => ({
    value: gen.id,
    label: `${gen.program?.name || 'Unknown Program'} - Gen ${gen.generation_number}`,
    sublabel: `Year ${gen.year} • ${gen.name || 'No name'} • ${gen.status}`
  }));
});

const submit = () => {
  form.put(route('classes.update', props.classData.id));
};
</script>

<template>

  <Head title="Edit Class" />

  <SidebarLayout>
    <template #header>
      <div class="flex items-center space-x-4">
        <Link :href="route('classes.index')"
          class="inline-flex items-center text-gray-500 hover:text-gray-700 transition-colors">
          <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
          </svg>
        </Link>
        <div>
          <h2 class="text-xl font-semibold text-gray-800">
            Edit Class
          </h2>
        </div>
      </div>
    </template>

    <div class="w-full flex justify-center">
      <div class="bg-white shadow-sm rounded-lg w-10/12">
        <!-- Class Info Banner -->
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
                Editing: {{ classData.name }}
              </h3>
              <div class="mt-1 text-sm text-indigo-700">
                <p>Program: {{ classData.program?.name || 'N/A' }}</p>
                <p v-if="classData.room">Room: {{ classData.room }}</p>
              </div>
            </div>
          </div>
        </div>

        <!-- Form Header -->
        <div class="px-6 py-4 border-b border-gray-200">
          <h3 class="text-lg font-medium text-gray-900">Class Information</h3>
          <p class="mt-1 text-sm text-gray-500">
            Update the details below to modify this class
          </p>
        </div>

        <!-- Form Body -->
        <form @submit.prevent="submit" class="px-6 py-6 space-y-6">
          <!-- Generation Selection (Searchable) -->
          <div class="mb-6">
            <label class="block text-sm font-medium text-gray-700 mb-2 required">
              Generation
            </label>
            <SearchableSelect v-model="form.generation_id" :options="generationOptions"
              :error="form.errors.generation_id" placeholder="Search or select a generation..." :required="true" />
            <InputError class="mt-2" :message="form.errors.generation_id" />
            <p class="mt-2 text-sm text-gray-500">
              Select the generation this class is for
            </p>
          </div>

          <!-- Class Name -->
          <div>
            <InputLabel for="name" value="Class Name" class="required" />
            <TextInput id="name" v-model="form.name" type="text" class="mt-2 block w-full" required
              placeholder="e.g., Web Development 101" />
            <InputError class="mt-2" :message="form.errors.name" />
          </div>

          <!-- Class Code -->
          <div>
            <InputLabel for="code" value="Class Code" class="required" />
            <TextInput id="code" v-model="form.code" type="text" class="mt-2 block w-full" required
              placeholder="e.g., WEB101" />
            <InputError class="mt-2" :message="form.errors.code" />
            <p class="mt-2 text-sm text-gray-500">
              Unique identifier for this class
            </p>
          </div>

          <!-- Room -->
          <div>
            <InputLabel for="room" value="Room (Optional)" />
            <TextInput id="room" v-model="form.room" type="text" class="mt-2 block w-full"
              placeholder="e.g., Room A-201" />
            <InputError class="mt-2" :message="form.errors.room" />
            <p class="mt-2 text-sm text-gray-500">
              Specify the classroom or location
            </p>
          </div>

          <!-- Class Period Section -->
          <div class="border-t border-gray-200 pt-6">
            <h4 class="text-sm font-medium text-gray-900 mb-4">Class Period</h4>

            <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
              <!-- Start Date -->
              <div>
                <InputLabel for="start_date" value="Start Date" class="required" />
                <input id="start_date" v-model="form.start_date" type="date"
                  class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 transition-colors"
                  :class="{ 'border-red-300 focus:border-red-500 focus:ring-red-500': form.errors.start_date }"
                  required />
                <InputError class="mt-2" :message="form.errors.start_date" />
              </div>

              <!-- End Date -->
              <div>
                <InputLabel for="end_date" value="End Date" class="required" />
                <input id="end_date" v-model="form.end_date" type="date"
                  class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 transition-colors"
                  :class="{ 'border-red-300 focus:border-red-500 focus:ring-red-500': form.errors.end_date }"
                  required />
                <InputError class="mt-2" :message="form.errors.end_date" />
              </div>
            </div>

            <!-- Status -->
            <div class="mt-6">
              <InputLabel for="status" value="Status" class="required" />
              <select id="status" v-model="form.status"
                class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 transition-colors"
                required>
                <option value="upcoming">Upcoming</option>
                <option value="active">Active</option>
                <option value="completed">Completed</option>
                <option value="cancelled">Cancelled</option>
              </select>
              <InputError class="mt-2" :message="form.errors.status" />
              <p class="mt-2 text-sm text-gray-500">
                Update status manually or let system auto-update based on dates
              </p>
            </div>
          </div>

          <!-- GPS Coordinates Section -->
          <div class="border-t border-gray-200 pt-6">
            <div class="flex items-center justify-between mb-4">
              <div>
                <h4 class="text-sm font-medium text-gray-900">GPS Location</h4>
                <p class="text-sm text-gray-500">Required for attendance tracking</p>
              </div>
              <button type="button" @click="getCurrentLocation" :disabled="gettingLocation"
                class="inline-flex items-center rounded-md bg-green-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-green-500 focus:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed transition-colors">
                <svg v-if="gettingLocation" class="mr-2 h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4">
                  </circle>
                  <path class="opacity-75" fill="currentColor"
                    d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                  </path>
                </svg>
                <svg v-else class="mr-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
                {{ gettingLocation ? 'Getting Location...' : 'Update Location' }}
              </button>
            </div>

            <!-- Location Error -->
            <div v-if="locationError" class="mb-4 rounded-md bg-red-50 p-4">
              <div class="flex">
                <svg class="h-5 w-5 text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <div class="ml-3">
                  <p class="text-sm text-red-800">{{ locationError }}</p>
                </div>
              </div>
            </div>

            <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
              <!-- Latitude -->
              <div>
                <InputLabel for="latitude" value="Latitude" class="required" />
                <TextInput id="latitude" v-model="form.latitude" type="text" class="mt-2 block w-full" required
                  placeholder="e.g., 11.562108" step="any" />
                <InputError class="mt-2" :message="form.errors.latitude" />
              </div>

              <!-- Longitude -->
              <div>
                <InputLabel for="longitude" value="Longitude" class="required" />
                <TextInput id="longitude" v-model="form.longitude" type="text" class="mt-2 block w-full" required
                  placeholder="e.g., 104.888535" step="any" />
                <InputError class="mt-2" :message="form.errors.longitude" />
              </div>
            </div>

            <!-- GPS Info Box -->
            <div v-if="form.latitude && form.longitude" class="mt-4 rounded-md bg-green-50 p-4">
              <div class="flex">
                <svg class="h-5 w-5 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <div class="ml-3">
                  <p class="text-sm text-green-800">
                    GPS coordinates set: {{ form.latitude }}, {{ form.longitude }}
                  </p>
                </div>
              </div>
            </div>

            <p class="mt-2 text-sm text-gray-500">
              Students must be within the specified radius to mark attendance
            </p>
          </div>

          <!-- Form Actions -->
          <div class="flex items-center justify-end gap-3 pt-6 border-t border-gray-200">
            <Link :href="route('classes.index')"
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
              {{ form.processing ? 'Updating...' : 'Update Class' }}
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