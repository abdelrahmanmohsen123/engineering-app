<?php

namespace App\Services;

use App\Models\Account;
use App\Models\Company;
use App\Models\JournalEntry;
use App\Models\JournalEntryLine;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class AccountingService
{
    public function seedDefaultChartOfAccounts(Company $company): void
    {
        $accounts = [
            ['1010', 'الخزينة الرئيسية', 'Main Cash Treasury', 'asset'],
            ['1020', 'الحساب البنكي', 'Bank Account', 'asset'],
            ['1100', 'العملاء والمدينون', 'Accounts Receivable', 'asset'],
            ['1200', 'مخزون الخامات', 'Materials Inventory', 'asset'],
            ['1300', 'سلف العمال والموظفين', 'Worker & Employee Advances', 'asset'],
            ['2010', 'الموردون والدائنون', 'Accounts Payable (Suppliers)', 'liability'],
            ['2020', 'مستحقات مقاولي الباطن', 'Subcontractor Payables', 'liability'],
            ['2030', 'مستحقات العمال', 'Worker Wages Payable', 'liability'],
            ['2040', 'مستحقات الموظفين', 'Salaries Payable', 'liability'],
            ['2100', 'دفعات مقدمة من العملاء', 'Customer Unearned Revenue', 'liability'],
            ['2200', 'ضريبة القيمة المضافة', 'VAT Payable', 'liability'],
            ['3010', 'رأس المال', 'Owner Equity', 'equity'],
            ['3020', 'الأرباح المحتجزة', 'Retained Earnings', 'equity'],
            ['4010', 'إيرادات المشروعات', 'Project Revenue', 'revenue'],
            ['5010', 'تكلفة خامات المشروعات', 'Project Materials Cost', 'expense'],
            ['5020', 'تكلفة عمالة المشروعات', 'Project Labor Cost', 'expense'],
            ['5030', 'تكلفة مقاولي الباطن', 'Subcontractor Cost', 'expense'],
            ['5040', 'مصروفات مشروعات مباشرة أخرى', 'Other Direct Project Expenses', 'expense'],
            ['5100', 'مصروفات إدارية وعمومية', 'Administrative Expenses', 'expense'],
            ['5110', 'مرتبات الموظفين الإداريين', 'Administrative Salaries', 'expense'],
        ];

        foreach ($accounts as [$code, $nameAr, $nameEn, $type]) {
            Account::withoutGlobalScopes()->firstOrCreate(
                ['company_id' => $company->id, 'code' => $code],
                ['name_ar' => $nameAr, 'name_en' => $nameEn, 'type' => $type, 'is_system' => true, 'is_active' => true]
            );
        }
    }

    public function accountByCode(int $companyId, string $code): Account
    {
        $account = Account::withoutGlobalScopes()
            ->where('company_id', $companyId)
            ->where('code', $code)
            ->first();

        if (! $account) {
            throw new RuntimeException("Account code [{$code}] not found for company [{$companyId}].");
        }

        return $account;
    }

    /**
     * @param array<int, array{account_code?: string, account_id?: int, debit?: string|float|int, credit?: string|float|int, project_id?: int|null, memo?: string|null}> $lines
     */
    public function postJournalEntry(
        int $companyId,
        string $entryDate,
        string $description,
        array $lines,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?int $projectId = null,
        ?string $idempotencyKey = null,
        ?int $createdBy = null
    ): JournalEntry {
        if (count($lines) < 2) {
            throw new InvalidArgumentException('A journal entry must contain at least 2 lines.');
        }

        return DB::transaction(function () use (
            $companyId, $entryDate, $description, $lines, $referenceType, $referenceId, $projectId, $idempotencyKey, $createdBy
        ) {
            if ($idempotencyKey !== null) {
                $existing = JournalEntry::withoutGlobalScopes()
                    ->where('company_id', $companyId)
                    ->where('idempotency_key', $idempotencyKey)
                    ->first();
                if ($existing) {
                    return $existing->load('lines.account');
                }
            }

            $totalDebit = '0.00';
            $totalCredit = '0.00';
            $prepared = [];

            foreach ($lines as $line) {
                $debit = number_format((float) ($line['debit'] ?? 0), 2, '.', '');
                $credit = number_format((float) ($line['credit'] ?? 0), 2, '.', '');

                if (bccomp($debit, '0.00', 2) < 0 || bccomp($credit, '0.00', 2) < 0) {
                    throw new InvalidArgumentException('Debit and credit amounts must be non-negative.');
                }
                if (bccomp($debit, '0.00', 2) === 0 && bccomp($credit, '0.00', 2) === 0) {
                    continue;
                }

                $accountId = $line['account_id'] ?? $this->accountByCode($companyId, (string) $line['account_code'])->id;
                $totalDebit = bcadd($totalDebit, $debit, 2);
                $totalCredit = bcadd($totalCredit, $credit, 2);

                $prepared[] = [
                    'company_id' => $companyId,
                    'account_id' => $accountId,
                    'project_id' => $line['project_id'] ?? $projectId,
                    'debit' => $debit,
                    'credit' => $credit,
                    'memo' => $line['memo'] ?? $description,
                ];
            }

            if (bccomp($totalDebit, '0.00', 2) <= 0) {
                throw new InvalidArgumentException('Journal entry total must be greater than zero.');
            }
            if (bccomp($totalDebit, $totalCredit, 2) !== 0) {
                throw new InvalidArgumentException("Unbalanced journal entry: debit ({$totalDebit}) != credit ({$totalCredit}).");
            }

            $nextSeq = JournalEntry::withoutGlobalScopes()
                ->where('company_id', $companyId)
                ->lockForUpdate()
                ->count() + 1;

            $entryNumber = sprintf('JE-%s-%05d', date('Y', strtotime($entryDate)), $nextSeq);

            $entry = JournalEntry::withoutGlobalScopes()->create([
                'company_id' => $companyId,
                'entry_number' => $entryNumber,
                'entry_date' => $entryDate,
                'description' => $description,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'project_id' => $projectId,
                'status' => 'posted',
                'idempotency_key' => $idempotencyKey,
                'created_by' => $createdBy,
            ]);

            foreach ($prepared as $row) {
                $row['journal_entry_id'] = $entry->id;
                JournalEntryLine::withoutGlobalScopes()->create($row);
            }

            return $entry->load('lines.account');
        });
    }

    public function reverseJournalEntry(JournalEntry $entry, string $reason, ?int $userId = null): JournalEntry
    {
        if ($entry->status === 'reversed') {
            throw new RuntimeException('Journal entry is already reversed.');
        }

        return DB::transaction(function () use ($entry, $reason, $userId) {
            $entry->load('lines');
            $mirrorLines = [];
            foreach ($entry->lines as $line) {
                $mirrorLines[] = [
                    'account_id' => $line->account_id,
                    'project_id' => $line->project_id,
                    'debit' => $line->credit,
                    'credit' => $line->debit,
                    'memo' => 'Reversal: ' . $reason,
                ];
            }

            $reversal = $this->postJournalEntry(
                companyId: (int) $entry->company_id,
                entryDate: now()->toDateString(),
                description: "Reversal of {$entry->entry_number}: {$reason}",
                lines: $mirrorLines,
                referenceType: 'journal_reversal',
                referenceId: $entry->id,
                projectId: $entry->project_id,
                idempotencyKey: 'reversal_' . $entry->id,
                createdBy: $userId
            );

            $reversal->update(['reversed_entry_id' => $entry->id]);
            $entry->update(['status' => 'reversed']);

            return $reversal;
        });
    }

    public function trialBalance(int $companyId, ?string $from = null, ?string $to = null): array
    {
        $query = DB::table('journal_entry_lines as l')
            ->join('journal_entries as e', 'e.id', '=', 'l.journal_entry_id')
            ->join('accounts as a', 'a.id', '=', 'l.account_id')
            ->where('l.company_id', $companyId);

        if ($from) {
            $query->where('e.entry_date', '>=', $from);
        }
        if ($to) {
            $query->where('e.entry_date', '<=', $to);
        }

        $rows = $query
            ->select(
                'a.id', 'a.code', 'a.name_ar', 'a.name_en', 'a.type',
                DB::raw('COALESCE(SUM(l.debit), 0) as total_debit'),
                DB::raw('COALESCE(SUM(l.credit), 0) as total_credit')
            )
            ->groupBy('a.id', 'a.code', 'a.name_ar', 'a.name_en', 'a.type')
            ->orderBy('a.code')
            ->get();

        $sumDebit = '0.00';
        $sumCredit = '0.00';
        $items = [];

        foreach ($rows as $row) {
            $d = number_format((float) $row->total_debit, 2, '.', '');
            $c = number_format((float) $row->total_credit, 2, '.', '');
            $sumDebit = bcadd($sumDebit, $d, 2);
            $sumCredit = bcadd($sumCredit, $c, 2);
            $balance = in_array($row->type, ['asset', 'expense'], true)
                ? bcsub($d, $c, 2)
                : bcsub($c, $d, 2);

            $items[] = [
                'account_id' => $row->id,
                'code' => $row->code,
                'name_ar' => $row->name_ar,
                'name_en' => $row->name_en,
                'type' => $row->type,
                'debit' => (float) $d,
                'credit' => (float) $c,
                'balance' => (float) $balance,
            ];
        }

        return [
            'items' => $items,
            'total_debit' => (float) $sumDebit,
            'total_credit' => (float) $sumCredit,
            'is_balanced' => bccomp($sumDebit, $sumCredit, 2) === 0,
        ];
    }

    public function incomeStatement(int $companyId, ?string $from = null, ?string $to = null): array
    {
        $tb = $this->trialBalance($companyId, $from, $to)['items'];
        $revenues = array_values(array_filter($tb, fn ($r) => $r['type'] === 'revenue'));
        $expenses = array_values(array_filter($tb, fn ($r) => $r['type'] === 'expense'));

        $totalRevenue = array_reduce($revenues, fn ($c, $i) => bcadd($c, number_format($i['balance'], 2, '.', ''), 2), '0.00');
        $totalExpense = array_reduce($expenses, fn ($c, $i) => bcadd($c, number_format($i['balance'], 2, '.', ''), 2), '0.00');
        $netIncome = bcsub($totalRevenue, $totalExpense, 2);

        return [
            'revenues' => $revenues,
            'expenses' => $expenses,
            'total_revenue' => (float) $totalRevenue,
            'total_expense' => (float) $totalExpense,
            'net_income' => (float) $netIncome,
        ];
    }

    public function balanceSheet(int $companyId, ?string $asOf = null): array
    {
        $tb = $this->trialBalance($companyId, null, $asOf)['items'];
        $income = $this->incomeStatement($companyId, null, $asOf)['net_income'];

        $assets = array_values(array_filter($tb, fn ($r) => $r['type'] === 'asset'));
        $liabilities = array_values(array_filter($tb, fn ($r) => $r['type'] === 'liability'));
        $equity = array_values(array_filter($tb, fn ($r) => $r['type'] === 'equity'));

        $totalAssets = array_reduce($assets, fn ($c, $i) => bcadd($c, number_format($i['balance'], 2, '.', ''), 2), '0.00');
        $totalLiabilities = array_reduce($liabilities, fn ($c, $i) => bcadd($c, number_format($i['balance'], 2, '.', ''), 2), '0.00');
        $totalEquity = array_reduce($equity, fn ($c, $i) => bcadd($c, number_format($i['balance'], 2, '.', ''), 2), '0.00');
        $totalEquityWithNetIncome = bcadd($totalEquity, number_format($income, 2, '.', ''), 2);

        return [
            'assets' => $assets,
            'liabilities' => $liabilities,
            'equity' => $equity,
            'current_net_income' => (float) $income,
            'total_assets' => (float) $totalAssets,
            'total_liabilities' => (float) $totalLiabilities,
            'total_equity' => (float) $totalEquityWithNetIncome,
            'is_balanced' => bccomp($totalAssets, bcadd($totalLiabilities, $totalEquityWithNetIncome, 2), 2) === 0,
        ];
    }
}
