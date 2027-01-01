<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import ScheduleFormModal from '@/Components/ScheduleFormModal.vue';
import EmptyState from '@/Components/EmptyState.vue';

const props = defineProps({
  schedules: { type: Array, default: () => [] },
  courses: { type: Array, default: () => [] },
});

const days = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
const modalOpen = ref(false);
const editingSchedule = ref(null);

const grouped = computed(() => {
  const map = {};
  for (const d of days) map[d] = [];
  for (const s of props.schedules) {
    if (map[s.day]) map[s.day].push(s);
  }
  return map;
});

function openCreate() {
  editingSchedule.value = null;
  modalOpen.value = true;
}

function openEdit(schedule) {
  editingSchedule.value = schedule;
  modalOpen.value = true;
}

function remove(schedule) {
  if (window.confirm(`Hapus jadwal ${schedule.course_name} pada hari ${schedule.day}?`)) {
    router.delete(`/schedules/${schedule.id}`, { preserveScroll: true });
  }
}
</script>

<template>
  <Head title="Jadwal Kuliah — NOTELF" />
  <AppLayout active-nav="jadwal">
    <section class="flex flex-wrap items-center justify-between gap-4 mb-6">
      <div>
        <h1 class="text-2xl font-bold text-[#151B22]">Jadwal Kuliah</h1>
        <p class="text-sm text-[#5C6F82]">Atur jadwal mingguan tanpa bentrok waktu.</p>
      </div>
      <div class="flex flex-wrap items-center gap-2">
        <Link href="/calendar" class="btn btn-secondary text-xs">Lihat Kalender</Link>
        <button type="button" class="btn btn-primary" @click="openCreate">+ Tambah Jadwal</button>
      </div>
    </section>

    <EmptyState
      v-if="schedules.length === 0"
      title="Belum ada jadwal kuliah"
      description="Tambahkan jadwal kuliahmu untuk melihat ringkasan harian di Dashboard dan Kalender."
    >
      <button type="button" class="btn btn-secondary" @click="openCreate">+ Tambah Jadwal Pertama</button>
    </EmptyState>

    <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-5">
      <section v-for="day in days" :key="day" class="surface-card">
        <div class="flex items-center justify-between mb-3">
          <h2 class="text-base font-bold text-[#151B22]">{{ day }}</h2>
          <span class="badge badge-ice">{{ grouped[day].length }} kelas</span>
        </div>

        <p v-if="grouped[day].length === 0" class="text-xs text-[#5C6F82]">Tidak ada kelas.</p>

        <div v-else class="flex flex-col gap-2.5">
          <div v-for="item in grouped[day]" :key="item.id" class="p-3 rounded-xl bg-[#EEF4F8] flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
              <Link
                v-if="item.course_id"
                :href="`/courses/${item.course_id}`"
                class="font-semibold text-sm text-[#151B22] hover:underline"
              >
                {{ item.course_name }}
              </Link>
              <div v-else class="font-semibold text-sm text-[#151B22]">{{ item.course_name }}</div>
              <div class="text-xs text-[#5C6F82] mt-0.5">
                <span class="font-mono">{{ String(item.start_time).slice(0, 5) }}–{{ String(item.end_time).slice(0, 5) }}</span>
                <span v-if="item.room"> · {{ item.room }}</span>
                <span v-if="item.lecturer"> · {{ item.lecturer }}</span>
              </div>
            </div>
            <div class="flex items-center gap-1 flex-shrink-0">
              <button type="button" class="btn btn-ghost text-xs" @click="openEdit(item)">Edit</button>
              <button type="button" class="btn btn-ghost text-xs text-[#DC2626]" @click="remove(item)">Hapus</button>
            </div>
          </div>
        </div>
      </section>
    </div>

    <ScheduleFormModal
      :open="modalOpen"
      :schedule="editingSchedule"
      :courses="courses"
      @close="modalOpen = false"
    />
  </AppLayout>
</template>
