<script setup>
import { computed } from 'vue';
import { Head } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import ProgressBar from '@/Components/ProgressBar.vue';
import EmptyState from '@/Components/EmptyState.vue';

const props = defineProps({
  insights: { type: Object, required: true },
});

const totals = computed(() => props.insights.totals || {});
const statements = computed(() => props.insights.statements || []);
const perCourse = computed(() => props.insights.per_course || []);
const weeklyActivity = computed(() => props.insights.weekly_activity || []);
const monthlySummary = computed(() => props.insights.monthly_summary || {});

const maxWeekly = computed(() =>
  Math.max(
    1,
    ...weeklyActivity.value.flatMap((week) => [Number(week.logs) || 0, Number(week.completed) || 0])
  )
);

function weeklyHeight(value) {
  const amount = Number(value) || 0;
  if (amount <= 0) return '3px';
  return `${Math.max(4, Math.round((amount / maxWeekly.value) * 100))}%`;
}
</script>

<template>
  <Head title="Academic Insights — NOTELF" />
  <AppLayout active-nav="insights">
    <section class="mb-6">
      <h1 class="text-2xl font-bold text-[#151B22]">Academic Productivity Insights</h1>
      <p class="text-sm text-[#5C6F82]">Statistik aktual dan ringkasan yang dihitung langsung dari data akademikmu.</p>
    </section>

    <section class="stat-grid mb-6" aria-label="Statistik utama">
      <div class="stat-card">
        <div class="stat-label">Total Tugas</div>
        <div class="stat-value">{{ totals.tasks ?? 0 }}</div>
        <div class="stat-hint">{{ totals.active ?? 0 }} masih aktif</div>
      </div>
      <div class="stat-card">
        <div class="stat-label">Tugas Selesai</div>
        <div class="stat-value">{{ totals.completed ?? 0 }}</div>
        <div class="stat-hint">{{ totals.completion_rate ?? 0 }}% completion rate</div>
      </div>
      <div class="stat-card">
        <div class="stat-label">Rata-rata Progres</div>
        <div class="stat-value">{{ totals.avg_progress ?? 0 }}%</div>
        <div class="stat-hint">Seluruh tugas</div>
      </div>
      <div class="stat-card">
        <div class="stat-label">Terlambat</div>
        <div class="stat-value">{{ totals.overdue ?? 0 }}</div>
        <div class="stat-hint">{{ totals.upcoming_week ?? 0 }} tenggat 7 hari ke depan</div>
      </div>
    </section>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-5 mb-6">
      <section class="surface-card xl:col-span-2">
        <h2 class="text-lg font-semibold mb-3">Ringkasan Data Akademik</h2>
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
          <div class="p-3 rounded-xl bg-[#EEF4F8]">
            <div class="stat-label">Mata Kuliah</div>
            <div class="text-xl font-bold text-[#151B22]">{{ totals.courses ?? 0 }}</div>
          </div>
          <div class="p-3 rounded-xl bg-[#EEF4F8]">
            <div class="stat-label">Jadwal</div>
            <div class="text-xl font-bold text-[#151B22]">{{ totals.schedules ?? 0 }}</div>
          </div>
          <div class="p-3 rounded-xl bg-[#EEF4F8]">
            <div class="stat-label">Catatan</div>
            <div class="text-xl font-bold text-[#151B22]">{{ totals.notes ?? 0 }}</div>
          </div>
          <div class="p-3 rounded-xl bg-[#EEF4F8]">
            <div class="stat-label">Log Progres</div>
            <div class="text-xl font-bold text-[#151B22]">{{ totals.logs ?? 0 }}</div>
          </div>
          <div class="p-3 rounded-xl bg-[#EEF4F8]">
            <div class="stat-label">Tepat Waktu</div>
            <div class="text-xl font-bold text-[#1E8E68]">{{ totals.on_time_completions ?? 0 }}</div>
          </div>
          <div class="p-3 rounded-xl bg-[#EEF4F8]">
            <div class="stat-label">Terlambat Selesai</div>
            <div class="text-xl font-bold text-[#B45309]">{{ totals.late_completions ?? 0 }}</div>
          </div>
          <div class="p-3 rounded-xl bg-[#EEF4F8]">
            <div class="stat-label">Log 30 Hari</div>
            <div class="text-xl font-bold text-[#151B22]">{{ totals.logs_last_30_days ?? 0 }}</div>
          </div>
          <div class="p-3 rounded-xl bg-[#EEF4F8]">
            <div class="stat-label">Hari Aktif (30 hari)</div>
            <div class="text-xl font-bold text-[#151B22]">{{ totals.active_log_days_30 ?? 0 }}</div>
          </div>
        </div>
      </section>

      <section class="surface-card">
        <h2 class="text-lg font-semibold mb-2">Bulan Ini</h2>
        <p class="text-xs text-[#5C6F82] mb-4">Ringkasan tugas dengan tenggat bulan berjalan.</p>
        <div class="flex flex-col gap-3">
          <ProgressBar
            :value="monthlySummary.completion_rate ?? 0"
            label="Completion rate bulan ini"
            :status="(monthlySummary.completion_rate ?? 0) >= 100 ? 'selesai' : ''"
          />
          <div class="flex flex-wrap gap-2 text-xs">
            <span class="badge badge-ice">Total: {{ monthlySummary.total ?? 0 }}</span>
            <span class="badge badge-success">Selesai: {{ monthlySummary.selesai ?? 0 }}</span>
            <span class="badge badge-warning">Sedang: {{ monthlySummary.sedang ?? 0 }}</span>
            <span class="badge badge-muted">Menunggu: {{ monthlySummary.menunggu ?? 0 }}</span>
          </div>
          <div class="text-xs text-[#5C6F82]">
            Rata-rata progres bulan ini <span class="font-semibold text-[#151B22]">{{ monthlySummary.avg_progress ?? 0 }}%</span>
          </div>
        </div>
      </section>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-2 gap-5 mb-6">
      <section class="surface-card">
        <h2 class="text-lg font-semibold mb-3">Temuan Produktivitas</h2>
        <ul class="flex flex-col gap-2.5 list-none p-0 m-0">
          <li v-for="(statement, index) in statements" :key="index" class="p-3 rounded-xl bg-[#EEF4F8] text-sm text-[#3D4F60]">
            {{ statement }}
          </li>
        </ul>
      </section>

      <section class="surface-card">
        <h2 class="text-lg font-semibold mb-1">Aktivitas Mingguan</h2>
        <p class="text-xs text-[#5C6F82] mb-2">8 minggu terakhir: log progres dan tugas selesai.</p>

        <div class="chart-bars" role="img" aria-label="Grafik aktivitas mingguan">
          <div v-for="week in weeklyActivity" :key="week.week_start" class="chart-bar-col">
            <div class="chart-bar-stack">
              <div
                class="chart-bar"
                :style="{ height: weeklyHeight(week.logs) }"
                :title="`${week.logs} log progres`"
              />
              <div
                class="chart-bar is-success"
                :style="{ height: weeklyHeight(week.completed) }"
                :title="`${week.completed} tugas selesai`"
              />
            </div>
            <div class="chart-bar-label">{{ week.label }}</div>
            <div class="chart-bar-label">{{ week.logs }}/{{ week.completed }}</div>
          </div>
        </div>

        <div class="flex flex-wrap gap-4 mt-3 text-xs text-[#5C6F82]">
          <span class="inline-flex items-center gap-2">
            <span style="width: 10px; height: 10px; border-radius: 2px; background: #6B8FA5;" /> Log progres
          </span>
          <span class="inline-flex items-center gap-2">
            <span style="width: 10px; height: 10px; border-radius: 2px; background: #1E8E68;" /> Tugas selesai
          </span>
        </div>
      </section>
    </div>

    <section class="surface-card">
      <h2 class="text-lg font-semibold mb-3">Progres per Mata Kuliah</h2>

      <EmptyState
        v-if="perCourse.length === 0"
        title="Belum ada data tugas per mata kuliah"
        description="Tambahkan tugas dengan mata kuliah untuk melihat perbandingan progres."
      />

      <div v-else class="grid grid-cols-1 md:grid-cols-2 gap-4">
        <article v-for="course in perCourse" :key="course.course_id || course.course_name" class="p-4 rounded-xl bg-[#EEF4F8]">
          <div class="flex items-center justify-between gap-2 mb-2">
            <h3 class="font-semibold text-sm text-[#151B22]">{{ course.course_name }}</h3>
            <span class="mono-meta">{{ course.selesai }}/{{ course.total }} selesai</span>
          </div>
          <ProgressBar :value="course.avg_progress" label="Rata-rata progres" />
          <div class="text-xs text-[#5C6F82] mt-1.5">
            Completion rate {{ course.completion_rate }}% · rata-rata progres {{ course.avg_progress }}%
          </div>
        </article>
      </div>
    </section>
  </AppLayout>
</template>
