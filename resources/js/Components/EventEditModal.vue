<script setup>
import { ref, watch } from 'vue';
import Modal from '@/Components/Modal.vue';
import axios from 'axios';

const props = defineProps({
  show: { type: Boolean, default: false },
  event: { type: Object, default: null }, // { id, title, description, start_at, end_at, all_day, color }
});
const emit = defineEmits(['close', 'updated', 'deleted']);

const loading = ref(false);
const error = ref('');
const form = ref({
  id: null,
  title: '',
  description: '',
  date: '',
  all_day: true,
  start_time: '09:00',
  end_time: '10:00',
  color: '#2563eb',
});

watch([() => props.show, () => props.event], ([open]) => {
  if (open && props.event) hydrateFromEvent(props.event);
});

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
  if (!date) return null;
  const t = time || '00:00';
  return `${date} ${t}:00`;
}

function parseTime(dtStr) {
  if (!dtStr) return '';
  const d = new Date(dtStr.replace(' ', 'T'));
  const hh = String(d.getHours()).padStart(2, '0');
  const mm = String(d.getMinutes()).padStart(2, '0');
  return `${hh}:${mm}`;
}

function hydrateFromEvent(ev) {
  error.value = '';
  form.value.id = ev.id;
  form.value.title = ev.title || '';
  form.value.description = ev.description || '';
  form.value.all_day = !!ev.all_day;
  form.value.color = ev.color || '#2563eb';
  form.value.date = ev.start_at ? formatDate(ev.start_at) : formatDate(new Date());
  form.value.start_time = ev.start_at && !form.value.all_day ? parseTime(ev.start_at) : '09:00';
  form.value.end_time = ev.end_at && !form.value.all_day ? parseTime(ev.end_at) : form.value.start_time;
}

async function save() {
  if (!form.value.id) return;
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
    await axios.put(`/events/${form.value.id}`, payload);
    emit('updated');
    onClose();
  } catch (e) {
    if (e.response?.status === 422) {
      const first = Object.values(e.response.data.errors || {})[0];
      error.value = Array.isArray(first) ? first[0] : (first || 'Validation échouée');
    } else if (e.response?.status === 403) {
      error.value = 'Action non autorisée.';
    } else if (e.response?.status === 404) {
      error.value = 'Évènement introuvable.';
    } else {
      error.value = 'Échec de la sauvegarde. Réessayez.';
    }
  } finally {
    loading.value = false;
  }
}

async function destroyEvent() {
  if (!form.value.id) return;
  const ok = confirm('Supprimer cet évènement ?');
  if (!ok) return;

  error.value = '';
  loading.value = true;
  try {
    await axios.delete(`/events/${form.value.id}`);
    emit('deleted');
    onClose();
  } catch (e) {
    error.value = 'Suppression échouée. Réessayez.';
  } finally {
    loading.value = false;
  }
}
</script>

<template>
  <Modal :show="show" @close="onClose">
    <div class="p-6 space-y-4">
      <h2 class="text-lg font-semibold">Détail de l’évènement</h2>

      <div v-if="error" class="text-sm text-red-600">{{ error }}</div>

      <div class="grid gap-4">
        <div>
          <label class="block text-sm font-medium">Titre</label>
          <input v-model="form.title" type="text" class="mt-1 w-full rounded-md border-gray-300 dark:bg-gray-800 dark:border-gray-700" />
        </div>

        <div>
          <label class="block text-sm font-medium">Description</label>
          <textarea v-model="form.description" rows="3" class="mt-1 w-full rounded-md border-gray-300 dark:bg-gray-800 dark:border-gray-700"></textarea>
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
          <input id="all_day_edit" v-model="form.all_day" type="checkbox" class="rounded border-gray-300 dark:bg-gray-800 dark:border-gray-700" />
          <label for="all_day_edit" class="text-sm">Toute la journée</label>
        </div>

        <div>
          <label class="block text-sm font-medium">Couleur</label>
          <input v-model="form.color" type="color" class="mt-1 h-10 w-16 p-0 border-none bg-transparent" />
        </div>
      </div>

      <div class="mt-6 flex justify-between">
        <button type="button" :disabled="loading" class="px-4 py-2 rounded-md border border-red-600 text-red-600 disabled:opacity-50" @click="destroyEvent">
          Supprimer
        </button>

        <div class="flex gap-3">
          <button type="button" class="px-4 py-2 rounded-md border dark:border-gray-700" @click="onClose">Annuler</button>
          <button type="button" :disabled="loading" class="px-4 py-2 rounded-md bg-blue-600 text-white disabled:opacity-50" @click="save">
            <span v-if="loading">En cours…</span>
            <span v-else>Enregistrer</span>
          </button>
        </div>
      </div>
    </div>
  </Modal>
</template>