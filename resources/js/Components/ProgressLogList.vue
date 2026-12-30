<script setup>
import { computed } from 'vue';
import EmptyState from '@/Components/EmptyState.vue';

const props = defineProps({
  logs: { type: Array, default: () => [] },
});

// Urutkan secara kronologis (oldest first) meski data dari backend terturut terbaru.
const sortedLogs = computed(() => {
  const list = [...(props.logs || [])];
  return list.sort((a, b) => {
    const aDate = String(a.log_date);
    const bDate = String(b.log_date);
    if (aDate !== bDate) {
      return aDate < bDate ? -1 : 1;
    }
    return (a.id ?? 0) - (b.id ?? 0);
  });
});
</script>

<template>
  <div>
    <EmptyState
      v-if="!logs || logs.length === 0"
      title="Belum ada aktivitas progres"
      description="Catat progres harian untuk tugas ini."
    />


    <div v-else class="timeline">
      <div v-for="log in sortedLogs" :key="log.id" class="timeline-item">
        <span class="timeline-dot" aria-hidden="true" />
        <div class="timeline-body">
          <div class="flex flex-wrap items-center justify-between gap-2 mb-1.5">
            <span class="font-mono text-xs text-[#5C6F82]">{{ String(log.log_date).slice(0, 10) }}</span>
            <span class="badge badge-ice">{{ log.progress }}%</span>
          </div>

          <p class="text-sm font-semibold text-[#151B22] whitespace-pre-line">{{ log.activity }}</p>

          <div v-if="log.result" class="mt-2 text-xs text-[#3D4F60]">
            <span class="font-semibold">Hasil:</span> {{ log.result }}
          </div>
          <div v-if="log.obstacle" class="mt-1 text-xs text-[#3D4F60]">
            <span class="font-semibold">Kendala:</span> {{ log.obstacle }}
          </div>
          <div v-if="log.next_plan" class="mt-1 text-xs text-[#3D4F60]">
            <span class="font-semibold">Rencana berikutnya:</span> {{ log.next_plan }}
          </div>
        </div>
      </div>
    </div>
  </div>
</template>
