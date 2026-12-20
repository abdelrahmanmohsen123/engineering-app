<template>
  <div class="space-y-6">
    <div class="flex items-center justify-between">
      <h1 class="text-2xl font-extrabold">التقارير المالية (ميزان المراجعة وقائمة الدخل)</h1>
      <a :href="`${apiBase}/reports/export/project-profitability`" target="_blank" class="px-4 py-2 rounded-xl bg-[#0D9488] text-white text-sm font-bold">
        تصدير ربحية المشروعات Excel/CSV
      </a>
    </div>

    <div v-if="tb" class="card-premium p-5">
      <div class="flex justify-between items-center mb-3">
        <h2 class="font-bold">ميزان المراجعة</h2>
        <span class="px-3 py-1 rounded-full text-xs font-bold" :class="tb.is_balanced ? 'bg-teal-100 text-teal-800' : 'bg-rose-100 text-rose-800'">
          {{ tb.is_balanced ? 'متوازن 100%' : 'غير متوازن' }}
        </span>
      </div>
      <table class="w-full text-sm">
        <thead><tr class="border-b text-right text-slate-500"><th class="py-2">الكود</th><th>الحساب</th><th>مدين</th><th>دائن</th><th>الرصيد</th></tr></thead>
        <tbody>
          <tr v-for="i in tb.items" :key="i.account_id" class="border-b border-slate-100">
            <td class="py-2 font-mono">{{ i.code }}</td>
            <td class="font-semibold">{{ i.name_ar }}</td>
            <td>{{ formatEGP(i.debit) }}</td>
            <td>{{ formatEGP(i.credit) }}</td>
            <td class="font-bold">{{ formatEGP(i.balance) }}</td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>

<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { api, formatEGP } from '@/lib/api';

const apiBase = import.meta.env.VITE_API_BASE_URL || 'http://127.0.0.1:8000/api/v1';
const tb = ref<any>(null);
onMounted(async () => {
  const { data } = await api.get('/reports/trial-balance');
  tb.value = data;
});
</script>
