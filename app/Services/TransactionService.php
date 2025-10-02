<?php

namespace App\Services;

use App\Models\Transaction;
use Illuminate\Support\Facades\DB;

class TransactionService
{
    public function getAll($userId, array $filters = [])
    {
        $query = Transaction::with('category')
            ->where('user_id', $userId);

        if (isset($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        if (isset($filters['category_id'])) {
            $query->where('category_id', $filters['category_id']);
        }

        if (isset($filters['date_from'])) {
            $query->whereDate('date', '>=', $filters['date_from']);
        }

        if (isset($filters['date_to'])) {
            $query->whereDate('date', '<=', $filters['date_to']);
        }

        $perPage = $filters['per_page'] ?? 15;
        
        return $query->orderBy('date', 'desc')
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);
    }

    public function create($userId, array $data)
    {
        $data['user_id'] = $userId;
        return Transaction::create($data);
    }

    public function update(Transaction $transaction, array $data)
    {
        $transaction->update($data);
        return $transaction->fresh(['category']);
    }

    public function delete(Transaction $transaction)
    {
        $transaction->delete();
    }

    public function getStatistics($userId, $dateFrom = null, $dateTo = null)
    {
        $query = Transaction::where('user_id', $userId);

        if ($dateFrom) {
            $query->whereDate('date', '>=', $dateFrom);
        }

        if ($dateTo) {
            $query->whereDate('date', '<=', $dateTo);
        }

        $totalIncome = (clone $query)->where('type', 'income')->sum('amount');
        $totalExpense = (clone $query)->where('type', 'expense')->sum('amount');
        $transactionsCount = $query->count();

        $byCategory = Transaction::select(
                'categories.name as category',
                DB::raw('SUM(transactions.amount) as total'),
                DB::raw('COUNT(transactions.id) as count')
            )
            ->join('categories', 'transactions.category_id', '=', 'categories.id')
            ->where('transactions.user_id', $userId)
            ->when($dateFrom, fn($q) => $q->whereDate('transactions.date', '>=', $dateFrom))
            ->when($dateTo, fn($q) => $q->whereDate('transactions.date', '<=', $dateTo))
            ->groupBy('categories.id', 'categories.name')
            ->get();

        return [
            'total_income' => (float) $totalIncome,
            'total_expense' => (float) $totalExpense,
            'balance' => (float) ($totalIncome - $totalExpense),
            'transactions_count' => $transactionsCount,
            'by_category' => $byCategory,
        ];
    }
}