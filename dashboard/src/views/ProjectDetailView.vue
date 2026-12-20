<template>
  <div v-if="project && fin" class="space-y-6">
    <!-- Hero Summary Header -->
    <div class="card-premium p-6 flex flex-wrap items-center justify-between gap-4 bg-gradient-to-l from-[#0F2942] to-[#173B5E] text-white">
      <div>
        <div class="text-xs text-teal-300 font-mono">{{ project.code }} • {{ project.status }}</div>
        <h1 class="text-2xl font-extrabold mt-1">{{ project.name }}</h1>
        <div class="text-sm text-slate-200 mt-1">العميل: {{ project.customer?.name }} • الموقع: {{ project.location }}</div>
      </div>
      <div class="text-center bg-white/10 px-6 py-3 rounded-2xl">
        <div class="text-xs text-slate-200">نسبة الإنجاز</div>
        <div class="text-3xl font-extrabold text-teal-300">{{ fin.completion_percentage }}%</div>
      </div>
    </div>

    <!-- Authoritative Financial KPI Strip -->
    <div class="grid grid-cols-2 md:grid-cols-4 lg:grid-cols-6 gap-3">
      <div class="card-premium p-4">
        <div class="text-xs text-slate-500">قيمة التعاقد المعدلة</div>
        <div class="text-lg font-extrabold mt-1">{{ formatEGP(fin.adjusted_contract_value) }}</div>
      </div>
      <div class="card-premium p-4">
        <div class="text-xs text-slate-500">المدفوع من العميل</div>
        <div class="text-lg font-extrabold text-teal-700 mt-1">{{ formatEGP(fin.customer_payments) }}</div>
      </div>
      <div class="card-premium p-4">
        <div class="text-xs text-slate-500">المتبقي من الفواتير</div>
        <div class="text-lg font-extrabold text-amber-700 mt-1">{{ formatEGP(fin.customer_receivable) }}</div>
      </div>
      <div class="card-premium p-4">
        <div class="text-xs text-slate-500">التكلفة الفعلية حتى الآن</div>
        <div class="text-lg font-extrabold mt-1">{{ formatEGP(fin.actual_recognized_costs) }}</div>
      </div>
      <div class="card-premium p-4">
        <div class="text-xs text-slate-500">التكلفة النهائية المتوقعة</div>
        <div class="text-lg font-extrabold mt-1">{{ formatEGP(fin.forecast_final_cost) }}</div>
      </div>
      <div class="card-premium p-4 border-teal-500">
        <div class="text-xs text-slate-500">صافي الربح المتوقع ({{ fin.expected_profit_margin_pct }}%)</div>
        <div class="text-lg font-extrabold text-[#0D9488] mt-1">{{ formatEGP(fin.expected_project_profit) }}</div>
      </div>
    </div>

    <!-- Cost Breakdown & Cash Flow -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
      <div class="card-premium p-5 space-y-3">
        <h2 class="font-bold text-base">توزيع تكاليف المشروع الفعلية</h2>
        <div v-for="row in costRows" :key="row.label" class="space-y-1">
          <div class="flex justify-between text-sm">
            <span>{{ row.label }}</span>
            <span class="font-bold">{{ formatEGP(row.value) }}</span>
          </div>
          <div class="w-full bg-slate-100 h-2.5 rounded-full overflow-hidden">
            <div class="h-2.5 rounded-full" :class="row.color" :style="{ width: `${pct(row.value)}%` }"></div>
          </div>
        </div>
      </div>

      <div class="card-premium p-5 grid grid-cols-2 gap-4 text-sm">
        <div><div class="text-slate-500">صافي الفواتير المعتمدة</div><div class="font-bold text-base">{{ formatEGP(fin.net_posted_invoices) }}</div></div>
        <div><div class="text-slate-500">الجزء غير المفوتر من العقد</div><div class="font-bold text-base">{{ formatEGP(fin.unbilled_contract_value) }}</div></div>
        <div><div class="text-slate-500">المدفوع من تكلفة المشروع</div><div class="font-bold text-base">{{ formatEGP(fin.paid_project_costs) }}</div></div>
        <div><div class="text-slate-500">الالتزامات غير المسددة</div><div class="font-bold text-base text-rose-600">{{ formatEGP(fin.unpaid_project_liabilities) }}</div></div>
        <div><div class="text-slate-500">تكلفة الإكمال المتوقعة</div><div class="font-bold text-base">{{ formatEGP(fin.estimated_cost_to_complete) }}</div></div>
        <div><div class="text-slate-500">صافي التدفق النقدي</div><div class="font-bold text-base text-teal-700">{{ formatEGP(fin.net_cash_flow) }}</div></div>
      </div>
    </div>

    <!-- Tabs -->
    <div class="card-premium p-5 space-y-4">
      <div class="flex flex-wrap gap-2 border-b border-slate-200 pb-3">
        <button
          v-for="t in tabs"
          :key="t.id"
          @click="activeTab = t.id"
          class="px-3.5 py-1.5 rounded-xl text-sm font-semibold transition"
          :class="activeTab === t.id ? 'bg-[#0F2942] text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'"
        >
          {{ t.label }}
        </button>
      </div>

      <!-- Stages Tab -->
      <div v-if="activeTab === 'stages'" class="space-y-3">
        <div v-for="s in project.stages" :key="s.id" class="p-3 rounded-xl border border-slate-200 flex items-center justify-between">
          <div>
            <div class="font-bold">{{ s.name }}</div>
            <div class="text-xs text-slate-500">الوزن النسبي: {{ s.weight }}% • الميزانية: {{ formatEGP(s.budget) }}</div>
          </div>
          <div class="text-left">
            <span class="px-2.5 py-1 rounded-full text-xs bg-teal-50 text-teal-800 font-bold">{{ s.completion_percentage }}% ({{ s.status }})</span>
          </div>
        </div>
      </div>

      <!-- BOQ Tab -->
      <div v-else-if="activeTab === 'boq'" class="overflow-x-auto">
        <table class="w-full text-sm">
          <thead><tr class="border-b text-right text-slate-500"><th class="py-2">البند</th><th>الوحدة</th><th>الكمية</th><th>التكلفة</th><th>البيع</th><th>الهامش</th></tr></thead>
          <tbody>
            <tr v-for="b in project.boq_items" :key="b.id" class="border-b border-slate-100">
              <td class="py-2 font-semibold">{{ b.item_name }}</td>
              <td>{{ b.unit }}</td>
              <td>{{ b.quantity }}</td>
              <td>{{ formatEGP(b.total_cost) }}</td>
              <td>{{ formatEGP(b.total_sell) }}</td>
              <td class="text-teal-700 font-bold">{{ b.expected_margin_pct }}%</td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Invoices Tab -->
      <div v-else-if="activeTab === 'invoices'" class="overflow-x-auto">
        <table class="w-full text-sm">
          <thead><tr class="border-b text-right text-slate-500"><th class="py-2">رقم الفاتورة</th><th>النوع</th><th>التاريخ</th><th>الإجمالي</th><th>المدفوع</th><th>الحالة</th></tr></thead>
          <tbody>
            <tr v-for="inv in project.invoices" :key="inv.id" class="border-b border-slate-100">
              <td class="py-2 font-mono font-bold">{{ inv.invoice_number }}</td>
              <td>{{ inv.invoice_type }}</td>
              <td>{{ inv.issue_date }}</td>
              <td>{{ formatEGP(inv.total) }}</td>
              <td>{{ formatEGP(inv.paid_amount) }}</td>
              <td><span class="px-2 py-0.5 rounded-full bg-slate-100 text-xs">{{ inv.status }}</span></td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- Daily Reports Tab -->
      <div v-else-if="activeTab === 'reports'" class="space-y-3">
        <div v-for="r in project.daily_reports" :key="r.id" class="p-4 rounded-xl bg-slate-50 border border-slate-200">
          <div class="flex justify-between text-xs text-slate-500 mb-1">
            <span>{{ r.report_date }} — {{ r.engineer?.name }}</span>
            <span>عدد العمال: {{ r.workers_count }}</span>
          </div>
          <p class="text-sm font-medium">{{ r.work_summary }}</p>
          <div v-if="r.materials_used_summary" class="text-xs text-slate-600 mt-1">الخامات: {{ r.materials_used_summary }}</div>
        </div>
      </div>

      <!-- Materials / Workers / Expenses / Contracts fallback -->
      <div v-else class="text-sm text-slate-600">
        عدد السجلات المرتبطة بهذا القسم:
        <strong>
          {{ activeTab === 'materials' ? project.material_movements?.length : activeTab === 'workers' ? project.worker_timesheets?.length : activeTab === 'expenses' ? project.expenses?.length : project.contracts?.length }}
        </strong>
      </div>
    </div>
  </div>
  <div v-else class="card-premium p-8 text-center text-slate-500">جاري تحميل تفاصيل المشروع...</div>
</template>

<script setup lang="ts">
import { computed, onMounted, ref } from 'vue';
import { useRoute } from 'vue-router';
import { api, formatEGP } from '@/lib/api';

const route = useRoute();
const project = ref<any>(null);
const fin = ref<any>(null);
const activeTab = ref('stages');

const tabs = [
  { id: 'stages', label: 'مراحل التنفيذ' },
  { id: 'boq', label: 'جدول الكميات BOQ' },
  { id: 'invoices', label: 'الفواتير والمدفوعات' },
  { id: 'materials', label: 'الخامات' },
  { id: 'workers', label: 'العمال واليوميات' },
  { id: 'expenses', label: 'المصروفات' },
  { id: 'contracts', label: 'العقود' },
  { id: 'reports', label: 'التقارير اليومية' },
];

const costRows = computed(() => {
  if (!fin.value) return [];
  return [
    { label: 'الخامات', value: fin.value.cost_breakdown.materials, color: 'bg-[#0F2942]' },
    { label: 'العمالة', value: fin.value.cost_breakdown.labor, color: 'bg-[#0D9488]' },
    { label: 'مقاولو الباطن', value: fin.value.cost_breakdown.subcontractors, color: 'bg-amber-500' },
    { label: 'المصاريف المباشرة الأخرى', value: fin.value.cost_breakdown.other_direct, color: 'bg-slate-500' },
  ];
});

function pct(val: number): number {
  const total = fin.value?.actual_recognized_costs || 1;
  return Math.min(100, Math.round((val / total) * 100));
}

onMounted(async () => {
  const { data } = await api.get(`/projects/${route.params.id}`);
  project.value = data.data;
  fin.value = data.financials;
});
</script>
