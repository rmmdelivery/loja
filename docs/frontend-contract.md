# 📜 FRONTEND_CONTRACT.md

## 🎯 Objetivo

Definir regras absolutas da camada de apresentação.

---

# 🧠 Princípio Global

> Frontend é passivo.
> Não contém regra de negócio.
> Apenas renderiza e reage.

---

# 🧩 1. VIEWS (Blade)

## Regras

* ❌ Não contém lógica de negócio
* ❌ Não contém scripts
* ❌ Não contém CSS
* ✔️ Apenas Blade + HTML + Tailwind

## Organização

```
resources/views/
 ├── product/
 ├── order/
 ├── user/
```

## Nomeação

* index.blade.php
* show.blade.php
* form.blade.php

---

# ⚙️ 2. JAVASCRIPT

## Estrutura

```
resources/js/
 ├── app.js
 ├── core/
 └── actions/
```

## app.js

* ✔️ Orquestra importações
* ❌ Sem lógica
* ❌ Sem validação

## core/

* Infraestrutura
* Sem I/O externo

## actions/

* Eventos
* DOM
* UX

---

# 🧪 3. VALIDAÇÃO

* Frontend valida para UX
* Backend valida sempre

---

# 🎨 4. CSS

## Estrutura

```
resources/css/
 ├── core/
 ├── components/
 └── pages/
```

## Regras

* ❌ Sem CSS na view
* ✔️ Tailwind como base
* ✔️ CSS apenas para exceções

---

# 🧱 5. LAYOUT

* Header + Footer + Yield
* ❌ Sem lógica
* ❌ Sem dados fixos
* ✔️ Dados sempre injetados

---

# 📱 6. RESPONSIVIDADE

* Mobile-first obrigatório
* ❌ Largura fixa
* ✔️ Tailwind

---

# 🔒 Regras Absolutas

* Nenhuma regra de negócio no frontend
* Nenhuma decisão crítica no frontend

---

# 📊 Matriz de Implementação (Linter)

| Regra do contrato | Status | Onde está implementado |
|---|---|---|
| Blade sem script | Implementado | Archflow Linter (BladeRule) |
| Blade sem CSS inline | Implementado | Archflow Linter (BladeRule) |
| Blade sem bloco @php | Implementado (P2) | Archflow Linter (BladeRule) |
| app.js sem lógica | Implementado (heurística) | Archflow Linter (AppJsRule) |
| app.js sem I/O externo | Implementado (heurística) | Archflow Linter (AppJsRule) |
| Estrutura resources/js (core/actions) | Não implementado | Roadmap |
| Estrutura resources/css (core/components/pages) | Não implementado | Roadmap |
| Layout sem lógica/dados fixos | Não implementado | Roadmap |
| Responsividade mobile-first | Não implementado | Roadmap |
| Nenhuma regra de negócio no frontend | Parcial | Cobertura atual via BladeRule e AppJsRule |

---

# 🎯 Definição Final

Frontend é:

* passivo
* previsível
* desacoplado
