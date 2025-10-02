# Teste da Correção da Validação URL

# 1. Registrar usuário de teste
$registerBody = @{
    name = "Teste URL Fix"
    email = "url_fix@test.com"
    password = "senha123"
    password_confirmation = "senha123"
} | ConvertTo-Json

try {
    $registerResponse = Invoke-RestMethod -Uri "http://127.0.0.1:8000/api/register" -Method POST -Body $registerBody -ContentType "application/json"
    $token = $registerResponse.token
    Write-Host "✅ Usuário registrado! Token: $($token.Substring(0,20))..."
    
    # 2. Testar preview com a URL que estava dando erro
    $headers = @{
        "Authorization" = "Bearer $token"
        "Content-Type" = "application/json"
    }
    
    $previewBody = @{
        qr_code_url = "http://www.sefaznet.ac.gov.br/nfce/qrcode?p=12250984308980000346652200002522281151813445|2|1|1|48B973B63E750302DDE9B43DEC54551965AA70D2"
    } | ConvertTo-Json
    
    Write-Host "🔍 Testando preview da NFC-e..."
    $previewResponse = Invoke-RestMethod -Uri "http://127.0.0.1:8000/api/qrcode/nfce/preview" -Method POST -Body $previewBody -Headers $headers
    
    if ($previewResponse.success) {
        Write-Host "✅ Preview funcionou! Empresa: $($previewResponse.data.empresa.nome)"
        
        # 3. Testar processar transação
        $processBody = @{
            qr_code_url = "http://www.sefaznet.ac.gov.br/nfce/qrcode?p=12250984308980000346652200002522281151813445|2|1|1|48B973B63E750302DDE9B43DEC54551965AA70D2"
            category_id = 1
        } | ConvertTo-Json
        
        Write-Host "💾 Testando criação de transação..."
        $processResponse = Invoke-RestMethod -Uri "http://127.0.0.1:8000/api/qrcode/nfce/process" -Method POST -Body $processBody -Headers $headers
        
        if ($processResponse.success) {
            Write-Host "✅ Transação criada com sucesso!"
            Write-Host "   ID: $($processResponse.data.transaction.id)"
            Write-Host "   Valor: R$ $($processResponse.data.transaction.amount)"
            Write-Host "   Empresa: $($processResponse.data.nfce_info.empresa)"
        } else {
            Write-Host "❌ Erro ao criar transação: $($processResponse.message)"
        }
    } else {
        Write-Host "❌ Erro no preview: $($previewResponse.message)"
    }
    
} catch {
    Write-Host "❌ Erro no teste: $($_.Exception.Message)"
    if ($_.Exception.Response) {
        $reader = New-Object System.IO.StreamReader($_.Exception.Response.GetResponseStream())
        $responseBody = $reader.ReadToEnd()
        Write-Host "Resposta do servidor: $responseBody"
    }
}