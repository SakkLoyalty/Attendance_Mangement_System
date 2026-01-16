<script setup>
import InputError from '@/Components/InputError.vue';
import InputLabel from '@/Components/InputLabel.vue';
import TextInput from '@/Components/TextInput.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import SidebarLayout from '@/Layouts/SidebarLayout.vue';
import { ref, computed, watch } from 'vue';
import SearchableSelect from '@/Components/SearchableSelect.vue';

const props = defineProps({
  generations: {
    type: Array,
    required: true,
  },
});

const form = useForm({
  generation_id: '',
  year_level: '',
  name: '',
  code: '',
  room: '',
  radius: 50,
  start_date: '',
  end_date: '',
  status: 'upcoming',
  latitude: '11.588006290042003',  // Default GPS - School location
  longitude: '104.93023729383336', // Default GPS - School location
});

const gettingLocation = ref(false);
const locationError = ref('');

// Get selected generation details
const selectedGeneration = computed(() => {
  if (!form.generation_id) return null;
  return props.generations.find(g => g.id == form.generation_id);
});

// Transform generations for SearchableSelect component
const generationOptions = computed(() => {
  return props.generations.map(gen => ({
    value: gen.id,
    label: `${gen.program?.name || 'Unknown Program'} - Gen ${gen.generation_number} (${gen.year})`,
    sublabel: `${gen.program?.major?.name || 'N/A'} • ${gen.name || 'No name'}`
  }));
});

// Year level options (1-10 to support PhD programs)
const yearLevelOptions = computed(() => {
  const maxYears = selectedGeneration.value?.program?.duration || 4;
  const options = [];
  for (let i = 1; i <= Math.max(maxYears, 4); i++) {
    options.push({
      value: i,
      label: `Year ${i}`,
      description: getYearDescription(i)
    });
  }
  return options;
});

const getYearDescription = (year) => {
  const descriptions = {
    1: 'Freshman / First Year',
    2: 'Sophomore / Second Year',
    3: 'Junior / Third Year',
    4: 'Senior / Fourth Year',
    5: 'Fifth Year',
    6: 'Sixth Year',
  };
  return descriptions[year] || `Year ${year}`;
};

// Auto-generate class code suggestion
watch([() => form.generation_id, () => form.year_level], () => {
  if (selectedGeneration.value && form.year_level && !form.code) {
    const programCode = selectedGeneration.value.program?.code || 'CLS';
    const genNum = selectedGeneration.value.generation_number;
    const yearLevel = form.year_level;
    form.code = `${programCode}${yearLevel}-G${genNum}-A1`;
  }
});

const getCurrentLocation = () => {
  if (!navigator.geolocation) {
    locationError.value = 'Geolocation is not supported by your browser';
    return;
  }

  gettingLocation.value = true;
  locationError.value = '';

  navigator.geolocation.getCurrentPosition(
    (position) => {
      form.latitude = position.coords.latitude.toFixed(8);
      form.longitude = position.coords.longitude.toFixed(8);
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

const submit = () => {
  form.post(route('classes.store'), {
    onSuccess: () => {
      form.reset();
    }
  });
};
</script>

<template>

  <Head title="Create Class" />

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
          <h2 class="text-xl font-semibold text-gray-800">Create New Class</h2>
          <p class="text-sm text-gray-500">Set up a new class with location tracking</p>
        </div>
      </div>
    </template>

    <div class="w-full flex justify-center">
      <div class="bg-white shadow-sm rounded-lg w-10/12">
        <!-- Form Header -->
        <div class="px-6 py-4 border-b border-gray-200 bg-gradient-to-r from-indigo-50 to-white">
          <h3 class="text-lg font-medium text-gray-900">Class Information</h3>
          <p class="mt-1 text-sm text-gray-500">
            Fill in the details below to create a new class
          </p>
        </div>

        <!-- Form Body -->
        <form @submit.prevent="submit" class="px-6 py-6 space-y-8">
          <!-- Basic Information Section -->
          <div class="space-y-6">
            <div class="flex items-center space-x-2 text-sm font-medium text-gray-900">
              <svg class="h-5 w-5 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
              </svg>
              <span>Basic Information</span>
            </div>

            <!-- Generation Selection -->
            <div>
              <label class="block text-sm font-medium text-gray-700 mb-2 required">
                Generation
              </label>
              <SearchableSelect v-model="form.generation_id" :options="generationOptions"
                :error="form.errors.generation_id" placeholder="Search or select a generation..." :required="true" />
              <InputError class="mt-2" :message="form.errors.generation_id" />

              <!-- Selected Generation Info -->
              <div v-if="selectedGeneration" class="mt-3 p-3 bg-indigo-50 rounded-lg border border-indigo-200">
                <div class="flex items-start space-x-3">
                  <svg class="h-5 w-5 text-indigo-600 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                  </svg>
                  <div class="flex-1">
                    <p class="text-sm font-medium text-indigo-900">
                      {{ selectedGeneration.program?.name }}
                    </p>
                    <p class="text-xs text-indigo-700 mt-1">
                      {{ selectedGeneration.program?.major?.name }} •
                      Generation {{ selectedGeneration.generation_number }} •
                      Year {{ selectedGeneration.year }}
                    </p>
                  </div>
                </div>
              </div>
            </div>

            <!-- Year Level -->
            <div>
              <InputLabel for="year_level" value="Year Level" class="required" />
              <select id="year_level" v-model="form.year_level"
                class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 transition-colors"
                :class="{ 'border-red-300 focus:border-red-500 focus:ring-red-500': form.errors.year_level }" required>
                <option value="">Select Year Level</option>
                <option v-for="option in yearLevelOptions" :key="option.value" :value="option.value">
                  {{ option.label }} - {{ option.description }}
                </option>
              </select>
              <InputError class="mt-2" :message="form.errors.year_level" />
              <p class="mt-2 text-sm text-gray-500">
                Academic year level (e.g., Year 1 = Freshman, Year 2 = Sophomore)
              </p>
            </div>

            <!-- Class Name -->
            <div>
              <InputLabel for="name" value="Class Name" class="required" />
              <TextInput id="name" v-model="form.name" type="text" class="mt-2 block w-full" required autofocus
                placeholder="e.g., Web Development 101" />
              <InputError class="mt-2" :message="form.errors.name" />
              <p class="mt-2 text-sm text-gray-500">
                Descriptive name for the class
              </p>
            </div>

            <!-- Class Code -->
            <div>
              <InputLabel for="code" value="Class Code" class="required" />
              <TextInput id="code" v-model="form.code" type="text" class="mt-2 block w-full" required
                placeholder="e.g., CS1-G1-A1" />
              <InputError class="mt-2" :message="form.errors.code" />
              <p class="mt-2 text-sm text-gray-500">
                Unique identifier for this class
              </p>
            </div>

            <!-- Room -->
            <div>
              <InputLabel for="room" value="Room Location" />
              <TextInput id="room" v-model="form.room" type="text" class="mt-2 block w-full"
                placeholder="e.g., Building A, Room 301" />
              <InputError class="mt-2" :message="form.errors.room" />
            </div>
          </div>

          <!-- Class Period Section -->
          <div class="border-t border-gray-200 pt-8 space-y-6">
            <div class="flex items-center space-x-2 text-sm font-medium text-gray-900">
              <svg class="h-5 w-5 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                  d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
              </svg>
              <span>Class Schedule</span>
            </div>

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
            <div>
              <InputLabel for="status" value="Status" class="required" />
              <select id="status" v-model="form.status"
                class="mt-2 block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 transition-colors"
                required>
                <option value="upcoming">📅 Upcoming - Not started yet</option>
                <option value="active">✅ Active - Currently running</option>
                <option value="completed">🎓 Completed - Finished</option>
                <option value="cancelled">❌ Cancelled</option>
              </select>
              <InputError class="mt-2" :message="form.errors.status" />
            </div>
          </div>

          <!-- GPS Location Section -->
          <div class="border-t border-gray-200 pt-8 space-y-6">
            <div class="flex items-center justify-between">
              <div class="flex items-center space-x-2 text-sm font-medium text-gray-900">
                <svg class="h-5 w-5 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
                <span>GPS Location</span>
                <span class="text-xs text-gray-500">(Required for attendance)</span>
              </div>
              <button type="button" @click="getCurrentLocation" :disabled="gettingLocation"
                class="inline-flex items-center rounded-md bg-green-600 px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-green-500 focus:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed transition-colors">
                <svg v-if="gettingLocation" class="mr-2 h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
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
                {{ gettingLocation ? 'Getting Location...' : 'Get Current Location' }}
              </button>
            </div>

            <!-- Location Error -->
            <div v-if="locationError" class="rounded-md bg-red-50 p-4 border border-red-200">
              <div class="flex">
                <svg class="h-5 w-5 text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <p class="ml-3 text-sm text-red-800">{{ locationError }}</p>
              </div>
            </div>

            <div class="grid grid-cols-1 gap-6 sm:grid-cols-3">
              <!-- Latitude -->
              <div>
                <InputLabel for="latitude" value="Latitude" class="required" />
                <TextInput id="latitude" v-model="form.latitude" type="number" class="mt-2 block w-full" required
                  placeholder="e.g., 11.588006" step="any" />
                <InputError class="mt-2" :message="form.errors.latitude" />
              </div>

              <!-- Longitude -->
              <div>
                <InputLabel for="longitude" value="Longitude" class="required" />
                <TextInput id="longitude" v-model="form.longitude" type="number" class="mt-2 block w-full" required
                  placeholder="e.g., 104.930237" step="any" />
                <InputError class="mt-2" :message="form.errors.longitude" />
              </div>

              <!-- Radius -->
              <div>
                <InputLabel for="radius" value="Radius (meters)" class="required" />
                <TextInput id="radius" v-model="form.radius" type="number" class="mt-2 block w-full" required min="10"
                  max="500" />
                <InputError class="mt-2" :message="form.errors.radius" />
              </div>
            </div>

            <!-- GPS Info Box -->
            <div v-if="form.latitude && form.longitude" class="rounded-md bg-green-50 p-4 border border-green-200">
              <div class="flex">
                <svg class="h-5 w-5 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
                <div class="ml-3">
                  <p class="text-sm font-medium text-green-800">Location Set</p>
                  <p class="text-sm text-green-700 mt-1">
                    📍 {{ form.latitude }}, {{ form.longitude }} • Radius: {{ form.radius }}m
                  </p>
                  <p class="text-xs text-green-600 mt-1">
                    Students must be within {{ form.radius }} meters to mark attendance
                  </p>
                </div>
              </div>
            </div>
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
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor"
                  d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z">
                </path>
              </svg>
              <svg v-else class="mr-2 h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
              </svg>
              {{ form.processing ? 'Creating Class...' : 'Create Class' }}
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