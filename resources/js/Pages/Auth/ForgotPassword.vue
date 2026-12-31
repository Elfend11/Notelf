<script setup>
import { computed } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';

const page = usePage();
const flash = computed(() => page.props.flash || {});

const form = useForm({ email: '' });
</script>

<template>
  <Head title="Lupa Kata Sandi — NOTELF" />
  <main class="min-h-screen flex items-center justify-center p-6 bg-[#F5F8FB]">
    <div class="w-full max-w-md bg-white/80 backdrop-blur-md border border-[#DCEAF2] rounded-2xl p-8 shadow-sm">
      <h1 class="text-xl font-bold text-[#151B22]">Reset Kata Sandi</h1>
      <p class="mt-1 text-xs text-[#5C6F82]">Masukkan email akunmu untuk menerima tautan reset.</p>

      <div
        v-if="flash.status || flash.error"
        class="alert-banner mt-4"
        :class="flash.error ? 'alert-error' : 'alert-success'"
        role="status"
      >
        <span>{{ flash.error || flash.status }}</span>
      </div>

      <form @submit.prevent="form.post('/forgot-password')" class="mt-5 flex flex-col gap-4">
        <div>
          <label for="email" class="block text-sm font-medium text-[#263746] mb-1">Email</label>
          <input id="email" v-model="form.email" type="email" required class="w-full px-3.5 py-2.5 rounded-xl border border-[#A9C9DA] bg-white text-[#151B22] text-sm" />
          <p v-if="form.errors.email" class="mt-1 text-xs text-[#DC2626]">{{ form.errors.email }}</p>
        </div>

        <button type="submit" class="btn btn-primary w-full" :disabled="form.processing">Kirim Tautan Reset</button>
      </form>

      <p class="mt-6 text-center text-xs">
        <Link href="/login" class="text-[#263746] underline">← Kembali ke halaman masuk</Link>
      </p>
    </div>
  </main>
</template>
