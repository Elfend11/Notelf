<script setup>
import { computed, nextTick, ref, watch } from 'vue';
import { useForm, usePage } from '@inertiajs/vue3';
import CoursePicker from '@/Components/CoursePicker.vue';

const props = defineProps({
  open: { type: Boolean, default: false },
  note: { type: Object, default: null },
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

function todayString() {
  const now = new Date();
  const year = now.getFullYear();
  const month = String(now.getMonth() + 1).padStart(2, '0');
  const day = String(now.getDate()).padStart(2, '0');
  return `${year}-${month}-${day}`;
}

const form = useForm({
  title: '',
  course_id: null,
  course_name: '',
  content: '',
  note_date: todayString(),
  attachment: null,
});

function fillForm() {
  const n = props.note;

  if (n) {
    form.title = n.title || '';
    form.course_id = n.course_id ?? null;
    form.course_name = n.course_name || '';
    form.content = n.content || '';
    form.note_date = n.note_date ? String(n.note_date).slice(0, 10) : todayString();
  } else {
    const defaultCourse = props.defaultCourseId
      ? props.courses.find((course) => String(course.id) === String(props.defaultCourseId))
      : null;

    form.title = '';
    form.course_id = defaultCourse ? defaultCourse.id : null;
    form.course_name = defaultCourse ? defaultCourse.name : '';
    form.content = '';
    form.note_date = todayString();
  }

  form.attachment = null;
  fileError.value = '';
  form.clearErrors();

  nextTick(() => {
    if (fileInput.value) fileInput.value.value = '';
  });
}

watch(
  [() => props.open, () => props.note?.id, () => props.defaultCourseId],
  () => {
    if (props.open) fillForm();
  },
  { immediate: true }
);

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

  if (props.note?.id) {
    form
      .transform((data) => ({ ...data, _method: 'put' }))
      .post(`/notes/${props.note.id}`, {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => emit('close'),
      });
  } else {
    form
      .transform((data) => data)
      .post('/notes', {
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
    aria-labelledby="noteModalTitle"
    @click.self="emit('close')"
  >
    <div class="modal-panel modal-wide">
      <div class="flex items-center justify-between mb-4">
        <h3 id="noteModalTitle" class="text-lg font-semibold">
          {{ note?.id ? 'Edit Catatan' : 'Buat Catatan' }}
        </h3>
        <button type="button" class="btn btn-ghost" aria-label="Tutup modal" @click="emit('close')">✕</button>
      </div>

      <form class="flex flex-col gap-3" @submit.prevent="submit">
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div>
            <label for="note_title" class="form-label">Judul Catatan *</label>
            <input id="note_title" v-model="form.title" type="text" required class="form-input" />
            <p v-if="form.errors.title" class="form-error">{{ form.errors.title }}</p>
          </div>
          <div v-if="!note?.id">
            <label for="note_date" class="form-label">Tanggal Catatan</label>
            <input id="note_date" v-model="form.note_date" type="date" class="form-input" />
            <p v-if="form.errors.note_date" class="form-error">{{ form.errors.note_date }}</p>
          </div>
        </div>

        <CoursePicker
          v-model="form.course_id"
          v-model:course-name="form.course_name"
          :courses="courses"
          :error="form.errors.course_id || form.errors.course_name"
          id-prefix="note"
        />

        <div>
          <label for="note_content" class="form-label">Isi Catatan *</label>
          <textarea id="note_content" v-model="form.content" rows="6" required class="form-textarea" />
          <p v-if="form.errors.content" class="form-error">{{ form.errors.content }}</p>
        </div>

        <p v-if="note?.id" class="text-xs text-[#5C6F82]">
          Tanggal catatan yang sudah ada dipertahankan saat edit.
        </p>

        <div>
          <label for="note_file" class="form-label">
            Lampiran (JPG/PNG/WEBP/PDF, maks {{ attachmentLimits.maxSizeMb }}MB)
          </label>
          <input
            id="note_file"
            ref="fileInput"
            type="file"
            :accept="attachmentLimits.accept"
            class="text-xs w-full"
            @change="onFileChange"
          />
          <p v-if="note?.attachments?.length" class="text-xs text-[#5C6F82] mt-1">
            {{ note.attachments.length }} lampiran sudah tersimpan; unggah file baru untuk menambah lampiran.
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
