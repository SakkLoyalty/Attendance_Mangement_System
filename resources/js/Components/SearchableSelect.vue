<script setup>
import { ref, computed, watch, onMounted, onUnmounted } from 'vue';

const props = defineProps({
    modelValue: {
        type: [String, Number],
        default: ''
    },
    options: {
        type: Array,
        required: true,
        // Expected format: [{ value: 1, label: 'Option 1', sublabel: 'Additional info' }]
    },
    placeholder: {
        type: String,
        default: 'Select or search...'
    },
    error: {
        type: String,
        default: ''
    },
    required: {
        type: Boolean,
        default: false
    }
});

const emit = defineEmits(['update:modelValue']);

const searchQuery = ref('');
const isOpen = ref(false);
const selectedOption = ref(null);
const dropdownRef = ref(null);
const inputRef = ref(null);

// Filter options based on search query
const filteredOptions = computed(() => {
    if (!searchQuery.value) {
        return props.options;
    }
    
    const query = searchQuery.value.toLowerCase();
    return props.options.filter(option => 
        option.label.toLowerCase().includes(query) ||
        (option.sublabel && option.sublabel.toLowerCase().includes(query))
    );
});

// Get display text for selected option
const displayText = computed(() => {
    if (selectedOption.value) {
        return selectedOption.value.label;
    }
    return '';
});

// Watch for external value changes (e.g., form reset)
watch(() => props.modelValue, (newValue) => {
    if (newValue) {
        selectedOption.value = props.options.find(opt => opt.value === newValue) || null;
    } else {
        selectedOption.value = null;
    }
}, { immediate: true });

// Handle option selection
const selectOption = (option) => {
    selectedOption.value = option;
    emit('update:modelValue', option.value);
    searchQuery.value = '';
    isOpen.value = false;
};

// Clear selection
const clearSelection = () => {
    selectedOption.value = null;
    emit('update:modelValue', '');
    searchQuery.value = '';
    inputRef.value?.focus();
};

// Handle input focus
const handleFocus = () => {
    isOpen.value = true;
};

// Handle click outside
const handleClickOutside = (event) => {
    if (dropdownRef.value && !dropdownRef.value.contains(event.target)) {
        isOpen.value = false;
        searchQuery.value = '';
    }
};

onMounted(() => {
    document.addEventListener('click', handleClickOutside);
});

onUnmounted(() => {
    document.removeEventListener('click', handleClickOutside);
});
</script>

<template>
    <div ref="dropdownRef" class="relative">
        <!-- Display selected value or search input -->
        <div class="relative">
            <div v-if="selectedOption && !isOpen" 
                class="flex items-center justify-between w-full rounded-md border border-gray-300 bg-white px-3 py-2 shadow-sm cursor-pointer hover:border-gray-400 transition-colors"
                :class="{ 'border-red-300': error }"
                @click="isOpen = true">
                <div class="flex-1 min-w-0">
                    <div class="text-sm font-medium text-gray-900 truncate">
                        {{ selectedOption.label }}
                    </div>
                    <div v-if="selectedOption.sublabel" class="text-xs text-gray-500 truncate">
                        {{ selectedOption.sublabel }}
                    </div>
                </div>
                <button 
                    type="button"
                    @click.stop="clearSelection"
                    class="ml-2 flex-shrink-0 text-gray-400 hover:text-gray-600 transition-colors">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div v-else class="relative">
                <input
                    ref="inputRef"
                    v-model="searchQuery"
                    type="text"
                    :placeholder="placeholder"
                    :required="required && !selectedOption"
                    class="block w-full rounded-md border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500 pr-10 transition-colors"
                    :class="{ 'border-red-300 focus:border-red-500 focus:ring-red-500': error }"
                    @focus="handleFocus"
                    autocomplete="off"
                />
                <div class="absolute inset-y-0 right-0 flex items-center pr-3 pointer-events-none">
                    <svg class="h-5 w-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                    </svg>
                </div>
            </div>
        </div>

        <!-- Dropdown options -->
        <div v-show="isOpen" 
            class="absolute z-10 mt-1 w-full bg-white shadow-lg max-h-60 rounded-md py-1 text-base ring-1 ring-black ring-opacity-5 overflow-auto focus:outline-none sm:text-sm">
            
            <div v-if="filteredOptions.length === 0" class="px-3 py-2 text-sm text-gray-500 text-center">
                No results found
            </div>

            <div
                v-for="option in filteredOptions"
                :key="option.value"
                class="cursor-pointer select-none relative py-2 px-3 hover:bg-indigo-50 transition-colors"
                :class="{ 'bg-indigo-100': selectedOption?.value === option.value }"
                @click="selectOption(option)">
                <div class="flex items-center">
                    <div class="flex-1 min-w-0">
                        <div class="text-sm font-medium text-gray-900 truncate">
                            {{ option.label }}
                        </div>
                        <div v-if="option.sublabel" class="text-xs text-gray-500 truncate">
                            {{ option.sublabel }}
                        </div>
                    </div>
                    <svg v-if="selectedOption?.value === option.value" 
                        class="h-5 w-5 text-indigo-600 flex-shrink-0 ml-2" 
                        fill="currentColor" 
                        viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
                    </svg>
                </div>
            </div>
        </div>
    </div>
</template>