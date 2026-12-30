<script setup>
import { watch } from 'vue';
import { useForm } from '@inertiajs/vue3';

const props = defineProps({
  open: { type: Boolean, default: false },
  course: { type: Object, default: null },
});

const emit = defineEmits(['close']);

const form = useForm({
  name: '',
  code: '',
  lecturer: '',
  sks: '',
  semester: '',
  description: '',
});

function fillForm() {
  const c = props.course;
  form.name = c?.name || '';
  form.code = c?.code || '';
  form.lecturer = c?.lecturer || '';
  form.sks = c?.sks ?? '';
  form.semester = c?.semester || '';
  form.description = c?.description || '';
  form.clearErrors();
}

watch(
  [() => props.open, () => props.course?.id],
  () => {
    if (props.open) fillForm();
  },
  { immediate: true }
);

function submit() {
  if (!props.open) return;

  if (props.course?.id) {
    form.put(`/courses/${props.course.id}`, {
      preserveScroll: true,
      onSuccess: () => emit('close'),
    });
  } else {
    form.post('/courses', {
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
    aria-labelledby="courseModalTitle"
    @click.self="emit('close')"
  >
    <div class="modal-panel modal-wide">
      <div class="flex items-center justify-between mb-4">
        <h3 id="courseModalTitle" class="text-lg font-semibold">
          {{ course?.id ? 'Edit Mata Kuliah' : 'Tambah Mata Kuliah' }}
        </h3>
        <button type="button" class="btn btn-ghost" aria-label="Tutup modal" @click="emit('close')">✕</button>
      </div>

      <form class="flex flex-col gap-3" @submit.prevent="submit">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <label for="course_name_field" class="form-label">Nama Mata Kuliah *</label>
            <input
              id="course_name_field"
              v-model="form.name"
              type="text"
              required
              class="form-input"
              placeholder="Contoh: Basis Data"
            />
            <p v-if="form.errors.name" class="form-error">{{ form.errors.name }}</p>
          </div>
          <div>
            <label for="course_code_field" class="form-label">Kode Mata Kuliah</label>
            <input
              id="course_code_field"
              v-model="form.code"
              type="text"
              class="form-input"
              placeholder="Contoh: IF-304"
            />
            <p v-if="form.errors.code" class="form-error">{{ form.errors.code }}</p>
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
          <div>
            <label for="course_lecturer_field" class="form-label">Dosen</label>
            <input id="course_lecturer_field" v-model="form.lecturer" type="text" class="form-input" />
            <p v-if="form.errors.lecturer" class="form-error">{{ form.errors.lecturer }}</p>
          </div>
          <div>
            <label for="course_sks_field" class="form-label">SKS</label>
            <input
              id="course_sks_field"
              v-model="form.sks"
              type="number"
              min="1"
              max="24"
              class="form-input"
              placeholder="3"
            />
            <p v-if="form.errors.sks" class="form-error">{{ form.errors.sks }}</p>
          </div>
          <div>
            <label for="course_semester_field" class="form-label">Semester</label>
            <input
              id="course_semester_field"
              v-model="form.semester"
              type="text"
              class="form-input"
              placeholder="Ganjil 2026/2027"
            />
            <p v-if="form.errors.semester" class="form-error">{{ form.errors.semester }}</p>
          </div>
        </div>

        <div>
          <label for="course_desc_field" class="form-label">Deskripsi</label>
          <textarea
            id="course_desc_field"
            v-model="form.description"
            rows="3"
            class="form-textarea"
            placeholder="Catatan singkat tentang mata kuliah ini..."
          />
          <p v-if="form.errors.description" class="form-error">{{ form.errors.description }}</p>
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
