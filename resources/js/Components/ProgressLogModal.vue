<script setup>
import { watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import ProgressBar from '@/Components/ProgressBar.vue';
import StatusBadge from '@/Components/StatusBadge.vue';

const props = defineProps({
  open: { type: Boolean, default: false },
  task: { type: Object, default: null },
});

const emit = defineEmits(['close']);

function todayString() {
  const now = new Date();
  const year = now.getFullYear();
  const month = String(now.getMonth() + 1).padStart(2, '0');
  const day = String(now.getDate()).padStart(2, '0');
  return `${year}-${month}-${day}`;
}

const form = useForm({
  log_date: todayString(),
  // `progress` adalah properti internal useForm() Inertia (upload progress),
  // jadi state input memakai nama lain dan dipetakan ke payload lewat transform().
  progress_value: 0,
  activity: '',
  result: '',
  obstacle: '',
  next_plan: '',
});

function fillForm() {
  form.log_date = todayString();
  form.progress_value = Number(props.task?.progress ?? 0);
  form.activity = '';
  form.result = '';
  form.obstacle = '';
  form.next_plan = '';
  form.clearErrors();
}

watch(
  [() => props.open, () => props.task?.id],
  () => {
    if (props.open) fillForm();
  },
  { immediate: true }
);

function clampProgress() {
  let progress = Number(form.progress_value);
  if (!Number.isFinite(progress)) progress = 0;
  form.progress_value = Math.max(0, Math.min(100, Math.round(progress)));
}

function progressLogPayload(data) {
  const { progress_value, ...rest } = data;
  return { ...rest, progress: progress_value };
}

function submit() {
  if (!props.open || !props.task?.id) return;

  form
    .transform((data) => progressLogPayload(data))
    .post(`/tasks/${props.task.id}/progress-logs`, {
      preserveScroll: true,
      onSuccess: () => emit('close'),
    });
}
</script>

<template>
  <div
    class="modal-backdrop"
    :class="{ 'is-open': open && !!task }"
    role="dialog"
    aria-modal="true"
    aria-labelledby="progressLogModalTitle"
    @click.self="emit('close')"
  >
    <div v-if="task" class="modal-panel modal-wide">
      <div class="flex items-center justify-between mb-4">
        <h3 id="progressLogModalTitle" class="text-lg font-semibold">Catat Progres Harian</h3>
        <button type="button" class="btn btn-ghost" aria-label="Tutup modal" @click="emit('close')">✕</button>
      </div>

      <div class="p-4 rounded-xl bg-[#EEF4F8] mb-4">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
          <div>
            <div class="font-semibold text-sm text-[#151B22]">{{ task.title }}</div>
            <div class="text-xs text-[#5C6F82]">{{ task.course_name }}</div>
          </div>
          <StatusBadge :status="task.status" />
        </div>
        <ProgressBar :value="task.progress" label="Progres saat ini" :status="task.status" />
      </div>

      <form class="flex flex-col gap-3" @submit.prevent="submit">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <label for="log_date_field" class="form-label">Tanggal *</label>
            <input id="log_date_field" v-model="form.log_date" type="date" required class="form-input" />
            <p v-if="form.errors.log_date" class="form-error">{{ form.errors.log_date }}</p>
          </div>
          <div>
            <label for="log_progress_field" class="form-label">Progres Setelah Aktivitas: {{ form.progress_value }}%</label>
            <input
              id="log_progress_field"
              v-model.number="form.progress_value"
              type="range"
              min="0"
              max="100"
              step="5"
              class="w-full"
              @input="clampProgress"
            />
            <div class="flex items-center gap-2 mt-1">
              <input
                v-model.number="form.progress_value"
                type="number"
                min="0"
                max="100"
                class="form-input"
                style="max-width: 96px;"
                aria-label="Nilai progres setelah aktivitas"
                @input="clampProgress"
              />
              <span class="text-xs text-[#5C6F82]">100% menandai tugas selesai.</span>
            </div>
            <p v-if="form.errors.progress" class="form-error">{{ form.errors.progress }}</p>
          </div>
        </div>

        <div>
          <label for="log_activity" class="form-label">Aktivitas *</label>
          <textarea
            id="log_activity"
            v-model="form.activity"
            rows="3"
            required
            class="form-textarea"
            placeholder="Apa yang kamu kerjakan hari ini?"
          />
          <p v-if="form.errors.activity" class="form-error">{{ form.errors.activity }}</p>
        </div>

        <div>
          <label for="log_result" class="form-label">Hasil</label>
          <textarea id="log_result" v-model="form.result" rows="2" class="form-textarea" placeholder="Hasil yang sudah didapat" />
          <p v-if="form.errors.result" class="form-error">{{ form.errors.result }}</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <label for="log_obstacle" class="form-label">Kendala</label>
            <textarea id="log_obstacle" v-model="form.obstacle" rows="2" class="form-textarea" placeholder="Kendala yang ditemui" />
            <p v-if="form.errors.obstacle" class="form-error">{{ form.errors.obstacle }}</p>
          </div>
          <div>
            <label for="log_next_plan" class="form-label">Rencana Berikutnya</label>
            <textarea id="log_next_plan" v-model="form.next_plan" rows="2" class="form-textarea" placeholder="Langkah selanjutnya" />
            <p v-if="form.errors.next_plan" class="form-error">{{ form.errors.next_plan }}</p>
          </div>
        </div>

        <div class="flex justify-end gap-2 mt-2">
          <button type="button" class="btn btn-secondary" @click="emit('close')">Batal</button>
          <button type="submit" class="btn btn-primary" :disabled="form.processing">
            {{ form.processing ? 'Menyimpan...' : 'Simpan Log' }}
          </button>
        </div>
      </form>
    </div>
  </div>
</template>
