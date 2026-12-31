<script setup>
import { computed } from 'vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';

const page = usePage();
const flash = computed(() => page.props.flash || {});

const form = useForm({
  email: '',
  password: '',
  remember: false,
});

function submit() {
  form.post('/login', {
    onFinish: () => form.reset('password'),
  });
}
</script>

<template>
  <Head title="Masuk — NOTELF" />
  <main class="min-h-screen flex items-center justify-center p-6 bg-[#F5F8FB]">
    <div class="w-full max-w-md bg-white/80 backdrop-blur-md border border-[#DCEAF2] rounded-2xl p-8 shadow-sm">
      <div class="mb-6">
        <div class="font-['Space_Grotesk'] text-2xl font-bold text-[#151B22]">NOTELF</div>
        <p class="text-xs text-[#5C6F82]">Your Academic Space.</p>
        <h1 class="mt-5 text-xl font-bold text-[#151B22]">Masuk ke Ruang Akademik</h1>
      </div>

      <div
        v-if="flash.status || flash.error"
        class="alert-banner"
        :class="flash.error ? 'alert-error' : 'alert-success'"
        role="status"
      >
        <span>{{ flash.error || flash.status }}</span>
      </div>

      <form @submit.prevent="submit" class="flex flex-col gap-4">
        <div>
          <label for="email" class="block text-sm font-medium text-[#263746] mb-1">Email</label>
          <input id="email" v-model="form.email" type="email" required autofocus class="w-full px-3.5 py-2.5 rounded-xl border border-[#A9C9DA] bg-white text-[#151B22] text-sm" />
          <p v-if="form.errors.email" class="mt-1 text-xs text-[#DC2626]">{{ form.errors.email }}</p>
        </div>

        <div>
          <label for="password" class="block text-sm font-medium text-[#263746] mb-1">Kata Sandi</label>
          <input id="password" v-model="form.password" type="password" required class="w-full px-3.5 py-2.5 rounded-xl border border-[#A9C9DA] bg-white text-[#151B22] text-sm" />
          <p v-if="form.errors.password" class="mt-1 text-xs text-[#DC2626]">{{ form.errors.password }}</p>
        </div>

        <div class="flex items-center justify-between text-xs">
          <label class="inline-flex items-center gap-2 text-[#3D4F60]">
            <input v-model="form.remember" type="checkbox" class="rounded border-[#A9C9DA]" />
            Ingat saya
          </label>
          <Link href="/forgot-password" class="text-[#263746] underline hover:text-[#151B22]">Lupa kata sandi?</Link>
        </div>

        <button type="submit" class="btn btn-primary w-full mt-2" :disabled="form.processing">
          {{ form.processing ? 'Memproses...' : 'Masuk' }}
        </button>
      </form>

      <p class="mt-6 text-center text-xs text-[#5C6F82]">
        Belum punya akun?
        <Link href="/register" class="font-semibold text-[#151B22] underline">Daftar sekarang</Link>
      </p>
    </div>
  </main>
</template>
