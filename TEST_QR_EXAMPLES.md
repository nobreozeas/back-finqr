# 🧪 Teste Completo da API QR Code

## PowerShell Script para Testar

```powershell
# 1. Registrar usuário de teste
$registerBody = @{
    name = "Usuario Teste QR"
    email = "teste_qr@example.com"
    password = "senha123"
    password_confirmation = "senha123"
} | ConvertTo-Json

$registerResponse = Invoke-RestMethod -Uri "http://127.0.0.1:8000/api/register" -Method POST -Body $registerBody -ContentType "application/json"

Write-Host "✅ Usuário registrado! Token: $($registerResponse.token.Substring(0,20))..."

# 2. Testar preview da NFC-e
$token = $registerResponse.token
$headers = @{
    "Authorization" = "Bearer $token"
    "Content-Type" = "application/json"
}

$previewBody = @{
    qr_code_url = "http://www.sefaznet.ac.gov.br/nfce/qrcode?p=12250984308980000346652200002522281151813445|2|1|1|48B973B63E750302DDE9B43DEC54551965AA70D2"
} | ConvertTo-Json

$previewResponse = Invoke-RestMethod -Uri "http://127.0.0.1:8000/api/qrcode/nfce/preview" -Method POST -Body $previewBody -Headers $headers

Write-Host "✅ Preview funcionando! Empresa: $($previewResponse.data.empresa.nome)"

# 3. Processar e criar transação
$processBody = @{
    qr_code_url = "http://www.sefaznet.ac.gov.br/nfce/qrcode?p=12250984308980000346652200002522281151813445|2|1|1|48B973B63E750302DDE9B43DEC54551965AA70D2"
    category_id = 1
} | ConvertTo-Json

$processResponse = Invoke-RestMethod -Uri "http://127.0.0.1:8000/api/qrcode/nfce/process" -Method POST -Body $processBody -Headers $headers

Write-Host "✅ Transação criada! ID: $($processResponse.data.transaction.id) - Valor: R$ $($processResponse.data.transaction.amount)"
```

## JavaScript/Node.js para Testar

```javascript
const axios = require('axios');

async function testQRCodeAPI() {
    const baseURL = 'http://127.0.0.1:8000/api';
    
    try {
        // 1. Registrar usuário
        const registerResponse = await axios.post(`${baseURL}/register`, {
            name: 'Usuario Teste QR JS',
            email: 'teste_js@example.com',
            password: 'senha123',
            password_confirmation: 'senha123'
        });
        
        const token = registerResponse.data.token;
        console.log('✅ Usuário registrado!');
        
        // 2. Preview da NFC-e
        const previewResponse = await axios.post(`${baseURL}/qrcode/nfce/preview`, {
            qr_code_url: 'http://www.sefaznet.ac.gov.br/nfce/qrcode?p=12250984308980000346652200002522281151813445|2|1|1|48B973B63E750302DDE9B43DEC54551965AA70D2'
        }, {
            headers: { Authorization: `Bearer ${token}` }
        });
        
        console.log('✅ Preview OK:', previewResponse.data.data.empresa.nome);
        
        // 3. Processar transação
        const processResponse = await axios.post(`${baseURL}/qrcode/nfce/process`, {
            qr_code_url: 'http://www.sefaznet.ac.gov.br/nfce/qrcode?p=12250984308980000346652200002522281151813445|2|1|1|48B973B63E750302DDE9B43DEC54551965AA70D2',
            category_id: 1
        }, {
            headers: { Authorization: `Bearer ${token}` }
        });
        
        console.log('✅ Transação criada!', processResponse.data.data.transaction);
        
    } catch (error) {
        console.error('❌ Erro:', error.response?.data || error.message);
    }
}

testQRCodeAPI();
```