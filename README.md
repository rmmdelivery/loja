# Loja - Plataforma multi-tenant (Laravel)

Aplicacao web para operacao de lojas com:

- catalogo e vitrine
- produtos, classes, subclasses, tamanhos e adicionais
- carrinho e pedidos
- integracao Mercado Pago (OAuth, webhook, reconciliacao)
- fluxo de fila com workers

Stack principal:

- PHP 8.2+
- Laravel 12
- MySQL
- Vite + Tailwind + Alpine
- Pest/PHPUnit para testes

## Visao geral

O projeto segue modelo multi-tenant por `organization_id` e `unit_id`.

Principais modulos:

- `app/Http/Controllers`: endpoints web/admin/store
- `app/Services`: regras de negocio
- `resources/views`: telas Blade (admin e vitrine)
- `resources/js/actions`: interacoes JS da UI
- `database/migrations`: estrutura de banco
- `tests`: suites de teste Feature/Unit

## Requisitos locais

Instale:

- PHP 8.2 com extensoes `pdo_mysql` e `gd`
- Composer
- Node.js + npm
- MySQL

## Setup rapido

1. Instale dependencias PHP e JS:

```powershell
composer install
npm install
```

2. Configure ambiente:

```powershell
Copy-Item .env.example .env
php artisan key:generate
```

3. Ajuste no `.env`:

- `APP_URL`
- `DB_*`
- variaveis Mercado Pago (se for testar pagamento)

4. Suba banco:

```powershell
php artisan migrate
```

## Rodar localmente

### Opcao 1 (comando unico)

```powershell
composer dev
```

Esse comando sobe servidor Laravel, fila, logs e Vite em paralelo.

### Opcao 2 (separado)

```powershell
php artisan serve
php artisan queue:listen --tries=1
npm run dev
```

## Reset de banco

Banco principal:

```powershell
php artisan migrate:fresh --seed --force
```

Banco de teste:

```powershell
php artisan migrate:fresh --seed --env=testing --force
```

## Testes

Rodar todos:

```powershell
php artisan test
```

Ou:

```powershell
composer test
```

Rodar suite/arquivo especifico:

```powershell
php artisan test tests/Feature/Auth/RegistrationTest.php
```

## Build front-end

Desenvolvimento:

```powershell
npm run dev
```

Build:

```powershell
npm run build
```

## Catalogo e tamanhos

- Classes ativas sao carregadas por tenant/unidade.
- Classe pizza usa fluxo especifico de tamanhos.
- Classes nao-pizza usam grade fixa de tamanhos editaveis na biblioteca.

## Mercado Pago

Para integrar localmente, configure no `.env`:

- `MERCADO_PAGO_CLIENT_ID`
- `MERCADO_PAGO_CLIENT_SECRET`
- `MERCADO_PAGO_REDIRECT_URI`
- `MERCADO_PAGO_WEBHOOK_URL`
- `MERCADO_PAGO_WEBHOOK_SECRET`

Comandos uteis:

```powershell
php artisan route:list --path=mercado-pago
php artisan route:list --path=webhooks/mercado-pago
php artisan mercado-pago:reconcile-payments --limit=50
```

## Operacao no VS Code

O workspace possui tasks prontas para:

- ambiente completo
- servidor Laravel
- Vite
- workers/fila
- migrate/migrate:fresh
- smoke tests
- validacoes Mercado Pago

Use `Tasks: Run Task` para executar.

## Estrutura resumida

```text
app/
	Http/
	Services/
	Models/
resources/
	views/
	js/
database/
	migrations/
	seeders/
tests/
```

## Troubleshooting rapido

- Tela em branco no front: rode `npm run build` e limpe cache do browser.
- Problema de config: `php artisan optimize:clear`.
- Rota nao encontrada: `php artisan route:list`.
- Erro em view Blade: `php artisan view:cache` para compilar e validar.

## Licenca

Base Laravel sob licenca MIT. Ajuste conforme a politica do seu projeto.


