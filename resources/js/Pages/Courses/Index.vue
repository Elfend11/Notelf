<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import CourseFormModal from '@/Components/CourseFormModal.vue';
import ProgressBar from '@/Components/ProgressBar.vue';
import EmptyState from '@/Components/EmptyState.vue';

defineProps({
  courses: { type: Array, default: () => [] },
});

const modalOpen = ref(false);
const editingCourse = ref(null);

function openCreate() {
  editingCourse.value = null;
  modalOpen.value = true;
}

function openEdit(course) {
  editingCourse.value = course;
  modalOpen.value = true;
}

function remove(course) {
  if (window.confirm(`Hapus mata kuliah "${course.name}"? Jadwal, tugas, dan catatan terkait tetap tersimpan.`)) {
    router.delete(`/courses/${course.id}`, { preserveScroll: true });
  }
}
</script>

<template>
  <Head title="Mata Kuliah — NOTELF" />
  <AppLayout active-nav="courses">
    <section class="flex flex-wrap items-center justify-between gap-4 mb-6">
      <div>
        <h1 class="text-2xl font-bold text-[#151B22]">Mata Kuliah</h1>
        <p class="text-sm text-[#5C6F82]">Kelola daftar mata kuliah dan lihat seluruh jadwal, tugas, serta catatan terkait.</p>
      </div>
      <button type="button" class="btn btn-primary" @click="openCreate">+ Tambah Mata Kuliah</button>
    </section>

    <EmptyState
      v-if="courses.length === 0"
      title="Belum ada mata kuliah"
      description="Tambahkan mata kuliah agar jadwal, tugas, dan catatan bisa dikelompokkan dengan rapi."
    >
      <button type="button" class="btn btn-secondary" @click="openCreate">+ Tambah Mata Kuliah Pertama</button>
    </EmptyState>

    <div v-else class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
      <article v-for="course in courses" :key="course.id" class="surface-card flex flex-col justify-between gap-4">
        <div>
          <div class="flex flex-wrap items-center gap-2 mb-2">
            <span v-if="course.code" class="badge badge-ice font-mono">{{ course.code }}</span>
            <span v-if="course.semester" class="badge badge-muted">{{ course.semester }}</span>
            <span v-if="course.sks" class="badge badge-muted">{{ course.sks }} SKS</span>
          </div>

          <Link :href="`/courses/${course.id}`" class="font-['Space_Grotesk'] text-lg font-bold text-[#151B22] hover:underline">
            {{ course.name }}
          </Link>

          <p v-if="course.lecturer" class="text-xs text-[#5C6F82] mt-1">{{ course.lecturer }}</p>
          <p v-if="course.description" class="text-sm text-[#3D4F60] mt-2 line-clamp-2">{{ course.description }}</p>

          <div class="mt-4 pt-3 border-t border-[#DCEAF2]">
            <ProgressBar :value="course.avg_progress" label="Rata-rata progres tugas" />
            <div class="flex flex-wrap gap-x-4 gap-y-1 mt-2 text-xs text-[#5C6F82]">
              <span>{{ course.schedules_count }} jadwal</span>
              <span>{{ course.tasks_count }} tugas ({{ course.completed_tasks_count }} selesai)</span>
              <span>{{ course.notes_count }} catatan</span>
            </div>
          </div>
        </div>

        <div class="flex items-center justify-between gap-2 pt-3 border-t border-[#DCEAF2]">
          <Link :href="`/courses/${course.id}`" class="btn btn-secondary text-xs">Detail →</Link>
          <div class="flex items-center gap-1">
            <button type="button" class="btn btn-ghost text-xs" @click="openEdit(course)">Edit</button>
            <button type="button" class="btn btn-ghost text-xs text-[#DC2626]" @click="remove(course)">Hapus</button>
          </div>
        </div>
      </article>
    </div>

    <CourseFormModal :open="modalOpen" :course="editingCourse" @close="modalOpen = false" />
  </AppLayout>
</template>
