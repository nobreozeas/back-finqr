# Script de Setup Automático - API Financeiro
# Execute este script no PowerShell para criar automaticamente toda a estrutura

Write-Host "🚀 Iniciando setup da API Financeiro..." -ForegroundColor Green

$baseDir = "C:\Users\nobre\Desktop\projetos\financeiro-api"

# Navegar para o diretório
Set-Location $baseDir

Write-Host "`n📦 Criando Controllers..." -ForegroundColor Yellow
php artisan make:controller AuthController
php artisan make:controller TransactionController --api
php artisan make:controller CategoryController --api

Write-Host "`n📋 Criando Resources..." -ForegroundColor Yellow
php artisan make:resource TransactionResource
php artisan make:resource CategoryResource

Write-Host "`n🔐 Criando Policy..." -ForegroundColor Yellow
php artisan make:policy TransactionPolicy --model=Transaction

Write-Host "`n🌱 Criando Seeders..." -ForegroundColor Yellow
php artisan make:seeder CategorySeeder

Write-Host "`n✅ Estrutura básica criada!" -ForegroundColor Green
Write-Host "`n📝 Próximos passos:" -ForegroundColor Cyan
Write-Host "1. Abra o arquivo IMPLEMENTATION_GUIDE.md"
Write-Host "2. Copie o código de cada arquivo para os respectivos arquivos criados"
Write-Host "3. Execute: php artisan migrate"
Write-Host "4. Execute: php artisan db:seed"
Write-Host "5. Execute: php artisan serve"

Write-Host "`n🎉 Setup concluído! Confira o IMPLEMENTATION_GUIDE.md para os próximos passos." -ForegroundColor Green
