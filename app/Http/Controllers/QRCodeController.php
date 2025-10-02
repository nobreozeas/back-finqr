<?php

namespace App\Http\Controllers;

use App\Services\NFCeScrapingService;
use App\Services\TransactionService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;

class QRCodeController extends Controller
{
    protected NFCeScrapingService $nfceService;
    protected TransactionService $transactionService;

    public function __construct(
        NFCeScrapingService $nfceService,
        TransactionService $transactionService
    ) {
        $this->nfceService = $nfceService;
        $this->transactionService = $transactionService;
    }

    /**
     * Processa QR Code de NFC-e e retorna dados para preview (não cria transação)
     */
    public function processNFCe(Request $request): JsonResponse
    {
      

        try {
            $validated = $request->validate([
                'qr_code_url' => [
                    'required',
                    'string',
                    function ($attribute, $value, $fail) {
                        // Validação customizada para URLs da Sefaz
                        if (!filter_var($value, FILTER_VALIDATE_URL, FILTER_FLAG_QUERY_REQUIRED)) {
                            // Se filter_var falhar, verificar se é URL da Sefaz
                            if (!str_contains($value, 'sefaznet') || !str_contains($value, 'nfce')) {
                                $fail('O campo qr_code_url deve ser uma URL válida da NFC-e.');
                            }
                        }
                    }
                ],
            ]);

          

            // 1. Extrair dados da NFC-e
            $nfceData = $this->nfceService->extractNFCeData($validated['qr_code_url']);

            // 2. Preparar dados da transação para preview (sem salvar)
            $transactionData = $this->nfceService->convertToTransactions(
                $nfceData, 
                $request->user()->id
            );

            return response()->json([
                'success' => true,
                'message' => 'NFC-e processada com sucesso! Dados extraídos para preview.',
                'data' => [
                    'preview_transaction' => $transactionData[0],
                    'nfce_info' => [
                        'empresa' => $nfceData['empresa']['nome'],
                        'numero_nota' => $nfceData['numero_nota'],
                        'valor_total' => $nfceData['valor_total'],
                        'valor_pago' => $nfceData['valor_pago'],
                        'data_emissao' => $nfceData['data_emissao'],
                        'qtd_itens' => count($nfceData['itens']),
                        'forma_pagamento' => $nfceData['forma_pagamento']
                    ],
                    'raw_qr_data' => $nfceData
                ]
            ], 200);

        } catch (\Illuminate\Validation\ValidationException $e) {
        
            
            return response()->json([
                'success' => false,
                'message' => 'Dados inválidos',
                'errors' => $e->errors()
            ], 422);

        } catch (\Exception $e) {
           

            return response()->json([
                'success' => false,
                'message' => 'Erro ao processar NFC-e: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Apenas extrai dados da NFC-e sem criar transação (para preview)
     */
    public function previewNFCe(Request $request): JsonResponse
    {
       
        try {
            $validated = $request->validate([
                'qr_code_url' => [
                    'required',
                    'string',
                    function ($attribute, $value, $fail) {
                        // Validação customizada para URLs da Sefaz
                        if (!filter_var($value, FILTER_VALIDATE_URL, FILTER_FLAG_QUERY_REQUIRED)) {
                            // Se filter_var falhar, verificar se é URL da Sefaz
                            if (!str_contains($value, 'sefaznet') || !str_contains($value, 'nfce')) {
                                $fail('O campo qr_code_url deve ser uma URL válida da NFC-e.');
                            }
                        }
                    }
                ]
            ]);

            // Extrair apenas os dados sem criar transação
            $nfceData = $this->nfceService->extractNFCeData($validated['qr_code_url']);

            return response()->json([
                'success' => true,
                'message' => 'Dados da NFC-e extraídos com sucesso!',
                'data' => [
                    'empresa' => $nfceData['empresa'],
                    'numero_nota' => $nfceData['numero_nota'],
                    'data_emissao' => $nfceData['data_emissao'],
                    'chave_acesso' => $nfceData['chave_acesso'],
                    'valor_total' => $nfceData['valor_total'],
                    'desconto' => $nfceData['desconto'],
                    'valor_pago' => $nfceData['valor_pago'],
                    'forma_pagamento' => $nfceData['forma_pagamento'],
                    'resumo' => $nfceData['resumo'],
                    'itens' => array_slice($nfceData['itens'], 0, 5), // Apenas primeiros 5 itens para preview
                    'total_itens' => count($nfceData['itens'])
                ]
            ]);

        } catch (\Exception $e) {
           

            return response()->json([
                'success' => false,
                'message' => 'Erro ao extrair dados da NFC-e: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Lista de transações criadas a partir de QR Codes
     */
    public function getQRCodeTransactions(Request $request): JsonResponse
    {
        try {
            $transactions = $this->transactionService->getAll(
                $request->user()->id,
                ['has_qr_code' => true]
            );

            return response()->json([
                'success' => true,
                'data' => $transactions
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Erro ao buscar transações: ' . $e->getMessage()
            ], 500);
        }
    }
}