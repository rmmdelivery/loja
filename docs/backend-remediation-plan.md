# Backend Remediation Plan

Data base: 2026-04-12
Escopo: backend e governanca de arquitetura

## 1) Baseline atual

### Erros de execucao e testes
- [x] Erro de compilacao em app/Http/Controllers/Customer/OrderController.php corrigido.
- [x] Falha estrutural em app/Models/User.php corrigida com HasFactory.
- [x] Ajustes de redirecionamento em testes de autenticacao.

### Resultado de testes (historico)
- 25 passed, 0 failed.
- 52 passed, 0 failed.
- 74 passed, 0 failed.

## 2) Violacoes de contrato backend (inventario)

### A. Controller contendo regra de negocio
- app/Http/Controllers/Gerente/OrderController.php
- app/Http/Controllers/Gerente/ReportController.php
- app/Http/Controllers/Manager/UserController.php

### B. Validacao manual dentro de controller
- app/Http/Controllers/AddressController.php
- app/Http/Controllers/Admin/ProductController.php
- app/Http/Controllers/Gerente/OrderController.php
- app/Http/Controllers/Manager/UserController.php

### C. Query e filtros pesados dentro de controller
- app/Http/Controllers/Admin/ProductController.php
- app/Http/Controllers/Gerente/OrderController.php
- app/Http/Controllers/Gerente/ReportController.php
- app/Http/Controllers/Manager/UserController.php
- app/Http/Controllers/AddressController.php

### D. Autorizacao fora de Policy
- Policies faltantes para modulos principais (Product, User).

### E. Model com comportamento indevido
- app/Models/User.php (regra de criacao movida para service).
- app/Models/Dashboard/DashboardMetrics.php (removido; logica movida para service/domain).

### F. Services e Domain
- TenantContext aplicado de forma incremental.
- Invariantes de negocio centralizadas em Domain para pedidos e perfis.

## 3) Sprints de execucao

### Sprint 1 - Estabilizacao backend
Status: concluida

Escopo:
1. Resolver testes de auth em falha.
2. Garantir baseline sem erro real em app/Http.

### Sprint 2 - Controllers magros
Status: concluida para modulos de negocio

Escopo:
1. Migrar validacoes inline para FormRequests.
2. Mover filtros/query para Services/Queries.
3. Substituir autorizacao manual por Policies.

### Sprint 3 - Dominio e orquestracao
Status: concluida

Escopo:
1. Extrair regras de transicao de pedido para Domain + Service.
2. Extrair regras de role para Domain + Service.
3. Extrair calculo de relatorio/dashboard para service/domain.

Entregas:
- OrderDomain + ManagerOrderService.
- ManagerUserService.
- ManagerReportService.
- Testes de dominio e services.
- Regras arquiteturais iniciais (Archflow).

### Sprint 4 - Cobertura e governanca
Status: concluida

Entregas:
- UserRegistrationService consolidado.
- Dashboard desacoplado de model para service/domain.
- Controllers de autenticacao migrados para FormRequest.
- Regra arquitetural para bloquear DB Facade em controllers de negocio.
- TenantContext introduzido e expandido para checkout/pagamento.
- Base inicial de Event Bus.

### Sprint 5 - Lacunas avancadas de contrato
Status: concluida

Entregas:
- Pricing Module implementado e integrado ao checkout.
- Event Bus completo com handlers sync/async.
- Job de processamento assincrono para eventos de dominio.
- Testes de arquitetura para EventBus/Pricing.

## 4) Ordem de ataque (manutencao continua)
1. app/Http/Controllers/Auth/AuthenticatedSessionController.php
2. app/Http/Controllers/Auth/RegisteredUserController.php
3. tests/Feature/Auth/AuthenticationTest.php
4. tests/Feature/Auth/RegistrationTest.php
5. app/Http/Controllers/Gerente/OrderController.php
6. app/Http/Controllers/Gerente/ReportController.php
7. app/Http/Controllers/Manager/UserController.php
8. app/Http/Controllers/Admin/ProductController.php

## 5) Criterio de pronto continuo
- Controllers sem regras de negocio e sem validacao inline em modulos de dominio.
- Policy cobrindo ownership e autorizacao funcional.
- Services com assinatura orientada a TenantContext quando aplicavel.
- Testes de unidade, feature e arquitetura protegendo regressao.
