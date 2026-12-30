<script setup>
import { computed } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import ProgressBar from '@/Components/ProgressBar.vue';
import StatusBadge from '@/Components/StatusBadge.vue';
import EmptyState from '@/Components/EmptyState.vue';

const props = defineProps({
  recap: { type: Object, required: true },
  prevMonth: { type: String, default: '' },
  nextMonth: { type: String, default: '' },
  tasks: { type: Array, default: () => [] },
});

const summary = computed(() => props.recap.summary || {});
const byCourse = computed(() => props.recap.by_course || []);
const trend = computed(() => props.recap.trend || []);
const maxTrend = computed(() => Math.max(1, ...trend.value.map((item) => Number(item.total) || 0)));

function barHeight(value) {
  const amount = Number(value) || 0;
  if (amount <= 0) return '3px';
  return `${Math.max(4, Math.round((amount / maxTrend.value) * 100))}%`;
}

function dateOnly(value) {
  return value ? String(value).slice(0, 10) : '';
}
</script>

<template>
  <Head title="Rekap Bulanan — NOTELF" />
  <AppLayout active-nav="rekap">
    <section class="flex flex-wrap items-end justify-between gap-4 mb-6">
      <div>
        <h1 class="text-2xl font-bold text-[#151B22]">Rekap Bulanan</h1>
        <p class="text-sm text-[#5C6F82]">Ringkasan tugas berdasarkan tenggat pada {{ recap.label }}.</p>
      </div>
      <div class="flex items-center gap-2">
        <Link :href="`/recap?month=${prevMonth}`" class="btn btn-secondary text-xs">← Bulan Sebelumnya</Link>
        <span class="badge badge-ice font-mono">{{ recap.period }}</span>
        <Link :href="`/recap?month=${nextMonth}`" class="btn btn-secondary text-xs">Bulan Berikutnya →</Link>
      </div>
    </section>

    <section class="stat-grid mb-6" aria-label="Ringkasan bulanan">
      <div class="stat-card">
        <div class="stat-label">Total Tugas</div>
        <div class="stat-value">{{ summary.total ?? 0 }}</div>
        <div class="stat-hint">Tenggat di bulan ini</div>
      </div>
      <div class="stat-card">
        <div class="stat-label">Selesai</div>
        <div class="stat-value">{{ summary.selesai ?? 0 }}</div>
        <div class="stat-hint">{{ summary.completion_rate ?? 0 }}% completion rate</div>
      </div>
      <div class="stat-card">
        <div class="stat-label">Rata-rata Progres</div>
        <div class="stat-value">{{ summary.avg_progress ?? 0 }}%</div>
        <div class="stat-hint">Seluruh tugas bulan ini</div>
      </div>
      <div class="stat-card">
        <div class="stat-label">Terlambat</div>
        <div class="stat-value">{{ summary.terlambat ?? 0 }}</div>
        <div class="stat-hint">Belum selesai & lewat tenggat</div>
      </div>
    </section>

    <section class="surface-card mb-6">
      <h2 class="text-lg font-semibold mb-3">Distribusi Status</h2>
      <div class="flex flex-wrap gap-2">
        <span class="badge badge-ice">Belum: {{ summary.belum ?? 0 }}</span>
        <span class="badge badge-warning">Sedang: {{ summary.sedang ?? 0 }}</span>
        <span class="badge badge-muted">Menunggu: {{ summary.menunggu ?? 0 }}</span>
        <span class="badge badge-success">Selesai: {{ summary.selesai ?? 0 }}</span>
        <span v-if="summary.terlambat" class="badge badge-danger">Terlambat: {{ summary.terlambat }}</span>
      </div>
    </section>

    <div class="grid grid-cols-1 xl:grid-cols-2 gap-5 mb-6">
      <section class="surface-card">
        <h2 class="text-lg font-semibold mb-3">Breakdown per Mata Kuliah</h2>

        <EmptyState
          v-if="byCourse.length === 0"
          title="Belum ada tugas bulan ini"
          description="Rekap per mata kuliah akan muncul setelah ada tugas dengan tenggat di {{ recap.label }}."
        />

        <div v-else class="table-shell">
          <table class="data-table">
            <thead>
              <tr>
                <th>Mata Kuliah</th>
                <th>Total</th>
                <th>Selesai</th>
                <th>Sedang</th>
                <th>Menunggu</th>
                <th>Terlambat</th>
                <th>Progres</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="item in byCourse" :key="item.course_id || item.course_name">
                <td>
                  <Link
                    v-if="item.course_id"
                    :href="`/courses/${item.course_id}`"
                    class="font-semibold text-[#151B22] hover:underline"
                  >
                    {{ item.course_name }}
                  </Link>
                  <span v-else class="font-semibold text-[#151B22]">{{ item.course_name }}</span>
                </td>
                <td class="font-mono">{{ item.total }}</td>
                <td class="font-mono">{{ item.selesai }}</td>
                <td class="font-mono">{{ item.sedang }}</td>
                <td class="font-mono">{{ item.menunggu }}</td>
                <td class="font-mono" :class="item.terlambat ? 'text-[#DC2626]' : ''">{{ item.terlambat }}</td>
                <td style="min-width: 120px;">
                  <ProgressBar :value="item.avg_progress" :show-label="false" />
                  <div class="text-xs text-[#5C6F82] mt-1 font-mono">{{ item.avg_progress }}%</div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>

      <section class="surface-card">
        <h2 class="text-lg font-semibold mb-1">Tren 6 Bulan</h2>
        <p class="text-xs text-[#5C6F82] mb-2">Jumlah total tugas dan tugas selesai per bulan.</p>

        <div class="chart-bars" role="img" aria-label="Grafik tren tugas enam bulan terakhir">
          <div v-for="item in trend" :key="item.month" class="chart-bar-col">
            <div class="chart-bar-stack">
              <div
                class="chart-bar"
                :style="{ height: barHeight(item.total) }"
                :title="`${item.label}: ${item.total} tugas`"
              />
              <div
                class="chart-bar is-success"
                :style="{ height: barHeight(item.selesai) }"
                :title="`${item.label}: ${item.selesai} selesai`"
              />
            </div>
            <div class="chart-bar-label">{{ item.label }}</div>
            <div class="chart-bar-label">{{ item.selesai }}/{{ item.total }}</div>
          </div>
        </div>

        <div class="flex flex-wrap gap-4 mt-3 text-xs text-[#5C6F82]">
          <span class="inline-flex items-center gap-2">
            <span style="width: 10px; height: 10px; border-radius: 2px; background: #6B8FA5;" /> Total tugas
          </span>
          <span class="inline-flex items-center gap-2">
            <span style="width: 10px; height: 10px; border-radius: 2px; background: #1E8E68;" /> Tugas selesai
          </span>
        </div>
      </section>
    </div>

    <section class="surface-card">
      <h2 class="text-lg font-semibold mb-3">Daftar Tugas {{ recap.label }}</h2>

      <EmptyState
        v-if="tasks.length === 0"
        title="Tidak ada tugas"
        description="Belum ada tugas dengan tenggat di bulan ini."
      />

      <div v-else class="table-shell">
        <table class="data-table">
          <thead>
            <tr>
              <th>Judul</th>
              <th>Mata Kuliah</th>
              <th>Tenggat</th>
              <th>Status</th>
              <th>Progres</th>
            </tr>
          </thead>
          <tbody>
            <tr v-for="task in tasks" :key="task.id">
              <td class="font-semibold text-[#151B22]">{{ task.title }}</td>
              <td>{{ task.course?.name || task.course_name }}</td>
              <td class="font-mono text-xs">{{ dateOnly(task.deadline) }}</td>
              <td><StatusBadge :status="task.status" /></td>
              <td style="min-width: 120px;">
                <ProgressBar :value="task.progress" :status="task.status" :show-label="false" />
                <span class="text-xs font-mono text-[#5C6F82]">{{ task.progress }}%</span>
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>
  </AppLayout>
</template>
