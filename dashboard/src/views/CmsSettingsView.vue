<template>
  <div class="space-y-6">
    <h1 class="text-2xl font-extrabold">إدارة الموقع الإلكتروني (CMS) وإعدادات الشركة</h1>
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
      <div class="card-premium p-5 space-y-3">
        <h2 class="font-bold">الهوية البصرية وبيانات الشركة</h2>
        <div class="text-sm space-y-2" v-if="auth.company">
          <div><strong>اسم الشركة:</strong> {{ auth.company.name }}</div>
          <div><strong>رابط الموقع العام (Slug):</strong> <code class="bg-slate-100 px-2 py-0.5 rounded">{{ auth.company.slug }}</code></div>
          <div><strong>العملة:</strong> {{ auth.company.currency }}</div>
        </div>
      </div>

      <div class="card-premium p-5 space-y-3">
        <h2 class="font-bold">عناصر محتوى الموقع المنشورة ({{ cmsItems.length }})</h2>
        <div class="space-y-2 max-h-[360px] overflow-y-auto text-sm">
          <div v-for="it in cmsItems" :key="it.id" class="p-3 rounded-xl bg-slate-50 border border-slate-200">
            <div class="text-xs text-[#0D9488] font-bold uppercase">{{ it.item_type }}</div>
            <div class="font-bold">{{ it.title }}</div>
            <div class="text-xs text-slate-600">{{ it.content }}</div>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { onMounted, ref } from 'vue';
import { api } from '@/lib/api';
import { useAuthStore } from '@/stores/auth';

const auth = useAuthStore();
const cmsItems = ref<any[]>([]);

onMounted(async () => {
  const { data } = await api.get('/cms/items');
  cmsItems.value = data.data || [];
});
</script>
