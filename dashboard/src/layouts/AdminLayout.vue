<template>
  <div class="min-h-screen flex bg-[#F8F7F4]">
    <!-- Sidebar -->
    <aside class="w-64 bg-[#0F2942] text-white flex flex-col shrink-0">
      <div class="p-5 border-b border-white/10">
        <div class="flex items-center gap-3">
          <div class="w-10 h-10 rounded-xl bg-[#0D9488] flex items-center justify-center font-extrabold text-lg">BF</div>
          <div>
            <div class="font-bold text-base leading-tight">BuildFlow ERP</div>
            <div class="text-xs text-slate-300 truncate max-w-[150px]">{{ auth.company?.name || 'منصة المكاتب الهندسية' }}</div>
          </div>
        </div>
      </div>

      <nav class="flex-1 p-3 space-y-1 overflow-y-auto text-sm">
        <RouterLink
          v-for="item in navItems"
          :key="item.to"
          :to="item.to"
          class="flex items-center gap-3 px-3 py-2.5 rounded-xl transition hover:bg-white/10"
          active-class="bg-[#0D9488] text-white font-bold shadow-sm"
        >
          <component :is="item.icon" class="w-4 h-4 shrink-0" />
          <span>{{ auth.locale === 'ar' ? item.labelAr : item.labelEn }}</span>
        </RouterLink>
      </nav>

      <div class="p-4 border-t border-white/10 text-xs space-y-2">
        <div class="font-semibold">{{ auth.user?.name }}</div>
        <div class="text-slate-300">{{ auth.user?.role }}</div>
        <div class="flex gap-2 pt-1">
          <button @click="auth.toggleLocale()" class="flex-1 px-2 py-1.5 rounded-lg bg-white/10 hover:bg-white/20">
            {{ auth.locale === 'ar' ? 'EN' : 'عربي' }}
          </button>
          <button @click="handleLogout" class="flex-1 px-2 py-1.5 rounded-lg bg-rose-500/20 text-rose-200 hover:bg-rose-500/30">
            خروج
          </button>
        </div>
      </div>
    </aside>

    <!-- Main Content -->
    <main class="flex-1 min-w-0 p-6 overflow-y-auto">
      <RouterView />
    </main>
  </div>
</template>

<script setup lang="ts">
import { RouterLink, RouterView, useRouter } from 'vue-router';
import {
  LayoutDashboard, FolderKanban, Users, Package, Truck, HardHat,
  UserCog, Receipt, FileText, Landmark, BarChart3, Sparkles, Globe
} from 'lucide-vue-next';
import { useAuthStore } from '@/stores/auth';

const auth = useAuthStore();
const router = useRouter();

const navItems = [
  { to: '/', labelAr: 'لوحة التحكم', labelEn: 'Dashboard', icon: LayoutDashboard },
  { to: '/projects', labelAr: 'المشروعات', labelEn: 'Projects', icon: FolderKanban },
  { to: '/customers', labelAr: 'العملاء و CRM', labelEn: 'CRM & Customers', icon: Users },
  { to: '/materials', labelAr: 'الخامات والمخزون', labelEn: 'Materials', icon: Package },
  { to: '/suppliers', labelAr: 'الموردون ومقاولو الباطن', labelEn: 'Suppliers', icon: Truck },
  { to: '/workers', labelAr: 'العمال واليوميات', labelEn: 'Workers & Grid', icon: HardHat },
  { to: '/hr', labelAr: 'الموظفون والمرتبات', labelEn: 'HR & Payroll', icon: UserCog },
  { to: '/expenses', labelAr: 'المصروفات', labelEn: 'Expenses', icon: Receipt },
  { to: '/invoices', labelAr: 'الفواتير والمدفوعات', labelEn: 'Invoices', icon: FileText },
  { to: '/accounting', labelAr: 'المحاسبة والقيود', labelEn: 'Accounting', icon: Landmark },
  { to: '/reports', labelAr: 'التقارير المالية', labelEn: 'Reports', icon: BarChart3 },
  { to: '/ai', labelAr: 'المساعد الذكي AI', labelEn: 'AI Assistant', icon: Sparkles },
  { to: '/cms', labelAr: 'الموقع والإعدادات', labelEn: 'CMS & Settings', icon: Globe },
];

async function handleLogout() {
  await auth.logout();
  router.push({ name: 'login' });
}
</script>
