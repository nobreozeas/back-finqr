<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class NFCeScrapingService
{
    /**
     * Extrai dados da NFC-e a partir do link do QR Code
     */
    public function extractNFCeData(string $qrCodeUrl): array
    {
        try {
            Log::info('🔍 Iniciando scraping da NFC-e:', ['url' => $qrCodeUrl]);
            
            // Fazer requisição HTTP para o site da Sefaz
            $response = Http::timeout(30)
                ->withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/91.0.4472.124 Safari/537.36'
                ])
                ->get($qrCodeUrl);

            if (!$response->successful()) {
                throw new \Exception('Erro ao acessar a NFC-e: ' . $response->status());
            }

            $html = $response->body();
            Log::info('✅ HTML obtido com sucesso');

            // Extrair dados usando regex e string manipulation
            $data = $this->parseNFCeHTML($html);
            
            Log::info('✅ Dados extraídos:', $data);
            
            return $data;

        } catch (\Exception $e) {
            Log::error('❌ Erro no scraping da NFC-e:', [
                'url' => $qrCodeUrl,
                'error' => $e->getMessage()
            ]);
            
            throw new \Exception('Erro ao processar NFC-e: ' . $e->getMessage());
        }
    }

    /**
     * Faz o parsing do HTML da NFC-e
     */
    private function parseNFCeHTML(string $html): array
    {
        Log::info('🔍 Iniciando parsing do HTML da NFC-e');
        
        $data = [
            'empresa' => $this->extractEmpresa($html),
            'numero_nota' => $this->extractNumeroNota($html),
            'data_emissao' => $this->extractDataEmissao($html),
            'chave_acesso' => $this->extractChaveAcesso($html),
            'valor_total' => $this->extractValorTotal($html),
            'desconto' => $this->extractDesconto($html),
            'valor_pago' => $this->extractValorPago($html),
            'forma_pagamento' => $this->extractFormaPagamento($html),
            'itens' => $this->extractItens($html),
            'resumo' => [
                'qtd_itens' => $this->extractQuantidadeItens($html),
                'tributos' => $this->extractTributos($html)
            ]
        ];

        // Log dos dados extraídos para debug
        Log::info('📊 Dados extraídos da NFC-e:', [
            'empresa_nome' => $data['empresa']['nome'],
            'empresa_cnpj' => $data['empresa']['cnpj'],
            'numero_nota' => $data['numero_nota'],
            'valor_total' => $data['valor_total'],
            'valor_pago' => $data['valor_pago'],
            'desconto' => $data['desconto'],
            'qtd_itens' => count($data['itens']),
            'forma_pagamento' => $data['forma_pagamento']
        ]);
        
        // Se não conseguiu extrair valores importantes, fazer debug adicional
        if (!$data['valor_total'] && !$data['valor_pago']) {
            Log::warning('⚠️ Não foi possível extrair valores da NFC-e');
            
            // Salvar uma amostra do HTML para análise
            $htmlSample = substr($html, 0, 2000) . '...';
            Log::info('📄 Amostra do HTML para debug:', ['html' => $htmlSample]);
        }

        return $data;
    }

    /**
     * Extrai dados da empresa
     */
    private function extractEmpresa(string $html): array
    {
        // Regex melhorada para extrair CNPJ e dados da empresa
        preg_match('/CNPJ:\s*([0-9\.\/\-]+)/', $html, $cnpjMatch);
        
        // Buscar nome da empresa - padrão mais flexível
        preg_match('/([A-Z][A-Z\s\.\&\-]+(?:LTDA|S\.A\.|ME|EPP|EIRELI)?)[^A-Z]*CNPJ:/', $html, $nomeMatch);
        
        return [
            'cnpj' => $cnpjMatch[1] ?? null,
            'nome' => isset($nomeMatch[1]) ? trim($nomeMatch[1]) : 'Empresa não identificada'
        ];
    }

    /**
     * Extrai número da nota
     */
    private function extractNumeroNota(string $html): ?string
    {
        preg_match('/Número:\s*(\d+)/', $html, $matches);
        return $matches[1] ?? null;
    }

    /**
     * Extrai data de emissão
     */
    private function extractDataEmissao(string $html): ?string
    {
        preg_match('/Emissão:\s*(\d{2}\/\d{2}\/\d{4})/', $html, $matches);
        
        if (isset($matches[1])) {
            // Converter para formato Y-m-d
            $date = \DateTime::createFromFormat('d/m/Y', $matches[1]);
            return $date ? $date->format('Y-m-d') : null;
        }
        
        return null;
    }

    /**
     * Extrai chave de acesso
     */
    private function extractChaveAcesso(string $html): ?string
    {
        preg_match('/(\d{4}\s+\d{4}\s+\d{4}\s+\d{4}\s+\d{4}\s+\d{4}\s+\d{4}\s+\d{4}\s+\d{4}\s+\d{4}\s+\d{4})/', $html, $matches);
        return isset($matches[1]) ? str_replace(' ', '', $matches[1]) : null;
    }

    /**
     * Extrai valor total
     */
    private function extractValorTotal(string $html): ?float
    {
        // Múltiplas tentativas de regex para valor total
        $patterns = [
            '/Valor total R\$:\s*([0-9,\.]+)/',
            '/Qtd\. total de itens:\d+ Valor total R\$:\s*([0-9,\.]+)/',
            '/total de itens:\d+[^R]*R\$:\s*([0-9,\.]+)/',
            '/Valor total[^R]*R\$[^0-9]*([0-9,\.]+)/'
        ];
        
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $html, $matches)) {
                // Converter formato brasileiro para float
                $valor = str_replace(',', '.', str_replace('.', '', $matches[1]));
                return (float) $valor;
            }
        }
        
        return null;
    }

    /**
     * Extrai desconto
     */
    private function extractDesconto(string $html): ?float
    {
        $patterns = [
            '/Descontos R\$:\s*([0-9,\.]+)/',
            '/Desconto[^R]*R\$[^0-9]*([0-9,\.]+)/',
            '/desconto[^R]*R\$[^0-9]*([0-9,\.]+)/i'
        ];
        
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $html, $matches)) {
                $valor = str_replace(',', '.', str_replace('.', '', $matches[1]));
                return (float) $valor;
            }
        }
        
        return 0.0;
    }

    /**
     * Extrai valor pago
     */
    private function extractValorPago(string $html): ?float
    {
        $patterns = [
            '/Valor a pagar R\$:\s*([0-9,\.]+)/',
            '/pagar R\$[^0-9]*([0-9,\.]+)/',
            '/Valor pago R\$[^0-9]*([0-9,\.]+)/',
            '/Cartão de Crédito\s*([0-9,\.]+)/'
        ];
        
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $html, $matches)) {
                $valor = str_replace(',', '.', str_replace('.', '', $matches[1]));
                return (float) $valor;
            }
        }
        
        return null;
    }

    /**
     * Extrai forma de pagamento
     */
    private function extractFormaPagamento(string $html): ?string
    {
        $patterns = [
            '/Forma de pagamento:[^:]*:\s*([^0-9\n\r]+)/',
            '/(Cartão de Crédito|Cartão de Débito|Dinheiro|PIX|Transferência)/',
            '/Valor pago R\$:\s*([^0-9]+)\s*[0-9]/'
        ];
        
        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $html, $matches)) {
                return trim(strip_tags($matches[1]));
            }
        }
        
        return 'Não identificado';
    }

    /**
     * Extrai quantidade de itens
     */
    private function extractQuantidadeItens(string $html): ?int
    {
        preg_match('/Qtd\. total de itens:\s*(\d+)/', $html, $matches);
        return isset($matches[1]) ? (int) $matches[1] : null;
    }

    /**
     * Extrai valor dos tributos
     */
    private function extractTributos(string $html): ?float
    {
        preg_match('/Tributos Totais Incidentes[^R\$]*R\$\s*([0-9,\.]+)/', $html, $matches);
        
        if (isset($matches[1])) {
            return (float) str_replace(',', '.', str_replace('.', '', $matches[1]));
        }
        
        return null;
    }

    /**
     * Extrai lista de itens da nota
     */
    private function extractItens(string $html): array
    {
        $itens = [];
        
        // Regex para capturar itens da tabela
        $pattern = '/\|\s*([^|]*?)\s*\(Código:\s*(\d+)\s*\)\s*Qtde\.:\s*([0-9,\.]+)\s*UN:\s*(\w+)\s*Vl\. Unit\.:\s*([0-9,\.]+)\s*\|\s*Vl\. Total\s*([0-9,\.]+)\s*\|/';
        
        preg_match_all($pattern, $html, $matches, PREG_SET_ORDER);
        
        foreach ($matches as $match) {
            $itens[] = [
                'descricao' => trim($match[1]),
                'codigo' => $match[2],
                'quantidade' => (float) str_replace(',', '.', $match[3]),
                'unidade' => $match[4],
                'valor_unitario' => (float) str_replace(',', '.', str_replace('.', '', $match[5])),
                'valor_total' => (float) str_replace(',', '.', str_replace('.', '', $match[6]))
            ];
        }
        
        return $itens;
    }

    /**
     * Converte dados da NFC-e em transações para o app
     */
    public function convertToTransactions(array $nfceData, int $userId): array
    {
        $transactions = [];
        
        // Garantir que temos um valor válido
        $amount = $nfceData['valor_pago'] ?? $nfceData['valor_total'] ?? 0.0;
        
        // Se ainda não temos valor, tentar extrair do total dos itens
        if ($amount <= 0 && !empty($nfceData['itens'])) {
            $amount = array_sum(array_column($nfceData['itens'], 'valor_total'));
        }
        
        // Valor mínimo de segurança
        if ($amount <= 0) {
            $amount = 0.01; // 1 centavo como fallback
        }
        
        // Garantir que temos uma descrição válida
        $empresaNome = $nfceData['empresa']['nome'] ?? 'Empresa não identificada';
        if (empty(trim($empresaNome))) {
            $empresaNome = 'Compra via NFC-e';
        }
        
        // Criar uma transação principal com o total da nota
        $transactions[] = [
            'user_id' => $userId,
            'type' => 'expense',
            'description' => 'Compra - ' . $empresaNome,
            'amount' => $amount,
            'date' => $nfceData['data_emissao'] ?? now()->format('Y-m-d'),
            'category_id' => 1, // Categoria "Alimentação" por padrão
            'qr_code_data' => json_encode([
                'tipo' => 'nfce',
                'numero_nota' => $nfceData['numero_nota'],
                'chave_acesso' => $nfceData['chave_acesso'],
                'empresa' => $nfceData['empresa'],
                'forma_pagamento' => $nfceData['forma_pagamento'],
                'itens_count' => count($nfceData['itens']),
                'valor_extraido' => $amount,
                'data_completa' => $nfceData
            ])
        ];

        return $transactions;
    }
}