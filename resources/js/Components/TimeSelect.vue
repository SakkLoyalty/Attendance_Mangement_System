<script setup>
import { ref, computed, watch } from 'vue';

const props = defineProps({
    modelValue: {
        type: String,
        default: ''
    },
    error: {
        type: Boolean,
        default: false
    },
    required: {
        type: Boolean,
        default: false
    },
    placeholder: {
        type: String,
        default: 'Select time'
    }
});

const emit = defineEmits(['update:modelValue']);

// Generate hours (00-23)
const hours = computed(() => {
    return Array.from({ length: 24 }, (_, i) => {
        const hour = i.toString().padStart(2, '0');
        return { value: hour, label: hour };
    });
});

// Generate minutes in 5-minute intervals (00, 05, 10, ..., 55)
const minutes = computed(() => {
    return Array.from({ length: 12 }, (_, i) => {
        const minute = (i * 5).toString().padStart(2, '0');
        return { value: minute, label: minute };
    });
});

// Parse the time value into hour and minute
const parseTime = (timeString) => {
    if (!timeString) return { hour: '', minute: '' };
    const [hour, minute] = timeString.split(':');
    // Round minute to nearest 5
    const roundedMinute = Math.round(parseInt(minute || 0) / 5) * 5;
    return {
        hour: hour || '',
        minute: roundedMinute.toString().padStart(2, '0')
    };
};

const selectedHour = ref(parseTime(props.modelValue).hour);
const selectedMinute = ref(parseTime(props.modelValue).minute);

// Watch for external changes
watch(() => props.modelValue, (newValue) => {
    const parsed = parseTime(newValue);
    selectedHour.value = parsed.hour;
    selectedMinute.value = parsed.minute;
});

// Emit combined time whenever hour or minute changes
const updateTime = () => {
    if (selectedHour.value && selectedMinute.value) {
        const timeString = `${selectedHour.value}:${selectedMinute.value}`;
        emit('update:modelValue', timeString);
    } else if (!selectedHour.value && !selectedMinute.value) {
        emit('update:modelValue', '');
    }
};

watch([selectedHour, selectedMinute], updateTime);

// Format for display
const displayTime = computed(() => {
    if (!selectedHour.value || !selectedMinute.value) {
        return props.placeholder;
    }
    const hour = parseInt(selectedHour.value);
    const minute = selectedMinute.value;
    const period = hour >= 12 ? 'PM' : 'AM';
    const displayHour = hour === 0 ? 12 : hour > 12 ? hour - 12 : hour;
    return `${displayHour}:${minute} ${period}`;
});
</script>

<template>
    <div class="grid grid-cols-2 gap-3">
        <!-- Hour Select -->
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">Hour</label>
            <select
                v-model="selectedHour"
                :required="required"
                class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm transition-colors"
                :class="{
                    'border-red-300 focus:border-red-500 focus:ring-red-500': error
                }"
            >
                <option value="">HH</option>
                <option v-for="hour in hours" :key="hour.value" :value="hour.value">
                    {{ hour.label }}
                </option>
            </select>
        </div>

        <!-- Minute Select -->
        <div>
            <label class="block text-xs font-medium text-gray-600 mb-1">Minute</label>
            <select
                v-model="selectedMinute"
                :required="required"
                class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 text-sm transition-colors"
                :class="{
                    'border-red-300 focus:border-red-500 focus:ring-red-500': error
                }"
            >
                <option value="">MM</option>
                <option v-for="minute in minutes" :key="minute.value" :value="minute.value">
                    {{ minute.label }}
                </option>
            </select>
        </div>
    </div>
    
    <!-- Display formatted time -->
    <div v-if="selectedHour && selectedMinute" class="mt-2 text-sm text-gray-600">
        <span class="inline-flex items-center">
            <svg class="mr-1.5 h-4 w-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                    d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            {{ displayTime }}
        </span>
    </div>
</template>