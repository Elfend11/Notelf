<script setup>
import { Head, useForm } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';

const props = defineProps({ user: Object });

const profileForm = useForm({
  name: props.user.name,
  email: props.user.email,
});

const passwordForm = useForm({
  current_password: '',
  password: '',
  password_confirmation: '',
});
</script>

<template>
  <Head title="Profil Akun — NOTELF" />
  <AppLayout active-nav="profil">
    <h1 class="text-2xl font-bold text-[#151B22] mb-6">Profil & Keamanan Akun</h1>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
      <section class="surface-card">
        <h2 class="text-lg font-semibold mb-4">Informasi Pribadi</h2>
        <form @submit.prevent="profileForm.put('/profile')" class="flex flex-col gap-4">
          <div>
            <label for="name" class="block text-sm font-medium text-[#263746] mb-1">Nama</label>
            <input id="name" v-model="profileForm.name" type="text" required class="w-full px-3.5 py-2.5 rounded-xl border border-[#A9C9DA]" />
            <p v-if="profileForm.errors.name" class="mt-1 text-xs text-[#DC2626]">{{ profileForm.errors.name }}</p>
          </div>
          <div>
            <label for="email" class="block text-sm font-medium text-[#263746] mb-1">Email</label>
            <input id="email" v-model="profileForm.email" type="email" required class="w-full px-3.5 py-2.5 rounded-xl border border-[#A9C9DA]" />
            <p v-if="profileForm.errors.email" class="mt-1 text-xs text-[#DC2626]">{{ profileForm.errors.email }}</p>
          </div>
          <button type="submit" class="btn btn-primary self-start" :disabled="profileForm.processing">Simpan Profil</button>
        </form>
      </section>

      <section class="surface-card">
        <h2 class="text-lg font-semibold mb-4">Ubah Kata Sandi</h2>
        <form @submit.prevent="passwordForm.put('/profile/password', { onSuccess: () => passwordForm.reset() })" class="flex flex-col gap-4">
          <div>
            <label for="current_password" class="block text-sm font-medium text-[#263746] mb-1">Kata Sandi Saat Ini</label>
            <input id="current_password" v-model="passwordForm.current_password" type="password" required class="w-full px-3.5 py-2.5 rounded-xl border border-[#A9C9DA]" />
            <p v-if="passwordForm.errors.current_password" class="mt-1 text-xs text-[#DC2626]">{{ passwordForm.errors.current_password }}</p>
          </div>
          <div>
            <label for="new_password" class="block text-sm font-medium text-[#263746] mb-1">Kata Sandi Baru</label>
            <input id="new_password" v-model="passwordForm.password" type="password" required class="w-full px-3.5 py-2.5 rounded-xl border border-[#A9C9DA]" />
            <p v-if="passwordForm.errors.password" class="mt-1 text-xs text-[#DC2626]">{{ passwordForm.errors.password }}</p>
          </div>
          <div>
            <label for="confirm_password" class="block text-sm font-medium text-[#263746] mb-1">Konfirmasi Kata Sandi Baru</label>
            <input id="confirm_password" v-model="passwordForm.password_confirmation" type="password" required class="w-full px-3.5 py-2.5 rounded-xl border border-[#A9C9DA]" />
          </div>
          <button type="submit" class="btn btn-primary self-start" :disabled="passwordForm.processing">Perbarui Kata Sandi</button>
        </form>
      </section>
    </div>
  </AppLayout>
</template>
