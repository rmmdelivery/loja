# Backend Remediation Plan

Data base: 2026-04-12
Escopo: apenas backend (frontend fica para fase final)

## 1) Baseline atual (confirmado)

### Erros de execução e testes
- [x] Erro de compilacao em [app/Http/Controllers/Customer/OrderController.php](../app/Http/Controllers/Customer/OrderController.php)
  - Corrigido: metodo track agora usa Request tipado.
- [x] Falha estrutural em [app/Models/User.php](../app/Models/User.php)
  - Corrigido: adicionado HasFactory para restaurar User::factory() nos testes.
- [x] Ajustes de redirecionamento em testes de auth
  - [tests/Feature/Auth/AuthenticationTest.php](../tests/Feature/Auth/AuthenticationTest.php)
  - [tests/Feature/Auth/RegistrationTest.php](../tests/Feature/Auth/RegistrationTest.php)

Resultado atual de testes: 25 passed, 0 failed.

### Violacoes de contrato backend (inventario)

#### A. Controller contendo regra de negocio
- [app/Http/Controllers/Gerente/OrderController.php](../app/Http/Controllers/Gerente/OrderController.php)
  - Regra de transicao de status/fulfillment no metodo update.
- [app/Http/Controllers/Gerente/ReportController.php](../app/Http/Controllers/Gerente/ReportController.php)
  - Calculos de margem/lucro/revenue e montagem de series.
- [app/Http/Controllers/Manager/UserController.php](../app/Http/Controllers/Manager/UserController.php)
  - Regras de role (nao rebaixar a si mesmo, manter ao menos 1 gerente).

#### B. Validacao manual dentro de controller (sem FormRequest)
- [app/Http/Controllers/AddressController.php](../app/Http/Controllers/AddressController.php)
- [app/Http/Controllers/Admin/ProductController.php](../app/Http/Controllers/Admin/ProductController.php)
- [app/Http/Controllers/Customer/SupportTicketController.php](../app/Http/Controllers/Customer/SupportTicketController.php)
- [app/Http/Controllers/Gerente/OrderController.php](../app/Http/Controllers/Gerente/OrderController.php)
- [app/Http/Controllers/Manager/UserController.php](../app/Http/Controllers/Manager/UserController.php)

#### C. Query e filtros pesados dentro de controller
- [app/Http/Controllers/Admin/ProductController.php](../app/Http/Controllers/Admin/ProductController.php)
- [app/Http/Controllers/Customer/SupportTicketController.php](../app/Http/Controllers/Customer/SupportTicketController.php)
- [app/Http/Controllers/Gerente/OrderController.php](../app/Http/Controllers/Gerente/OrderController.php)
- [app/Http/Controllers/Gerente/ReportController.php](../app/Http/Controllers/Gerente/ReportController.php)
- [app/Http/Controllers/Manager/UserController.php](../app/Http/Controllers/Manager/UserController.php)
- [app/Http/Controllers/AddressController.php](../app/Http/Controllers/AddressController.php)

#### D. Autorizacao fora de Policy
- [app/Http/Controllers/Customer/SupportTicketController.php](../app/Http/Controllers/Customer/SupportTicketController.php)
  - Multiplo uso de abort_unless.
- Policies faltantes para modulos principais (SupportTicket, Product, User).

#### E. Model com comportamento indevido
- [app/Models/User.php](../app/Models/User.php)
  - Metodo createUser com regra de criacao (deve ir para service/action).
- [app/Models/Dashboard/DashboardMetrics.php](../app/Models/Dashboard/DashboardMetrics.php)
  - Concentracao de query + regra de negocio em classe de model.

#### F. Services e Domain ainda incompletos
- Services novos criados, mas sem padrao TenantContext em assinatura publica.
- Domain ainda minimo para pedidos/carrinho; faltam invariantes robustas em pedido, relatorios e roles.

#### G. Bug funcional identificado
- [app/Http/Controllers/Customer/SupportTicketController.php](../app/Http/Controllers/Customer/SupportTicketController.php)
  - [x] Corrigido typo de status para "closed".

#### H. Testes de arquitetura e camadas ausentes
- Nao existem suites dedicadas para:
  - tests/Unit/Domain
  - tests/Feature/Services
  - tests/Feature/Archflow

## 2) Sprints de execucao

### Sprint 1 - Estabilizacao backend (objetivo: verde em baseline)
Status: concluida

Escopo:
1. [x] Resolver os 2 testes falhando de auth (alinhar regra de redirecionamento codigo/teste).
2. [x] Corrigir bug de status "closedinto" em SAC.
3. [x] Garantir que get_errors nao retorne erro real em app/Http.

Criterio de pronto:
- [x] php artisan test --without-tty --compact sem falhas no baseline atual.

### Sprint 2 - Contrato de entrada (Controllers magros)
Escopo:
1. Migrar validacoes inline para FormRequests nos controllers Admin, Manager, Gerente, Address, SupportTicket.
2. Mover filtros/query para Services/Queries dedicadas.
3. Substituir autorizacao manual por Policies.

Progresso atual:
- [x] SupportTicket: FormRequests criados e aplicados.
- [x] SupportTicket: autorizacao migrada para Policy.
- [x] Gerente/Order: update migrado para FormRequest + ManagerOrderService + regra no OrderDomain.
- [x] Manager/User: update migrado para FormRequest + ManagerUserService.
- [x] Admin/Product: store/update migrados para FormRequests + AdminProductService.
- [x] Address: store/update migrados para FormRequests + AddressService.
- [x] Gerente/Report: index migrado para ReportIndexRequest + ManagerReportService.

Status da Sprint 2:
- [x] Concluida para modulos de negocio (Store/Customer/Admin/Gerente/Manager).
- [ ] Controllers de autenticacao padrao do scaffold ainda usam validacao inline (fora do escopo principal de dominio).

Criterio de pronto:
- Nenhum $request->validate em controllers de dominio.
- Nenhum abort_unless para regra de ownership onde houver Policy.

### Sprint 3 - Dominio e orquestracao
Escopo:
1. Extrair regras de transicao de pedido para Domain + Service.
2. Extrair regras de role para Domain + Service.
3. Extrair calculo de relatorio/dashboard para Domain puro e Services orquestradores.

Progresso atual:
- [x] Regras de transicao de pedido extraidas para OrderDomain + ManagerOrderService.
- [x] Regras de role extraidas para ManagerUserService.
- [x] Relatorios extraidos de controller para ManagerReportService.
- [x] Testes de dominio criados:
  - tests/Unit/Domain/OrderDomainTest.php
  - tests/Unit/Domain/CartDomainTest.php
- [x] Testes de service criados:
  - tests/Feature/Services/ManagerUserServiceTest.php
  - tests/Feature/Services/ManagerOrderServiceTest.php
  - tests/Feature/Services/AdminProductServiceTest.php
  - tests/Feature/Services/AddressServiceTest.php
  - tests/Feature/Services/CustomerOrderServiceTest.php
  - tests/Feature/Services/UserRegistrationServiceTest.php
- [x] Testes arquiteturais iniciais criados:
  - tests/Feature/Archflow/ControllerRuleTest.php
  - tests/Feature/Archflow/DomainRuleTest.php

Status da Sprint 3:
- [x] Concluida (dominio + services + testes base automatizados).

Criterio de pronto:
- Controllers sem calculos/decisoes de negocio.
- Domain centralizando invariantes de pedido e role.

### Sprint 4 - Cobertura e governanca
Escopo:
1. Criar testes Unit para Domain.
2. Criar testes Feature para Services e Controllers principais.
3. Criar testes de arquitetura (camadas/contrato).

Criterio de pronto:
- Cobertura minima por camada disponivel.
- Falhas de contrato detectaveis automaticamente.

Progresso atual:
- [x] Regra de criacao de usuario movida de model para service:
  - app/Services/UserRegistrationService.php
  - app/Http/Controllers/Auth/RegisteredUserController.php
  - app/Models/User.php (metodo createUser removido)
- [x] Dashboard desacoplado de model:
  - app/Services/DashboardMetricsService.php
  - app/Domain/Dashboard/DashboardDomain.php
  - app/Http/Controllers/DashboardController.php
  - app/Models/Dashboard/DashboardMetrics.php removido
  - tests/Unit/Domain/DashboardDomainTest.php adicionado
- [x] Controllers de autenticacao migrados para FormRequest:
  - app/Http/Controllers/Auth/RegisteredUserController.php
  - app/Http/Controllers/Auth/PasswordResetLinkController.php
  - app/Http/Controllers/Auth/NewPasswordController.php
  - app/Http/Controllers/Auth/ConfirmablePasswordController.php
  - app/Http/Requests/Auth/RegisterUserRequest.php
  - app/Http/Requests/Auth/SendPasswordResetLinkRequest.php
  - app/Http/Requests/Auth/ResetPasswordRequest.php
  - app/Http/Requests/Auth/ConfirmPasswordRequest.php
- [x] Regra Archflow adicional:
  - tests/Feature/Archflow/ControllerRuleTest.php agora bloqueia uso de DB Facade em controllers de negocio.
- [x] TenantContext introduzido de forma incremental:
  - app/Support/Tenancy/TenantContext.php
  - app/Http/Middleware/BindTenantContext.php
  - alias middleware em bootstrap/app.php
  - aplicacao em rotas protegidas (routes/web.php)
  - CustomerOrderService agora exige TenantContext em metodos publicos de negocio
  - app/Http/Controllers/Customer/OrderController.php adaptado
  - tests/Feature/Services/CustomerOrderServiceTest.php atualizado
  - tests/Feature/Archflow/ServiceRuleTest.php adicionado
- [x] TenantContext expandido para checkout/pagamento:
  - app/Services/CheckoutService.php
  - app/Services/PaymentService.php
  - app/Http/Controllers/Store/CheckoutController.php
  - app/Http/Controllers/Store/PaymentController.php
  - tests/Feature/Services/PaymentServiceTenantContextTest.php
  - tests/Feature/Archflow/ServiceRuleTest.php atualizado
- [x] Base minima de Event Bus implementada:
  - app/Domain/Events/DomainEvent.php
  - app/Domain/Events/EventBus.php
  - app/Support/DomainEvents/SimpleEventBus.php
  - app/Providers/DomainEventServiceProvider.php
  - config/domain-events.php
  - bootstrap/providers.php atualizado
  - tests/Unit/Domain/SimpleEventBusTest.php

Baseline atual:
- php artisan test --without-tty --compact
- 52 passed, 0 failed (160 assertions)

Status da Sprint 4:
- [x] Concluida.

Fechamento de governanca automatizada:
- [x] Teste arquitetural de EventBus adicionado:
  - tests/Feature/Archflow/EventBusRuleTest.php
  - Verifica registro do DomainEventServiceProvider, binding EventBus->SimpleEventBus e mapa de handlers em config/domain-events.php.

### Sprint 5 - Lacunas avancadas de contrato
Escopo:
1. Definir estrategia TenantContext (projeto hoje single-tenant orientado a usuario).
2. Planejar/implementar Event Bus incremental.
3. Planejar modulo Pricing para consolidar calculos economicos.

Criterio de pronto:
- ADR tecnico para cada tema (Tenant/EventBus/Pricing) e implementacao inicial aprovada.

Progresso atual:
- [x] Pricing Module implementado:
  - app/Domain/Pricing/PricingModuleContract.php
  - app/Domain/Pricing/PricingRequest.php
  - app/Domain/Pricing/PricingEngine.php
  - app/Domain/Pricing/PricingSnapshot.php (hash SHA-256 + HMAC com keyId para rotation)
  - app/Domain/Pricing/PricingModule.php
  - app/Providers/PricingServiceProvider.php
  - config/pricing.php
  - bootstrap/providers.php atualizado
- [x] CheckoutService migrado para usar PricingModuleContract:
  - Calculo de total do pedido via PricingModule::quote()
  - OrderItem totais usar snapshot.lines (fonte autoritativa)
- [x] Event Bus completo:
  - app/Domain/Events/SerializedDomainEvent.php (wrapper imutavel para eventos async)
  - app/Support/DomainEvents/EventHandlerRegistry.php (registro central de handlers)
  - app/Support/DomainEvents/EventDispatcher.php (sync + async via queue)
  - app/Jobs/ProcessDomainEventHandlerJob.php (job async, fila domain-events, 3 retries)
  - app/Console/Commands/DomainEventsWorkCommand.php (artisan domain-events:work)
  - config/domain-events.php: adicionado async_handlers separado de handlers sincronos
  - DomainEventServiceProvider agora registra EventHandlerRegistry + EventDispatcher
- [x] Testes adicionados:
  - tests/Unit/Domain/PricingModuleTest.php (PricingEngine + Snapshot + Module, 9 casos)
  - tests/Feature/Archflow/PricingRuleTest.php (governanca Pricing + EventBus no container)

Baseline atual:
- php artisan test --without-tty --compact
- 74 passed, 0 failed (210 assertions)

Status da Sprint 5:
- [x] Concluida.

## 3) Ordem real de ataque de arquivos (proxima execucao)
1. app/Http/Controllers/Auth/AuthenticatedSessionController.php
2. app/Http/Controllers/Auth/RegisteredUserController.php
3. tests/Feature/Auth/AuthenticationTest.php
4. tests/Feature/Auth/RegistrationTest.php
5. app/Http/Controllers/Customer/SupportTicketController.php
6. app/Http/Controllers/Gerente/OrderController.php
7. app/Http/Controllers/Gerente/ReportController.php
8. app/Http/Controllers/Manager/UserController.php
9. app/Http/Controllers/Admin/ProductController.php
10. app/Models/Dashboard/DashboardMetrics.php
