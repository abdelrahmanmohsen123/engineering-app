<template>
  <div class="space-y-6">
    <h1 class="text-2xl font-extrabold">الموردون ومقاولو الباطن والمستخلصات</h1>
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
      <div class="card-premium p-5">
        <h2 class="font-bold mb-3">الموردون ومقاولو الباطن ({{ suppliers.length }})</h2>
        <div class="space-y-2 max-h-[420px] overflow-y-auto text-sm">
          <div v-for="s in suppliers" :key="s.id" class="p-3 rounded-xl border border-slate-200 flex justify-between">
            <div>
              <div class="font-bold">{{ s.name }}</div>
              <div class="text-xs text-slate-500">{{ s.specialty }} • {{ s.phone }}</div>
            </div>
            <span class="px-2 py-0.5 h-fit rounded-full text-xs" :class="s.type === 'subcontractor' ? 'bg-amber-100 text-amber-800' : 'bg-slate-100'">
              {{ s.type === 'subcontractor' ? 'مقاول باطن' : 'مورد خامات' }}
            </span>
          </div>
        </div>
      </div>

      <div class="card-premium p-5">
        <h2 class="font-bold mb-3">مستخلصات مقاولي الباطن</h2>
        <div class="space-y-2 text-sm">
          <div v-for="c in claims" :key="c.id" class="p-3 rounded-xl bg-slate-50 border border-slate-200">
            <div class="flex justify-between font-bold">
              <span>{{ c.title }}</span>
              <span class="text-[#0D9488]">{{ formatEGP(c.net_amount) }}</span>
            </div>
            <div class="text-xs text-slate-500">{{ c.supplier?.name }} • {{ c.project?.name }} • المدفوع: {{ formatEGP(c.paid_amount) }}</div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { api, formatEGP } from '@/lib/api';

const suppliers = ref<any[]>([]);
const claims = ref<any[]>([]);

onMounted(async () => {
  const [sRes, cRes] = await Promise.all([api.get('/suppliers'), api.get('/subcontractor-claims')]);
  suppliers.value = sRes.data.data || [];
  claims.value = cRes.data.data || [];
});
</script>
