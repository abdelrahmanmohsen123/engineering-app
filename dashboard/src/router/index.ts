import { createRouter, createWebHistory } from 'vue-router';
import { useAuthStore } from '@/stores/auth';

const router = createRouter({
  history: createWebHistory(),
  routes: [
    { path: '/login', name: 'login', component: () => import('@/views/LoginView.vue'), meta: { guest: true } },
    {
      path: '/',
      component: () => import('@/layouts/AdminLayout.vue'),
      children: [
        { path: '', name: 'dashboard', component: () => import('@/views/DashboardView.vue') },
        { path: 'projects', name: 'projects', component: () => import('@/views/ProjectsView.vue') },
        { path: 'projects/:id', name: 'project-detail', component: () => import('@/views/ProjectDetailView.vue') },
        { path: 'customers', name: 'customers', component: () => import('@/views/CustomersView.vue') },
        { path: 'materials', name: 'materials', component: () => import('@/views/MaterialsView.vue') },
        { path: 'suppliers', name: 'suppliers', component: () => import('@/views/SuppliersView.vue') },
        { path: 'workers', name: 'workers', component: () => import('@/views/WorkersTimesheetView.vue') },
        { path: 'hr', name: 'hr', component: () => import('@/views/HrView.vue') },
        { path: 'expenses', name: 'expenses', component: () => import('@/views/ExpensesView.vue') },
        { path: 'invoices', name: 'invoices', component: () => import('@/views/InvoicesView.vue') },
        { path: 'accounting', name: 'accounting', component: () => import('@/views/AccountingView.vue') },
        { path: 'reports', name: 'reports', component: () => import('@/views/ReportsView.vue') },
        { path: 'ai', name: 'ai', component: () => import('@/views/AiAssistantView.vue') },
        { path: 'cms', name: 'cms', component: () => import('@/views/CmsSettingsView.vue') },
      ],
    },
  ],
});

router.beforeEach((to) => {
  const auth = useAuthStore();
  if (!to.meta.guest && !auth.isAuthenticated) {
    return { name: 'login' };
  }
  if (to.meta.guest && auth.isAuthenticated) {
    return { name: 'dashboard' };
  }
});

export default router;
