<?php

namespace App\Enums;

enum UserRole: string
{
    case SUPER_ADMIN = 'super_admin';
    case COMPANY_OWNER = 'company_owner';
    case ADMIN = 'admin';
    case ACCOUNTANT = 'accountant';
    case PROJECT_MANAGER = 'project_manager';
    case SITE_ENGINEER = 'site_engineer';
    case HR = 'hr';
    case PURCHASING_OFFICER = 'purchasing_officer';
    case EMPLOYEE = 'employee';
    case CLIENT = 'client';

    /** @return list<string> */
    public function permissions(): array
    {
        return match ($this) {
            self::SUPER_ADMIN => ['*'],
            self::COMPANY_OWNER => [
                'dashboard.view', 'crm.view', 'crm.manage',
                'projects.view', 'projects.manage', 'stages.manage', 'boq.manage', 'change_orders.approve',
                'materials.view', 'materials.manage', 'suppliers.view', 'suppliers.manage',
                'workers.view', 'workers.manage', 'workers.settle',
                'hr.view', 'hr.manage', 'payroll.approve',
                'expenses.view', 'expenses.create', 'expenses.approve',
                'invoices.view', 'invoices.manage', 'payments.manage',
                'accounting.view', 'accounting.post', 'reports.view', 'profit.view',
                'ai.use', 'cms.manage', 'settings.manage', 'audit.view',
            ],
            self::ADMIN => [
                'dashboard.view', 'crm.view', 'crm.manage',
                'projects.view', 'projects.manage', 'stages.manage', 'boq.manage', 'change_orders.approve',
                'materials.view', 'materials.manage', 'suppliers.view', 'suppliers.manage',
                'workers.view', 'workers.manage', 'workers.settle',
                'hr.view', 'hr.manage',
                'expenses.view', 'expenses.create', 'expenses.approve',
                'invoices.view', 'invoices.manage', 'payments.manage',
                'accounting.view', 'reports.view', 'profit.view',
                'ai.use', 'cms.manage', 'settings.manage', 'audit.view',
            ],
            self::ACCOUNTANT => [
                'dashboard.view', 'crm.view', 'projects.view',
                'materials.view', 'suppliers.view', 'suppliers.manage',
                'workers.view', 'workers.settle', 'hr.view', 'payroll.approve',
                'expenses.view', 'expenses.create', 'expenses.approve',
                'invoices.view', 'invoices.manage', 'payments.manage',
                'accounting.view', 'accounting.post', 'reports.view', 'profit.view',
                'ai.use',
            ],
            self::PROJECT_MANAGER => [
                'dashboard.view', 'crm.view', 'crm.manage',
                'projects.view', 'projects.manage', 'stages.manage', 'boq.manage',
                'materials.view', 'materials.manage', 'suppliers.view',
                'workers.view', 'workers.manage',
                'expenses.view', 'expenses.create', 'expenses.approve',
                'invoices.view', 'reports.view', 'profit.view',
                'ai.use',
            ],
            self::SITE_ENGINEER => [
                'dashboard.view', 'projects.view', 'stages.manage',
                'materials.view', 'materials.manage',
                'workers.view', 'workers.manage',
                'expenses.view', 'expenses.create',
                'ai.use',
            ],
            self::HR => [
                'dashboard.view', 'hr.view', 'hr.manage',
                'workers.view', 'workers.manage',
                'expenses.view', 'expenses.create',
                'ai.use',
            ],
            self::PURCHASING_OFFICER => [
                'dashboard.view', 'projects.view',
                'materials.view', 'materials.manage',
                'suppliers.view', 'suppliers.manage',
                'expenses.view', 'expenses.create',
                'ai.use',
            ],
            self::EMPLOYEE => [
                'dashboard.view', 'projects.view', 'expenses.create',
            ],
            self::CLIENT => [
                'portal.view',
            ],
        };
    }
}
