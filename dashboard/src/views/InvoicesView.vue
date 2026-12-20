<template>
  <div class="space-y-6">
    <h1 class="text-2xl font-extrabold">الفواتير والمدفوعات</h1>
    <div class="card-premium p-5 overflow-x-auto">
      <table class="w-full text-sm">
        <thead><tr class="border-b text-right text-slate-500"><th class="py-2">رقم الفاتورة</th><th>النوع</th><th>المشروع</th><th>الإجمالي</th><th>المدفوع</th><th>الحالة</th><th>طباعة</th></tr></thead>
        <tbody>
          <tr v-for="i in invoices.slice(0, 40)" :key="i.id" class="border-b border-slate-100">
            <td class="py-2 font-mono font-bold">{{ i.invoice_number }}</td>
            <td>{{ i.invoice_type }}</td>
            <td>{{ i.project?.name || '-' }}</td>
            <td class="font-bold">{{ formatEGP(i.total) }}</td>
            <td class="text-teal-700">{{ formatEGP(i.paid_amount) }}</td>
            <td><span class="px-2 py-0.5 rounded-full bg-slate-100 text-xs">{{ i.status }}</span></td>
            <td>
              <a :href="`${apiBase}/invoices/${i.id}/print`" target="_blank" class="text-xs text-[#0D9488] underline">RTL PDF/طباعة</a>
            </td>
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
const invoices = ref<any[]>([]);
onMounted(async () => {
  const { data } = await api.get('/invoices');
  invoices.value = data.data || [];
});
</script>
