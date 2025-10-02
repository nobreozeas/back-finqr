<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Services\TransactionService;
use App\Http\Resources\TransactionResource;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class TransactionController extends Controller
{
    protected TransactionService $transactionService;

    public function __construct(TransactionService $transactionService)
    {
        $this->transactionService = $transactionService;
    }

    public function index(Request $request)
    {
        $filters = $request->only(['type', 'category_id', 'date_from', 'date_to', 'per_page']);
        $transactions = $this->transactionService->getAll($request->user()->id, $filters);

        return TransactionResource::collection($transactions);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'type' => 'required|in:expense,income',
            'description' => 'required|string|max:255',
            'amount' => 'required|numeric|min:0.01',
            'date' => 'required|date',
            'category_id' => 'nullable|exists:categories,id',
            'qr_code_data' => 'nullable|string',
        ]);

        $transaction = $this->transactionService->create($request->user()->id, $validated);

        return response()->json([
            'data' => new TransactionResource($transaction),
            'message' => 'Transação criada com sucesso',
        ], 201);
    }

    public function show(Transaction $transaction): JsonResponse
    {
        $this->authorize('view', $transaction);
        
        return response()->json([
            'data' => new TransactionResource($transaction->load('category')),
        ]);
    }

    public function update(Request $request, Transaction $transaction): JsonResponse
    {
        $this->authorize('update', $transaction);

        $validated = $request->validate([
            'type' => 'sometimes|in:expense,income',
            'description' => 'sometimes|string|max:255',
            'amount' => 'sometimes|numeric|min:0.01',
            'date' => 'sometimes|date',
            'category_id' => 'nullable|exists:categories,id',
            'qr_code_data' => 'nullable|string',
        ]);

        $transaction = $this->transactionService->update($transaction, $validated);

        return response()->json([
            'data' => new TransactionResource($transaction),
            'message' => 'Transação atualizada com sucesso',
        ]);
    }

    public function destroy(Transaction $transaction): JsonResponse
    {
        $this->authorize('delete', $transaction);
        
        $this->transactionService->delete($transaction);

        return response()->json([
            'message' => 'Transação deletada com sucesso',
        ]);
    }

    public function statistics(Request $request): JsonResponse
    {
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');

        $statistics = $this->transactionService->getStatistics(
            $request->user()->id,
            $dateFrom,
            $dateTo
        );

        return response()->json($statistics);
    }
}