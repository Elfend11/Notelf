<script setup>
import { computed, ref, watch } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';

defineProps({
  activeNav: {
    type: String,
    default: 'dashboard',
  },
});

const page = usePage();
const drawerOpen = ref(false);
const flashVisible = ref(true);

const flash = computed(() => page.props.flash || {});

watch(
  () => [flash.value.status, flash.value.error],
  () => {
    flashVisible.value = true;
  }
);

const navItems = [
  { key: 'dashboard', label: 'Dashboard', href: '/' },
  { key: 'courses', label: 'Mata Kuliah', href: '/courses' },
  { key: 'jadwal', label: 'Jadwal', href: '/schedules' },
  { key: 'tugas', label: 'Tugas', href: '/tasks' },
  { key: 'catatan', label: 'Catatan', href: '/notes' },
  { key: 'kalender', label: 'Kalender', href: '/calendar' },
  { key: 'rekap', label: 'Rekap Bulanan', href: '/recap' },
  { key: 'insights', label: 'Insights', href: '/insights' },
];
</script>

<template>
  <div class="app-shell">
    <!-- Mobile & Tablet Topbar -->
    <header class="mobile-topbar">
      <button
        type="button"
        class="btn btn-ghost"
        aria-label="Buka menu navigasi"
        :aria-expanded="drawerOpen"
        @click="drawerOpen = !drawerOpen"
      >
        ☰ Menu
      </button>
      <span class="font-['Space_Grotesk'] text-lg font-bold tracking-tight text-[#151B22]">NOTELF</span>
      <Link
        href="/tasks"
        class="btn btn-primary"
        style="min-height: 36px; padding: 0 14px;"
        @click="drawerOpen = false"
      >
        + Tugas
      </Link>
    </header>

    <!-- Drawer Backdrop -->
    <div
      class="sidebar-backdrop"
      :class="{ 'is-open': drawerOpen }"
      aria-hidden="true"
      @click="drawerOpen = false"
    />

    <!-- Persistent Desktop Sidebar / Slide-over Mobile Drawer -->
    <aside class="sidebar" :class="{ 'is-open': drawerOpen }" aria-label="Navigasi utama">
      <div class="sidebar-nav-section">
        <div class="px-3 pb-6 border-b border-[#DCEAF2]">
          <Link href="/" class="block" @click="drawerOpen = false">
            <div class="font-['Space_Grotesk'] text-xl font-bold tracking-tight text-[#151B22]">NOTELF</div>
            <div class="text-xs text-[#5C6F82] mt-0.5">Your Academic Space.</div>
          </Link>
        </div>

        <nav class="mt-6" aria-label="Menu akademik">
          <ul class="flex flex-col gap-2 list-none p-0 m-0">
            <li v-for="item in navItems" :key="item.key">
              <Link
                :href="item.href"
                class="flex items-center min-h-[44px] px-4 rounded-full text-sm transition-colors"
                :class="activeNav === item.key ? 'nav-link-active' : 'nav-link-idle font-medium'"
                @click="drawerOpen = false"
              >
                {{ item.label }}
              </Link>
            </li>
          </ul>
        </nav>
      </div>

      <div class="sidebar-bottom">
        <Link
          href="/profile"
          class="flex items-center min-h-[44px] px-4 rounded-full text-sm transition-colors"
          :class="activeNav === 'profil' ? 'nav-link-active' : 'nav-link-idle font-medium'"
          @click="drawerOpen = false"
        >
          Profil
        </Link>
        <Link
          href="/logout"
          method="post"
          as="button"
          class="flex items-center min-h-[44px] px-4 rounded-full text-sm font-medium text-left nav-link-idle transition-colors"
          @click="drawerOpen = false"
        >
          Logout
        </Link>
      </div>
    </aside>

    <!-- Main Workspace -->
    <main class="workspace-main">
      <div
        v-if="flashVisible && (flash.error || flash.status)"
        class="alert-banner"
        :class="flash.error ? 'alert-error' : 'alert-success'"
        role="status"
      >
        <span>{{ flash.error || flash.status }}</span>
        <button type="button" class="btn btn-ghost text-xs" @click="flashVisible = false">Tutup</button>
      </div>
      <slot />
    </main>
  </div>
</template>
