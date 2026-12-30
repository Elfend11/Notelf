<script setup>
import { computed, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import ScheduleFormModal from '@/Components/ScheduleFormModal.vue';
import TaskFormModal from '@/Components/TaskFormModal.vue';
import NoteFormModal from '@/Components/NoteFormModal.vue';
import ProgressLogModal from '@/Components/ProgressLogModal.vue';
import ProgressBar from '@/Components/ProgressBar.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';

const props = defineProps({
  greeting: { type: String, default: '' },
  studentName: { type: String, default: '' },
  todayDate: { type: String, default: '' },
  todaySchedule: { type: Array, default: () => [] },
  pendingTasks: { type: Array, default: () => [] },
  activeTasks: { type: Array, default: () => [] },
  recentNotes: { type: Array, default: () => [] },
  overdueCount: { type: Number, default: 0 },
  pendingCount: { type: Number, default: 0 },
  inProgressCount: { type: Number, default: 0 },
  monthlySummary: { type: Object, default: () => ({}) },
  overallSummary: { type: Object, default: () => ({}) },
  courses: { type: Array, default: () => [] },
});

const scheduleModalOpen = ref(false);
const taskModalOpen = ref(false);
const noteModalOpen = ref(false);
const logModalOpen = ref(false);
const selectedTask = ref(null);

const activeTaskList = computed(() =>
  props.activeTasks && props.activeTasks.length ? props.activeTasks : props.pendingTasks
);

function openLog(task) {
  selectedTask.value = task;
  logModalOpen.value = true;
}

function continueTask() {
  if (activeTaskList.value.length > 0) {
    openLog(activeTaskList.value[0]);
  } else {
    taskModalOpen.value = true;
  }
}

function dateOnly(value) {
  return value ? String(value).slice(0, 10) : '';
}

function taskPriority(task) {
  const deadline = dateOnly(task.deadline);
  if (!deadline) {
    return 'Normal';
  }

  const now = new Date();
  const todayStart = new Date(now.getFullYear(), now.getMonth(), now.getDate());
  const [year, month, day] = deadline.split('-').map(Number);
  const due = new Date(year, month - 1, day);

  if (due.getTime() < todayStart.getTime()) {
    return 'Tinggi';
  }

  if (due.getTime() <= todayStart.getTime() + 6 * 24 * 60 * 60 * 1000) {
    return 'Sedang';
  }

  return 'Normal';
}
</script>

<template>
  <Head title="Dashboard — NOTELF" />

  <AppLayout active-nav="dashboard">
    <!-- Page Header -->
    <section class="page-header">
      <div>
        <p class="page-eyebrow">{{ todayDate }}</p>
        <h1 class="page-title">{{ greeting }}, {{ studentName }}</h1>
      </div>
      <div class="page-actions">
        <button type="button" class="btn btn-primary" @click="taskModalOpen = true">
          + Tambah Tugas
        </button>
        <button type="button" class="btn btn-secondary" @click="noteModalOpen = true">
          + Buat Catatan
        </button>
        <button type="button" class="btn btn-secondary" @click="scheduleModalOpen = true">
          + Tambah Jadwal
        </button>
      </div>
    </section>

    <!-- Dashboard Grid -->
    <div class="dashboard-grid">
      <div class="col-primary">
        <!-- Focus Today Card (Redesigned) -->
        <section class="surface-dark focus-card" aria-labelledby="focusTitle">
          <header class="focus-header">
            <div>
              <p class="focus-eyebrow">RINGKASAN AKTIVITAS</p>
              <h2 id="focusTitle" class="focus-title">Fokus Hari Ini</h2>
            </div>
          </header>

          <div class="focus-stats" role="list">
            <div class="focus-stat" role="listitem">
              <div class="focus-stat-value">{{ pendingCount }}</div>
              <div class="focus-stat-label">Tugas aktif</div>
            </div>
            <div class="focus-stat" role="listitem">
              <div class="focus-stat-value">{{ inProgressCount }}</div>
              <div class="focus-stat-label">Sedang dikerjakan</div>
            </div>
            <div class="focus-stat" role="listitem">
              <div class="focus-stat-value">{{ monthlySummary.selesai ?? 0 }}/{{ monthlySummary.total ?? 0 }}</div>
              <div class="focus-stat-label">Selesai bulan ini</div>
            </div>
          </div>

          <div v-if="activeTaskList.length > 0" class="focus-task-list">
            <div v-for="task in activeTaskList" :key="task.id" class="focus-task">
              <div class="focus-task-main">
                <div class="focus-task-title">{{ task.title }}</div>
                <div class="focus-task-meta">
                  {{ task.course_name }} · <span class="font-mono">{{ dateOnly(task.deadline) }}</span> ·
                  <StatusBadge :status="task.status" />
                </div>
                <ProgressBar
                  :value="task.progress"
                  label="Progres"
                  :status="task.status"
                  class="focus-task-progress"
                />
              </div>
            </div>
          </div>

          <EmptyState
            v-else
            title="Belum ada tugas aktif"
            description="Tambahkan tugas untuk melanjutkan fokus hari ini."
          >
            <button type="button" class="btn btn-secondary" @click="taskModalOpen = true">
              + Tugas
            </button>
          </EmptyState>

          <div class="focus-actions">
            <button type="button" class="btn btn-secondary" @click="continueTask">
              Lanjutkan Tugas
            </button>
            <Link href="/recap" class="btn btn-secondary">Lihat Rekap Bulanan</Link>
          </div>
        </section>

        <!-- Deadline & Tugas Aktif -->
        <section class="surface-card dashboard-card" aria-labelledby="tasksHeading">
          <div class="card-header">
            <h2 id="tasksHeading">Deadline & Tugas Aktif</h2>
            <Link href="/tasks" class="btn btn-ghost">Lihat Semua →</Link>
          </div>

          <EmptyState
            v-if="activeTaskList.length === 0"
            title="Belum ada tugas tertunda"
            description="Semua tugas sudah selesai atau belum ada tugas yang dicatat."
          >
            <button type="button" class="btn btn-secondary" @click="taskModalOpen = true">
              + Tambah Tugas
            </button>
          </EmptyState>

          <div v-else class="task-list">
            <article class="task-card" v-for="task in activeTaskList" :key="task.id">
              <div class="task-card-header">
                <Link class="task-card-title" :href="`/tasks`">{{ task.title }}</Link>
                <StatusBadge :status="task.status" />
              </div>
              <div class="task-card-meta">
                {{ task.course_name }} · <span class="font-mono">{{ dateOnly(task.deadline) }}</span> ·
                Prioritas: {{ taskPriority(task) }}
              </div>
              <ProgressBar
                :value="task.progress"
                label="Progres"
                :status="task.status"
              />
            </article>
          </div>
        </section>
      </div>

      <div class="col-secondary">
        <!-- Ringkasan Bulan Ini -->
        <section class="surface-card dashboard-card" aria-labelledby="monthlyHeading">
          <div class="card-header">
            <h2 id="monthlyHeading">Ringkasan Bulan Ini</h2>
            <Link href="/recap" class="btn btn-ghost">Rekap →</Link>
          </div>

          <div class="summary-tiles">
            <div class="summary-tile">
              <div class="summary-tile-label">Total tugas</div>
              <div class="summary-tile-value">{{ monthlySummary.total ?? 0 }}</div>
            </div>
            <div class="summary-tile">
              <div class="summary-tile-label">Tugas selesai</div>
              <div class="summary-tile-value">{{ monthlySummary.selesai ?? 0 }}</div>
            </div>
            <div class="summary-tile">
              <div class="summary-tile-label">Tugas terlambat</div>
              <div class="summary-tile-value">{{ monthlySummary.terlambat ?? 0 }}</div>
            </div>
            <div class="summary-tile">
              <div class="summary-tile-label">Completion rate</div>
              <div class="summary-tile-value">{{ monthlySummary.completion_rate ?? 0 }}%</div>
            </div>
            <div class="summary-tile">
              <div class="summary-tile-label">Rata-rata progres</div>
              <div class="summary-tile-value">{{ monthlySummary.avg_progress ?? 0 }}%</div>
            </div>
          </div>

          <p class="summary-note">
            Total keseluruhan {{ overallSummary.total ?? 0 }} tugas ({{ overallSummary.completion_rate ?? 0 }}% selesai).
          </p>
        </section>

        <!-- Jadwal Hari Ini -->
        <section class="surface-card dashboard-card" aria-labelledby="scheduleHeading">
          <div class="card-header">
            <h2 id="scheduleHeading">Jadwal Hari Ini</h2>
            <Link href="/schedules" class="btn btn-ghost">Mingguan →</Link>
          </div>

          <EmptyState
            v-if="todaySchedule.length === 0"
            title="Belum ada jadwal hari ini"
            description="Gunakan waktu luang untuk merapikan catatan atau mencicil tugas."
          >
            <button type="button" class="btn btn-secondary" @click="scheduleModalOpen = true">
              + Tambah Jadwal
            </button>
          </EmptyState>

          <div v-else class="schedule-list">
            <Link
              v-for="item in todaySchedule"
              :key="item.id"
              :href="item.course_id ? `/courses/${item.course_id}` : '/schedules'"
              class="schedule-item"
            >
              <div class="schedule-item-main">
                <div class="schedule-item-title">{{ item.course_name }}</div>
                <div class="schedule-item-meta">
                  <span v-if="item.room">{{ item.room }}</span>
                  <span v-if="item.room && (item.lecturer || item.course?.lecturer)"> · </span>
                  <span v-if="item.lecturer || item.course?.lecturer">{{ item.lecturer || item.course?.lecturer }}</span>
                </div>
              </div>
              <span class="badge badge-ice font-mono">
                {{ String(item.start_time).slice(0, 5) }}–{{ String(item.end_time).slice(0, 5) }}
              </span>
            </Link>
          </div>
        </section>

        <!-- Catatan Terbaru -->
        <section class="surface-card dashboard-card" aria-labelledby="notesHeading">
          <div class="card-header">
            <h2 id="notesHeading">Catatan Terbaru</h2>
            <Link href="/notes" class="btn btn-ghost">Semua Catatan →</Link>
          </div>

          <EmptyState
            v-if="recentNotes.length === 0"
            title="Belum ada catatan terbaru"
            description="Simpan ringkasan materi kuliah agar mudah dipelajari kembali."
          >
            <button type="button" class="btn btn-secondary" @click="noteModalOpen = true">
              + Buat Catatan
            </button>
          </EmptyState>

          <div v-else class="note-list">
            <Link
              v-for="note in recentNotes"
              :key="note.id"
              :href="note.course_id ? `/courses/${note.course_id}` : '/notes'"
              class="note-item"
            >
              <div class="note-item-main">
                <div class="note-item-title">{{ note.title }}</div>
                <div class="note-item-meta">
                  {{ note.course_name }} · <span class="font-mono">{{ dateOnly(note.note_date) }}</span>
                </div>
              </div>
              <span class="badge badge-ice">Catatan</span>
            </Link>
          </div>
        </section>
      </div>
    </div>

    <ScheduleFormModal :open="scheduleModalOpen" :courses="courses" @close="scheduleModalOpen = false" />
    <TaskFormModal :open="taskModalOpen" :courses="courses" @close="taskModalOpen = false" />
    <NoteFormModal :open="noteModalOpen" :courses="courses" @close="noteModalOpen = false" />
    <ProgressLogModal :open="logModalOpen" :task="selectedTask" @close="logModalOpen = false" />
  </AppLayout>
</template>
