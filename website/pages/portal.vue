<template>
  <div style="font-family: 'Cairo', sans-serif; background: #F8F7F4; color: #0F2942; min-height: 100vh; padding: 32px;">
    <div style="max-width: 960px; margin: 0 auto;">
      <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
        <h1 style="margin: 0;">بوابة متابعة العملاء — Customer Portal</h1>
        <NuxtLink to="/" style="color: #0D9488; text-decoration: none; font-weight: 700;">العودة للموقع ←</NuxtLink>
      </div>

      <!-- Client Login -->
      <div v-if="!token" style="max-width: 420px; margin: 40px auto; background: #fff; padding: 28px; border-radius: 16px; border: 1px solid #e2e8f0;">
        <h2 style="margin-top: 0;">تسجيل دخول العميل</h2>
        <form @submit.prevent="login" style="display: grid; gap: 12px;">
          <input v-model="email" type="email" required placeholder="البريد الإلكتروني" style="padding: 10px; border: 1px solid #cbd5e1; border-radius: 8px;" />
          <input v-model="password" type="password" required placeholder="كلمة المرور" style="padding: 10px; border: 1px solid #cbd5e1; border-radius: 8px;" />
          <button style="background: #0F2942; color: #fff; padding: 12px; border: none; border-radius: 10px; font-weight: 700; cursor: pointer;">دخول</button>
        </form>
        <div style="margin-top: 12px; font-size: 12px; color: #64748b;">حساب تجريبي: client@arkan.eg / Demo@12345</div>
      </div>

      <!-- Authenticated Client Projects -->
      <div v-else style="display: grid; gap: 20px;">
        <div v-for="p in projects" :key="p.id" style="background: #fff; padding: 20px; border-radius: 16px; border: 1px solid #e2e8f0;">
          <div style="display: flex; justify-content: space-between; align-items: center;">
            <div>
              <div style="font-size: 12px; color: #0D9488; font-weight: 700;">{{ p.code }}</div>
              <h2 style="margin: 4px 0;">{{ p.name }}</h2>
            </div>
            <button @click="openProject(p.id)" style="background: #0D9488; color: #fff; padding: 8px 16px; border: none; border-radius: 10px; cursor: pointer; font-weight: 700;">
              عرض المراحل والفواتير
            </button>
          </div>
          <div style="margin-top: 10px; font-size: 14px;">نسبة الإنجاز: <strong>{{ p.completion_percentage }}%</strong></div>
        </div>

        <div v-if="detail" style="background: #fff; padding: 24px; border-radius: 16px; border: 1px solid #0D9488;">
          <h3>تفاصيل {{ detail.project.name }}</h3>
          <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 12px; margin-bottom: 20px;">
            <div style="background: #f8fafc; padding: 12px; border-radius: 10px;">قيمة العقد: <strong>{{ detail.project.contract_value }} ج.م</strong></div>
            <div style="background: #f8fafc; padding: 12px; border-radius: 10px;">إجمالي الفواتير: <strong>{{ detail.project.total_invoiced }} ج.م</strong></div>
            <div style="background: #f8fafc; padding: 12px; border-radius: 10px;">المدفوع: <strong>{{ detail.project.total_paid }} ج.م</strong></div>
            <div style="background: #f8fafc; padding: 12px; border-radius: 10px;">المتبقي المستحق: <strong>{{ detail.project.remaining_due }} ج.م</strong></div>
          </div>

          <h4>مراحل التنفيذ</h4>
          <ul>
            <li v-for="s in detail.stages" :key="s.id">{{ s.name }} — {{ s.completion_percentage }}% ({{ s.status }})</li>
          </ul>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
const config = useRuntimeConfig();
const email = ref('client@arkan.eg');
const password = ref('Demo@12345');
const token = ref('');
const projects = ref<any[]>([]);
const detail = ref<any>(null);

async function login() {
  const res: any = await $fetch(`${config.public.apiBase}/auth/login`, {
    method: 'POST',
    body: { email: email.value, password: password.value },
  });
  token.value = res.token;
  const pRes: any = await $fetch(`${config.public.apiBase}/portal/projects`, {
    headers: { Authorization: `Bearer ${token.value}` },
  });
  projects.value = pRes.data || [];
}

async function openProject(id: number) {
  detail.value = await $fetch(`${config.public.apiBase}/portal/projects/${id}`, {
    headers: { Authorization: `Bearer ${token.value}` },
  });
}
</script>
