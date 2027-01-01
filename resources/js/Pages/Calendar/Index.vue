<script setup>
import { computed, ref, watch } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';

const props = defineProps({
  month: { type: String, required: true },
  monthLabel: { type: String, required: true },
  prevMonth: { type: String, default: '' },
  nextMonth: { type: String, default: '' },
  gridStart: { type: String, required: true },
  gridEnd: { type: String, required: true },
  today: { type: String, required: true },
  events: { type: Array, default: () => [] },
  summary: { type: Object, default: () => ({}) },
});

const viewMode = ref('month');
const selectedEvent = ref(null);

function parseDate(value) {
  const [year, month, day] = String(value).split('-').map(Number);
  return new Date(year, (month || 1) - 1, day || 1);
}

function formatDate(date) {
  const year = date.getFullYear();
  const month = String(date.getMonth() + 1).padStart(2, '0');
  const day = String(date.getDate()).padStart(2, '0');
  return `${year}-${month}-${day}`;
}

function addDays(date, amount) {
  return new Date(date.getFullYear(), date.getMonth(), date.getDate() + amount);
}

function initialDate() {
  if (props.today >= props.gridStart && props.today <= props.gridEnd) {
    return props.today;
  }
  return `${props.month}-01`;
}

const selectedDate = ref(initialDate());

watch(
  () => props.month,
  () => {
    selectedDate.value = initialDate();
    selectedEvent.value = null;
  }
);

const gridDays = computed(() => {
  const start = parseDate(props.gridStart);
  const end = parseDate(props.gridEnd);
  const days = [];
  let cursor = start;

  while (cursor <= end) {
    days.push(formatDate(cursor));
    cursor = addDays(cursor, 1);
  }

  return days;
});

const dateEvents = computed(() => {
  const map = {};
  for (const event of props.events) {
    if (!map[event.date]) map[event.date] = [];
    map[event.date].push(event);
  }
  return map;
});

const selectedEvents = computed(() => dateEvents.value[selectedDate.value] || []);

const weekDays = computed(() => {
  const current = parseDate(selectedDate.value);
  const offset = (current.getDay() + 6) % 7;
  const monday = addDays(current, -offset);
  return Array.from({ length: 7 }, (_, index) => formatDate(addDays(monday, index)));
});

const weekdays = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
const dayNames = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
const monthNames = [
  'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
  'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
];

function dayNumber(value) {
  return Number(String(value).slice(8, 10));
}

function formatLong(value) {
  const date = parseDate(value);
  return `${dayNames[date.getDay()]}, ${date.getDate()} ${monthNames[date.getMonth()]} ${date.getFullYear()}`;
}

function formatShort(value) {
  const date = parseDate(value);
  return `${dayNames[date.getDay()]} ${date.getDate()}`;
}

function formatShortCompact(value) {
  const date = parseDate(value);
  return `${dayNames[date.getDay()].slice(0, 3)} ${date.getDate()}`;
}

function selectDay(day) {
  selectedDate.value = day;
  selectedEvent.value = null;
}

function selectEvent(event, day) {
  selectedDate.value = day;
  selectedEvent.value = event;
}

function eventLabel(event) {
  const time = event.start_time ? `${event.start_time} ` : '';
  return `${time}${event.title}`;
}

function typeLabel(type) {
  if (type === 'schedule') return 'Jadwal Kuliah';
  if (type === 'deadline') return 'Tenggat Tugas';
  if (type === 'completed') return 'Tugas Selesai';
  return 'Agenda';
}

function typeBadgeClass(type) {
  if (type === 'schedule') return 'badge-ice';
  if (type === 'deadline') return 'badge-warning';
  if (type === 'completed') return 'badge-success';
  return 'badge-muted';
}
</script>

<template>
  <Head title="Kalender Akademik — NOTELF" />
  <AppLayout active-nav="kalender">
    <section class="flex flex-wrap items-end justify-between gap-4 mb-6">
      <div>
        <h1 class="text-2xl font-bold text-[#151B22]">Kalender Akademik</h1>
        <p class="text-sm text-[#5C6F82]">Jadwal kuliah, tenggat tugas, dan tanggal selesai dalam satu tampilan.</p>
      </div>

      <div class="flex flex-wrap items-center gap-2">
        <Link :href="`/calendar?month=${prevMonth}`" class="btn btn-secondary text-xs">← Bulan Sebelumnya</Link>
        <span class="badge badge-ice font-semibold">{{ monthLabel }}</span>
        <Link :href="`/calendar?month=${nextMonth}`" class="btn btn-secondary text-xs">Bulan Berikutnya →</Link>
      </div>
    </section>

    <section class="flex flex-wrap items-center justify-between gap-3 mb-4">
      <div class="flex flex-wrap items-center gap-2" role="tablist" aria-label="Mode tampilan kalender">
        <button
          v-for="mode in ['month', 'week', 'day']"
          :key="mode"
          type="button"
          class="btn text-xs"
          :class="viewMode === mode ? 'btn-primary' : 'btn-secondary'"
          role="tab"
          :aria-selected="viewMode === mode"
          @click="viewMode = mode"
        >
          {{ mode === 'month' ? 'Bulanan' : mode === 'week' ? 'Mingguan' : 'Harian' }}
        </button>
      </div>

      <div class="flex flex-wrap items-center gap-2 text-xs">
        <span class="badge badge-ice">Jadwal: {{ summary.schedule ?? 0 }}</span>
        <span class="badge badge-warning">Tenggat: {{ summary.deadline ?? 0 }}</span>
        <span class="badge badge-success">Selesai: {{ summary.completed ?? 0 }}</span>
      </div>
    </section>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-5 items-start">
      <section class="xl:col-span-2 surface-card">
        <!-- Month View -->
        <div v-if="viewMode === 'month'" class="calendar-scroll">
          <div class="calendar-grid">
            <div v-for="weekday in weekdays" :key="weekday" class="calendar-weekday" :aria-label="weekday">
              <span class="hidden sm:inline">{{ weekday }}</span>
              <span class="sm:hidden">{{ weekday.slice(0, 3) }}</span>
            </div>

            <div
              v-for="day in gridDays"
              :key="day"
              class="calendar-cell"
              :class="{
                'is-outside': !day.startsWith(month),
                'is-selected': day === selectedDate,
                'is-today': day === today,
              }"
              role="button"
              tabindex="0"
              :aria-label="`Pilih tanggal ${formatLong(day)}`"
              @click="selectDay(day)"
              @keydown.enter.prevent="selectDay(day)"
            >
              <span class="calendar-daynum">{{ dayNumber(day) }}</span>

              <button
                v-for="event in (dateEvents[day] || []).slice(0, 3)"
                :key="event.id"
                type="button"
                class="calendar-event"
                :class="[`event-${event.type}`, { 'is-active': selectedEvent?.id === event.id }]"
                :title="eventLabel(event)"
                @click.stop="selectEvent(event, day)"
              >
                {{ eventLabel(event) }}
              </button>

              <div v-if="(dateEvents[day] || []).length > 3" class="calendar-more">
                +{{ dateEvents[day].length - 3 }} agenda lain
              </div>
            </div>
          </div>
        </div>

        <!-- Week View -->
        <div v-else-if="viewMode === 'week'" class="calendar-scroll">
          <div class="calendar-grid">
            <div v-for="day in weekDays" :key="day" class="calendar-weekday" :aria-label="formatLong(day)">
              <span class="hidden sm:inline">{{ formatShort(day) }}</span>
              <span class="sm:hidden">{{ formatShortCompact(day) }}</span>
            </div>

            <div
              v-for="day in weekDays"
              :key="`cell-${day}`"
              class="calendar-cell"
              :class="{ 'is-selected': day === selectedDate, 'is-today': day === today }"
              style="min-height: 240px;"
              role="button"
              tabindex="0"
              @click="selectDay(day)"
              @keydown.enter.prevent="selectDay(day)"
            >
              <span class="calendar-daynum">{{ dayNumber(day) }}</span>
              <button
                v-for="event in (dateEvents[day] || [])"
                :key="event.id"
                type="button"
                class="calendar-event"
                :class="[`event-${event.type}`, { 'is-active': selectedEvent?.id === event.id }]"
                :title="eventLabel(event)"
                @click.stop="selectEvent(event, day)"
              >
                {{ eventLabel(event) }}
              </button>
              <div v-if="!(dateEvents[day] || []).length" class="calendar-more">Tidak ada agenda</div>
            </div>
          </div>
        </div>

        <!-- Day View -->
        <div v-else>
          <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
            <h2 class="text-lg font-semibold">{{ formatLong(selectedDate) }}</h2>
            <span class="badge badge-ice">{{ selectedEvents.length }} agenda</span>
          </div>

          <EmptyState
            v-if="selectedEvents.length === 0"
            title="Tidak ada agenda pada hari ini"
            description="Pilih tanggal lain di tampilan bulanan/mingguan atau tambahkan jadwal dan tugas baru."
          />

          <div v-else class="flex flex-col gap-2.5">
            <button
              v-for="event in selectedEvents"
              :key="event.id"
              type="button"
              class="p-4 rounded-xl text-left border w-full transition-colors"
              :class="selectedEvent?.id === event.id ? 'border-[#151B22] bg-white' : 'border-[#DCEAF2] bg-[#EEF4F8] hover:bg-[#DCEAF2]'"
              @click="selectEvent(event, selectedDate)"
            >
              <div class="flex flex-wrap items-center justify-between gap-2 mb-1">
                <span class="badge" :class="typeBadgeClass(event.type)">{{ typeLabel(event.type) }}</span>
                <span v-if="event.start_time" class="badge badge-ice font-mono">
                  {{ event.start_time }}–{{ event.end_time || '...' }}
                </span>
              </div>
              <div class="font-semibold text-sm text-[#151B22]">{{ event.title }}</div>
              <div class="text-xs text-[#5C6F82] mt-0.5">
                {{ event.course_name }}<span v-if="event.meta"> · {{ event.meta }}</span>
              </div>
            </button>
          </div>
        </div>
      </section>

      <aside class="flex flex-col gap-5">
        <section class="surface-card">
          <div class="flex items-center justify-between gap-2 mb-3">
            <h2 class="text-base font-bold text-[#151B22]">Agenda Terpilih</h2>
            <span class="badge badge-ice">{{ selectedEvents.length }}</span>
          </div>
          <p class="text-xs text-[#5C6F82] mb-3">{{ formatLong(selectedDate) }}</p>

          <EmptyState
            v-if="selectedEvents.length === 0"
            title="Tidak ada agenda"
            description="Klik tanggal lain untuk melihat agenda hari tersebut."
          />

          <div v-else class="flex flex-col gap-2">
            <button
              v-for="event in selectedEvents"
              :key="event.id"
              type="button"
              class="p-3 rounded-xl text-left border w-full"
              :class="selectedEvent?.id === event.id ? 'border-[#151B22] bg-white' : 'border-[#DCEAF2] bg-[#EEF4F8] hover:bg-[#DCEAF2]'"
              @click="selectEvent(event, selectedDate)"
            >
              <div class="flex items-center justify-between gap-2">
                <span class="badge" :class="typeBadgeClass(event.type)">{{ typeLabel(event.type) }}</span>
                <span v-if="event.start_time" class="mono-meta">{{ event.start_time }}</span>
              </div>
              <div class="font-semibold text-sm text-[#151B22] mt-1.5">{{ event.title }}</div>
              <div class="text-xs text-[#5C6F82]">{{ event.course_name }}</div>
            </button>
          </div>
        </section>

        <section v-if="selectedEvent" class="surface-card">
          <div class="flex items-center justify-between gap-2 mb-3">
            <span class="badge" :class="typeBadgeClass(selectedEvent.type)">{{ typeLabel(selectedEvent.type) }}</span>
            <button type="button" class="btn btn-ghost text-xs" @click="selectedEvent = null">Tutup</button>
          </div>
          <h2 class="text-lg font-bold text-[#151B22]">{{ selectedEvent.title }}</h2>
          <div class="text-sm text-[#3D4F60] mt-2 flex flex-col gap-1">
            <div><span class="text-[#5C6F82]">Tanggal:</span> {{ formatLong(selectedEvent.date) }}</div>
            <div v-if="selectedEvent.start_time">
              <span class="text-[#5C6F82]">Waktu:</span>
              <span class="font-mono">{{ selectedEvent.start_time }}–{{ selectedEvent.end_time || '...' }}</span>
            </div>
            <div><span class="text-[#5C6F82]">Mata Kuliah:</span> {{ selectedEvent.course_name }}</div>
            <div v-if="selectedEvent.meta"><span class="text-[#5C6F82]">Keterangan:</span> {{ selectedEvent.meta }}</div>
          </div>

          <div v-if="selectedEvent.type !== 'schedule' && selectedEvent.status" class="mt-3">
            <StatusBadge :status="selectedEvent.status" />
          </div>

          <div v-if="selectedEvent.type !== 'schedule' && selectedEvent.progress !== null" class="mt-2 text-xs text-[#5C6F82]">
            Progres tugas: <span class="font-mono font-semibold text-[#151B22]">{{ selectedEvent.progress }}%</span>
          </div>

          <div class="mt-4 pt-3 border-t border-[#DCEAF2]">
            <Link :href="selectedEvent.href" class="btn btn-secondary text-xs">
              Buka halaman {{ selectedEvent.type === 'schedule' ? 'Jadwal' : 'Tugas' }} →
            </Link>
          </div>
        </section>
      </aside>
    </div>
  </AppLayout>
</template>
