# BACKEND CONTRACT

## Objetivo

Definir regras absolutas do backend e separação de responsabilidades.

## Princípio Global

Backend é composto por camadas especializadas com orquestração controlada e governança automática.

## Camadas

### 1. Controller

Responsabilidade:

- Entrada do sistema.

Regras:

- Nao contem logica de negocio.
- Nao faz validacao manual (usa Request).
- Nao executa calculos de dominio.
- Chama Service.
- Em metodos mutaveis (store/update), deve tipar FormRequest.
- Em metodos mutaveis, deve delegar fluxo explicitamente para Service.

### 2. Policy

Responsabilidade:

- Autorizacao e controle de acesso.

Regras:

- Centraliza RBAC.
- Nao executa regra de negocio de dominio.

### 3. Service (ORQUESTRADOR)

Definicao oficial:

Service = orquestrador de casos de uso.

Responsabilidade:

- Receber DTO/entrada validada.
- Receber TenantContext obrigatoriamente em metodos publicos.
- Chamar Domain.
- Persistir via Model/Repository.
- Retornar resultado.

Pode:

- Coordenar transacao.
- Integrar Policy + Domain + Model.

Nao pode:

- Conter regra de negocio.
- Validar invariantes.
- Calcular preco.
- Instanciar regra de dominio diretamente.
- Ser apenas transformador de array sem interacao minima de persistencia em modulo gerado.

### 4. Domain (CEREBRO DE NEGOCIO)

Responsabilidade:

- Regras de negocio.
- Invariantes.
- Consistencia de estado.
- Calculos.
- Eventos de dominio.

Pode:

- Conter logica complexa.
- Garantir integridade de aggregate.
- Encapsular comportamento.
- Produzir snapshots imutaveis auditaveis (hash e assinatura quando aplicavel).

Nao pode:

- Acessar banco diretamente.
- Depender de framework/facades.
- Fazer I/O externo.

### 5. Model

Responsabilidade:

- Persistencia e mapeamento de dados.

Pode:

- Relationships.
- Casts.
- Aplicar escopo global de tenant quando o modulo for multi-tenant.

Nao pode:

- Validar invariantes.
- Conter regra de negocio.
- Executar calculo de dominio.

### 6. Observer

Responsabilidade:

- Logs e auditoria.

Nao pode:

- Alterar fluxo de negocio.

### 7. Helper

Responsabilidade:

- Funcoes puras e utilitarias.

### 8. Providers

Responsabilidade:

- Configuracao e bindings.

Providers estruturais atuais:

- DomainEventServiceProvider: registra EventBus, EventDispatcher e handlers via config/domain-events.php.
- PricingServiceProvider: registra PricingModuleContract reutilizavel no container.

### 9. Testes

Obrigatorio por modulo:

- Domain (principal).
- Service (orquestracao).
- Controller (integracao).

Cobertura arquitetural minima para PR Gate:

- tests/Feature/Archflow
- tests/Unit/Domain

### 10. Multi-tenant

Obrigatorio:

- TenantContext em fluxo de aplicacao.
- Query com tenant scope.
- Model tenant-safe usando HasTenantScope quando aplicavel.
- Classe Query com consulta real (nao apenas stub vazio).

Proibido:

- Query sem filtro de tenant.

### 11. Event Bus

Responsabilidade:

- Desacoplar producao de eventos de dominio da execucao de handlers.
- Permitir handlers sincronos e assincronos.

Componentes:

- EventBus
- EventDispatcher
- EventHandlerRegistry
- config/domain-events.php
- ProcessDomainEventHandlerJob
- domain-events:work

Regra:

- Eventos de dominio devem ser registrados por mapa explicito de handlers.
- Handlers async devem executar por queue com retry e dead-letter.

### 12. Pricing Module Reutilizavel

Responsabilidade:

- Disponibilizar calculo de preco como modulo de dominio reutilizavel.

Componentes:

- PricingModuleContract
- PricingModule
- PricingRequest
- PricingEngine
- PricingSnapshot

Regra:

- Quote/replay devem ser determinísticos por hash e assinatura.
- Assinatura deve carregar key_id para permitir rotação de chave.

## Fluxo Oficial

Controller
   ↓
Policy
   ↓
Service
   ↓
Domain
   ↓
Model

## Regras Absolutas

- Controller nao pensa.
- Service nao decide.
- Model nao sabe regra.
- Domain e o unico lugar onde o sistema pensa.
- Nenhuma regra de negocio pode existir fora do Domain.
- Nenhuma query multi-tenant pode executar sem tenant scope.

## Matriz de Implementacao (Linter + Pipeline)

| Regra do contrato | Status | Onde esta implementado |
|---|---|---|
| Controller sem logica excessiva | Implementado | Archflow Linter (ControllerRule) |
| Controller sem validacao manual | Implementado | Archflow Linter (ControllerRule) |
| Controller sem query direta | Implementado | Archflow Linter (ControllerRule) |
| Service sem validacao | Implementado | Archflow Linter (ServiceRule) |
| Service sem calculos e regra de negocio | Implementado | Archflow Linter (ServiceRule) |
| Service sem instanciacao de regra/dominio | Implementado | Archflow Linter (ServiceRule) |
| Service com TenantContext obrigatorio | Implementado | Archflow Linter (ServiceRule) |
| Domain sem dependencia de framework/facades | Implementado | Archflow Linter (DomainRule) |
| Domain sem acesso direto a banco | Implementado | Archflow Linter (DomainRule) |
| Model sem validacao/logica/calc | Implementado | Archflow Linter (ModelRule) |
| Query sem tenant scope | Implementado | Archflow Linter (TenantQueryRule) |
| PR score com metricas e cobertura | Implementado | archflow:pr-gate |
| PR score com baseline de tendência | Implementado | archflow:pr-gate (--baseline-report) |
| PR score por contexto/ambiente | Implementado | archflow:pr-gate (--baseline-context/--baseline-env) |
| ADR automatico de pipeline | Implementado | archflow:adr:auto |
| Worker de eventos async com retry + DLQ | Implementado | domain-events:work + ProcessDomainEventHandlerJob |
| Backup automatico/testado/restauravel | Nao implementado | Roadmap |

## Definicao Final

Backend e:

- deterministico
- auditavel
- orientado a dominio
- desacoplado
- governado por regras automáticas
