<script setup>
import { ref, computed, onMounted } from 'vue'
import { Head } from '@inertiajs/vue3'
import EventCreateModal from '@/Components/EventCreateModal.vue'
import EventEditModal from '@/Components/EventEditModal.vue'

const today = new Date()
const current = ref(new Date(today.getFullYear(), today.getMonth(), 1))
const events = ref([])
const loading = ref(false)
const error = ref('')

const startOfMonth = computed(() => new Date(current.value.getFullYear(), current.value.getMonth(), 1))
const endOfMonth = computed(() => new Date(current.value.getFullYear(), current.value.getMonth() + 1, 0))

function formatDate(d) {
  const y = d.getFullYear()
  const m = String(d.getMonth() + 1).padStart(2, '0')
  const day = String(d.getDate()).padStart(2, '0')
  return `${y}-${m}-${day}`
}

// helpers moved into dedicated modal components

const daysGrid = computed(() => {
  const start = startOfMonth.value
  const end = endOfMonth.value
  const firstWeekday = new Date(start).getDay() // 0..6
  const days = []

  // Leading blanks
  for (let i = 0; i < firstWeekday; i++) {
    days.push({ date: null, events: [] })
  }

  for (let d = 1; d <= end.getDate(); d++) {
    const date = new Date(start.getFullYear(), start.getMonth(), d)
    const key = formatDate(date)
    const dayEvents = events.value.filter(e => (e.start_at || '').slice(0,10) <= key && key <= (e.end_at ? e.end_at.slice(0,10) : (e.start_at || '').slice(0,10)))
    days.push({ date, events: dayEvents })
  }

  // Trailing blanks to fill to 7*n
  while (days.length % 7 !== 0) {
    days.push({ date: null, events: [] })
  }
  return days
})

async function fetchEvents() {
  loading.value = true
  error.value = ''
  try {
    const start = formatDate(startOfMonth.value)
    const end = formatDate(endOfMonth.value)
    const res = await window.axios.get('/events', { params: { start, end } })
    events.value = res.data
  } catch (e) {
    error.value = 'Impossible de charger les événements'
  } finally {
    loading.value = false
  }
}

function prevMonth() {
  current.value = new Date(current.value.getFullYear(), current.value.getMonth() - 1, 1)
  fetchEvents()
}
function nextMonth() {
  current.value = new Date(current.value.getFullYear(), current.value.getMonth() + 1, 1)
  fetchEvents()
}
function thisMonth() {
  current.value = new Date(today.getFullYear(), today.getMonth(), 1)
  fetchEvents()
}

// Create modal state
const createOpen = ref(false)

onMounted(fetchEvents)

// Edit modal state
const editOpen = ref(false)
const selectedEvent = ref(null)

function openEvent(ev) {
  selectedEvent.value = ev
  editOpen.value = true
}
</script>

<template>
  <Head title="Calendrier" />
  <div class="min-h-screen bg-gray-100">
    <div class="max-w-7xl mx-auto p-6">
      <div class="flex items-center justify-between mb-4">
        <h1 class="text-2xl font-semibold">Calendrier</h1>
        <div class="flex gap-2">
          <button class="px-3 py-1 rounded bg-gray-200" @click="prevMonth">«</button>
          <button class="px-3 py-1 rounded bg-gray-200" @click="thisMonth">Aujourd'hui</button>
          <button class="px-3 py-1 rounded bg-gray-200" @click="nextMonth">»</button>
          <button class="px-3 py-1 rounded bg-blue-600 text-white" @click="createOpen = true">Nouvel évènement</button>
        </div>
      </div>

      <div class="text-lg font-medium mb-2">
        {{ current.toLocaleString('fr-FR', { month: 'long', year: 'numeric' }) }}
      </div>

      <div v-if="error" class="p-3 mb-3 rounded bg-red-100 text-red-700">{{ error }}</div>

      <div class="grid grid-cols-7 gap-1 bg-white rounded shadow overflow-hidden">
        <div v-for="w in ['Dim','Lun','Mar','Mer','Jeu','Ven','Sam']" :key="w" class="bg-gray-50 p-2 text-sm font-medium text-gray-600">
          {{ w }}
        </div>
        <template v-for="(cell, idx) in daysGrid" :key="idx">
          <div class="min-h-[100px] p-2 border-t border-l border-gray-100 relative">
            <div v-if="cell.date" class="text-sm text-gray-700">
              <span class="font-medium">{{ cell.date.getDate() }}</span>
            </div>
            <div class="mt-1 space-y-1">
              <button
                v-for="ev in cell.events"
                :key="ev.id"
                class="text-left w-full text-xs px-2 py-1 rounded hover:opacity-90"
                :style="{ backgroundColor: ev.color || '#e5e7eb' }"
                @click="openEvent(ev)"
              >
                {{ ev.title }}
              </button>
            </div>
          </div>
        </template>
      </div>

      <!-- New Event Modal Extracted -->
      <EventCreateModal
        :show="createOpen"
        :default-date="formatDate(today)"
        @close="createOpen = false"
        @created="fetchEvents"
      />

      <!-- Edit Event Modal Extracted -->
      <EventEditModal
        :show="editOpen"
        :event="selectedEvent"
        @close="editOpen = false"
        @updated="fetchEvents"
        @deleted="fetchEvents"
      />
    </div>
  </div>
</template>

<style scoped>
</style>
