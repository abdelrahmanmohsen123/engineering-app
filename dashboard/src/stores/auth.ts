import { defineStore } from 'pinia';
import { ref, computed } from 'vue';
import { api } from '@/lib/api';

export interface AuthUser {
  id: number;
  name: string;
  email: string;
  role: string;
  company_id: number | null;
  permissions: string[];
}

export interface CompanyInfo {
  id: number;
  name: string;
  name_en?: string;
  slug: string;
  primary_color: string;
  accent_color: string;
  currency: string;
}

export const useAuthStore = defineStore('auth', () => {
  const token = ref<string | null>(localStorage.getItem('bf_token'));
  const user = ref<AuthUser | null>(JSON.parse(localStorage.getItem('bf_user') || 'null'));
  const company = ref<CompanyInfo | null>(JSON.parse(localStorage.getItem('bf_company') || 'null'));
  const locale = ref<'ar' | 'en'>('ar');

  const isAuthenticated = computed(() => !!token.value && !!user.value);

  function hasPermission(perm: string): boolean {
    if (!user.value) return false;
    return user.value.permissions.includes('*') || user.value.permissions.includes(perm);
  }

  function toggleLocale() {
    locale.value = locale.value === 'ar' ? 'en' : 'ar';
    document.documentElement.dir = locale.value === 'ar' ? 'rtl' : 'ltr';
    document.documentElement.lang = locale.value;
  }

  async function login(email: string, password: string) {
    const { data } = await api.post('/auth/login', { email, password });
    token.value = data.token;
    user.value = data.user;
    company.value = data.company;
    localStorage.setItem('bf_token', data.token);
    localStorage.setItem('bf_user', JSON.stringify(data.user));
    localStorage.setItem('bf_company', JSON.stringify(data.company));
  }

  async function logout() {
    try {
      await api.post('/auth/logout');
    } catch {
      // ignore
    }
    token.value = null;
    user.value = null;
    company.value = null;
    localStorage.removeItem('bf_token');
    localStorage.removeItem('bf_user');
    localStorage.removeItem('bf_company');
  }

  return { token, user, company, locale, isAuthenticated, hasPermission, toggleLocale, login, logout };
});
