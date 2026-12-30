<script setup>
import { computed } from 'vue';

const props = defineProps({
  modelValue: { type: [Number, String, null], default: null },
  courseName: { type: String, default: '' },
  courses: { type: Array, default: () => [] },
  error: { type: String, default: '' },
  idPrefix: { type: String, default: 'course' },
  required: { type: Boolean, default: true },
});

const emit = defineEmits(['update:modelValue', 'update:courseName', 'course-selected']);

const selected = computed(() => {
  if (props.modelValue === null || props.modelValue === undefined || props.modelValue === '') return '';
  return String(props.modelValue);
});

function onChange(event) {
  const value = event.target.value;

  if (!value) {
    emit('update:modelValue', null);
    emit('update:courseName', '');
    emit('course-selected', null);
    return;
  }

  const found = props.courses.find((course) => String(course.id) === value) || null;
  emit('update:modelValue', found ? found.id : Number(value));
  emit('update:courseName', found ? found.name : '');
  emit('course-selected', found);
}
</script>

<template>
  <div>
    <label :for="`${idPrefix}_course_id`" class="form-label">
      Mata Kuliah <span v-if="required">*</span>
    </label>
    <select
      :id="`${idPrefix}_course_id`"
      class="form-select"
      :value="selected"
      @change="onChange"
    >
      <option value="">— Tulis mata kuliah baru —</option>
      <option v-for="course in courses" :key="course.id" :value="String(course.id)">
        {{ course.name }}<template v-if="course.code"> ({{ course.code }})</template>
      </option>
    </select>

    <input
      v-if="!selected"
      :id="`${idPrefix}_course_name`"
      class="form-input mt-2"
      type="text"
      :value="courseName"
      placeholder="Nama mata kuliah baru"
      @input="emit('update:courseName', $event.target.value)"
    />
    <p v-if="error" class="form-error">{{ error }}</p>
  </div>
</template>
