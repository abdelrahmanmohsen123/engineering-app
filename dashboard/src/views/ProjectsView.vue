<template>
  <div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
      <div>
        <h1 class="text-2xl font-extrabold">إدارة المشروعات ومراكز التكلفة</h1>
        <p class="text-sm text-slate-500">متابعة العقود والميزانية والتكاليف ونسب الإنجاز لكل مشروع</p>
      </div>
      <input v-model="search" placeholder="بحث باسم المشروع أو الكود..." class="px-4 py-2 rounded-xl border border-slate-300 bg-white text-sm w-64" />
    </div>

    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-5">
      <RouterLink
        v-for="p in filtered"
        :key="p.id"
        :to="`/projects/${p.id}`"
        class="card-premium p-5 hover:border-[#0D9488] transition flex flex-col justify-between gap-4"
      >
        <div>
          <div class="flex items-center justify-between text-xs text-slate-500 mb-1">
            <span class="font-mono font-bold text-[#0D9488]">{{ p.code }}</span>
            <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-700">{{ p.status }}</span>
          </div>
          <h2 class="font-extrabold text-lg text-[#0F2942]">{{ p.name }}</h2>
          <div class="text-xs text-slate-500 mt-1">العميل: {{ p.customer?.name }} • {{ p.location }}</div>
        </div>

        <div class="space-y-2 text-xs">
          <div class="flex justify-between">
            <span>نسبة الإنجاز</span>
            <span class="font-bold">{{ p.completion_percentage }}%</span>
          </div>
          <div class="w-full h-2 bg-slate-200 rounded-full overflow-hidden">
            <div class="bg-[#0D9488] h-2" :style="{ width: `${p.completion_percentage}%` }"></div>
          </div>
          <div class="grid grid-cols-2 gap-2 pt-2 border-t border-slate-100">
            <div>
              <div class="text-slate-400">قيمة التعاقد</div>
              <div class="font-bold text-sm">{{ formatEGP(p.financials?.adjusted_contract_value) }}</div>
            </div>
            <div>
              <div class="text-slate-400">الربح المتوقع</div>
              <div class="font-bold text-sm text-teal-700">{{ formatEGP(p.financials?.expected_project_profit) }}</div>
            </div>
          </div>
        </div>
      </RouterLink>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { RouterLink } from 'vue-router';
import { api, formatEGP } from '@/lib/api';

const projects = ref<any[]>([]);
const search = ref('');

const filtered = computed(() => {
  const q = search.value.trim().toLowerCase();
  if (!q) return projects.value;
  return projects.value.filter((p) => p.name.toLowerCase().includes(q) || p.code.toLowerCase().includes(q));
});

onMounted(async () => {
  const { data } = await api.get('/projects');
  projects.value = data.data || [];
});
</script>
