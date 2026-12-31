<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import CourseFormModal from '@/Components/CourseFormModal.vue';
import ScheduleFormModal from '@/Components/ScheduleFormModal.vue';
import TaskFormModal from '@/Components/TaskFormModal.vue';
import NoteFormModal from '@/Components/NoteFormModal.vue';
import ProgressLogModal from '@/Components/ProgressLogModal.vue';
import ProgressBar from '@/Components/ProgressBar.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';

const props = defineProps({
  course: { type: Object, required: true },
  schedules: { type: Array, default: () => [] },
  tasks: { type: Array, default: () => [] },
  notes: { type: Array, default: () => [] },
  summary: { type: Object, default: () => ({}) },
  courses: { type: Array, default: () => [] },
});

const editOpen = ref(false);
const scheduleOpen = ref(false);
const taskOpen = ref(false);
const noteOpen = ref(false);
const logOpen = ref(false);
const activeTask = ref(null);

function openLog(task) {
  activeTask.value = task;
  logOpen.value = true;
}

function removeCourse() {
  if (window.confirm(`Hapus mata kuliah "${props.course.name}"? Data jadwal, tugas, dan catatan tetap tersimpan.`)) {
    router.delete(`/courses/${props.course.id}`);
  }
}

function dateOnly(value) {
  return value ? String(value).slice(0, 10) : '';
}
</script>

<template>
  <Head :title="`${course.name} — NOTELF`" />
  <AppLayout active-nav="courses">
    <div class="mb-4">
      <Link href="/courses" class="btn btn-ghost px-0">← Semua Mata Kuliah</Link>
    </div>

    <section class="flex flex-wrap items-start justify-between gap-4 mb-6">
      <div>
        <div class="flex flex-wrap items-center gap-2 mb-2">
          <span v-if="course.code" class="badge badge-ice font-mono">{{ course.code }}</span>
          <span v-if="course.sks" class="badge badge-muted">{{ course.sks }} SKS</span>
          <span v-if="course.semester" class="badge badge-muted">{{ course.semester }}</span>
        </div>
        <h1 class="text-2xl font-bold text-[#151B22]">{{ course.name }}</h1>
        <p v-if="course.lecturer" class="text-sm text-[#5C6F82] mt-1">{{ course.lecturer }}</p>
        <p v-if="course.description" class="text-sm text-[#3D4F60] mt-2 max-w-2xl">{{ course.description }}</p>
      </div>

      <div class="flex flex-wrap items-center gap-2">
        <button type="button" class="btn btn-secondary text-xs" @click="scheduleOpen = true">+ Jadwal</button>
        <button type="button" class="btn btn-secondary text-xs" @click="taskOpen = true">+ Tugas</button>
        <button type="button" class="btn btn-secondary text-xs" @click="noteOpen = true">+ Catatan</button>
        <button type="button" class="btn btn-secondary text-xs" @click="editOpen = true">Edit</button>
        <button type="button" class="btn btn-ghost text-xs text-[#DC2626]" @click="removeCourse">Hapus</button>
      </div>
    </section>

    <section class="stat-grid mb-6" aria-label="Ringkasan mata kuliah">
      <div class="stat-card">
        <div class="stat-label">Total Tugas</div>
        <div class="stat-value">{{ summary.total ?? 0 }}</div>
        <div class="stat-hint">{{ summary.sedang ?? 0 }} sedang dikerjakan</div>
      </div>
      <div class="stat-card">
        <div class="stat-label">Tugas Selesai</div>
        <div class="stat-value">{{ summary.selesai ?? 0 }}</div>
        <div class="stat-hint">{{ summary.completion_rate ?? 0 }}% completion rate</div>
      </div>
      <div class="stat-card">
        <div class="stat-label">Rata-rata Progres</div>
        <div class="stat-value">{{ summary.avg_progress ?? 0 }}%</div>
        <div class="stat-hint">Seluruh tugas mata kuliah ini</div>
      </div>
      <div class="stat-card">
        <div class="stat-label">Terlambat</div>
        <div class="stat-value">{{ summary.terlambat ?? 0 }}</div>
        <div class="stat-hint">Belum selesai & melewati tenggat</div>
      </div>
    </section>

    <section class="surface-card mb-6" aria-labelledby="courseTasksHeading">
      <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
        <h2 id="courseTasksHeading" class="text-lg font-semibold">Tugas Mata Kuliah</h2>
        <div class="flex items-center gap-2">
          <Link :href="`/tasks?course_id=${course.id}`" class="btn btn-ghost text-xs">Kelola di Tugas →</Link>
          <button type="button" class="btn btn-secondary text-xs" @click="taskOpen = true">+ Tugas</button>
        </div>
      </div>

      <EmptyState
        v-if="tasks.length === 0"
        title="Belum ada tugas untuk mata kuliah ini"
        description="Tambahkan tugas agar progres dan tenggatnya terpantau."
      >
        <button type="button" class="btn btn-secondary" @click="taskOpen = true">+ Tambah Tugas</button>
      </EmptyState>

      <div v-else class="flex flex-col gap-3">
        <article v-for="task in tasks" :key="task.id" class="p-4 rounded-xl bg-[#EEF4F8]">
          <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
              <h3 class="text-base font-semibold text-[#151B22]">{{ task.title }}</h3>
              <p class="text-xs text-[#5C6F82] mt-0.5">
                Tenggat <span class="font-mono">{{ dateOnly(task.deadline) }}</span>
              </p>
              <p v-if="task.description" class="text-sm text-[#3D4F60] mt-1">{{ task.description }}</p>
            </div>
            <div class="flex items-center gap-2">
              <StatusBadge :status="task.status" />
              <button type="button" class="btn btn-secondary text-xs" @click="openLog(task)">Log Progres</button>
            </div>
          </div>

          <div class="mt-3 max-w-xl">
            <ProgressBar :value="task.progress" label="Progres tugas" :status="task.status" />
          </div>

          <div v-if="task.latest_log" class="mt-3 text-xs text-[#3D4F60]">
            <span class="font-semibold">Terakhir dikerjakan:</span>
            <span class="font-mono">{{ dateOnly(task.latest_log.log_date) }}</span>
            - {{ task.latest_log.activity }}
            <span v-if="task.latest_log.result" class="block mt-1">
              <span class="font-semibold">Hasil:</span> {{ task.latest_log.result }}
            </span>
            <span v-if="task.latest_log.obstacle" class="block mt-1">
              <span class="font-semibold">Kendala:</span> {{ task.latest_log.obstacle }}
            </span>
            <span v-if="task.latest_log.next_plan" class="block mt-1">
              <span class="font-semibold">Rencana berikutnya:</span> {{ task.latest_log.next_plan }}
            </span>
          </div>
        </article>
      </div>
    </section>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
      <section class="surface-card" aria-labelledby="courseScheduleHeading">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
          <h2 id="courseScheduleHeading" class="text-lg font-semibold">Jadwal Kuliah</h2>
          <button type="button" class="btn btn-secondary text-xs" @click="scheduleOpen = true">+ Jadwal</button>
        </div>

        <EmptyState
          v-if="schedules.length === 0"
          title="Belum ada jadwal"
          description="Tambahkan jadwal rutin untuk mata kuliah ini."
        >
          <button type="button" class="btn btn-secondary" @click="scheduleOpen = true">+ Tambah Jadwal</button>
        </EmptyState>

        <div v-else class="flex flex-col gap-2.5">
          <div v-for="schedule in schedules" :key="schedule.id" class="p-3.5 rounded-xl bg-[#EEF4F8]">
            <div class="flex flex-wrap items-center justify-between gap-2">
              <span class="font-semibold text-sm text-[#151B22]">{{ schedule.day }}</span>
              <span class="badge badge-ice font-mono">
                {{ String(schedule.start_time).slice(0, 5) }}–{{ String(schedule.end_time).slice(0, 5) }}
              </span>
            </div>
            <p class="text-xs text-[#5C6F82] mt-1">
              <span v-if="schedule.room">{{ schedule.room }}</span>
              <span v-if="schedule.room && schedule.lecturer"> · </span>
              <span v-if="schedule.lecturer">{{ schedule.lecturer }}</span>
            </p>
          </div>
        </div>
      </section>

      <section class="surface-card" aria-labelledby="courseNotesHeading">
        <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
          <h2 id="courseNotesHeading" class="text-lg font-semibold">Catatan Mata Kuliah</h2>
          <div class="flex items-center gap-2">
            <Link :href="`/notes?course_id=${course.id}`" class="btn btn-ghost text-xs">Kelola →</Link>
            <button type="button" class="btn btn-secondary text-xs" @click="noteOpen = true">+ Catatan</button>
          </div>
        </div>

        <EmptyState
          v-if="notes.length === 0"
          title="Belum ada catatan"
          description="Simpan ringkasan materi untuk mata kuliah ini."
        >
          <button type="button" class="btn btn-secondary" @click="noteOpen = true">+ Buat Catatan</button>
        </EmptyState>

        <div v-else class="flex flex-col gap-2.5">
          <article v-for="note in notes" :key="note.id" class="p-3.5 rounded-xl bg-[#EEF4F8]">
            <div class="flex items-start justify-between gap-2">
              <h3 class="font-semibold text-sm text-[#151B22]">{{ note.title }}</h3>
              <span class="mono-meta whitespace-nowrap">{{ dateOnly(note.note_date) }}</span>
            </div>
            <p class="text-xs text-[#3D4F60] mt-1 line-clamp-2 whitespace-pre-line">{{ note.content }}</p>
            <div v-if="note.attachments?.length" class="mt-2 flex flex-wrap gap-2">
              <a
                v-for="attachment in note.attachments"
                :key="attachment.id"
                :href="`/attachments/${attachment.id}`"
                class="badge badge-ice underline"
              >
                📎 {{ attachment.original_name }}
              </a>
            </div>
          </article>
        </div>
      </section>
    </div>

    <CourseFormModal :open="editOpen" :course="course" @close="editOpen = false" />
    <ScheduleFormModal
      :open="scheduleOpen"
      :courses="courses"
      :default-course-id="course.id"
      @close="scheduleOpen = false"
    />
    <TaskFormModal
      :open="taskOpen"
      :courses="courses"
      :default-course-id="course.id"
      @close="taskOpen = false"
    />
    <NoteFormModal
      :open="noteOpen"
      :courses="courses"
      :default-course-id="course.id"
      @close="noteOpen = false"
    />
    <ProgressLogModal :open="logOpen" :task="activeTask" @close="logOpen = false" />
  </AppLayout>
</template>
