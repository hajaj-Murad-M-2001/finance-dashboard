<?php

namespace App\Http\Controllers\Api;

use App\Enums\CategoryType;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    public function summary(Request $request): JsonResponse
    {
        $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
        ]);

        $month = $request->input('month', now()->format('Y-m'));
        [$year, $mon] = explode('-', $month);

        $totals = $request->user()
            ->transactions()
            ->join('categories', 'categories.id', '=', 'transactions.category_id')
            ->whereYear('transactions.transaction_date', $year)
            ->whereMonth('transactions.transaction_date', $mon)
            ->select('categories.type', DB::raw('SUM(transactions.amount) as total'))
            ->groupBy('categories.type')
            ->pluck('total', 'type');

        $income = (float) ($totals[CategoryType::Income->value] ?? 0);
        $expense = (float) ($totals[CategoryType::Expense->value] ?? 0);

        return response()->json([
            'month' => $month,
            'income' => number_format($income, 2, '.', ''),
            'expense' => number_format($expense, 2, '.', ''),
            'balance' => number_format($income - $expense, 2, '.', ''),
        ]);
    }

    public function byCategory(Request $request): JsonResponse
    {
        $request->validate([
            'month' => ['nullable', 'date_format:Y-m'],
            'type' => ['nullable', 'in:income,expense'],
        ]);

        $month = $request->input('month', now()->format('Y-m'));
        [$year, $mon] = explode('-', $month);

        $rows = $request->user()
            ->transactions()
            ->join('categories', 'categories.id', '=', 'transactions.category_id')
            ->whereYear('transactions.transaction_date', $year)
            ->whereMonth('transactions.transaction_date', $mon)
            ->when($request->type, fn ($q, $type) => $q->where('categories.type', $type))
            ->select(
                'categories.id',
                'categories.name',
                'categories.type',
                DB::raw('SUM(transactions.amount) as total'),
                DB::raw('COUNT(*) as transactions_count')
            )
            ->groupBy('categories.id', 'categories.name', 'categories.type')
            ->orderByDesc('total')
            ->get();

               return response()->json([
            'month' => $month,
            'data' => $rows->map(fn ($row) => [
                'id' => $row->id,
                'name' => $row->name,
                'type' => $row->type,
                'total' => number_format((float) $row->total, 2, '.', ''),
                'transactions_count' => (int) $row->transactions_count,
            ]),
        ]);
    }
}