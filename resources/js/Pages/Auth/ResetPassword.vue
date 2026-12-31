<script setup>
import { Head, useForm } from '@inertiajs/vue3';

const props = defineProps({ token: String, email: String });

const form = useForm({
  token: props.token,
  email: props.email || '',
  password: '',
  password_confirmation: '',
});
</script>

<template>
  <Head title="Kata Sandi Baru — NOTELF" />
  <main class="min-h-screen flex items-center justify-center p-6 bg-[#F5F8FB]">
    <div class="w-full max-w-md bg-white/80 backdrop-blur-md border border-[#DCEAF2] rounded-2xl p-8 shadow-sm">
      <h1 class="text-xl font-bold text-[#151B22]">Atur Kata Sandi Baru</h1>
      <form @submit.prevent="form.post('/reset-password')" class="mt-5 flex flex-col gap-4">
        <div>
          <label for="email" class="block text-sm font-medium text-[#263746] mb-1">Email</label>
          <input id="email" v-model="form.email" type="email" required class="w-full px-3.5 py-2.5 rounded-xl border border-[#A9C9DA] bg-white text-[#151B22] text-sm" />
          <p v-if="form.errors.email" class="mt-1 text-xs text-[#DC2626]">{{ form.errors.email }}</p>
        </div>
        <div>
          <label for="password" class="block text-sm font-medium text-[#263746] mb-1">Kata Sandi Baru</label>
          <input id="password" v-model="form.password" type="password" required class="w-full px-3.5 py-2.5 rounded-xl border border-[#A9C9DA] bg-white text-[#151B22] text-sm" />
          <p v-if="form.errors.password" class="mt-1 text-xs text-[#DC2626]">{{ form.errors.password }}</p>
        </div>
        <div>
          <label for="password_confirmation" class="block text-sm font-medium text-[#263746] mb-1">Konfirmasi Kata Sandi</label>
          <input id="password_confirmation" v-model="form.password_confirmation" type="password" required class="w-full px-3.5 py-2.5 rounded-xl border border-[#A9C9DA] bg-white text-[#151B22] text-sm" />
        </div>
        <p v-if="form.errors.token" class="text-xs text-[#DC2626]">{{ form.errors.token }}</p>
        <button type="submit" class="btn btn-primary w-full" :disabled="form.processing">Simpan Kata Sandi</button>
      </form>
    </div>
  </main>
</template>
