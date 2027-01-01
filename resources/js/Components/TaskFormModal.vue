<script setup>
import { computed, nextTick, ref, watch } from 'vue';
import { useForm, usePage } from '@inertiajs/vue3';
import CoursePicker from '@/Components/CoursePicker.vue';

const props = defineProps({
  open: { type: Boolean, default: false },
  task: { type: Object, default: null },
  courses: { type: Array, default: () => [] },
  defaultCourseId: { type: [Number, String, null], default: null },
});

const emit = defineEmits(['close']);
const fileInput = ref(null);
const page = usePage();
const attachmentLimits = computed(() => page.props.attachmentLimits ?? {
  maxSizeKb: 5120,
  maxSizeMb: 5,
  accept: '.jpg,.jpeg,.png,.webp,.pdf',
});
const fileError = ref('');

const statusOptions = [
  { value: 'belum', label: 'Belum Dimulai' },
  { value: 'sedang', label: 'Sedang Dikerjakan' },
  { value: 'menunggu', label: 'Menunggu' },
  { value: 'selesai', label: 'Selesai' },
];

const form = useForm({
  title: '',
  course_id: null,
  course_name: '',
  description: '',
  deadline: '',
  status: 'belum',
  // `progress` adalah properti internal useForm() Inertia (upload progress),
  // jadi state input memakai nama lain dan dipetakan ke payload lewat transform().
  progress_value: 0,
  attachment: null,
});

function taskPayload(data) {
  const { progress_value, ...rest } = data;
  return { ...rest, progress: progress_value };
}

function dateOnly(value) {
  if (!value) return '';
  return String(value).slice(0, 10);
}

function fillForm() {
  const t = props.task;

  if (t) {
    form.title = t.title || '';
    form.course_id = t.course_id ?? null;
    form.course_name = t.course_name || '';
    form.description = t.description || '';
    form.deadline = dateOnly(t.deadline);
    form.status = t.status || 'belum';
    form.progress_value = Number(t.progress ?? 0);
  } else {
    const defaultCourse = props.defaultCourseId
      ? props.courses.find((course) => String(course.id) === String(props.defaultCourseId))
      : null;

    form.title = '';
    form.course_id = defaultCourse ? defaultCourse.id : null;
    form.course_name = defaultCourse ? defaultCourse.name : '';
    form.description = '';
    form.deadline = '';
    form.status = 'belum';
    form.progress_value = 0;
  }

  form.attachment = null;
  fileError.value = '';
  form.clearErrors();

  nextTick(() => {
    if (fileInput.value) fileInput.value.value = '';
  });
}

watch(
  [() => props.open, () => props.task?.id, () => props.defaultCourseId],
  () => {
    if (props.open) fillForm();
  },
  { immediate: true }
);

function onStatusChange() {
  if (form.status === 'selesai') {
    form.progress_value = 100;
  }
}

function onProgressInput() {
  let progress = Number(form.progress_value);
  if (!Number.isFinite(progress)) progress = 0;
  progress = Math.max(0, Math.min(100, Math.round(progress)));
  form.progress_value = progress;

  if (progress >= 100) {
    form.status = 'selesai';
  } else if (form.status === 'selesai') {
    form.status = progress > 0 ? 'sedang' : 'belum';
  }
}

function onFileChange(event) {
  const file = event.target.files?.[0] || null;
  fileError.value = '';
  form.clearErrors('attachment');

  if (!file) {
    form.attachment = null;
    return;
  }

  const maxBytes = Number(attachmentLimits.value.maxSizeKb || 5120) * 1024;
  if (file.size > maxBytes) {
    fileError.value = `Ukuran lampiran maksimal ${attachmentLimits.value.maxSizeMb ?? 5} MB.`;
    form.attachment = null;
    event.target.value = '';
    return;
  }

  form.attachment = file;
}

function submit() {
  if (!props.open || fileError.value) return;

  if (props.task?.id) {
    form
      .transform((data) => ({ ...taskPayload(data), _method: 'put' }))
      .post(`/tasks/${props.task.id}`, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => emit('close'),
      });
  } else {
    form
      .transform((data) => taskPayload(data))
      .post('/tasks', {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => emit('close'),
      });
  }
}
</script>

<template>
  <div
    class="modal-backdrop"
    :class="{ 'is-open': open }"
    role="dialog"
    aria-modal="true"
    aria-labelledby="taskModalTitle"
    @click.self="emit('close')"
  >
    <div class="modal-panel modal-wide">
      <div class="flex items-center justify-between mb-4">
        <h3 id="taskModalTitle" class="text-lg font-semibold">
          {{ task?.id ? 'Edit Tugas' : 'Tambah Tugas' }}
        </h3>
        <button type="button" class="btn btn-ghost" aria-label="Tutup modal" @click="emit('close')">✕</button>
      </div>

      <form class="flex flex-col gap-3" @submit.prevent="submit">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <label for="task_title" class="form-label">Judul Tugas *</label>
            <input id="task_title" v-model="form.title" type="text" required class="form-input" />
            <p v-if="form.errors.title" class="form-error">{{ form.errors.title }}</p>
          </div>
          <div>
            <label for="task_deadline" class="form-label">Tenggat *</label>
            <input id="task_deadline" v-model="form.deadline" type="date" required class="form-input" />
            <p v-if="form.errors.deadline" class="form-error">{{ form.errors.deadline }}</p>
          </div>
        </div>

        <CoursePicker
          v-model="form.course_id"
          v-model:course-name="form.course_name"
          :courses="courses"
          :error="form.errors.course_id || form.errors.course_name"
          id-prefix="task"
        />

        <div>
          <label for="task_description" class="form-label">Deskripsi</label>
          <textarea id="task_description" v-model="form.description" rows="3" class="form-textarea" />
          <p v-if="form.errors.description" class="form-error">{{ form.errors.description }}</p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <label for="task_status" class="form-label">Status</label>
            <select id="task_status" v-model="form.status" class="form-select" @change="onStatusChange">
              <option v-for="option in statusOptions" :key="option.value" :value="option.value">
                {{ option.label }}
              </option>
            </select>
            <p v-if="form.errors.status" class="form-error">{{ form.errors.status }}</p>
          </div>
          <div>
            <label for="task_progress" class="form-label">Progres: {{ form.progress_value }}%</label>
            <input
              id="task_progress"
              v-model.number="form.progress_value"
              type="range"
              min="0"
              max="100"
              step="5"
              class="w-full"
              @input="onProgressInput"
            />
            <div class="flex items-center gap-2 mt-1">
              <input
                v-model.number="form.progress_value"
                type="number"
                min="0"
                max="100"
                class="form-input"
                style="max-width: 96px;"
                aria-label="Nilai progres"
                @input="onProgressInput"
              />
              <span class="text-xs text-[#5C6F82]">
                {{ form.status === 'selesai' ? 'Tugas selesai' : '0–100%' }}
              </span>
            </div>
            <p v-if="form.errors.progress" class="form-error">{{ form.errors.progress }}</p>
          </div>
        </div>

        <div>
          <label for="task_file" class="form-label">
            Lampiran (JPG/PNG/WEBP/PDF, maks {{ attachmentLimits.maxSizeMb }}MB)
          </label>
          <input
            id="task_file"
            ref="fileInput"
            type="file"
            :accept="attachmentLimits.accept"
            class="text-xs w-full"
            @change="onFileChange"
          />
          <p v-if="task?.attachments?.length" class="text-xs text-[#5C6F82] mt-1">
            {{ task.attachments.length }} lampiran sudah tersimpan; unggah file baru untuk menambah lampiran.
          </p>
          <p v-if="fileError || form.errors.attachment" class="form-error">{{ fileError || form.errors.attachment }}</p>
        </div>

        <div class="flex justify-end gap-2 mt-2">
          <button type="button" class="btn btn-secondary" @click="emit('close')">Batal</button>
          <button type="submit" class="btn btn-primary" :disabled="form.processing">
            {{ form.processing ? 'Menyimpan...' : 'Simpan' }}
          </button>
        </div>
      </form>
    </div>
  </div>
</template>
