<script setup>
import { ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import NoteFormModal from '@/Components/NoteFormModal.vue';
import EmptyState from '@/Components/EmptyState.vue';

const props = defineProps({
  notes: { type: Array, default: () => [] },
  filters: { type: Object, default: () => ({}) },
  courses: { type: Array, default: () => [] },
});

const modalOpen = ref(false);
const editingNote = ref(null);
const expandedId = ref(null);
const search = ref(props.filters.q || '');
const courseFilter = ref(props.filters.course_id ? String(props.filters.course_id) : '');

function openCreate() {
  editingNote.value = null;
  modalOpen.value = true;
}

function openEdit(note) {
  editingNote.value = note;
  modalOpen.value = true;
}

function remove(note) {
  if (window.confirm(`Hapus catatan "${note.title}"?`)) {
    router.delete(`/notes/${note.id}`, { preserveScroll: true });
  }
}

function doSearch() {
  router.get(
    '/notes',
    {
      q: search.value || undefined,
      course_id: courseFilter.value || undefined,
    },
    { preserveState: true, preserveScroll: true, replace: true }
  );
}

function resetFilters() {
  search.value = '';
  courseFilter.value = '';
  router.get('/notes', {}, { preserveState: true, preserveScroll: true, replace: true });
}

function dateOnly(value) {
  return value ? String(value).slice(0, 10) : '';
}
</script>

<template>
  <Head title="Catatan Kuliah — NOTELF" />
  <AppLayout active-nav="catatan">
    <section class="flex flex-wrap items-center justify-between gap-4 mb-6">
      <div>
        <h1 class="text-2xl font-bold text-[#151B22]">Catatan Kuliah</h1>
        <p class="text-sm text-[#5C6F82]">Simpan ringkasan materi perkuliahan per mata kuliah.</p>
      </div>
      <button type="button" class="btn btn-primary" @click="openCreate">+ Buat Catatan</button>
    </section>

    <form class="flex flex-wrap items-center gap-2 mb-6" @submit.prevent="doSearch">
      <input
        v-model="search"
        type="search"
        placeholder="Cari judul atau isi catatan..."
        class="form-input"
        style="max-width: 320px;"
      />
      <select v-model="courseFilter" class="form-select" style="max-width: 240px;" aria-label="Filter mata kuliah" @change="doSearch">
        <option value="">Semua mata kuliah</option>
        <option v-for="course in courses" :key="course.id" :value="String(course.id)">
          {{ course.name }}
        </option>
      </select>
      <button type="submit" class="btn btn-secondary">Cari</button>
      <button
        v-if="search || courseFilter"
        type="button"
        class="btn btn-ghost text-xs"
        @click="resetFilters"
      >
        Reset
      </button>
    </form>

    <EmptyState
      v-if="notes.length === 0"
      :title="search || courseFilter ? 'Tidak ada catatan yang cocok dengan filter.' : 'Belum ada catatan'"
      :description="search || courseFilter ? 'Coba ubah filter pencarian atau mata kuliah.' : 'Mulai tulis catatan kuliah pertamamu untuk referensi belajar.'"
    >
      <button type="button" class="btn btn-secondary" @click="openCreate">+ Buat Catatan</button>
    </EmptyState>

    <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-5">
      <article v-for="n in notes" :key="n.id" class="surface-card flex flex-col justify-between gap-3">
        <div>
          <div class="flex items-center justify-between gap-2 mb-2">
            <Link
              v-if="n.course_id"
              :href="`/courses/${n.course_id}`"
              class="badge badge-ice hover:underline"
            >
              {{ n.course_name }}
            </Link>
            <span v-else class="badge badge-ice">{{ n.course_name }}</span>
            <span class="mono-meta">{{ dateOnly(n.note_date) }}</span>
          </div>
          <h2 class="text-lg font-bold text-[#151B22] mb-2">{{ n.title }}</h2>
          <p class="text-sm text-[#3D4F60] whitespace-pre-line" :class="expandedId === n.id ? '' : 'line-clamp-3'">
            {{ n.content }}
          </p>
          <button type="button" class="btn btn-ghost text-xs mt-1 px-0" @click="expandedId = expandedId === n.id ? null : n.id">
            {{ expandedId === n.id ? 'Tutup' : 'Baca selengkapnya' }}
          </button>
          <div v-if="n.attachments?.length" class="mt-2 flex flex-wrap gap-2">
            <a v-for="att in n.attachments" :key="att.id" :href="`/attachments/${att.id}`" class="badge badge-ice underline">
              📎 {{ att.original_name }}
            </a>
          </div>
        </div>

        <div class="flex justify-end gap-2 pt-3 border-t border-[#DCEAF2]">
          <button type="button" class="btn btn-ghost text-xs" @click="openEdit(n)">Edit</button>
          <button type="button" class="btn btn-ghost text-xs text-[#DC2626]" @click="remove(n)">Hapus</button>
        </div>
      </article>
    </div>

    <NoteFormModal
      :open="modalOpen"
      :note="editingNote"
      :courses="courses"
      @close="modalOpen = false"
    />
  </AppLayout>
</template>
