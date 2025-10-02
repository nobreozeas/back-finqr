# 🧪 Exemplos de Requisições - API Financeiro

Arquivo de exemplo para testar a API usando Postman, Insomnia ou cURL.

## 🔐 1. AUTENTICAÇÃO

### 1.1. Registrar Novo Usuário
```http
POST http://localhost:8000/api/register
Content-Type: application/json

{
  "name": "João Silva",
  "email": "joao@example.com",
  "password": "senha123",
  "password_confirmation": "senha123"
}
```

**Resposta Esperada (201):**
```json
{
  "user": {
    "id": 1,
    "name": "João Silva",
    "email": "joao@example.com",
    "created_at": "2025-10-01T10:00:00.000000Z",
    "updated_at": "2025-10-01T10:00:00.000000Z"
  },
  "token": "1|abcdefghijklmnopqrstuvwxyz123456789"
}
```

### 1.2. Login
```http
POST http://localhost:8000/api/login
Content-Type: application/json

{
  "email": "joao@example.com",
  "password": "senha123"
}
```

**Resposta Esperada (200):**
```json
{
  "user": {
    "id": 1,
    "name": "João Silva",
    "email": "joao@example.com"
  },
  "token": "2|zyxwvutsrqponmlkjihgfedcba987654321"
}
```

### 1.3. Obter Usuário Autenticado
```http
GET http://localhost:8000/api/user
Authorization: Bearer {seu-token-aqui}
```

**Resposta Esperada (200):**
```json
{
  "id": 1,
  "name": "João Silva",
  "email": "joao@example.com",
  "email_verified_at": null,
  "created_at": "2025-10-01T10:00:00.000000Z",
  "updated_at": "2025-10-01T10:00:00.000000Z"
}
```

### 1.4. Logout
```http
POST http://localhost:8000/api/logout
Authorization: Bearer {seu-token-aqui}
```

**Resposta Esperada (200):**
```json
{
  "message": "Logout realizado com sucesso"
}
```

## 📂 2. CATEGORIAS

### 2.1. Listar Todas as Categorias
```http
GET http://localhost:8000/api/categories
Authorization: Bearer {seu-token-aqui}
```

**Resposta Esperada (200):**
```json
{
  "data": [
    {
      "id": 1,
      "name": "Alimentação",
      "icon": "restaurant-outline",
      "color": "#FF9500",
      "type": "expense"
    },
    {
      "id": 2,
      "name": "Transporte",
      "icon": "car-outline",
      "color": "#007AFF",
      "type": "expense"
    }
  ]
}
```

### 2.2. Listar Categorias por Tipo
```http
GET http://localhost:8000/api/categories?type=expense
Authorization: Bearer {seu-token-aqui}
```

```http
GET http://localhost:8000/api/categories?type=income
Authorization: Bearer {seu-token-aqui}
```

### 2.3. Criar Nova Categoria
```http
POST http://localhost:8000/api/categories
Authorization: Bearer {seu-token-aqui}
Content-Type: application/json

{
  "name": "Tecnologia",
  "icon": "laptop-outline",
  "color": "#0066FF",
  "type": "expense"
}
```

**Resposta Esperada (201):**
```json
{
  "data": {
    "id": 14,
    "name": "Tecnologia",
    "icon": "laptop-outline",
    "color": "#0066FF",
    "type": "expense"
  },
  "message": "Categoria criada com sucesso"
}
```

### 2.4. Ver Categoria Específica
```http
GET http://localhost:8000/api/categories/1
Authorization: Bearer {seu-token-aqui}
```

### 2.5. Atualizar Categoria
```http
PUT http://localhost:8000/api/categories/14
Authorization: Bearer {seu-token-aqui}
Content-Type: application/json

{
  "name": "Tecnologia e Gadgets",
  "color": "#0000FF"
}
```

## 💰 3. TRANSAÇÕES

### 3.1. Listar Todas as Transações
```http
GET http://localhost:8000/api/transactions
Authorization: Bearer {seu-token-aqui}
```

**Resposta Esperada (200):**
```json
{
  "data": [
    {
      "id": 1,
      "type": "expense",
      "description": "Almoço no restaurante",
      "amount": 45.50,
      "date": "2025-10-01",
      "category": {
        "id": 1,
        "name": "Alimentação",
        "icon": "restaurant-outline",
        "color": "#FF9500",
        "type": "expense"
      },
      "qr_code_data": null,
      "created_at": "2025-10-01T10:00:00.000000Z"
    }
  ],
  "links": {
    "first": "http://localhost:8000/api/transactions?page=1",
    "last": "http://localhost:8000/api/transactions?page=1",
    "prev": null,
    "next": null
  },
  "meta": {
    "current_page": 1,
    "from": 1,
    "last_page": 1,
    "per_page": 15,
    "to": 1,
    "total": 1
  }
}
```

### 3.2. Listar Transações com Filtros

#### Por Tipo
```http
GET http://localhost:8000/api/transactions?type=expense
Authorization: Bearer {seu-token-aqui}
```

```http
GET http://localhost:8000/api/transactions?type=income
Authorization: Bearer {seu-token-aqui}
```

#### Por Categoria
```http
GET http://localhost:8000/api/transactions?category_id=1
Authorization: Bearer {seu-token-aqui}
```

#### Por Período
```http
GET http://localhost:8000/api/transactions?date_from=2025-10-01&date_to=2025-10-31
Authorization: Bearer {seu-token-aqui}
```

#### Combinando Filtros
```http
GET http://localhost:8000/api/transactions?type=expense&category_id=1&date_from=2025-10-01&per_page=20
Authorization: Bearer {seu-token-aqui}
```

### 3.3. Criar Nova Transação (Despesa)
```http
POST http://localhost:8000/api/transactions
Authorization: Bearer {seu-token-aqui}
Content-Type: application/json

{
  "type": "expense",
  "description": "Almoço no restaurante japonês",
  "amount": 85.50,
  "date": "2025-10-01",
  "category_id": 1
}
```

**Resposta Esperada (201):**
```json
{
  "data": {
    "id": 2,
    "type": "expense",
    "description": "Almoço no restaurante japonês",
    "amount": 85.50,
    "date": "2025-10-01",
    "category": {
      "id": 1,
      "name": "Alimentação",
      "icon": "restaurant-outline",
      "color": "#FF9500",
      "type": "expense"
    },
    "qr_code_data": null,
    "created_at": "2025-10-01T14:30:00.000000Z"
  },
  "message": "Transação criada com sucesso"
}
```

### 3.4. Criar Nova Transação (Receita)
```http
POST http://localhost:8000/api/transactions
Authorization: Bearer {seu-token-aqui}
Content-Type: application/json

{
  "type": "income",
  "description": "Pagamento freelance - Site institucional",
  "amount": 2500.00,
  "date": "2025-10-01",
  "category_id": 10
}
```

### 3.5. Criar Transação com QR Code
```http
POST http://localhost:8000/api/transactions
Authorization: Bearer {seu-token-aqui}
Content-Type: application/json

{
  "type": "expense",
  "description": "Compra no supermercado",
  "amount": 150.75,
  "date": "2025-10-01",
  "category_id": 1,
  "qr_code_data": "{\"nfe\": \"35210987654321000123550010000123451234567890\", \"valor\": 150.75}"
}
```

### 3.6. Ver Transação Específica
```http
GET http://localhost:8000/api/transactions/1
Authorization: Bearer {seu-token-aqui}
```

### 3.7. Atualizar Transação
```http
PUT http://localhost:8000/api/transactions/1
Authorization: Bearer {seu-token-aqui}
Content-Type: application/json

{
  "description": "Almoço no restaurante (atualizado)",
  "amount": 50.00,
  "category_id": 1
}
```

**Resposta Esperada (200):**
```json
{
  "data": {
    "id": 1,
    "type": "expense",
    "description": "Almoço no restaurante (atualizado)",
    "amount": 50.00,
    "date": "2025-10-01",
    "category": {
      "id": 1,
      "name": "Alimentação"
    },
    "created_at": "2025-10-01T10:00:00.000000Z"
  },
  "message": "Transação atualizada com sucesso"
}
```

### 3.8. Deletar Transação
```http
DELETE http://localhost:8000/api/transactions/1
Authorization: Bearer {seu-token-aqui}
```

**Resposta Esperada (200):**
```json
{
  "message": "Transação deletada com sucesso"
}
```

## 📊 4. ESTATÍSTICAS

### 4.1. Obter Estatísticas Gerais
```http
GET http://localhost:8000/api/transactions/statistics
Authorization: Bearer {seu-token-aqui}
```

**Resposta Esperada (200):**
```json
{
  "total_income": 5000.00,
  "total_expense": 3500.50,
  "balance": 1499.50,
  "transactions_count": 45,
  "by_category": [
    {
      "category": "Alimentação",
      "total": 850.00,
      "count": 15
    },
    {
      "category": "Transporte",
      "total": 450.50,
      "count": 10
    },
    {
      "category": "Salário",
      "total": 5000.00,
      "count": 1
    }
  ]
}
```

### 4.2. Estatísticas por Período
```http
GET http://localhost:8000/api/transactions/statistics?date_from=2025-10-01&date_to=2025-10-31
Authorization: Bearer {seu-token-aqui}
```

### 4.3. Estatísticas do Mês Atual
```http
GET http://localhost:8000/api/transactions/statistics?date_from=2025-10-01&date_to=2025-10-31
Authorization: Bearer {seu-token-aqui}
```

## 🚨 Erros Comuns

### 401 - Não Autenticado
```json
{
  "message": "Unauthenticated."
}
```
**Solução:** Certifique-se de enviar o token no header `Authorization: Bearer {token}`

### 422 - Validação Falhou
```json
{
  "message": "The given data was invalid.",
  "errors": {
    "email": [
      "The email field is required."
    ],
    "password": [
      "The password field is required."
    ]
  }
}
```
**Solução:** Verifique os campos obrigatórios

### 403 - Não Autorizado
```json
{
  "message": "This action is unauthorized."
}
```
**Solução:** Você está tentando acessar uma transação de outro usuário

### 404 - Não Encontrado
```json
{
  "message": "Not Found"
}
```
**Solução:** O recurso não existe

## 📦 Collection do Postman

Para facilitar, você pode criar uma collection com essas requisições. Basta:

1. Abrir Postman
2. Criar nova Collection "API Financeiro"
3. Adicionar uma variável `baseUrl` = `http://localhost:8000/api`
4. Adicionar uma variável `token` (será preenchida após login)
5. Importar todas as requisições acima

### Exemplo de Uso de Variáveis no Postman:
```
{{baseUrl}}/login
{{baseUrl}}/transactions
Authorization: Bearer {{token}}
```

## 🎯 Fluxo de Teste Completo

1. **Registrar** um novo usuário
2. **Login** e salvar o token
3. **Listar categorias** disponíveis
4. **Criar** algumas transações de teste
5. **Listar** transações criadas
6. **Visualizar estatísticas**
7. **Atualizar** uma transação
8. **Deletar** uma transação
9. **Logout**

## 💡 Dicas

- Sempre inclua o header `Content-Type: application/json`
- Sempre inclua o header `Accept: application/json`
- Para endpoints protegidos, sempre use `Authorization: Bearer {token}`
- Guarde o token após login para usar nas próximas requisições
- O token é válido até você fazer logout

## 📱 5. QR CODE / NFC-e

### 5.1. Processar QR Code de NFC-e (Preview)
**Extrai dados da NFC-e para preview, sem criar transação automaticamente**

```http
POST http://localhost:8000/api/qrcode/nfce/process
Authorization: Bearer {seu-token-aqui}
Content-Type: application/json

{
  "qr_code_url": "https://www.sefaznet.sp.gov.br/nfce/consulta.aspx?p=12345678901234567890123456789012345678901234|2|1|1|ABC123DEF456"
}
```

**Resposta Esperada (200):**
```json
{
  "success": true,
  "message": "NFC-e processada com sucesso! Dados extraídos para preview.",
  "data": {
    "preview_transaction": {
      "type": "expense",
      "description": "Compra - SUPERMERCADO ABC LTDA",
      "amount": 45.67,
      "date": "2025-01-15",
      "user_id": 1,
      "qr_code_data": "{\"empresa\":{\"nome\":\"SUPERMERCADO ABC LTDA\"},\"numero_nota\":\"123456\",\"valor_total\":45.67}"
    },
    "nfce_info": {
      "empresa": "SUPERMERCADO ABC LTDA",
      "numero_nota": "123456",
      "valor_total": 45.67,
      "valor_pago": 45.67,
      "data_emissao": "2025-01-15",
      "qtd_itens": 5,
      "forma_pagamento": "Dinheiro"
    },
    "raw_qr_data": {
      "empresa": {
        "nome": "SUPERMERCADO ABC LTDA",
        "cnpj": "12.345.678/0001-90"
      },
      "numero_nota": "123456",
      "valor_total": 45.67,
      "valor_pago": 45.67,
      "data_emissao": "2025-01-15",
      "forma_pagamento": "Dinheiro",
      "itens": [...],
      "url_original": "https://www.sefaznet.sp.gov.br/..."
    }
  }
}
```

### 5.2. Preview de NFC-e (Método Alternativo)
```http
POST http://localhost:8000/api/qrcode/nfce/preview
Authorization: Bearer {seu-token-aqui}
Content-Type: application/json

{
  "qr_code_url": "https://www.sefaznet.sp.gov.br/nfce/consulta.aspx?p=12345678901234567890123456789012345678901244|2|1|1|ABC123DEF456"
}
```

### 5.3. Listar Transações com QR Code
```http
GET http://localhost:8000/api/qrcode/transactions
Authorization: Bearer {seu-token-aqui}
```

**Resposta Esperada (200):**
```json
{
  "data": [
    {
      "id": 1,
      "type": "expense",
      "description": "Compra - SUPERMERCADO ABC LTDA",
      "amount": 45.67,
      "date": "2025-01-15",
      "qr_code_data": "{\"empresa\":{\"nome\":\"SUPERMERCADO ABC LTDA\"},\"numero_nota\":\"123456\"}",
      "category": {
        "id": 1,
        "name": "Alimentação"
      },
      "created_at": "2025-01-15T10:00:00.000000Z"
    }
  ]
}
```

### 5.4. Criar Transação com Dados do QR Code
**Após o preview, o usuário pode salvar a transação manualmente:**

```http
POST http://localhost:8000/api/transactions
Authorization: Bearer {seu-token-aqui}
Content-Type: application/json

{
  "type": "expense",
  "description": "Compra - SUPERMERCADO ABC LTDA",
  "amount": 45.67,
  "date": "2025-01-15",
  "category_id": 1,
  "qr_code_data": "{\"empresa\":{\"nome\":\"SUPERMERCADO ABC LTDA\"},\"numero_nota\":\"123456\",\"valor_total\":45.67}"
}
```

### 🔄 Fluxo Recomendado para QR Code

1. **Ler QR Code** no aplicativo
2. **Enviar para `/qrcode/nfce/process`** para extrair dados
3. **Mostrar preview** dos dados extraídos para o usuário
4. **Permitir edição** (categoria, descrição, valor)
5. **Salvar transação** via `/transactions` quando usuário confirmar

### ⚠️ Observações Importantes

- O endpoint `/qrcode/nfce/process` **NÃO cria transações automaticamente**
- Ele apenas extrai e retorna os dados da NFC-e para preview
- A transação deve ser criada manualmente via `/transactions` após confirmação do usuário
- Isso evita transações duplicadas no sistema
- O `category_id` não é obrigatório no processamento do QR, apenas na criação da transação final

Pronto! Agora você tem todos os exemplos necessários para testar sua API! 🎉
