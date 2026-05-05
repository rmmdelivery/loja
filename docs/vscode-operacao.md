# Operacao local no VS Code

Fluxo para trabalhar sem depender de terminal na Railway.

Manual completo: docs/manual-operacao-local.md

## Debug no VS Code

Arquivos do workspace:

- .vscode/launch.json
- .vscode/settings.json
- .vscode/tasks.json

Configuracoes disponiveis em Run and Debug:

- Laravel: ouvir Xdebug
- Laravel: servidor com debug
- Laravel: reconciliar pedido MP com debug
- Laravel: fila principal com debug
- Laravel: worker domain-events com debug

Compounds disponiveis:

- Laravel: webhook ponta a ponta
- Laravel: fila principal + listener Xdebug

Fluxo recomendado para debug:

1. Garanta que a extensao PHP Debug esteja instalada.
2. Inicie Laravel: ouvir Xdebug se quiser capturar requisicoes web ou workers ja em execucao.
3. Use Laravel: servidor com debug para subir o app local com abertura automatica do navegador.
4. Use breakpoints em controller, service, job ou webhook.
5. Para depurar reconciliacao de pedido, rode Laravel: reconciliar pedido MP com debug.
6. Para depurar handlers assincronos, rode Laravel: worker domain-events com debug.
7. Para depurar o recebimento do webhook do inicio ao fim, rode Laravel: webhook ponta a ponta.
8. Para depurar consumo da fila principal, rode Laravel: fila principal + listener Xdebug.

## Defaults do workspace

O workspace agora fixa alguns padroes locais em .vscode/settings.json:

- associacao de Blade e arquivos .env
- formatacao ao salvar
- reducao de ruido visual do minimap
- trim de espacos e newline final
- exclusao de vendor, node_modules, logs e builds da busca e do watcher
- PHP 8.2 para Intelephense

## Tarefas prontas

Abra Command Palette e execute Tasks: Run Task.

- Loja: ambiente completo
- Loja: servidor Laravel
- Loja: Vite dev
- Loja: fila principal
- Loja: worker domain-events
- Loja: reconciliar pagamentos MP
- Loja: reconciliar pedido MP
- Loja: testes Mercado Pago
- Loja: build assets
- Loja: validar rotas Mercado Pago
- Loja: validar webhook Mercado Pago
- Loja: status migrations
- Loja: limpar caches
- Loja: cache para producao
- Loja: checklist pre-producao
- Loja: smoke test local
- Loja: smoke test autenticado
- Loja: smoke test cliente autenticado
- Loja: criar usuario admin local
- Loja: criar usuario cliente local
- Loja: log Laravel
- Loja: log Mercado Pago

## Fluxo recomendado

1. Rode Loja: ambiente completo para subir servidor, fila, logs e Vite em paralelo.
2. Use Loja: log Mercado Pago para acompanhar a integracao sem abrir Railway.
3. Se um pedido nao atualizar status, rode Loja: reconciliar pedido MP e informe o ID.
4. Antes de publicar ajustes sensiveis, rode Loja: testes Mercado Pago.
5. Se notar comportamento estranho de config, rode Loja: limpar caches.
6. Antes de publicar em producao, rode Loja: checklist pre-producao.
7. Com o servidor local no ar, rode Loja: smoke test local para validar rotas basicas.
8. Se quiser validar painel logado, rode Loja: smoke test autenticado.
9. Se quiser validar fluxo de cliente logado, rode Loja: smoke test cliente autenticado.

## Checklist operacional local de pagamento, webhook e OAuth

### Pagamento Mercado Pago

1. Rode Loja: ambiente completo.
2. Confirme se a organizacao ou a filial correta esta conectada no painel admin conforme a politica de recebimento.
3. Crie um pedido de teste e abra a pagina de pagamento PIX.
4. Se o QR nao aparecer, acompanhe Loja: log Mercado Pago.
5. Se o pedido continuar pendente apos pagamento aprovado, execute Loja: reconciliar pedido MP.
6. Rode Loja: testes Mercado Pago depois de qualquer ajuste no fluxo.

### Webhook Mercado Pago

1. Confirme as rotas com Loja: validar webhook Mercado Pago.
2. Verifique se MERCADO_PAGO_WEBHOOK_URL aponta para HTTPS publico valido.
3. Verifique se MERCADO_PAGO_WEBHOOK_SECRET esta configurado quando houver assinatura ativa.
4. Acompanhe Loja: log Mercado Pago durante o recebimento do evento.
5. Se necessario, execute Loja: reconciliar pagamentos MP para corrigir pagamentos pendentes que nao chegaram por webhook.
6. Para um teste rapido da disponibilidade local das rotas, rode Loja: smoke test local.

### OAuth Mercado Pago

1. Confirme no .env os valores MERCADO_PAGO_CLIENT_ID, MERCADO_PAGO_CLIENT_SECRET e MERCADO_PAGO_REDIRECT_URI.
2. Rode Loja: validar rotas Mercado Pago para conferir os callbacks expostos.
3. Inicie Laravel: servidor com debug se precisar inspecionar o callback passo a passo.
4. Conecte a conta no painel admin e acompanhe Loja: log Mercado Pago.
5. Se houver falha de retorno, valide se a URL de callback cadastrada no Mercado Pago bate com a rota central HTTPS.

## Smoke test autenticado

Use Loja: smoke test autenticado para validar login e painel com um usuario real.

Ele testa:

1. login em /login
2. acesso a /dashboard
3. acesso a /admin/mercado-pago
4. acesso a /gerente

Se alguma rota devolver 403, isso normalmente indica perfil sem permissao suficiente, e nao necessariamente quebra da aplicacao.

## Smoke test cliente autenticado

Use Loja: smoke test cliente autenticado para validar um cliente comum autenticado.

Ele testa:

1. login em /login
2. acesso a /profile
3. acesso a /pedidos

Se o usuario nao existir ainda, crie primeiro com Loja: criar usuario cliente local.

## Provisionamento local de usuarios

O workspace agora tem duas tasks para criar ou atualizar usuarios locais de teste:

1. Loja: criar usuario admin local
2. Loja: criar usuario cliente local

Essas tasks usam o comando artisan local:create-test-user e vinculam o usuario na organizacao e unidade informadas.

## Snippets do workspace

O workspace agora inclui snippets em .vscode/mercado-pago.code-snippets para:

1. reconciliar pedido especifico
2. reconciliar lote de pagamentos
3. colar bloco .env do Mercado Pago
4. executar o smoke autenticado via PowerShell

## Checklist pre-producao

Execute Loja: checklist pre-producao antes de publicar. Ela roda em sequencia:

1. limpeza de caches
2. status das migrations
3. validacao das rotas Mercado Pago
4. validacao da rota de webhook
5. testes de Mercado Pago
6. build de assets

Depois disso, se o alvo for producao, rode Loja: cache para producao no ambiente final.

## Ambiente local e Railway

O arquivo .env.example agora separa melhor o que e valor local e o que deve ser ajustado para Railway ou producao.

Diretrizes praticas:

1. no local, mantenha APP_ENV=local e APP_DEBUG=true
2. na Railway, use APP_ENV=production e APP_DEBUG=false
3. no local, escolha uma APP_URL coerente com o dominio de desenvolvimento usado na sua tenancy
4. na Railway, use APP_URL, MERCADO_PAGO_REDIRECT_URI e MERCADO_PAGO_WEBHOOK_URL com HTTPS publico real
5. nunca replique APP_KEY preenchida ou tokens reais no .env.example
6. se quiser popular o banco automaticamente em cada deploy por commit, use RUN_SEEDERS_ON_DEPLOY=true
7. para escolher o seeder do deploy, use DEPLOY_SEEDER_CLASS=Database\\Seeders\\DatabaseSeeder ou outra classe idempotente

Fluxo automatico no Railway:

1. conecte o repositorio ao servico Railway com auto deploy por push habilitado
2. o entrypoint web executa php artisan migrate --force quando RUN_MIGRATIONS=true
3. o mesmo entrypoint executa php artisan db:seed --class="classe" --force quando RUN_SEEDERS_ON_DEPLOY=true
4. deixe RUN_SEEDERS_ON_DEPLOY=false em producao real quando nao quiser repopular dados a cada deploy

## Observacoes

- Loja: ambiente completo usa o script composer dev do projeto.
- A reconciliacao automatica continua agendada pela aplicacao a cada 5 minutos.
- Os logs observados localmente ficam em storage/logs.
- Loja: checklist pre-producao e um checklist local. Ela nao faz deploy automaticamente.
- Loja: smoke test local depende do servidor local estar respondendo na URL informada.
- Loja: smoke test autenticado usa a tela real de login do Laravel e exige credenciais validas.
- Loja: criar usuario admin local e Loja: criar usuario cliente local fazem create ou update pelo email informado.
