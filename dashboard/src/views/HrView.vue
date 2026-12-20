<template>
  <div class="space-y-6">
    <h1 class="text-2xl font-extrabold">الموظفون وإدارة الموارد البشرية (HR)</h1>
    <div class="card-premium p-5 overflow-x-auto">
      <table class="w-full text-sm">
        <thead><tr class="border-b text-right text-slate-500"><th class="py-2">الاسم</th><th>الوظيفة</th><th>القسم</th><th>الراتب الأساسي</th><th>البدلات</th><th>الإجمالي</th></tr></thead>
        <tbody>
          <tr v-for="e in employees" :key="e.id" class="border-b border-slate-100">
            <td class="py-2 font-semibold">{{ e.name }}</td>
            <td>{{ e.job_title }}</td>
            <td>{{ e.department }}</td>
            <td>{{ formatEGP(e.basic_salary) }}</td>
            <td>{{ formatEGP(e.allowances) }}</td>
            <td class="font-bold text-teal-700">{{ formatEGP(Number(e.basic_salary) + Number(e.allowances)) }}</td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>

<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { api, formatEGP } from '@/lib/api';

const employees = ref<any[]>([]);
onMounted(async () => {
  const { data } = await api.get('/employees');
  employees.value = data.data || [];
});
</script>
