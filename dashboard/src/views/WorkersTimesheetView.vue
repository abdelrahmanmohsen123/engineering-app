<template>
  <div class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
      <div>
        <h1 class="text-2xl font-extrabold">العمال واليوميات (شاشة إدخال سريعة بنمط Excel)</h1>
        <p class="text-sm text-slate-500">تسجيل حضور مجموعة كبيرة من العمال بسرعة مع حساب تلقائي للمستحقات والقيود المحاسبية</p>
      </div>
      <div class="flex gap-2">
        <select v-model="selectedProjectId" class="px-3 py-2 rounded-xl border border-slate-300 bg-white text-sm">
          <option v-for="p in projects" :key="p.id" :value="p.id">{{ p.name }} ({{ p.code }})</option>
        </select>
        <input v-model="workDate" type="date" class="px-3 py-2 rounded-xl border border-slate-300 bg-white text-sm" />
        <button @click="saveBulk" :disabled="saving" class="px-4 py-2 rounded-xl bg-[#0D9488] text-white font-bold text-sm hover:bg-teal-700">
          {{ saving ? 'جاري الحفظ...' : 'حفظ اليومية الجماعية' }}
        </button>
      </div>
    </div>

    <div v-if="savedMsg" class="p-3 rounded-xl bg-teal-50 border border-teal-300 text-teal-800 text-sm font-semibold">{{ savedMsg }}</div>

    <!-- Excel-style Grid -->
    <div class="card-premium p-4 overflow-x-auto">
      <table class="w-full text-sm border-collapse">
        <thead>
          <tr class="bg-[#0F2942] text-white text-right">
            <th class="p-2.5">العامل</th>
            <th class="p-2.5">التخصص</th>
            <th class="p-2.5">الحضور</th>
            <th class="p-2.5">اليومية</th>
            <th class="p-2.5">ساعات إضافية</th>
            <th class="p-2.5">مكافأة</th>
            <th class="p-2.5">خصم</th>
            <th class="p-2.5">الصافي المستحق</th>
          </tr>
        </thead>
        <tbody>
          <tr v-for="row in gridRows" :key="row.worker_id" class="border-b border-slate-200 hover:bg-slate-50">
            <td class="p-2 font-semibold">{{ row.name }}</td>
            <td class="p-2 text-slate-500">{{ row.craft }}</td>
            <td class="p-2">
              <select v-model="row.attendance_status" class="border rounded px-2 py-1 text-xs">
                <option value="present">حاضر (يوم كامل)</option>
                <option value="half_day">نصف يوم</option>
                <option value="absent">غائب</option>
              </select>
            </td>
            <td class="p-2"><input v-model.number="row.rate_applied" type="number" class="w-24 border rounded px-2 py-1" /></td>
            <td class="p-2"><input v-model.number="row.overtime_hours" type="number" class="w-16 border rounded px-2 py-1" /></td>
            <td class="p-2"><input v-model.number="row.bonus" type="number" class="w-20 border rounded px-2 py-1" /></td>
            <td class="p-2"><input v-model.number="row.deduction" type="number" class="w-20 border rounded px-2 py-1" /></td>
            <td class="p-2 font-bold text-teal-700">{{ formatEGP(calcRow(row)) }}</td>
          </tr>
        </tbody>
      </table>
    </div>
  </div>
</template>

<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { api, formatEGP } from '@/lib/api';

const projects = ref<any[]>([]);
const selectedProjectId = ref<number | null>(null);
const workDate = ref(new Date().toISOString().slice(0, 10));
const gridRows = ref<any[]>([]);
const saving = ref(false);
const savedMsg = ref('');

function calcRow(r: any): number {
  const factor = r.attendance_status === 'absent' ? 0 : r.attendance_status === 'half_day' ? 0.5 : 1;
  const base = factor * Number(r.rate_applied || 0);
  const ot = Number(r.overtime_hours || 0) * (Number(r.rate_applied || 0) / 8);
  return Math.max(0, Math.round(base + ot + Number(r.bonus || 0) - Number(r.deduction || 0)));
}

async function saveBulk() {
  if (!selectedProjectId.value) return;
  saving.value = true;
  savedMsg.value = '';
  try {
    const rows = gridRows.value
      .filter((r) => r.attendance_status !== 'absent')
      .map((r) => ({
        worker_id: r.worker_id,
        project_id: selectedProjectId.value,
        work_date: workDate.value,
        attendance_status: r.attendance_status,
        units_completed: r.attendance_status === 'half_day' ? 0.5 : 1,
        rate_applied: r.rate_applied,
        overtime_hours: r.overtime_hours,
        bonus: r.bonus,
        deduction: r.deduction,
      }));
    const { data } = await api.post('/worker-timesheets/bulk', { rows });
    savedMsg.value = `تم حفظ ${data.count} سجل يومية وترحيل القيود المحاسبية بنجاح.`;
  } finally {
    saving.value = false;
  }
}

onMounted(async () => {
  const [pRes, wRes] = await Promise.all([api.get('/projects'), api.get('/workers')]);
  projects.value = pRes.data.data || [];
  if (projects.value.length) selectedProjectId.value = projects.value[0].id;
  gridRows.value = (wRes.data.data || []).slice(0, 15).map((w: any) => ({
    worker_id: w.id,
    name: w.name,
    craft: w.craft,
    attendance_status: 'present',
    rate_applied: Number(w.default_rate),
    overtime_hours: 0,
    bonus: 0,
    deduction: 0,
  }));
});
</script>
