<template>
  <div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
      <div>
        <h1 class="text-2xl font-extrabold text-[#0F2942]">لوحة التحكم التنفيذية والمالية</h1>
        <p class="text-sm text-slate-500">جميع المؤشرات محسوبة لحظيًا من قاعدة البيانات والقيود المحاسبية</p>
      </div>
      <button @click="load" class="px-4 py-2 rounded-xl bg-[#0F2942] text-white text-sm font-semibold hover:bg-[#163B5C]">
        تحديث البيانات
      </button>
    </div>

    <div v-if="loading" class="card-premium p-8 text-center text-slate-500">جاري تحميل مؤشرات الأداء...</div>

    <template v-else-if="data">
      <!-- Budget Overrun Early Warning -->
      <div v-if="data.over_budget_alerts?.length" class="p-4 rounded-2xl bg-amber-50 border border-amber-300 text-amber-900">
        <div class="font-bold mb-1">⚠️ إنذار مبكر بتجاوز الميزانية ({{ data.over_budget_alerts.length }} مشروع)</div>
        <div class="flex flex-wrap gap-3 text-sm">
          <RouterLink
            v-for="a in data.over_budget_alerts"
            :key="a.project_id"
            :to="`/projects/${a.project_id}`"
            class="px-3 py-1 rounded-lg bg-white border border-amber-200 hover:bg-amber-100"
          >
            {{ a.name }} ({{ a.code }}) — تجاوز متوقع: <strong>{{ formatEGP(a.overrun) }}</strong>
          </RouterLink>
        </div>
      </div>

      <!-- KPI Grid -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="card-premium p-5">
          <div class="text-xs text-slate-500">قيمة العقود الحالية</div>
          <div class="text-2xl font-extrabold text-[#0F2942] mt-1">{{ formatEGP(data.kpis.current_contracts_value) }}</div>
          <div class="text-xs text-teal-700 mt-1">{{ data.kpis.active_projects }} مشروع نشط • {{ data.kpis.total_customers }} عميل</div>
        </div>
        <div class="card-premium p-5">
          <div class="text-xs text-slate-500">الأرباح المتوقعة</div>
          <div class="text-2xl font-extrabold text-[#0D9488] mt-1">{{ formatEGP(data.kpis.expected_profit) }}</div>
          <div class="text-xs text-slate-500 mt-1">الربح المحاسبي الفعلي: {{ formatEGP(data.kpis.actual_profit) }}</div>
        </div>
        <div class="card-premium p-5">
          <div class="text-xs text-slate-500">أرصدة الخزائن والبنوك</div>
          <div class="text-2xl font-extrabold text-[#0F2942] mt-1">{{ formatEGP(data.kpis.total_treasury_balance) }}</div>
          <div class="text-xs text-slate-500 mt-1">مستحقات العملاء: {{ formatEGP(data.kpis.customer_receivables) }}</div>
        </div>
        <div class="card-premium p-5">
          <div class="text-xs text-slate-500">الالتزامات المستحقة</div>
          <div class="text-2xl font-extrabold text-amber-700 mt-1">{{ formatEGP(data.kpis.supplier_payables + data.kpis.worker_payables) }}</div>
          <div class="text-xs text-slate-500 mt-1">موردون: {{ formatEGP(data.kpis.supplier_payables) }} • عمال: {{ formatEGP(data.kpis.worker_payables) }}</div>
        </div>
      </div>

      <!-- Project Comparison Table -->
      <div class="card-premium p-5">
        <div class="flex items-center justify-between mb-4">
          <h2 class="font-bold text-lg">مقارنة أداء وربحية المشروعات</h2>
          <RouterLink to="/projects" class="text-sm text-[#0D9488] font-semibold">عرض الكل ←</RouterLink>
        </div>
        <div class="overflow-x-auto">
          <table class="w-full text-sm">
            <thead>
              <tr class="border-b border-slate-200 text-slate-500 text-right">
                <th class="py-2">المشروع</th>
                <th class="py-2">الإنجاز</th>
                <th class="py-2">قيمة التعاقد</th>
                <th class="py-2">التكلفة الفعلية</th>
                <th class="py-2">المتوقعة نهائيًا</th>
                <th class="py-2">الربح المتوقع</th>
                <th class="py-2">الهامش</th>
              </tr>
            </thead>
            <tbody>
              <tr v-for="p in data.project_comparison" :key="p.id" class="border-b border-slate-100 hover:bg-slate-50">
                <td class="py-2.5 font-semibold">
                  <RouterLink :to="`/projects/${p.id}`" class="text-[#0F2942] hover:text-[#0D9488]">
                    {{ p.name }} <span class="text-xs text-slate-400">({{ p.code }})</span>
                  </RouterLink>
                </td>
                <td class="py-2.5">
                  <div class="w-24 bg-slate-200 rounded-full h-2 overflow-hidden">
                    <div class="bg-[#0D9488] h-2" :style="{ width: `${p.completion_percentage}%` }"></div>
                  </div>
                  <span class="text-xs text-slate-500">{{ p.completion_percentage }}%</span>
                </td>
                <td class="py-2.5">{{ formatEGP(p.contract_value) }}</td>
                <td class="py-2.5">{{ formatEGP(p.actual_cost) }}</td>
                <td class="py-2.5">{{ formatEGP(p.forecast_cost) }}</td>
                <td class="py-2.5 font-bold" :class="p.expected_profit >= 0 ? 'text-teal-700' : 'text-rose-600'">
                  {{ formatEGP(p.expected_profit) }}
                </td>
                <td class="py-2.5">{{ p.margin_pct }}%</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </template>
  </div>
</template>

<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { RouterLink } from 'vue-router';
import { api, formatEGP } from '@/lib/api';

const data = ref<any>(null);
const loading = ref(true);

async function load() {
  loading.value = true;
  try {
    const res = await api.get('/dashboard/summary');
    data.value = res.data;
  } finally {
    loading.value = false;
  }
}

onMounted(load);
</script>
