# 🛒 API QR Code NFC-e - Guia Completo

## 🎯 **Funcionalidade Implementada**

Sistema completo de **Web Scraping** para extrair dados de NFC-e (Nota Fiscal de Consumidor Eletrônica) da Secretaria da Fazenda e criar transações automaticamente no app.

### **Fluxo Completo:**
1. 📱 **App React Native** lê QR Code da NFC-e
2. 📤 **Envia URL** para a API Laravel
3. 🕷️ **API faz scraping** no site da Sefaz
4. 📊 **Extrai dados** da nota fiscal
5. 💾 **Cria transação** automaticamente
6. ✅ **Retorna dados** para o app

---

## ⚠️ **Problema Comum e Solução**

### **Erro de Validação URL**
Se você receber este erro:
```json
{
    "success": false,
    "message": "Dados inválidos",
    "errors": {
        "qr_code_url": [
            "The qr code url field must be a valid URL."
        ]
    }
}
```

**Causa:** O validador padrão do Laravel não aceita URLs com caracteres especiais como `|` (pipe).

**✅ Solução Implementada:** 
Validação customizada que aceita URLs da Sefaz com caracteres especiais:

```php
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
```

---

## 🔧 **Endpoints Disponíveis**

### **1. Preview da NFC-e (Sem criar transação)**
```http
POST /api/qrcode/nfce/preview
Authorization: Bearer {TOKEN}
Content-Type: application/json

{
  "qr_code_url": "http://www.sefaznet.ac.gov.br/nfce/qrcode?p=12250984308980000346652200002522281151813445|2|1|1|48B973B63E750302DDE9B43DEC54551965AA70D2"
}
```

**Resposta:**
```json
{
  "success": true,
  "message": "Dados da NFC-e extraídos com sucesso!",
  "data": {
    "empresa": {
      "cnpj": "84.308.980/0003-46",
      "nome": "A.C.D.A. IMPORTACAO E EXPORTACAO LTDA"
    },
    "numero_nota": "252228",
    "data_emissao": "2025-09-30",
    "chave_acesso": "12250984308980000346652200002522281151813445",
    "valor_total": 193.74,
    "desconto": 5.66,
    "valor_pago": 188.08,
    "forma_pagamento": "Cartão de Crédito",
    "resumo": {
      "qtd_itens": 20,
      "tributos": 57.74
    },
    "itens": [
      {
        "descricao": "DIFUSOR AROMA COALA 100ML LAVANDA",
        "codigo": "156763",
        "quantidade": 1,
        "unidade": "UN",
        "valor_unitario": 13.65,
        "valor_total": 13.65
      }
    ],
    "total_itens": 20
  }
}
```

### **2. Processar NFC-e (Criar transação)**
```http
POST /api/qrcode/nfce/process
Authorization: Bearer {TOKEN}
Content-Type: application/json

{
  "qr_code_url": "http://www.sefaznet.ac.gov.br/nfce/qrcode?p=12250984308980000346652200002522281151813445|2|1|1|48B973B63E750302DDE9B43DEC54551965AA70D2",
  "category_id": 1
}
```

**Resposta:**
```json
{
  "success": true,
  "message": "NFC-e processada com sucesso!",
  "data": {
    "transaction": {
      "id": 15,
      "type": "expense",
      "description": "Compra - A.C.D.A. IMPORTACAO E EXPORTACAO LTDA",
      "amount": 188.08,
      "date": "2025-09-30",
      "category_id": 1,
      "user_id": 1,
      "qr_code_data": "{...dados completos da NFC-e...}",
      "created_at": "2025-10-01T10:00:00Z"
    },
    "nfce_info": {
      "empresa": "A.C.D.A. IMPORTACAO E EXPORTACAO LTDA",
      "numero_nota": "252228",
      "valor_total": 193.74,
      "valor_pago": 188.08,
      "data_emissao": "2025-09-30",
      "qtd_itens": 20,
      "forma_pagamento": "Cartão de Crédito"
    }
  }
}
```

### **3. Listar Transações de QR Code**
```http
GET /api/qrcode/transactions
Authorization: Bearer {TOKEN}
```

---

## 📱 **Integração React Native**

### **1. Configuração no App**

```javascript
// services/qrCodeService.js
import api from './api';

export const qrCodeService = {
  // Preview da NFC-e (antes de criar transação)
  previewNFCe: async (qrCodeUrl) => {
    const response = await api.post('/qrcode/nfce/preview', {
      qr_code_url: qrCodeUrl
    });
    return response.data;
  },

  // Processar e criar transação
  processNFCe: async (qrCodeUrl, categoryId = null) => {
    const response = await api.post('/qrcode/nfce/process', {
      qr_code_url: qrCodeUrl,
      category_id: categoryId
    });
    return response.data;
  },

  // Listar transações de QR Code
  getQRCodeTransactions: async () => {
    const response = await api.get('/qrcode/transactions');
    return response.data;
  }
};
```

### **2. Componente de Leitura QR Code**

```javascript
// components/QRCodeScanner.js
import React, { useState } from 'react';
import { View, Text, Alert } from 'react-native';
import { BarCodeScanner } from 'expo-barcode-scanner';
import { qrCodeService } from '../services/qrCodeService';

export default function QRCodeScanner() {
  const [scanned, setScanned] = useState(false);
  const [loading, setLoading] = useState(false);

  const handleBarCodeScanned = async ({ data }) => {
    setScanned(true);
    setLoading(true);

    try {
      // 1. Verificar se é uma URL válida da Sefaz
      if (!data.includes('sefaznet') || !data.includes('nfce')) {
        Alert.alert('Erro', 'QR Code não é uma NFC-e válida');
        return;
      }

      // 2. Preview dos dados
      const preview = await qrCodeService.previewNFCe(data);
      
      // 3. Mostrar confirmação para o usuário
      Alert.alert(
        'NFC-e Encontrada',
        `Empresa: ${preview.data.empresa.nome}\n` +
        `Valor: R$ ${preview.data.valor_pago.toFixed(2)}\n` +
        `Data: ${preview.data.data_emissao}\n\n` +
        `Deseja adicionar esta compra?`,
        [
          { text: 'Cancelar', style: 'cancel' },
          { 
            text: 'Adicionar', 
            onPress: () => createTransaction(data)
          }
        ]
      );

    } catch (error) {
      Alert.alert('Erro', 'Não foi possível processar a NFC-e');
      console.error('Erro QR Code:', error);
    } finally {
      setLoading(false);
    }
  };

  const createTransaction = async (qrCodeUrl) => {
    try {
      setLoading(true);
      
      // Processar e criar transação
      const result = await qrCodeService.processNFCe(qrCodeUrl, 1); // categoria 1 = Alimentação
      
      Alert.alert(
        'Sucesso!', 
        `Transação criada: R$ ${result.data.transaction.amount.toFixed(2)}`
      );
      
      // Navegar para tela de transações ou atualizar lista
      // navigation.navigate('Transactions');
      
    } catch (error) {
      Alert.alert('Erro', 'Não foi possível criar a transação');
      console.error('Erro criar transação:', error);
    } finally {
      setLoading(false);
      setScanned(false);
    }
  };

  return (
    <View style={{ flex: 1 }}>
      <BarCodeScanner
        onBarCodeScanned={scanned ? undefined : handleBarCodeScanned}
        style={{ flex: 1 }}
      />
      
      {loading && (
        <View style={{ position: 'absolute', top: 50, left: 20 }}>
          <Text>Processando NFC-e...</Text>
        </View>
      )}
      
      {scanned && (
        <Button
          title="Escanear Novamente"
          onPress={() => setScanned(false)}
        />
      )}
    </View>
  );
}
```

### **3. Componente de Preview**

```javascript
// components/NFCePreview.js
import React from 'react';
import { View, Text, TouchableOpacity, StyleSheet } from 'react-native';

export default function NFCePreview({ nfceData, onConfirm, onCancel }) {
  return (
    <View style={styles.container}>
      <Text style={styles.title}>📄 Nota Fiscal Encontrada</Text>
      
      <View style={styles.infoContainer}>
        <Text style={styles.label}>🏪 Empresa:</Text>
        <Text style={styles.value}>{nfceData.empresa.nome}</Text>
        
        <Text style={styles.label}>💰 Valor Total:</Text>
        <Text style={styles.value}>R$ {nfceData.valor_total.toFixed(2)}</Text>
        
        <Text style={styles.label}>💳 Valor Pago:</Text>
        <Text style={styles.value}>R$ {nfceData.valor_pago.toFixed(2)}</Text>
        
        <Text style={styles.label}>📅 Data:</Text>
        <Text style={styles.value}>{nfceData.data_emissao}</Text>
        
        <Text style={styles.label}>🛒 Itens:</Text>
        <Text style={styles.value}>{nfceData.total_itens} produtos</Text>
        
        <Text style={styles.label}>💳 Pagamento:</Text>
        <Text style={styles.value}>{nfceData.forma_pagamento}</Text>
      </View>
      
      <View style={styles.buttonContainer}>
        <TouchableOpacity style={styles.cancelButton} onPress={onCancel}>
          <Text style={styles.buttonText}>Cancelar</Text>
        </TouchableOpacity>
        
        <TouchableOpacity style={styles.confirmButton} onPress={onConfirm}>
          <Text style={styles.buttonText}>Adicionar Despesa</Text>
        </TouchableOpacity>
      </View>
    </View>
  );
}

const styles = StyleSheet.create({
  container: {
    backgroundColor: 'white',
    margin: 20,
    padding: 20,
    borderRadius: 10,
    elevation: 5,
  },
  title: {
    fontSize: 18,
    fontWeight: 'bold',
    textAlign: 'center',
    marginBottom: 20,
  },
  infoContainer: {
    marginBottom: 20,
  },
  label: {
    fontWeight: 'bold',
    marginTop: 10,
    color: '#666',
  },
  value: {
    fontSize: 16,
    marginTop: 2,
  },
  buttonContainer: {
    flexDirection: 'row',
    justifyContent: 'space-between',
  },
  cancelButton: {
    backgroundColor: '#ccc',
    padding: 12,
    borderRadius: 8,
    flex: 0.45,
  },
  confirmButton: {
    backgroundColor: '#007AFF',
    padding: 12,
    borderRadius: 8,
    flex: 0.45,
  },
  buttonText: {
    color: 'white',
    textAlign: 'center',
    fontWeight: 'bold',
  },
});
```

---

## 🧪 **Testando a API**

### **Teste Manual com Postman/Insomnia:**

1. **Fazer login** e obter token
2. **Preview da NFC-e:**
   ```
   POST /api/qrcode/nfce/preview
   Authorization: Bearer {TOKEN}
   
   Body:
   {
     "qr_code_url": "http://www.sefaznet.ac.gov.br/nfce/qrcode?p=12250984308980000346652200002522281151813445|2|1|1|48B973B63E750302DDE9B43DEC54551965AA70D2"
   }
   ```

3. **Processar NFC-e:**
   ```
   POST /api/qrcode/nfce/process
   Authorization: Bearer {TOKEN}
   
   Body:
   {
     "qr_code_url": "http://www.sefaznet.ac.gov.br/nfce/qrcode?p=12250984308980000346652200002522281151813445|2|1|1|48B973B63E750302DDE9B43DEC54551965AA70D2",
     "category_id": 1
   }
   ```

---

## ✅ **Status da Implementação**

- ✅ **Web Scraping Service** - Extrai dados da NFC-e
- ✅ **QRCode Controller** - 3 endpoints funcionais
- ✅ **Rotas API** - Registradas e testadas
- ✅ **Integração React Native** - Exemplos prontos
- ✅ **Tratamento de Erros** - Logs e validações
- ✅ **Dados Estruturados** - JSON organizado

**🎉 Sistema 100% funcional e pronto para uso!**

Agora seu app pode:
1. 📱 Ler QR Code da NFC-e
2. 🕷️ Extrair dados automaticamente  
3. 💾 Criar transações sem digitação manual
4. 📊 Manter histórico completo das compras