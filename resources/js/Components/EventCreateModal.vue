<script setup>
import { ref, watch } from 'vue';
import Modal from '@/Components/Modal.vue';
import axios from 'axios';

const props = defineProps({
  show: { type: Boolean, default: false },
  defaultDate: { type: String, default: null }, // 'YYYY-MM-DD'
});
const emit = defineEmits(['close', 'created']);

const loading = ref(false);
const error = ref('');
const form = ref({
  title: '',
  description: '',
  date: '',        // YYYY-MM-DD
  all_day: true,
  start_time: '09:00',
  end_time: '10:00',
  color: '#2563eb',
});

watch(() => props.show, (open) => {
  if (open) {
    resetForm(props.defaultDate || formatDate(new Date()));
  }
});

function resetForm(date) {
  error.value = '';
  loading.value = false;
  form.value = {
    title: '',
    description: '',
    date,
    all_day: true,
    start_time: '09:00',
    end_time: '10:00',
    color: '#2563eb',
  };
}

function onClose() {
  emit('close');
}

function formatDate(d) {
  const dt = d instanceof Date ? d : new Date(d);
  const y = dt.getFullYear();
  const m = String(dt.getMonth() + 1).padStart(2, '0');
  const day = String(dt.getDate()).padStart(2, '0');
  return `${y}-${m}-${day}`;
}

function toDateTime(date, time) {
  // YYYY-MM-DD HH:mm:ss
  if (!date) return null;
  const t = time || '00:00';
  return `${date} ${t}:00`;
}

async function submit() {
  error.value = '';
  loading.value = true;
  try {
    const payload = {
      title: form.value.title,
      description: form.value.description || null,
      all_day: !!form.value.all_day,
      color: form.value.color || null,
      start_at: form.value.all_day
        ? toDateTime(form.value.date, '00:00')
        : toDateTime(form.value.date, form.value.start_time),
      end_at: form.value.all_day
        ? null
        : (form.value.end_time ? toDateTime(form.value.date, form.value.end_time) : null),
    };
    await axios.post('/events', payload);
    emit('created');
    onClose();
  } catch (e) {
    if (e.response?.status === 422) {
      const first = Object.values(e.response.data.errors || {})[0];
      error.value = Array.isArray(first) ? first[0] : (first || 'Validation échouée');
    } else if (e.response?.status === 403) {
      error.value = 'Action non autorisée.';
    } else {
      error.value = 'Création échouée. Réessayez.';
    }
  } finally {
    loading.value = false;
  }
}
</script>

<template>
  <Modal :show="show" @close="onClose">
    <div class="p-6 space-y-4">
      <h2 class="text-lg font-semibold">Nouvel évènement</h2>

      <div v-if="error" class="text-sm text-red-600">{{ error }}</div>

      <div class="grid gap-4">
        <div>
          <label class="block text-sm font-medium">Titre</label>
          <input v-model="form.title" type="text" class="mt-1 w-full rounded-md border-gray-300 dark:bg-gray-800 dark:border-gray-700" placeholder="Titre" />
        </div>

        <div>
          <label class="block text-sm font-medium">Description</label>
          <textarea v-model="form.description" rows="3" class="mt-1 w-full rounded-md border-gray-300 dark:bg-gray-800 dark:border-gray-700" placeholder="Description (optionnel)"></textarea>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 items-end">
          <div>
            <label class="block text-sm font-medium">Date</label>
            <input v-model="form.date" type="date" class="mt-1 w-full rounded-md border-gray-300 dark:bg-gray-800 dark:border-gray-700" />
          </div>

          <div class="sm:col-span-2 grid grid-cols-2 gap-4">
            <div>
              <label class="block text-sm font-medium">Début</label>
              <input :disabled="form.all_day" v-model="form.start_time" type="time" class="mt-1 w-full rounded-md border-gray-300 dark:bg-gray-800 dark:border-gray-700 disabled:opacity-50" />
            </div>
            <div>
              <label class="block text-sm font-medium">Fin</label>
              <input :disabled="form.all_day" v-model="form.end_time" type="time" class="mt-1 w-full rounded-md border-gray-300 dark:bg-gray-800 dark:border-gray-700 disabled:opacity-50" />
            </div>
          </div>
        </div>

        <div class="flex items-center gap-3">
          <input id="all_day" v-model="form.all_day" type="checkbox" class="rounded border-gray-300 dark:bg-gray-800 dark:border-gray-700" />
          <label for="all_day" class="text-sm">Toute la journée</label>
        </div>

        <div>
          <label class="block text-sm font-medium">Couleur</label>
          <input v-model="form.color" type="color" class="mt-1 h-10 w-16 p-0 border-none bg-transparent" />
        </div>
      </div>

      <div class="mt-6 flex justify-end gap-3">
        <button type="button" class="px-4 py-2 rounded-md border dark:border-gray-700" @click="onClose">Annuler</button>
        <button type="button" :disabled="loading" class="px-4 py-2 rounded-md bg-blue-600 text-white disabled:opacity-50" @click="submit">
          <span v-if="loading">En cours…</span>
          <span v-else>Créer</span>
        </button>
      </div>
    </div>
  </Modal>
</template>