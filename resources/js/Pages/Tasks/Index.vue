<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import TaskFormModal from '@/Components/TaskFormModal.vue';
import ProgressLogModal from '@/Components/ProgressLogModal.vue';
import ProgressLogList from '@/Components/ProgressLogList.vue';
import ProgressBar from '@/Components/ProgressBar.vue';
import EmptyState from '@/Components/EmptyState.vue';
import StatusBadge from '@/Components/StatusBadge.vue';

const props = defineProps({
  tasks: { type: Array, default: () => [] },
  filters: { type: Object, default: () => ({}) },
  courses: { type: Array, default: () => [] },
});

const statusFilters = [
  { value: '', label: 'Semua' },
  { value: 'belum', label: 'Belum Dimulai' },
  { value: 'sedang', label: 'Sedang Dikerjakan' },
  { value: 'menunggu', label: 'Menunggu' },
  { value: 'selesai', label: 'Selesai' },
];

const modalOpen = ref(false);
const editingTask = ref(null);
const logModalOpen = ref(false);
const activeTask = ref(null);
const expandedId = ref(null);
const courseFilter = ref(props.filters.course_id ? String(props.filters.course_id) : '');
const search = ref(props.filters.q || '');

function openCreate() {
  editingTask.value = null;
  modalOpen.value = true;
}

function openEdit(task) {
  editingTask.value = task;
  modalOpen.value = true;
}

function openLog(task) {
  activeTask.value = task;
  logModalOpen.value = true;
}

function toggle(id) {
  router.patch(`/tasks/${id}/toggle`, {}, { preserveScroll: true });
}

function remove(task) {
  if (window.confirm(`Hapus tugas "${task.title}"?`)) {
    router.delete(`/tasks/${task.id}`, { preserveScroll: true });
  }
}

function applyFilter(status, sort, courseId) {
  router.get(
    '/tasks',
    {
      q: search.value || undefined,
      status: status || undefined,
      sort: sort || 'deadline_asc',
      course_id: courseId || undefined,
    },
    { preserveState: true, preserveScroll: true, replace: true }
  );
}

function setStatus(status) {
  applyFilter(status, props.filters.sort || 'deadline_asc', courseFilter.value);
}

function onCourseChange() {
  applyFilter(props.filters.status || '', props.filters.sort || 'deadline_asc', courseFilter.value);
}

function onSortChange(event) {
  applyFilter(props.filters.status || '', event.target.value, courseFilter.value);
}

function doSearch() {
  router.get(
    '/tasks',
    {
      q: search.value || undefined,
      status: props.filters.status || undefined,
      sort: props.filters.sort || 'deadline_asc',
      course_id: props.filters.course_id || undefined,
    },
    { preserveState: true, preserveScroll: true, replace: true }
  );
}

function resetFilters() {
  search.value = '';
  router.get('/tasks', {}, { preserveState: true, preserveScroll: true, replace: true });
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

function attachmentType(att) {
  const mime = att.mime_type || '';
  if (mime.includes('pdf')) return 'PDF';
  if (mime.includes('image')) return 'Gambar';
  if (mime.includes('text')) return 'Dokumen';
  return 'Lampiran';
}

function removeAttachment(att) {
  if (window.confirm(`Hapus lampiran "${att.original_name}"?`)) {
    router.delete(`/attachments/${att.id}`, { preserveScroll: true });
  }
}

function todayString() {
  const now = new Date();
  const year = now.getFullYear();
  const month = String(now.getMonth() + 1).padStart(2, '0');
  const day = String(now.getDate()).padStart(2, '0');
  return `${year}-${month}-${day}`;
}

function isOverdue(task) {
  return task.status !== 'selesai' && String(task.deadline).slice(0, 10) < todayString();
}

function dateOnly(value) {
  return value ? String(value).slice(0, 10) : '';
}
</script>

<template>
  <Head title="Daftar Tugas — NOTELF" />
  <AppLayout active-nav="tugas">
    <section class="flex flex-wrap items-center justify-between gap-4 mb-6">
      <div>
        <h1 class="text-2xl font-bold text-[#151B22]">Tugas & Tenggat</h1>
        <p class="text-sm text-[#5C6F82]">Kelola tugas kuliah, progres pengerjaan, log harian, dan lampiran.</p>
      </div>
      <button type="button" class="btn btn-primary" @click="openCreate">+ Tambah Tugas</button>
    </section>

    <form class="flex flex-wrap items-center gap-2 mb-5" @submit.prevent="doSearch">
      <input
        v-model="search"
        type="search"
        placeholder="Cari judul, isi, atau mata kuliah..."
        class="form-input"
        style="max-width: 320px;"
        aria-label="Cari tugas"
      />
      <button type="submit" class="btn btn-secondary">Cari</button>
      <button
        v-if="search || props.filters.q"
        type="button"
        class="btn btn-ghost text-xs"
        @click="resetFilters"
      >
        Reset
      </button>
    </form>

    <div class="flex flex-wrap items-center justify-between gap-3 mb-5">
      <div class="flex flex-wrap items-center gap-2">
        <button
          v-for="filter in statusFilters"
          :key="filter.value"
          type="button"
          class="btn text-xs"
          :class="(filters.status || '') === filter.value ? 'btn-primary' : 'btn-secondary'"
          @click="setStatus(filter.value)"
        >
          {{ filter.label }}
        </button>
      </div>

      <div class="flex flex-wrap items-center gap-2">
        <select v-model="courseFilter" class="form-select text-xs" style="width: auto; min-width: 170px;" aria-label="Filter mata kuliah" @change="onCourseChange">
          <option value="">Semua mata kuliah</option>
          <option v-for="course in courses" :key="course.id" :value="String(course.id)">
            {{ course.name }}
          </option>
        </select>
        <select :value="filters.sort || 'deadline_asc'" class="form-select text-xs" style="width: auto;" aria-label="Urutkan tugas" @change="onSortChange">
          <option value="deadline_asc">Tenggat terdekat</option>
          <option value="deadline_desc">Tenggat terjauh</option>
        </select>
      </div>
    </div>

    <EmptyState
      v-if="tasks.length === 0"
      title="Tidak ada tugas"
      description="Tambahkan tugas baru atau ubah filter status/mata kuliah di atas."
    >
      <button type="button" class="btn btn-secondary" @click="openCreate">+ Tambah Tugas</button>
    </EmptyState>

    <div v-else class="flex flex-col gap-3">
      <article v-for="task in tasks" :key="task.id" class="surface-card">
        <div class="flex flex-wrap items-start justify-between gap-4">
          <div class="flex items-start gap-3 min-w-0 flex-1">
            <input
              type="checkbox"
              :checked="task.status === 'selesai'"
              class="mt-1 h-4 w-4"
              :aria-label="`Tandai ${task.title} selesai atau belum`"
              @change="toggle(task.id)"
            />
            <div class="min-w-0 flex-1">
              <div class="flex flex-wrap items-center gap-2">
                <h2
                  class="text-base font-semibold"
                  :class="task.status === 'selesai' ? 'line-through text-[#5C6F82]' : 'text-[#151B22]'"
                >
                  {{ task.title }}
                </h2>
                <StatusBadge :status="task.status" />
                <span v-if="isOverdue(task)" class="badge badge-danger">Terlambat</span>
              </div>

              <p class="text-xs text-[#5C6F82] mt-1">
                <Link v-if="task.course_id" :href="`/courses/${task.course_id}`" class="hover:underline font-medium">
                  {{ task.course_name }}
                </Link>
                <span v-else>{{ task.course_name }}</span>
                · <span class="font-mono">Tenggat: {{ dateOnly(task.deadline) }}</span>
                · Prioritas: {{ taskPriority(task) }}
              </p>

              <p v-if="task.description" class="text-sm text-[#3D4F60] mt-1 whitespace-pre-line">{{ task.description }}</p>

              <div v-if="task.attachments?.length" class="mt-2 flex flex-col gap-1">
                <div v-for="att in task.attachments" :key="att.id" class="flex items-center justify-between gap-2">
                  <a :href="`/attachments/${att.id}`" class="badge badge-ice underline">
                    📎 {{ attachmentType(att) }} — {{ att.original_name }}
                  </a>
                  <button type="button" class="btn btn-ghost text-xs" @click="removeAttachment(att)">Hapus</button>
                </div>
              </div>
            </div>
          </div>

          <div class="flex flex-wrap items-center gap-1.5">
            <button type="button" class="btn btn-secondary text-xs" @click="openLog(task)">Log Progres</button>
            <button
              v-if="task.logs?.length"
              type="button"
              class="btn btn-ghost text-xs"
              @click="expandedId = expandedId === task.id ? null : task.id"
            >
              {{ expandedId === task.id ? 'Tutup Riwayat' : `Riwayat (${task.logs.length})` }}
            </button>
            <button type="button" class="btn btn-ghost text-xs" @click="openEdit(task)">Edit</button>
            <button type="button" class="btn btn-ghost text-xs text-[#DC2626]" @click="remove(task)">Hapus</button>
          </div>
        </div>

        <div class="mt-3 max-w-xl">
          <ProgressBar :value="task.progress" label="Progres pengerjaan" :status="task.status" />
        </div>

        <div v-if="task.latest_log" class="mt-2 text-xs text-[#3D4F60]">
          <span class="font-semibold">Terakhir dikerjakan:</span>
          <span class="font-mono">{{ dateOnly(task.latest_log.log_date) }}</span>
          - {{ task.latest_log.activity }}
          <span v-if="task.latest_log.result" class="block mt-0.5">
            <span class="font-semibold">Hasil:</span> {{ task.latest_log.result }}
          </span>
          <span v-if="task.latest_log.obstacle" class="block mt-0.5">
            <span class="font-semibold">Kendala:</span> {{ task.latest_log.obstacle }}
          </span>
          <span v-if="task.latest_log.next_plan" class="block mt-0.5">
            <span class="font-semibold">Rencana berikutnya:</span> {{ task.latest_log.next_plan }}
          </span>
        </div>

        <div v-if="expandedId === task.id" class="mt-4 pt-4 border-t border-[#DCEAF2]">
          <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
            <h3 class="text-sm font-semibold text-[#151B22]">Riwayat Log Progres</h3>
            <button type="button" class="btn btn-secondary text-xs" @click="openLog(task)">+ Log Baru</button>
          </div>
          <ProgressLogList :logs="task.logs" />
        </div>
      </article>
    </div>

    <TaskFormModal
      :open="modalOpen"
      :task="editingTask"
      :courses="courses"
      @close="modalOpen = false"
    />
    <ProgressLogModal :open="logModalOpen" :task="activeTask" @close="logModalOpen = false" />
  </AppLayout>
</template>
