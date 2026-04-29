# Manual de operacao local

Este manual resume como subir, testar, depurar e preparar a aplicacao no VS Code sem depender do terminal da Railway.

## Objetivo

Usar o workspace para:

1. subir o ambiente local
2. criar usuarios de teste
3. validar pagamento, webhook e OAuth
4. acompanhar logs
5. preparar publicacao com checklist local

## Pre-requisitos

Voce precisa ter localmente:

1. PHP 8.2
2. Composer
3. Node.js e npm
4. banco MySQL configurado
5. dependencias instaladas com composer install e npm install
6. .env preenchido a partir de .env.example

## Configuracao inicial

Passo a passo:

1. copie .env.example para .env
2. ajuste APP_URL, banco e variaveis do Mercado Pago
3. gere a chave da aplicacao
4. rode as migrations

Comandos:

```powershell
Copy-Item .env.example .env
php artisan key:generate
php artisan migrate
```

Se estiver usando tenancy local por dominio, prefira APP_URL com o dominio local do projeto, por exemplo:

```dotenv
APP_URL=http://ebdsystems.lvh.me
SESSION_DOMAIN=.ebdsystems.lvh.me
```

Se estiver usando local simples sem subdominio:

```dotenv
APP_URL=http://127.0.0.1:8000
SESSION_DOMAIN=
```

## Subir o ambiente

No VS Code, use Tasks: Run Task e execute:

1. Loja: ambiente completo

Essa task sobe:

1. servidor Laravel
2. fila principal
3. logs
4. Vite

Se quiser subir por partes, use:

1. Loja: servidor Laravel
2. Loja: Vite dev
3. Loja: fila principal
4. Loja: worker domain-events

## Criar usuarios de teste

Para nao depender de seed manual, use estas tasks:

1. Loja: criar usuario admin local
2. Loja: criar usuario cliente local

Essas tasks chamam o comando:

```powershell
php artisan local:create-test-user --name="Nome" --email="email@local.test" --password="senha" --role=gerente --organization=loja --unit=matriz --verified
```

Exemplo para cliente:

```powershell
php artisan local:create-test-user --name="Cliente Local" --email="cliente@local.test" --password="12345678" --role=cliente --organization=loja --unit=matriz --verified
```

## Como testar rapido

### Teste basico de disponibilidade

Rode:

1. Loja: smoke test local

Essa task verifica:

1. /
2. /webhooks/mercado-pago
3. /api/webhooks/mercado-pago

### Teste autenticado de painel

Rode:

1. Loja: smoke test autenticado

Essa task verifica:

1. login em /login
2. /dashboard
3. /admin/mercado-pago
4. /gerente

### Teste autenticado de cliente

Rode:

1. Loja: smoke test cliente autenticado

Essa task verifica:

1. login em /login
2. /profile
3. /pedidos

## Como testar Mercado Pago

Fluxo recomendado:

1. rode Loja: ambiente completo
2. rode Loja: criar usuario admin local se ainda nao existir usuario de teste
3. entre no painel e conecte a conta Mercado Pago correta
4. crie um pedido de teste
5. abra a tela de pagamento PIX
6. acompanhe Loja: log Mercado Pago

Se o pagamento ficar pendente mesmo apos aprovacao:

1. rode Loja: reconciliar pedido MP para um pedido especifico
2. ou rode Loja: reconciliar pagamentos MP para lote

Comandos equivalentes:

```powershell
php artisan mercado-pago:reconcile-payments --order-id=123 --limit=1
php artisan mercado-pago:reconcile-payments --limit=50
```

## Como validar webhook

Passos:

1. rode Loja: validar webhook Mercado Pago
2. confirme MERCADO_PAGO_WEBHOOK_URL no .env
3. acompanhe Loja: log Mercado Pago
4. se nao houver retorno por webhook, rode reconciliacao manual

Comando util:

```powershell
php artisan route:list --path=webhooks/mercado-pago
```

## Como validar OAuth

Confira no .env:

```dotenv
MERCADO_PAGO_CLIENT_ID=
MERCADO_PAGO_CLIENT_SECRET=
MERCADO_PAGO_REDIRECT_URI=https://app.seudominio.com/admin/mercado-pago/callback
```

Passos:

1. rode Loja: validar rotas Mercado Pago
2. abra o painel de Mercado Pago no admin
3. tente conectar a conta
4. acompanhe Loja: log Mercado Pago

Se precisar depurar callback:

1. use Laravel: servidor com debug
2. ou use Laravel: webhook ponta a ponta

## Como depurar

No Run and Debug, use:

1. Laravel: ouvir Xdebug
2. Laravel: servidor com debug
3. Laravel: reconciliar pedido MP com debug
4. Laravel: fila principal com debug
5. Laravel: worker domain-events com debug

Compounds uteis:

1. Laravel: webhook ponta a ponta
2. Laravel: fila principal + listener Xdebug

## Como aplicar antes de publicar

Antes de publicar ajuste sensivel, rode:

1. Loja: checklist pre-producao

Ela executa:

1. limpar caches
2. status migrations
3. validar rotas Mercado Pago
4. validar webhook Mercado Pago
5. testes Mercado Pago
6. build assets

Se o destino final for producao, depois rode:

1. Loja: cache para producao

## Comandos diretos mais usados

```powershell
php artisan optimize:clear
php artisan optimize
php artisan migrate:status
php artisan route:list --path=mercado-pago
php artisan route:list --path=webhooks/mercado-pago
php artisan test tests/Feature/Admin/MercadoPagoSettingsTest.php tests/Feature/Archflow/ServiceRuleTest.php tests/Unit/MercadoPagoServiceSettlementTest.php
php artisan local:create-test-user --name="Gerente Local" --email="gerente@local.test" --password="12345678" --role=gerente --organization=loja --unit=matriz --verified
php artisan local:create-test-user --name="Cliente Local" --email="cliente@local.test" --password="12345678" --role=cliente --organization=loja --unit=matriz --verified
```

## Problemas comuns

QR Code nao aparece:

1. verifique a conta conectada no Mercado Pago
2. acompanhe Loja: log Mercado Pago
3. valide se a conta tem chave PIX habilitada

Webhook nao atualiza status:

1. valide a rota de webhook
2. confira MERCADO_PAGO_WEBHOOK_URL e MERCADO_PAGO_WEBHOOK_SECRET
3. rode reconciliacao manual

OAuth volta com erro:

1. valide CLIENT_ID, CLIENT_SECRET e REDIRECT_URI
2. confira se a callback HTTPS cadastrada no Mercado Pago bate com a rota do sistema
3. acompanhe os logs do Mercado Pago
