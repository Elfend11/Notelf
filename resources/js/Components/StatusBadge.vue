<script setup>
import { computed } from 'vue';

const props = defineProps({
  status: { type: String, default: 'belum' },
});

const labels = {
  belum: 'Belum Dimulai',
  sedang: 'Sedang Dikerjakan',
  menunggu: 'Menunggu',
  selesai: 'Selesai',
};

const classes = {
  belum: 'badge-ice',
  sedang: 'badge-warning',
  menunggu: 'badge-muted',
  selesai: 'badge-success',
};

const key = computed(() => (props.status && labels[props.status] ? props.status : 'belum'));
const label = computed(() => labels[key.value]);
const badgeClass = computed(() => classes[key.value]);
</script>

<template>
  <span class="badge" :class="badgeClass">{{ label }}</span>
</template>
