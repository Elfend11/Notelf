<script setup>
import { watch } from 'vue';
import { useForm } from '@inertiajs/vue3';
import CoursePicker from '@/Components/CoursePicker.vue';

const props = defineProps({
  open: { type: Boolean, default: false },
  schedule: { type: Object, default: null },
  courses: { type: Array, default: () => [] },
  defaultCourseId: { type: [Number, String, null], default: null },
});

const emit = defineEmits(['close']);

const days = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];

const form = useForm({
  course_id: null,
  course_name: '',
  lecturer: '',
  day: 'Senin',
  start_time: '08:00',
  end_time: '09:40',
  room: '',
});

function fillForm() {
  const s = props.schedule;

  if (s) {
    form.course_id = s.course_id ?? null;
    form.course_name = s.course_name || '';
    form.lecturer = s.lecturer || '';
    form.day = s.day || 'Senin';
    form.start_time = String(s.start_time || '08:00').slice(0, 5);
    form.end_time = String(s.end_time || '09:40').slice(0, 5);
    form.room = s.room || '';
  } else {
    const defaultCourse = props.defaultCourseId
      ? props.courses.find((course) => String(course.id) === String(props.defaultCourseId))
      : null;

    form.course_id = defaultCourse ? defaultCourse.id : null;
    form.course_name = defaultCourse ? defaultCourse.name : '';
    form.lecturer = defaultCourse?.lecturer || '';
    form.day = 'Senin';
    form.start_time = '08:00';
    form.end_time = '09:40';
    form.room = '';
  }

  form.clearErrors();
}

watch(
  [() => props.open, () => props.schedule?.id, () => props.defaultCourseId],
  () => {
    if (props.open) fillForm();
  },
  { immediate: true }
);

function onCourseSelected(course) {
  if (course && !form.lecturer) {
    form.lecturer = course.lecturer || '';
  }
}

function submit() {
  if (!props.open) return;

  if (props.schedule?.id) {
    form.put(`/schedules/${props.schedule.id}`, {
      preserveScroll: true,
      onSuccess: () => emit('close'),
    });
  } else {
    form.post('/schedules', {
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
    aria-labelledby="scheduleModalTitle"
    @click.self="emit('close')"
  >
    <div class="modal-panel modal-wide">
      <div class="flex items-center justify-between mb-4">
        <h3 id="scheduleModalTitle" class="text-lg font-semibold">
          {{ schedule?.id ? 'Edit Jadwal' : 'Tambah Jadwal' }}
        </h3>
        <button type="button" class="btn btn-ghost" aria-label="Tutup modal" @click="emit('close')">✕</button>
      </div>

      <form class="flex flex-col gap-3" @submit.prevent="submit">
        <CoursePicker
          v-model="form.course_id"
          v-model:course-name="form.course_name"
          :courses="courses"
          :error="form.errors.course_id || form.errors.course_name"
          id-prefix="schedule"
          @course-selected="onCourseSelected"
        />

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <label for="schedule_lecturer" class="form-label">Dosen</label>
            <input id="schedule_lecturer" v-model="form.lecturer" type="text" class="form-input" />
            <p v-if="form.errors.lecturer" class="form-error">{{ form.errors.lecturer }}</p>
          </div>
          <div>
            <label for="schedule_room" class="form-label">Ruangan</label>
            <input id="schedule_room" v-model="form.room" type="text" class="form-input" placeholder="R.201 / Lab 1" />
            <p v-if="form.errors.room" class="form-error">{{ form.errors.room }}</p>
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
          <div>
            <label for="schedule_day" class="form-label">Hari *</label>
            <select id="schedule_day" v-model="form.day" class="form-select">
              <option v-for="d in days" :key="d" :value="d">{{ d }}</option>
            </select>
            <p v-if="form.errors.day" class="form-error">{{ form.errors.day }}</p>
          </div>
          <div>
            <label for="schedule_start" class="form-label">Jam Mulai *</label>
            <input id="schedule_start" v-model="form.start_time" type="time" required class="form-input" />
            <p v-if="form.errors.start_time" class="form-error">{{ form.errors.start_time }}</p>
          </div>
          <div>
            <label for="schedule_end" class="form-label">Jam Selesai *</label>
            <input id="schedule_end" v-model="form.end_time" type="time" required class="form-input" />
            <p v-if="form.errors.end_time" class="form-error">{{ form.errors.end_time }}</p>
          </div>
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
