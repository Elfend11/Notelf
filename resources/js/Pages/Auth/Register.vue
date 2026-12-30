<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';

const form = useForm({
  name: '',
  email: '',
  password: '',
  password_confirmation: '',
});

function submit() {
  form.post('/register', {
    onFinish: () => form.reset('password', 'password_confirmation'),
  });
}
</script>

<template>
  <Head title="Daftar — NOTELF" />
  <main class="min-h-screen flex items-center justify-center p-6 bg-[#F5F8FB]">
    <div class="w-full max-w-md bg-white/80 backdrop-blur-md border border-[#DCEAF2] rounded-2xl p-8 shadow-sm">
      <div class="mb-6">
        <div class="font-['Space_Grotesk'] text-2xl font-bold text-[#151B22]">NOTELF</div>
        <p class="text-xs text-[#5C6F82]">Your Academic Space.</p>
        <h1 class="mt-5 text-xl font-bold text-[#151B22]">Buat Akun Mahasiswa</h1>
      </div>

      <form @submit.prevent="submit" class="flex flex-col gap-4">
        <div>
          <label for="name" class="block text-sm font-medium text-[#263746] mb-1">Nama Lengkap</label>
          <input id="name" v-model="form.name" type="text" required autofocus class="w-full px-3.5 py-2.5 rounded-xl border border-[#A9C9DA] bg-white text-[#151B22] text-sm" />
          <p v-if="form.errors.name" class="mt-1 text-xs text-[#DC2626]">{{ form.errors.name }}</p>
        </div>

        <div>
          <label for="email" class="block text-sm font-medium text-[#263746] mb-1">Email</label>
          <input id="email" v-model="form.email" type="email" required class="w-full px-3.5 py-2.5 rounded-xl border border-[#A9C9DA] bg-white text-[#151B22] text-sm" />
          <p v-if="form.errors.email" class="mt-1 text-xs text-[#DC2626]">{{ form.errors.email }}</p>
        </div>

        <div>
          <label for="password" class="block text-sm font-medium text-[#263746] mb-1">Kata Sandi</label>
          <input id="password" v-model="form.password" type="password" required class="w-full px-3.5 py-2.5 rounded-xl border border-[#A9C9DA] bg-white text-[#151B22] text-sm" />
          <p v-if="form.errors.password" class="mt-1 text-xs text-[#DC2626]">{{ form.errors.password }}</p>
        </div>

        <div>
          <label for="password_confirmation" class="block text-sm font-medium text-[#263746] mb-1">Konfirmasi Kata Sandi</label>
          <input id="password_confirmation" v-model="form.password_confirmation" type="password" required class="w-full px-3.5 py-2.5 rounded-xl border border-[#A9C9DA] bg-white text-[#151B22] text-sm" />
        </div>

        <button type="submit" class="btn btn-primary w-full mt-2" :disabled="form.processing">
          {{ form.processing ? 'Mendaftar...' : 'Daftar' }}
        </button>
      </form>

      <p class="mt-6 text-center text-xs text-[#5C6F82]">
        Sudah punya akun?
        <Link href="/login" class="font-semibold text-[#151B22] underline">Masuk di sini</Link>
      </p>
    </div>
  </main>
</template>
