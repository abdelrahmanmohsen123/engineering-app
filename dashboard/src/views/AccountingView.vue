<template>
  <div class="space-y-6">
    <h1 class="text-2xl font-extrabold">النظام المحاسبي (القيد المزدوج ودليل الحسابات)</h1>
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
      <div class="card-premium p-5">
        <h2 class="font-bold mb-3">دليل الحسابات ({{ accounts.length }})</h2>
        <div class="space-y-1.5 max-h-[420px] overflow-y-auto text-sm">
          <div v-for="a in accounts" :key="a.id" class="flex justify-between p-2 rounded-lg bg-slate-50">
            <span><strong class="font-mono text-[#0D9488]">{{ a.code }}</strong> — {{ a.name_ar }}</span>
            <span class="text-xs text-slate-500">{{ a.type }}</span>
          </div>
        </div>
      </div>

      <div class="card-premium p-5">
        <h2 class="font-bold mb-3">أحدث القيود اليومية المرحلة</h2>
        <div class="space-y-3 max-h-[420px] overflow-y-auto text-sm">
          <div v-for="je in entries.slice(0, 20)" :key="je.id" class="p-3 rounded-xl border border-slate-200">
            <div class="flex justify-between font-bold text-xs text-slate-600 mb-1">
              <span class="font-mono text-[#0F2942]">{{ je.entry_number }}</span>
              <span>{{ je.entry_date }}</span>
            </div>
            <div class="font-semibold mb-1">{{ je.description }}</div>
            <div v-for="l in je.lines" :key="l.id" class="flex justify-between text-xs text-slate-600">
              <span>{{ l.account?.code }} {{ l.account?.name_ar }}</span>
              <span>مدين: {{ formatEGP(l.debit) }} | دائن: {{ formatEGP(l.credit) }}</span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { api, formatEGP } from '@/lib/api';

const accounts = ref<any[]>([]);
const entries = ref<any[]>([]);
onMounted(async () => {
  const [aRes, jRes] = await Promise.all([api.get('/accounts'), api.get('/journal-entries')]);
  accounts.value = aRes.data.data || [];
  entries.value = jRes.data.data || [];
});
</script>
