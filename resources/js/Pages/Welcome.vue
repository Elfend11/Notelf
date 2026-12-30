<script setup>
import { Head } from '@inertiajs/vue3';

defineProps({
  appName: String,
  dbVersion: String,
});
</script>

<template>
  <Head title="NOTELF V2 — Siap" />
  <main class="min-h-screen flex items-center justify-center p-6 bg-[#F5F8FB]">
    <div class="max-w-lg w-full bg-white/80 backdrop-blur-md border border-[#DCEAF2] rounded-2xl p-8 shadow-sm">
      <p class="font-mono text-xs uppercase tracking-widest text-[#6B8FA5]">{{ appName }}</p>
      <h1 class="mt-2 text-2xl font-bold text-[#151B22]">Inisialisasi Laravel 13 + Vue 3 + Inertia.js Berhasil</h1>
      <p class="mt-3 text-sm text-[#3D4F60]">
        Terhubung ke MariaDB <span class="font-mono font-semibold text-[#151B22]">{{ dbVersion }}</span>.
      </p>
    </div>
  </main>
</template>
