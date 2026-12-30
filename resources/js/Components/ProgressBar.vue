<script setup>
import { computed } from 'vue';

const props = defineProps({
  value: { type: [Number, String], default: 0 },
  label: { type: String, default: '' },
  showLabel: { type: Boolean, default: true },
  status: { type: String, default: '' },
});

const normalized = computed(() => {
  let num = Number(props.value);
  if (!Number.isFinite(num)) {
    const match = String(props.value ?? '').match(/-?\d+(\.\d+)?/);
    num = match ? Number(match[0]) : NaN;
  }
  if (!Number.isFinite(num)) return 0;
  return Math.max(0, Math.min(100, Math.round(num)));
});

const tone = computed(() => {
  if (props.status === 'selesai' || normalized.value >= 100) return 'is-success';
  if (props.status === 'menunggu') return 'is-warning';
  return '';
});
</script>

<template>
  <div class="progress-wrap">
    <div v-if="showLabel" class="progress-meta">
      <span class="progress-label">{{ label || 'Progres' }}</span>
      <span class="progress-value">{{ normalized }}%</span>
    </div>
    <div
      class="progress-track"
      role="progressbar"
      :aria-valuenow="normalized"
      aria-valuemin="0"
      aria-valuemax="100"
      :aria-label="label || 'Progres'"
    >
      <div class="progress-fill" :class="tone" :style="{ width: `${normalized}%` }" />
    </div>
  </div>
</template>
