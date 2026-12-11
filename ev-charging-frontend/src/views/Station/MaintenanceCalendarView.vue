<script setup>
import { ref, computed, onMounted, watch } from 'vue';
import { useRouter } from 'vue-router';
import MaintenanceService from '@/services/MaintenanceService';
import StationService from '@/services/StationService';
import ChargerService from '@/services/ChargerService';
import CustomDropdown from '@/components/Shared/CustomDropdown.vue';

const router = useRouter();

// Calendar state
const currentDate = ref(new Date());
const selectedDate = ref(null);
const maintenanceEvents = ref([]);
const loading = ref(false);
const errorMessage = ref('');

// Filters
const filters = ref({
    stationId: null,
    chargerId: null,
    status: null
});

// Filter options
const stations = ref([]);
const chargers = ref([]);
const statusOptions = [
    { value: null, label: 'All Statuses' },
    { value: 'scheduled', label: 'Scheduled' },
    { value: 'in-progress', label: 'In Progress' },
    { value: 'completed', label: 'Completed' },
    { value: 'overdue', label: 'Overdue' }
];

// Selected maintenance for detail view
const selectedMaintenance = ref(null);
const showDetailModal = ref(false);

// Calendar navigation
const currentMonth = computed(() => {
    return currentDate.value.toLocaleDateString('en-US', { month: 'long', year: 'numeric' });
});

const calendarDays = computed(() => {
    const year = currentDate.value.getFullYear();
    const month = currentDate.value.getMonth();
    
    // Get first day of month and last day of month
    const firstDay = new Date(year, month, 1);
    const lastDay = new Date(year, month + 1, 0);
    
    // Get day of week for first day (0 = Sunday)
    const firstDayOfWeek = firstDay.getDay();
    
    // Calculate days to show
    const days = [];
    
    // Add previous month's days
    const prevMonthLastDay = new Date(year, month, 0).getDate();
    for (let i = firstDayOfWeek - 1; i >= 0; i--) {
        days.push({
            date: new Date(year, month - 1, prevMonthLastDay - i),
            isCurrentMonth: false
        });
    }
    
    // Add current month's days
    for (let i = 1; i <= lastDay.getDate(); i++) {
        days.push({
            date: new Date(year, month, i),
            isCurrentMonth: true
        });
    }
    
    // Add next month's days to complete the grid
    const remainingDays = 42 - days.length; // 6 rows * 7 days
    for (let i = 1; i <= remainingDays; i++) {
        days.push({
            date: new Date(year, month + 1, i),
            isCurrentMonth: false
        });
    }
    
    return days;
});

// Get events for a specific date
const getEventsForDate = (date) => {
    return maintenanceEvents.value.filter(event => {
        const eventStart = new Date(event.start);
        const eventEnd = event.end ? new Date(event.end) : eventStart;
        const checkDate = new Date(date);
        
        // Set all times to midnight for date-only comparison
        eventStart.setHours(0, 0, 0, 0);
        eventEnd.setHours(0, 0, 0, 0);
        checkDate.setHours(0, 0, 0, 0);
        
        return checkDate >= eventStart && checkDate <= eventEnd;
    });
};

// Format date to YYYY-MM-DD
const formatDate = (date) => {
    const year = date.getFullYear();
    const month = String(date.getMonth() + 1).padStart(2, '0');
    const day = String(date.getDate()).padStart(2, '0');
    return `${year}-${month}-${day}`;
};

// Get status color
const getStatusColor = (status) => {
    const colors = {
        'scheduled': 'bg-blue-500',
        'in-progress': 'bg-yellow-500',
        'completed': 'bg-green-500',
        'overdue': 'bg-red-500'
    };
    return colors[status] || 'bg-gray-500';
};

// Get status badge color
const getStatusBadgeColor = (status) => {
    const colors = {
        'scheduled': 'bg-blue-100 text-blue-800',
        'in-progress': 'bg-yellow-100 text-yellow-800',
        'completed': 'bg-green-100 text-green-800',
        'overdue': 'bg-red-100 text-red-800'
    };
    return colors[status] || 'bg-gray-100 text-gray-800';
};

// Check if date is today
const isToday = (date) => {
    const today = new Date();
    return date.toDateString() === today.toDateString();
};

// Navigation functions
const previousMonth = () => {
    currentDate.value = new Date(currentDate.value.getFullYear(), currentDate.value.getMonth() - 1, 1);
};

const nextMonth = () => {
    currentDate.value = new Date(currentDate.value.getFullYear(), currentDate.value.getMonth() + 1, 1);
};

const goToToday = () => {
    currentDate.value = new Date();
};

// Fetch maintenance calendar data
const fetchMaintenanceCalendar = async () => {
    loading.value = true;
    errorMessage.value = '';
    
    try {
        // Calculate start and end dates for the current month view
        const year = currentDate.value.getFullYear();
        const month = currentDate.value.getMonth();
        
        // Get first day shown in calendar (might be from previous month)
        const firstDayOfWeek = new Date(year, month, 1).getDay();
        const startDate = new Date(year, month, 1 - firstDayOfWeek);
        
        // Get last day shown in calendar (might be from next month)
        const lastDay = new Date(year, month + 1, 0).getDate();
        const lastDayOfWeek = new Date(year, month, lastDay).getDay();
        const endDate = new Date(year, month, lastDay + (6 - lastDayOfWeek));
        
        const params = {
            start_date: formatDate(startDate),
            end_date: formatDate(endDate)
        };
        
        // Add filters if set
        if (filters.value.stationId) params.station_id = filters.value.stationId;
        if (filters.value.chargerId) params.charger_id = filters.value.chargerId;
        if (filters.value.status) params.status = filters.value.status;
        
        const response = await MaintenanceService.getMaintenanceCalendar(params);
        
        if (response.success && response.data) {
            maintenanceEvents.value = response.data;
        } else {
            errorMessage.value = 'Failed to load maintenance calendar';
        }
    } catch (error) {
        console.error('Error fetching maintenance calendar:', error);
        errorMessage.value = error.response?.data?.message || 'Failed to load maintenance calendar';
    } finally {
        loading.value = false;
    }
};

// Fetch stations for filter
const fetchStations = async () => {
    try {
        const response = await StationService.getStations({ per_page: 100 });
        if (response.success && response.data) {
            stations.value = [
                { value: null, label: 'All Stations' },
                ...response.data.map(station => ({
                    value: station.id,
                    label: station.name
                }))
            ];
        }
    } catch (error) {
        console.error('Error fetching stations:', error);
    }
};

// Fetch chargers for filter
const fetchChargers = async () => {
    try {
        const response = await ChargerService.getAllChargers();
        if (response.success && response.data) {
            chargers.value = [
                { value: null, label: 'All Chargers' },
                ...response.data.map(charger => ({
                    value: charger.id,
                    label: `${charger.chargePointId || 'Charger #' + charger.id} - ${charger.type}`
                }))
            ];
        }
    } catch (error) {
        console.error('Error fetching chargers:', error);
    }
};

// Show maintenance details
const showMaintenanceDetails = (maintenance) => {
    selectedMaintenance.value = maintenance;
    showDetailModal.value = true;
};

// Close detail modal
const closeDetailModal = () => {
    showDetailModal.value = false;
    selectedMaintenance.value = null;
};

// Handle day click
const handleDayClick = (day) => {
    const events = getEventsForDate(day.date);
    if (events.length === 1) {
        showMaintenanceDetails(events[0]);
    } else if (events.length > 1) {
        selectedDate.value = day.date;
    }
};

// Watch for date changes
watch(currentDate, () => {
    fetchMaintenanceCalendar();
});

// Watch for filter changes (flush: 'post' prevents duplicate call on mount)
watch(filters, () => {
    fetchMaintenanceCalendar();
}, { deep: true, flush: 'post' });

// Initialize
onMounted(() => {
    fetchStations();
    fetchChargers();
    fetchMaintenanceCalendar(); // Initial load
});
</script>

<template>
    <div class="min-h-screen bg-gray-50">
        <!-- Header -->
        <header class="flex justify-between items-center mb-8 border-b border-gray-300 pb-5">
            <h1 class="text-3xl font-bold text-gray-900">
                Maintenance Calendar
            </h1>
            <div class="flex gap-3">
                <button @click="router.push({ name: 'admin-log-maintenance' })"
                    class="flex items-center justify-center px-4 py-2 rounded-md border border-transparent bg-green-600 text-sm font-medium text-white shadow-sm hover:bg-green-700 focus:outline-none">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                        stroke="currentColor" class="h-4 w-4 mr-2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
                    </svg>
                    Log Maintenance
                </button>
                <button @click="router.go(-1)"
                    class="flex items-center justify-center px-4 py-2 rounded-md border border-gray-300 bg-white text-sm font-medium text-gray-700 shadow-sm hover:bg-gray-50 focus:outline-none">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                        stroke="currentColor" class="h-4 w-4 mr-2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5" />
                    </svg>
                    Back
                </button>
            </div>
        </header>

        <!-- Error Message -->
        <div v-if="errorMessage" class="mb-6 rounded-md bg-red-50 p-4 border border-red-200">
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

        <!-- Filters -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6 mb-6">
            <h2 class="text-lg font-semibold text-gray-900 mb-4">Filters</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Station</label>
                    <CustomDropdown
                        v-model="filters.stationId"
                        :options="stations"
                        placeholder="All Stations"
                        size="md"
                    />
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Charger</label>
                    <CustomDropdown
                        v-model="filters.chargerId"
                        :options="chargers"
                        placeholder="All Chargers"
                        size="md"
                    />
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                    <CustomDropdown
                        v-model="filters.status"
                        :options="statusOptions"
                        placeholder="All Statuses"
                        size="md"
                    />
                </div>
            </div>
        </div>

        <!-- Calendar -->
        <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
            <!-- Calendar Header -->
            <div class="flex items-center justify-between mb-6">
                <h2 class="text-xl font-semibold text-gray-900">{{ currentMonth }}</h2>
                <div class="flex gap-2">
                    <button @click="goToToday"
                        class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-md hover:bg-gray-50 focus:outline-none">
                        Today
                    </button>
                    <button @click="previousMonth"
                        class="p-2 text-gray-600 hover:text-gray-900 hover:bg-gray-100 rounded-md focus:outline-none">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
                        </svg>
                    </button>
                    <button @click="nextMonth"
                        class="p-2 text-gray-600 hover:text-gray-900 hover:bg-gray-100 rounded-md focus:outline-none">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Loading State -->
            <div v-if="loading" class="flex justify-center items-center py-12">
                <svg class="animate-spin h-8 w-8 text-green-600" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                </svg>
            </div>

            <!-- Calendar Grid -->
            <div v-else>
                <!-- Day Headers -->
                <div class="grid grid-cols-7 gap-px bg-gray-200 border border-gray-200 rounded-t-lg overflow-hidden">
                    <div v-for="day in ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat']" :key="day"
                        class="bg-gray-50 py-2 text-center text-sm font-semibold text-gray-700">
                        {{ day }}
                    </div>
                </div>

                <!-- Calendar Days -->
                <div class="grid grid-cols-7 gap-px bg-gray-200 border-x border-b border-gray-200 rounded-b-lg overflow-hidden">
                    <div v-for="(day, index) in calendarDays" :key="index"
                        @click="handleDayClick(day)"
                        :class="[
                            'bg-white min-h-[100px] p-2 cursor-pointer hover:bg-gray-50 transition-colors',
                            !day.isCurrentMonth && 'bg-gray-50 text-gray-400',
                            isToday(day.date) && 'ring-2 ring-green-500 ring-inset'
                        ]">
                        <div class="text-sm font-medium mb-1"
                            :class="isToday(day.date) ? 'text-green-600 font-bold' : ''">
                            {{ day.date.getDate() }}
                        </div>
                        
                        <!-- Events for this day -->
                        <div class="space-y-1">
                            <div v-for="event in getEventsForDate(day.date).slice(0, 3)" :key="event.id"
                                @click.stop="showMaintenanceDetails(event)"
                                :class="[
                                    'text-xs px-2 py-1 rounded truncate cursor-pointer hover:opacity-80',
                                    getStatusColor(event.status),
                                    'text-white'
                                ]">
                                {{ event.title }}
                            </div>
                            <div v-if="getEventsForDate(day.date).length > 3"
                                class="text-xs text-gray-500 px-2">
                                +{{ getEventsForDate(day.date).length - 3 }} more
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Legend -->
            <div class="mt-6 flex flex-wrap gap-4">
                <div class="flex items-center gap-2">
                    <div class="w-4 h-4 rounded bg-blue-500"></div>
                    <span class="text-sm text-gray-700">Scheduled</span>
                </div>
                <div class="flex items-center gap-2">
                    <div class="w-4 h-4 rounded bg-yellow-500"></div>
                    <span class="text-sm text-gray-700">In Progress</span>
                </div>
                <div class="flex items-center gap-2">
                    <div class="w-4 h-4 rounded bg-green-500"></div>
                    <span class="text-sm text-gray-700">Completed</span>
                </div>
                <div class="flex items-center gap-2">
                    <div class="w-4 h-4 rounded bg-red-500"></div>
                    <span class="text-sm text-gray-700">Overdue</span>
                </div>
            </div>
        </div>

        <!-- Maintenance Detail Modal -->
        <div v-if="showDetailModal && selectedMaintenance"
            class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 p-4"
            @click.self="closeDetailModal">
            <div class="bg-white rounded-lg shadow-xl max-w-2xl w-full max-h-[90vh] overflow-y-auto">
                <!-- Modal Header -->
                <div class="flex items-center justify-between p-6 border-b border-gray-200">
                    <h3 class="text-xl font-semibold text-gray-900">Maintenance Details</h3>
                    <button @click="closeDetailModal"
                        class="text-gray-400 hover:text-gray-600 focus:outline-none">
                        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                <!-- Modal Content -->
                <div class="p-6 space-y-4">
                    <div>
                        <h4 class="text-lg font-semibold text-gray-900 mb-2">{{ selectedMaintenance.title }}</h4>
                        <span :class="['inline-flex px-3 py-1 text-sm font-medium rounded-full', getStatusBadgeColor(selectedMaintenance.status)]">
                            {{ selectedMaintenance.status.charAt(0).toUpperCase() + selectedMaintenance.status.slice(1) }}
                        </span>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <p class="text-sm font-medium text-gray-500">Charger</p>
                            <p class="text-sm text-gray-900">{{ selectedMaintenance.charger?.charge_point_id || 'N/A' }}</p>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-gray-500">Cost</p>
                            <p class="text-sm text-gray-900">${{ selectedMaintenance.cost || '0.00' }}</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <p class="text-sm font-medium text-gray-500">Start Date</p>
                            <p class="text-sm text-gray-900">{{ new Date(selectedMaintenance.start).toLocaleDateString() }}</p>
                        </div>
                        <div>
                            <p class="text-sm font-medium text-gray-500">End Date</p>
                            <p class="text-sm text-gray-900">{{ selectedMaintenance.end ? new Date(selectedMaintenance.end).toLocaleDateString() : 'N/A' }}</p>
                        </div>
                    </div>

                    <div v-if="selectedMaintenance.performedBy">
                        <p class="text-sm font-medium text-gray-500">Performed By</p>
                        <p class="text-sm text-gray-900">{{ selectedMaintenance.performedBy }}</p>
                    </div>

                    <div v-if="selectedMaintenance.description">
                        <p class="text-sm font-medium text-gray-500">Description</p>
                        <p class="text-sm text-gray-900">{{ selectedMaintenance.description }}</p>
                    </div>
                </div>

                <!-- Modal Footer -->
                <div class="flex justify-end gap-3 p-6 border-t border-gray-200">
                    <button @click="closeDetailModal"
                        class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-md hover:bg-gray-50 focus:outline-none">
                        Close
                    </button>
                </div>
            </div>
        </div>
    </div>
</template>
