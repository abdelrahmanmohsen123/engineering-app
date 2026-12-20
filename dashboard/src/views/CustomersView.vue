<template>
  <div class="space-y-6">
    <h1 class="text-2xl font-extrabold">العملاء وإدارة علاقات العملاء (CRM)</h1>
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
      <div class="lg:col-span-2 card-premium p-5">
        <h2 class="font-bold mb-3">قائمة العملاء ({{ customers.length }})</h2>
        <div class="overflow-x-auto">
          <table class="w-full text-sm">
            <thead><tr class="border-b text-right text-slate-500"><th class="py-2">العميل</th><th>الهاتف</th><th>النوع</th><th>المشروعات</th></tr></thead>
            <tbody>
              <tr v-for="c in customers" :key="c.id" class="border-b border-slate-100">
                <td class="py-2 font-semibold">{{ c.name }}</td>
                <td>{{ c.phone }}</td>
                <td>{{ c.type === 'company' ? 'شركة' : 'فرد' }}</td>
                <td>{{ c.projects_count }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <div class="card-premium p-5 space-y-3">
        <h2 class="font-bold">طلبات الموقع والعملاء المحتملون (Leads)</h2>
        <div v-for="l in leads" :key="l.id" class="p-3 rounded-xl bg-slate-50 border border-slate-200 space-y-1 text-sm">
          <div class="font-bold">{{ l.name }} <span class="text-xs text-teal-700">({{ l.status }})</span></div>
          <div class="text-xs text-slate-500">{{ l.phone }} • {{ l.location }} • {{ l.project_type }}</div>
          <button v-if="l.status !== 'converted'" @click="convert(l.id)" class="mt-1 px-3 py-1 rounded-lg bg-[#0D9488] text-white text-xs font-bold">
            تحويل إلى عميل فعلي
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { api } from '@/lib/api';

const customers = ref<any[]>([]);
const leads = ref<any[]>([]);

async function load() {
  const [cRes, lRes] = await Promise.all([api.get('/customers'), api.get('/leads')]);
  customers.value = cRes.data.data?.data || cRes.data.data || [];
  leads.value = lRes.data.data?.data || lRes.data.data || [];
}

async function convert(id: number) {
  await api.post(`/leads/${id}/convert`);
  await load();
}

onMounted(load);
</script>
