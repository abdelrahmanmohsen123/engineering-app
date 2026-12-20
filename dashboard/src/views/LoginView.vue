<template>
  <div class="min-h-screen flex items-center justify-center bg-gradient-to-br from-[#0F2942] via-[#163B5C] to-[#0D9488] p-4">
    <div class="w-full max-w-md bg-white rounded-2xl shadow-2xl p-8 space-y-6">
      <div class="text-center space-y-2">
        <div class="w-14 h-14 mx-auto rounded-2xl bg-[#0F2942] text-white flex items-center justify-center font-extrabold text-2xl">BF</div>
        <h1 class="text-2xl font-extrabold text-[#0F2942]">BuildFlow ERP</h1>
        <p class="text-sm text-slate-500">نظام إدارة المكاتب الهندسية وشركات التشطيبات والمقاولات</p>
      </div>

      <form @submit.prevent="submit" class="space-y-4">
        <div>
          <label class="block text-sm font-semibold mb-1">البريد الإلكتروني</label>
          <input v-model="email" type="email" required class="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:border-[#0D9488] focus:outline-none" />
        </div>
        <div>
          <label class="block text-sm font-semibold mb-1">كلمة المرور</label>
          <input v-model="password" type="password" required class="w-full px-4 py-2.5 rounded-xl border border-slate-300 focus:border-[#0D9488] focus:outline-none" />
        </div>
        <div v-if="error" class="p-3 rounded-xl bg-rose-50 text-rose-700 text-sm">{{ error }}</div>
        <button :disabled="loading" class="w-full py-3 rounded-xl bg-[#0F2942] hover:bg-[#163B5C] text-white font-bold transition">
          {{ loading ? 'جاري تسجيل الدخول...' : 'تسجيل الدخول' }}
        </button>
      </form>

      <div class="pt-4 border-t border-slate-100 text-xs text-slate-500 space-y-1">
        <div class="font-bold text-slate-700">حسابات العرض التجريبي (ARKAN Engineering):</div>
        <div>صاحب المكتب: <code class="bg-slate-100 px-1 rounded">owner@arkan.eg</code> / <code class="bg-slate-100 px-1 rounded">Demo@12345</code></div>
        <div>مهندس الموقع: <code class="bg-slate-100 px-1 rounded">engineer@arkan.eg</code> / <code class="bg-slate-100 px-1 rounded">Demo@12345</code></div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref } from 'vue';
import { useRouter } from 'vue-router';
import { useAuthStore } from '@/stores/auth';

const auth = useAuthStore();
const router = useRouter();
const email = ref('owner@arkan.eg');
const password = ref('Demo@12345');
const loading = ref(false);
const error = ref('');

async function submit() {
  loading.value = true;
  error.value = '';
  try {
    await auth.login(email.value, password.value);
    router.push({ name: 'dashboard' });
  } catch (e: any) {
    error.value = e?.response?.data?.message || 'تعذر تسجيل الدخول. تأكد من تشغيل Backend API.';
  } finally {
    loading.value = false;
  }
}
</script>
