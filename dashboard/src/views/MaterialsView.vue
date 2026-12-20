<template>
  <div class="space-y-6">
    <h1 class="text-2xl font-extrabold">الخامات والمخزون والمشتريات</h1>
    <div class="card-premium p-5 overflow-x-auto">
      <table class="w-full text-sm">
        <thead><tr class="border-b text-right text-slate-500"><th class="py-2">الكود</th><th>الخامة</th><th>التصنيف</th><th>الوحدة</th><th>الرصيد المتاح</th><th>متوسط التكلفة</th></tr></thead>
        <tbody>
          <tr v-for="m in materials.slice(0, 40)" :key="m.id" class="border-b border-slate-100">
            <td class="py-2 font-mono text-xs">{{ m.sku }}</td>
            <td class="font-semibold">{{ m.name }}</td>
            <td>{{ m.category }}</td>
            <td>{{ m.unit }}</td>
            <td :class="Number(m.stock_quantity) <= Number(m.reorder_level) ? 'text-rose-600 font-bold' : ''">{{ m.stock_quantity }}</td>
            <td>{{ formatEGP(m.average_cost) }}</td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>

<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { api, formatEGP } from '@/lib/api';

const materials = ref<any[]>([]);
onMounted(async () => {
  const { data } = await api.get('/materials');
  materials.value = data.data || [];
});
</script>
