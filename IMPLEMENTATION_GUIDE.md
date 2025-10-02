# Guia de Implementação - API Financeiro

Este guia contém todos os códigos necessários para completar a API.

## 📁 Estrutura de Arquivos a Criar/Editar

### 1. Models

#### app/Models/Category.php
```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'icon',
        'color',
        'type',
    ];

    public function transactions()
    {
        return $this->hasMany(Transaction::class);
    }
}
```

#### app/Models/Transaction.php
```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'category_id',
        'type',
        'description',
        'amount',
        'date',
        'qr_code_data',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'date' => 'date',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }
}
```

#### app/Models/User.php (Adicionar ao existente)
```php
// Adicionar no use
use Laravel\Sanctum\HasApiTokens;

// Adicionar na classe
use HasApiTokens, HasFactory, Notifiable;

// Adicionar método
public function transactions()
{
    return $this->hasMany(Transaction::class);
}
```

### 2. Services

#### app/Services/AuthService.php
```php
<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AuthService
{
    public function register(array $data)
    {
        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
        ]);

        $token = $user->createToken('auth-token')->plainTextToken;

        return [
            'user' => $user,
            'token' => $token,
        ];
    }

    public function login(array $credentials)
    {
        if (!Auth::attempt($credentials)) {
            throw ValidationException::withMessages([
                'email' => ['As credenciais fornecidas estão incorretas.'],
            ]);
        }

        $user = User::where('email', $credentials['email'])->first();
        $token = $user->createToken('auth-token')->plainTextToken;

        return [
            'user' => $user,
            'token' => $token,
        ];
    }

    public function logout(User $user)
    {
        $user->currentAccessToken()->delete();
        return ['message' => 'Logout realizado com sucesso'];
    }
}
```

#### app/Services/TransactionService.php
```php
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
```

#### app/Services/CategoryService.php
```php
<?php

namespace App\Services;

use App\Models\Category;

class CategoryService
{
    public function getAll(array $filters = [])
    {
        $query = Category::query();

        if (isset($filters['type'])) {
            $query->where('type', $filters['type']);
        }

        return $query->orderBy('name')->get();
    }

    public function create(array $data)
    {
        return Category::create($data);
    }

    public function update(Category $category, array $data)
    {
        $category->update($data);
        return $category->fresh();
    }
}
```

### 3. Controllers

#### app/Http/Controllers/AuthController.php
```php
<?php

namespace App\Http\Controllers;

use App\Services\AuthService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class AuthController extends Controller
{
    protected AuthService $authService;

    public function __construct(AuthService $authService)
    {
        $this->authService = $authService;
    }

    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:6|confirmed',
        ]);

        $result = $this->authService->register($validated);

        return response()->json($result, 201);
    }

    public function login(Request $request): JsonResponse
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required',
        ]);

        $result = $this->authService->login($credentials);

        return response()->json($result);
    }

    public function logout(Request $request): JsonResponse
    {
        $result = $this->authService->logout($request->user());
        return response()->json($result);
    }

    public function user(Request $request): JsonResponse
    {
        return response()->json($request->user());
    }
}
```

#### app/Http/Controllers/TransactionController.php
```php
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
```

#### app/Http/Controllers/CategoryController.php
```php
<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Services\CategoryService;
use App\Http\Resources\CategoryResource;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class CategoryController extends Controller
{
    protected CategoryService $categoryService;

    public function __construct(CategoryService $categoryService)
    {
        $this->categoryService = $categoryService;
    }

    public function index(Request $request)
    {
        $filters = $request->only(['type']);
        $categories = $this->categoryService->getAll($filters);

        return CategoryResource::collection($categories);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'icon' => 'nullable|string|max:255',
            'color' => 'nullable|string|max:7',
            'type' => 'required|in:expense,income',
        ]);

        $category = $this->categoryService->create($validated);

        return response()->json([
            'data' => new CategoryResource($category),
            'message' => 'Categoria criada com sucesso',
        ], 201);
    }

    public function show(Category $category): JsonResponse
    {
        return response()->json([
            'data' => new CategoryResource($category),
        ]);
    }

    public function update(Request $request, Category $category): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'icon' => 'nullable|string|max:255',
            'color' => 'nullable|string|max:7',
            'type' => 'sometimes|in:expense,income',
        ]);

        $category = $this->categoryService->update($category, $validated);

        return response()->json([
            'data' => new CategoryResource($category),
            'message' => 'Categoria atualizada com sucesso',
        ]);
    }
}
```

### 4. Resources

#### app/Http/Resources/TransactionResource.php
```php
<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TransactionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'type' => $this->type,
            'description' => $this->description,
            'amount' => (float) $this->amount,
            'date' => $this->date->format('Y-m-d'),
            'category' => $this->when($this->category, function () {
                return new CategoryResource($this->category);
            }),
            'qr_code_data' => $this->qr_code_data,
            'created_at' => $this->created_at->toISOString(),
        ];
    }
}
```

#### app/Http/Resources/CategoryResource.php
```php
<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CategoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'icon' => $this->icon,
            'color' => $this->color,
            'type' => $this->type,
        ];
    }
}
```

### 5. Policy

#### app/Policies/TransactionPolicy.php
```php
<?php

namespace App\Policies;

use App\Models\Transaction;
use App\Models\User;

class TransactionPolicy
{
    public function view(User $user, Transaction $transaction): bool
    {
        return $user->id === $transaction->user_id;
    }

    public function update(User $user, Transaction $transaction): bool
    {
        return $user->id === $transaction->user_id;
    }

    public function delete(User $user, Transaction $transaction): bool
    {
        return $user->id === $transaction->user_id;
    }
}
```

### 6. Routes

#### routes/api.php
```php
<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\CategoryController;

// Rotas públicas
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Rotas protegidas
Route::middleware('auth:sanctum')->group(function () {
    // Auth
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);

    // Transactions
    Route::get('/transactions/statistics', [TransactionController::class, 'statistics']);
    Route::apiResource('transactions', TransactionController::class);

    // Categories
    Route::apiResource('categories', CategoryController::class)
        ->except(['destroy']);
});
```

### 7. Seeder

#### database/seeders/CategorySeeder.php
```php
<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Category;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $expenseCategories = [
            ['name' => 'Alimentação', 'icon' => 'restaurant-outline', 'color' => '#FF9500', 'type' => 'expense'],
            ['name' => 'Transporte', 'icon' => 'car-outline', 'color' => '#007AFF', 'type' => 'expense'],
            ['name' => 'Lazer', 'icon' => 'game-controller-outline', 'color' => '#AF52DE', 'type' => 'expense'],
            ['name' => 'Saúde', 'icon' => 'heart-outline', 'color' => '#FF3B30', 'type' => 'expense'],
            ['name' => 'Casa', 'icon' => 'home-outline', 'color' => '#34C759', 'type' => 'expense'],
            ['name' => 'Educação', 'icon' => 'school-outline', 'color' => '#FFCC00', 'type' => 'expense'],
            ['name' => 'Compras', 'icon' => 'bag-outline', 'color' => '#FF2D92', 'type' => 'expense'],
            ['name' => 'Outros', 'icon' => 'add-outline', 'color' => '#8E8E93', 'type' => 'expense'],
        ];

        $incomeCategories = [
            ['name' => 'Salário', 'icon' => 'card-outline', 'color' => '#34C759', 'type' => 'income'],
            ['name' => 'Freelance', 'icon' => 'laptop-outline', 'color' => '#007AFF', 'type' => 'income'],
            ['name' => 'Investimentos', 'icon' => 'trending-up-outline', 'color' => '#AF52DE', 'type' => 'income'],
            ['name' => 'Vendas', 'icon' => 'storefront-outline', 'color' => '#FF9500', 'type' => 'income'],
            ['name' => 'Outros', 'icon' => 'add-outline', 'color' => '#8E8E93', 'type' => 'income'],
        ];

        foreach ($expenseCategories as $category) {
            Category::create($category);
        }

        foreach ($incomeCategories as $category) {
            Category::create($category);
        }
    }
}
```

#### database/seeders/DatabaseSeeder.php
```php
<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            CategorySeeder::class,
        ]);
    }
}
```

## 🚀 Comandos para Executar

```bash
# Criar Policy
php artisan make:policy TransactionPolicy --model=Transaction

# Criar Seeder
php artisan make:seeder CategorySeeder

# Executar migrations
php artisan migrate

# Executar seeders
php artisan db:seed

# Limpar cache
php artisan config:clear
php artisan cache:clear
php artisan route:clear

# Iniciar servidor
php artisan serve
```

## ✅ Checklist de Implementação

- [ ] Copiar código dos Models
- [ ] Criar Services
- [ ] Criar Controllers
- [ ] Criar Resources
- [ ] Criar Policy
- [ ] Configurar Routes
- [ ] Criar Seeders
- [ ] Executar migrations
- [ ] Executar seeders
- [ ] Testar endpoints

## 🧪 Testar com Postman/Insomnia

1. Register: POST http://localhost:8000/api/register
2. Login: POST http://localhost:8000/api/login
3. Get Transactions: GET http://localhost:8000/api/transactions (com token)
4. Create Transaction: POST http://localhost:8000/api/transactions (com token)

Pronto! API completa e funcional! 🎉
