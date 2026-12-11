<script setup>
import { ref, computed, onMounted } from 'vue';
import { useRouter } from 'vue-router';
import CustomDropdown from '@/components/Shared/CustomDropdown.vue';
import ChargerService from '@/services/ChargerService';
import MaintenanceService from '@/services/MaintenanceService';

const router = useRouter();

// Computed classes for styling
const inputClasses = computed(() => {
    return 'mt-1 block w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm';
});

const textareaClasses = computed(() => {
    return 'mt-1 block w-full rounded-md border-gray-300 py-3 px-4 shadow-sm focus:border-green-500 focus:outline-none focus:ring-2 focus:ring-green-600 sm:text-sm resize-none';
});

// Form data
const formData = ref({
    chargerId: null,
    maintenanceType: '',
    startDate: '',
    endDate: '',
    startTime: '',
    endTime: '',
    performedBy: '',
    notes: '',
    cost: 0,
    status: 'scheduled',
    attachments: []
});

// Chargers list for dropdown
const chargers = ref([]);
const loadingChargers = ref(false);

// Validation errors
const errors = ref({});
const isSubmitting = ref(false);

// Character count for notes
const notesCharCount = ref(0);
const maxNotesLength = 500;



// Handle notes input
const handleNotesChange = (event) => {
    const value = event.target.value;
    notesCharCount.value = value.length;
    formData.value.notes = value;
};

// File validation constants
const ALLOWED_FILE_TYPES = ['application/pdf', 'image/jpeg', 'image/jpg', 'image/png', 
                             'application/msword', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'];
const ALLOWED_FILE_EXTENSIONS = ['.pdf', '.jpg', '.jpeg', '.png', '.doc', '.docx'];
const MAX_FILE_SIZE = 10 * 1024 * 1024; // 10MB in bytes

// Validate file
const validateFile = (file) => {
    const fileExtension = '.' + file.name.split('.').pop().toLowerCase();
    
    // Check file type
    if (!ALLOWED_FILE_TYPES.includes(file.type) && !ALLOWED_FILE_EXTENSIONS.includes(fileExtension)) {
        return `File type not allowed. Allowed types: PDF, JPG, PNG, DOC, DOCX`;
    }
    
    // Check file size
    if (file.size > MAX_FILE_SIZE) {
        return `File size exceeds 10MB limit`;
    }
    
    return null;
};

// Handle file upload
const handleFileUpload = (event) => {
    const files = Array.from(event.target.files);
    const validFiles = [];
    const fileErrors = [];
    
    files.forEach(file => {
        const error = validateFile(file);
        if (error) {
            fileErrors.push(`${file.name}: ${error}`);
        } else {
            validFiles.push(file);
        }
    });
    
    if (fileErrors.length > 0) {
        errors.value.attachments = fileErrors.join('; ');
    } else {
        errors.value.attachments = null;
    }
    
    formData.value.attachments = [...formData.value.attachments, ...validFiles];
    
    // Reset input
    event.target.value = '';
};

// Handle drag and drop
const handleDrop = (event) => {
    event.preventDefault();
    const files = Array.from(event.dataTransfer.files);
    const validFiles = [];
    const fileErrors = [];
    
    files.forEach(file => {
        const error = validateFile(file);
        if (error) {
            fileErrors.push(`${file.name}: ${error}`);
        } else {
            validFiles.push(file);
        }
    });
    
    if (fileErrors.length > 0) {
        errors.value.attachments = fileErrors.join('; ');
    } else {
        errors.value.attachments = null;
    }
    
    formData.value.attachments = [...formData.value.attachments, ...validFiles];
};

const handleDragOver = (event) => {
    event.preventDefault();
};

// Remove attachment
const removeAttachment = (index) => {
    formData.value.attachments.splice(index, 1);
    if (formData.value.attachments.length === 0) {
        errors.value.attachments = null;
    }
};



// Handle discard
const handleDiscard = () => {
    if (confirm('Are you sure you want to discard changes?')) {
        router.go(-1);
    }
};

// Success/error messages
const successMessage = ref('');
const errorMessage = ref('');

// Handle save
const handleSave = async () => {
    // Clear previous messages
    successMessage.value = '';
    errorMessage.value = '';
    
    // Validate form
    if (!validateForm()) {
        errorMessage.value = 'Please fix the validation errors before submitting';
        return;
    }
    
    isSubmitting.value = true;
    
    try {
        // Prepare data for API
        const maintenanceData = {
            chargerId: formData.value.chargerId,
            performedBy: formData.value.performedBy,
            maintenanceType: formData.value.maintenanceType,
            notes: formData.value.notes,
            cost: formData.value.cost,
            status: formData.value.status,
            startDate: formData.value.startDate,
            endDate: formData.value.endDate,
            startTime: formData.value.startTime,
            endTime: formData.value.endTime,
            attachments: formData.value.attachments
        };
        
        // Call API
        const response = await MaintenanceService.createMaintenance(maintenanceData);
        
        if (response.success) {
            successMessage.value = 'Maintenance log saved successfully!';
            
            // Redirect after 2 seconds
            setTimeout(() => {
                router.go(-1); // Go back to previous page
            }, 2000);
        } else {
            errorMessage.value = response.message || 'Failed to save maintenance log';
        }
    } catch (error) {
        console.error('Error saving maintenance log:', error);
        
        // Handle specific error types
        if (error.response?.status === 422) {
            // Validation errors from backend
            const backendErrors = error.response.data.errors || {};
            
            // Map backend field names to frontend field names
            Object.keys(backendErrors).forEach(key => {
                const frontendKey = key === 'charger_id' ? 'chargerId' :
                                   key === 'repair_type' ? 'maintenanceType' :
                                   key === 'description' ? 'notes' :
                                   key === 'start_date' ? 'startDate' :
                                   key === 'end_date' ? 'endDate' :
                                   key === 'start_time' ? 'startTime' :
                                   key === 'end_time' ? 'endTime' : key;
                
                errors.value[frontendKey] = Array.isArray(backendErrors[key]) 
                    ? backendErrors[key][0] 
                    : backendErrors[key];
            });
            
            errorMessage.value = error.response.data.message || 'Validation errors occurred';
        } else if (error.response?.status === 409) {
            // Scheduling conflict
            errorMessage.value = error.response.data.message || 'Scheduling conflict detected';
        } else if (error.response?.data?.message) {
            errorMessage.value = error.response.data.message;
        } else {
            errorMessage.value = 'An error occurred while saving the maintenance log';
        }
    } finally {
        isSubmitting.value = false;
    }
};

const maintenanceTypeOptions = [
    { value: 'preventive', label: 'Preventive Maintenance' },
    { value: 'corrective', label: 'Corrective Maintenance' },
    { value: 'emergency', label: 'Emergency Maintenance' },
    { value: 'inspection', label: 'Inspection' }
];

const statusOptions = [
    { value: 'scheduled', label: 'Scheduled' },
    { value: 'in-progress', label: 'In Progress' },
    { value: 'completed', label: 'Completed' },
    { value: 'overdue', label: 'Overdue' }
];

// Fetch chargers on mount
const fetchChargers = async () => {
    loadingChargers.value = true;
    try {
        // For maintenance, we need all chargers (not just unattached)
        const response = await ChargerService.getAllChargers();
        
        if (response.success && response.data) {
            chargers.value = response.data.map(charger => {
                return {
                    value: charger.id,
                    label: `${charger.chargePointId || 'Charger #' + charger.id} - ${charger.type} (${charger.powerRating}kW)${charger.stationName ? ' at ' + charger.stationName : ''}`
                };
            });
        }
    } catch (error) {
        console.error('Error fetching chargers:', error);
        errorMessage.value = 'Failed to load chargers. Please refresh the page.';
    } finally {
        loadingChargers.value = false;
    }
};

// Validate form
const validateForm = () => {
    errors.value = {};
    
    // Required fields
    if (!formData.value.chargerId) {
        errors.value.chargerId = 'Charger is required';
    }
    
    if (!formData.value.cost || formData.value.cost < 0) {
        errors.value.cost = 'Cost is required and must be a positive number';
    }
    
    if (!formData.value.status) {
        errors.value.status = 'Status is required';
    }
    
    // Date/time validation
    const today = new Date();
    today.setHours(0, 0, 0, 0);
    
    if (formData.value.startDate) {
        const startDate = new Date(formData.value.startDate);
        startDate.setHours(0, 0, 0, 0);
        
        if (startDate < today) {
            errors.value.startDate = 'Start date cannot be in the past';
        }
    }
    
    if (formData.value.startDate && formData.value.endDate) {
        const startDate = new Date(formData.value.startDate);
        const endDate = new Date(formData.value.endDate);
        
        if (endDate < startDate) {
            errors.value.endDate = 'End date must be greater than or equal to start date';
        }
    }
    
    // Time validation (when both times are provided and dates are the same)
    if (formData.value.startTime && formData.value.endTime) {
        if (formData.value.startDate === formData.value.endDate) {
            const startTime = formData.value.startTime;
            const endTime = formData.value.endTime;
            
            if (endTime < startTime) {
                errors.value.endTime = 'End time must be greater than or equal to start time when on the same date';
            }
        }
    }
    
    return Object.keys(errors.value).length === 0;
};

onMounted(() => {
    fetchChargers();
});
</script>

<template>
    <div class="min-h-screen bg-gray-50">
        <!-- Header -->
        <header class="flex justify-between items-center mb-8 border-b border-gray-300 pb-5">
            <h1 class="text-3xl font-bold text-gray-900">
                Log Maintenance
            </h1>
            <div>
                <button @click="handleDiscard"
                    class="flex items-center justify-center px-4 py-2 rounded-md border border-transparent bg-red-500 text-sm font-medium text-white shadow-sm hover:bg-red-600 focus:outline-none">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                        stroke="currentColor" class="h-4 w-4 mr-2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" />
                    </svg>
                    Discard
                </button>
            </div>
        </header>
        
        <!-- Main Content -->
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
            <div class="bg-white rounded-lg shadow-sm border border-gray-200">
                <!-- Form Content -->
                <div class="px-6 py-6 space-y-6">
                    <!-- Success Message -->
                    <div v-if="successMessage" class="rounded-md bg-green-50 p-4 border border-green-200">
                        <div class="flex">
                            <div class="flex-shrink-0">
                                <svg class="h-5 w-5 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                </svg>
                            </div>
                            <div class="ml-3">
                                <p class="text-sm font-medium text-green-800">{{ successMessage }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Error Message -->
                    <div v-if="errorMessage" class="rounded-md bg-red-50 p-4 border border-red-200">
                        <div class="flex">
                            <div class="flex-shrink-0">
                                <svg class="h-5 w-5 text-red-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                </svg>
                            </div>
                            <div class="ml-3">
                                <p class="text-sm font-medium text-red-800">{{ errorMessage }}</p>
                            </div>
                        </div>
                    </div>

                    <!-- Charger Selection -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Charger <span class="text-red-500">*</span>
                        </label>
                        <CustomDropdown
                            v-model="formData.chargerId"
                            :options="chargers"
                            placeholder="Select a charger"
                            :disabled="loadingChargers"
                            size="md"
                        />
                        <p v-if="errors.chargerId" class="mt-1 text-sm text-red-600">{{ errors.chargerId }}</p>
                    </div>

                    <!-- Maintenance Type -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Maintenance Type
                        </label>
                        <CustomDropdown
                            v-model="formData.maintenanceType"
                            :options="maintenanceTypeOptions"
                            placeholder="Choose one"
                            :disabled="false"
                            size="md"
                        />
                    </div>

                    <!-- Status -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Status <span class="text-red-500">*</span>
                        </label>
                        <CustomDropdown
                            v-model="formData.status"
                            :options="statusOptions"
                            placeholder="Choose status"
                            :disabled="false"
                            size="md"
                        />
                        <p v-if="errors.status" class="mt-1 text-sm text-red-600">{{ errors.status }}</p>
                    </div>

                    <!-- Date and Time Range -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- Start Date -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Maintenance Start Date
                            </label>
                            <input v-model="formData.startDate" type="date"
                                :class="inputClasses"
                                placeholder="Enter start date" />
                            <p v-if="errors.startDate" class="mt-1 text-sm text-red-600">{{ errors.startDate }}</p>
                        </div>

                        <!-- End Date -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Maintenance End Date
                            </label>
                            <input v-model="formData.endDate" type="date"
                                :class="inputClasses"
                                placeholder="Enter end date" />
                            <p v-if="errors.endDate" class="mt-1 text-sm text-red-600">{{ errors.endDate }}</p>
                        </div>
                    </div>

                    <!-- Time Range -->
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <!-- Start Time -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Start Time
                            </label>
                            <input v-model="formData.startTime" type="time"
                                :class="inputClasses"
                                placeholder="Enter start time" />
                            <p v-if="errors.startTime" class="mt-1 text-sm text-red-600">{{ errors.startTime }}</p>
                        </div>

                        <!-- End Time -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                End Time
                            </label>
                            <input v-model="formData.endTime" type="time"
                                :class="inputClasses"
                                placeholder="Enter end time" />
                            <p v-if="errors.endTime" class="mt-1 text-sm text-red-600">{{ errors.endTime }}</p>
                        </div>
                    </div>

                    <!-- Cost -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Cost <span class="text-red-500">*</span>
                        </label>
                        <input v-model.number="formData.cost" type="number" step="0.01" min="0"
                            :class="inputClasses"
                            placeholder="Enter maintenance cost" />
                        <p v-if="errors.cost" class="mt-1 text-sm text-red-600">{{ errors.cost }}</p>
                    </div>

                    <!-- Performed By -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Performed by
                        </label>
                        <input v-model="formData.performedBy" type="text"
                            :class="inputClasses"
                            placeholder="Enter technician / company name" />
                    </div>

                    <!-- Notes -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Notes
                        </label>
                        <div class="relative">
                            <textarea v-model="formData.notes" @input="handleNotesChange" rows="4"
                                :class="textareaClasses"
                                placeholder="Placeholder" :maxlength="maxNotesLength"></textarea>
                            <div class="absolute bottom-2 right-2 text-xs text-gray-400">
                                {{ notesCharCount }}/{{ maxNotesLength }}
                            </div>
                        </div>
                    </div>

                    <!-- Attachments -->
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-2">
                            Attachments
                        </label>
                        <div @drop="handleDrop" @dragover="handleDragOver"
                            class="border-2 border-dashed border-gray-300 rounded-md p-6 text-center hover:border-gray-400 transition-colors">
                            <div class="flex items-center justify-center">
                                <svg class="w-6 h-6 text-gray-400 mr-2" fill="none" stroke="currentColor"
                                    viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                        d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13" />
                                </svg>
                                <span class="text-gray-500">Drag and Drop to upload Attachment</span>
                            </div>
                            <input type="file" multiple @change="handleFileUpload" class="hidden" id="file-upload" 
                                accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" />
                            <label for="file-upload"
                                class="mt-2 text-sm text-green-600 hover:text-green-500 cursor-pointer">
                                Or click to browse files
                            </label>
                            <p class="mt-2 text-xs text-gray-500">Allowed: PDF, JPG, PNG, DOC, DOCX (Max 10MB each)</p>
                        </div>
                        <p v-if="errors.attachments" class="mt-1 text-sm text-red-600">{{ errors.attachments }}</p>

                        <!-- File List -->
                        <div v-if="formData.attachments.length > 0" class="mt-4">
                            <div class="space-y-2">
                                <div v-for="(file, index) in formData.attachments" :key="index"
                                    class="flex items-center justify-between p-3 bg-gray-50 rounded-md border border-gray-200">
                                    <div class="flex items-center space-x-3 flex-1">
                                        <svg class="w-5 h-5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                                        </svg>
                                        <div class="flex-1 min-w-0">
                                            <p class="text-sm text-gray-700 truncate">{{ file.name }}</p>
                                            <p class="text-xs text-gray-500">{{ (file.size / 1024 / 1024).toFixed(2) }} MB</p>
                                        </div>
                                    </div>
                                    <button @click="removeAttachment(index)" type="button"
                                        class="ml-3 text-red-500 hover:text-red-700 focus:outline-none">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                                d="M6 18L18 6M6 6l12 12" />
                                        </svg>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Save Button -->
            <div class="mt-6 text-center">
                <button @click="handleSave" :disabled="isSubmitting"
                    class="inline-flex items-center px-6 py-3 border border-transparent text-base font-medium rounded-md text-white bg-green-600 hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500 transition-colors disabled:opacity-50 disabled:cursor-not-allowed">
                    <svg v-if="!isSubmitting" class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                    </svg>
                    <svg v-else class="animate-spin h-5 w-5 mr-2" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    {{ isSubmitting ? 'Saving...' : 'Save' }}
                </button>
            </div>
        </div>
    </div>
</template>