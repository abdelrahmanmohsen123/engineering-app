<template>
  <div class="space-y-6">
    <h1 class="text-2xl font-extrabold">إدارة المصروفات ودورة الاعتماد</h1>
    <div class="card-premium p-5 overflow-x-auto">
      <table class="w-full text-sm">
        <thead><tr class="border-b text-right text-slate-500"><th class="py-2">التاريخ</th><th>التصنيف</th><th>المشروع</th><th>المبلغ</th><th>الحالة</th><th>إجراء</th></tr></thead>
        <tbody>
          <tr v-for="e in expenses.slice(0, 40)" :key="e.id" class="border-b border-slate-100">
            <td class="py-2">{{ e.expense_date }}</td>
            <td class="font-semibold">{{ e.category }}</td>
            <td>{{ e.project?.name || 'مصروف إداري' }}</td>
            <td class="font-bold">{{ formatEGP(e.amount) }}</td>
            <td><span class="px-2 py-0.5 rounded-full text-xs" :class="e.status === 'approved' ? 'bg-teal-100 text-teal-800' : 'bg-amber-100 text-amber-800'">{{ e.status }}</span></td>
            <td>
              <button v-if="e.status === 'pending'" @click="approve(e.id)" class="px-2.5 py-1 rounded-lg bg-[#0D9488] text-white text-xs font-bold">اعتماد</button>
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

const expenses = ref<any[]>([]);
async function load() {
  const { data } = await api.get('/expenses');
  expenses.value = data.data || [];
}
async function approve(id: number) {
  await api.post(`/expenses/${id}/approve`);
  await load();
}
onMounted(load);
</script>
