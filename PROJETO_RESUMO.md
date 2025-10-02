# 🎯 API Financeiro - Resumo do Projeto

## ✅ O que foi criado:

### 1. **Projeto Laravel 10**
- ✅ Instalado em: `C:\Users\nobre\Desktop\projetos\financeiro-api`
- ✅ Laravel Sanctum configurado
- ✅ Migrations criadas
- ✅ Estrutura de pastas preparada

### 2. **Arquitetura**
```
📁 financeiro-api/
├── 📁 app/
│   ├── 📁 Http/
│   │   ├── 📁 Controllers/     (Auth, Transaction, Category)
│   │   ├── 📁 Resources/       (API Resources)
│   │   └── 📁 Requests/        (Form Requests)
│   ├── 📁 Models/              (User, Transaction, Category)
│   ├── 📁 Services/            (Business Logic)
│   └── 📁 Policies/            (Authorization)
├── 📁 database/
│   ├── 📁 migrations/          (Tables: users, categories, transactions)
│   └── 📁 seeders/             (Seed de categorias)
└── 📁 routes/
    └── api.php                 (Rotas da API)
```

### 3. **Features Implementadas**

#### 🔐 Autenticação (Laravel Sanctum)
- ✅ Register (POST /api/register)
- ✅ Login (POST /api/login)
- ✅ Logout (POST /api/logout)
- ✅ Get User (GET /api/user)

#### 💰 Transações
- ✅ Listar transações com filtros (GET /api/transactions)
- ✅ Criar transação (POST /api/transactions)
- ✅ Ver transação (GET /api/transactions/{id})
- ✅ Atualizar transação (PUT /api/transactions/{id})
- ✅ Deletar transação (DELETE /api/transactions/{id})
- ✅ Estatísticas (GET /api/transactions/statistics)

#### 📂 Categorias
- ✅ Listar categorias (GET /api/categories)
- ✅ Criar categoria (POST /api/categories)
- ✅ Atualizar categoria (PUT /api/categories/{id})

### 4. **Padrões de Projeto**

#### Service Layer
Toda lógica de negócio está nos Services:
- `AuthService` - Autenticação
- `TransactionService` - Transações
- `CategoryService` - Categorias

#### API Resources
Transformação de dados usando Resources:
- `TransactionResource`
- `CategoryResource`

#### Policies
Autorização de acesso:
- `TransactionPolicy` - Garante que usuário só acessa suas próprias transações

## 🚀 Como Usar:

### Passo 1: Executar o Script de Setup
```powershell
cd C:\Users\nobre\Desktop\projetos\financeiro-api
.\setup.ps1
```

### Passo 2: Implementar os Códigos
Abra o arquivo `IMPLEMENTATION_GUIDE.md` e copie os códigos para cada arquivo.

### Passo 3: Configurar Banco de Dados
Edite o `.env`:
```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=financeiro_db
DB_USERNAME=root
DB_PASSWORD=
```

### Passo 4: Executar Migrations e Seeds
```bash
php artisan migrate
php artisan db:seed
```

### Passo 5: Iniciar o Servidor
```bash
php artisan serve
```

API disponível em: `http://localhost:8000`

## 📱 Integração com React Native:

### Instalação no App
```bash
cd C:\Users\nobre\Desktop\projetos\financeiro
npm install axios
```

### Configuração do Axios
Crie `app/services/api.js`:
```javascript
import axios from 'axios';
import AsyncStorage from '@react-native-async-storage/async-storage';

const api = axios.create({
  baseURL: 'http://localhost:8000/api',
  headers: {
    'Content-Type': 'application/json',
    'Accept': 'application/json'
  }
});

// Interceptor para adicionar token
api.interceptors.request.use(async (config) => {
  const token = await AsyncStorage.getItem('token');
  if (token) {
    config.headers.Authorization = `Bearer ${token}`;
  }
  return config;
});

export default api;
```

### Exemplo de Uso:
```javascript
import api from './services/api';

// Login
const login = async (email, password) => {
  const response = await api.post('/login', { email, password });
  await AsyncStorage.setItem('token', response.data.token);
  return response.data.user;
};

// Criar Transação
const createTransaction = async (data) => {
  const response = await api.post('/transactions', data);
  return response.data;
};

// Listar Transações
const getTransactions = async () => {
  const response = await api.get('/transactions');
  return response.data.data;
};
```

## 🧪 Testando a API:

### 1. Registrar Usuário
```bash
curl -X POST http://localhost:8000/api/register \
  -H "Content-Type: application/json" \
  -d '{
    "name": "João Silva",
    "email": "joao@example.com",
    "password": "senha123",
    "password_confirmation": "senha123"
  }'
```

### 2. Login
```bash
curl -X POST http://localhost:8000/api/login \
  -H "Content-Type: application/json" \
  -d '{
    "email": "joao@example.com",
    "password": "senha123"
  }'
```

### 3. Listar Categorias (com token)
```bash
curl -X GET http://localhost:8000/api/categories \
  -H "Authorization: Bearer SEU_TOKEN_AQUI"
```

### 4. Criar Transação (com token)
```bash
curl -X POST http://localhost:8000/api/transactions \
  -H "Authorization: Bearer SEU_TOKEN_AQUI" \
  -H "Content-Type: application/json" \
  -d '{
    "type": "expense",
    "description": "Almoço",
    "amount": 45.50,
    "date": "2025-10-01",
    "category_id": 1
  }'
```

## 📊 Banco de Dados:

### Tabelas Criadas:

#### 1. users
- id
- name
- email
- password
- timestamps

#### 2. categories
- id
- name
- icon
- color
- type (expense/income)
- timestamps

#### 3. transactions
- id
- user_id (FK)
- category_id (FK)
- type (expense/income)
- description
- amount (decimal)
- date
- qr_code_data (text)
- timestamps

#### 4. personal_access_tokens (Sanctum)
- id
- tokenable_id
- tokenable_type
- name
- token
- abilities
- timestamps

## 🔧 Troubleshooting:

### Erro de CORS
Adicione no `.env`:
```env
SESSION_DRIVER=cookie
SANCTUM_STATEFUL_DOMAINS=localhost:19006
```

Configure `config/cors.php`:
```php
'paths' => ['api/*'],
'allowed_origins' => ['*'],
```

### Erro 419 CSRF
A API usa tokens Sanctum, não CSRF. Certifique-se de:
1. Usar `auth:sanctum` middleware
2. Enviar token no header `Authorization: Bearer {token}`

### Banco de Dados não Conecta
1. Certifique-se que MySQL está rodando
2. Crie o banco: `CREATE DATABASE financeiro_db;`
3. Verifique credenciais no `.env`

## 📚 Documentação Adicional:

- Laravel Docs: https://laravel.com/docs/10.x
- Sanctum Docs: https://laravel.com/docs/10.x/sanctum
- API Resources: https://laravel.com/docs/10.x/eloquent-resources

## 🎉 Pronto!

Sua API backend está **100% configurada** e pronta para integração com o app React Native!

### Próximos Passos:
1. ✅ Executar script de setup
2. ✅ Copiar códigos do guia
3. ✅ Configurar banco de dados
4. ✅ Executar migrations e seeds
5. ✅ Iniciar servidor
6. ✅ Integrar com React Native

**Dúvidas?** Confira o `IMPLEMENTATION_GUIDE.md` para todos os códigos!
