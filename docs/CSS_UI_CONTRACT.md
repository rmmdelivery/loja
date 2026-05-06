📜 CSS_UI_CONTRACT.md
🎯 Objetivo

Definir regras absolutas de:

densidade visual
consistência
escala
responsividade
componentes operacionais

O sistema deve funcionar como:

central operacional compacta

e NÃO como:

landing page
dashboard executivo
SaaS espaçoso
interface de marketing
🧠 Princípio Global

Interface deve maximizar viewport útil.
Espaço visual é recurso operacional.
Compactação controlada é obrigatória.

🎛 1. DENSIDADE VISUAL
Objetivo

Toda interface administrativa deve:

reduzir rolagem desnecessária
aumentar informação por viewport
manter leitura rápida
evitar desperdício visual
📏 2. ESCALA VISUAL PADRÃO
Inputs
Obrigatório
h-8 ou h-9
text-sm
px-2 ou px-2.5
Proibido
h-11
h-12
py-3
text-lg
Labels
Obrigatório
text-xs
font-medium
mb-1
Proibido
text-base
mb-3
Botões
Obrigatório
h-8
px-2.5
text-xs
Primário
ação principal da tela
Secundário
outline/neutro
Proibido
h-10
h-12
px-6
Tabelas
Obrigatório
px-2 py-1
text-xs ou text-sm
Imagens
h-7 w-7
ou
h-8 w-8
Badges
text-[10px]
px-1.5
py-0.5
Proibido
rows altas
padding excessivo
Cards
Obrigatório
p-3
Máximo permitido
p-4
Proibido
p-6
p-8
Grids e Espaçamento
Obrigatório
gap-2
gap-3
space-y-2
space-y-3
Proibido
gap-6
gap-8
space-y-6
space-y-8
📦 3. COMPONENTES
Obrigatório

Toda UI reutilizável deve usar:

Blade Components
Tailwind padronizado
Componentes mínimos
x-input
x-select
x-textarea
x-button
x-table
x-badge
x-card
x-alert
📱 4. RESPONSIVIDADE
Mobile-first obrigatório
Proibido
largura fixa
overflow horizontal desnecessário
Obrigatório
flex-wrap
overflow-x-auto
grid responsivo
🧱 5. LAYOUT OPERACIONAL
Objetivo

Interface deve:

priorizar operação
reduzir movimento ocular
evitar scroll vertical excessivo
Sidebar
Obrigatório
compacta
colapsável
densidade média
Proibido
mega sidebar
padding excessivo
ícones decorativos
📋 6. FORMULÁRIOS
Objetivo

Formulários devem parecer:

ferramentas operacionais

e NÃO:

onboarding
landing page
wizard de marketing
Obrigatório
campos compactos
gaps reduzidos
textarea controlado
Textarea
Máximo recomendado
min-h-[80px]
Proibido
min-h-[200px]
📊 7. TABELAS
Objetivo

Maximizar:

leitura rápida
densidade
escaneabilidade
Obrigatório
headers compactos
rows compactas
ações discretas
Proibido
tabelas “fofas”
rows gigantes
ações dominantes
🎨 8. ESTILO VISUAL
Objetivo

Visual deve transmitir:

velocidade
estabilidade
operação
clareza
Proibido
efeitos exagerados
sombras excessivas
glassmorphism
animações pesadas
Permitido
hover leve
transition curta
shadow mínima
🚫 9. PROIBIÇÕES GLOBAIS
❌ Proibido
py-8
px-8
gap-8
space-y-8
h-12
text-2xl

em páginas operacionais.

❌ Proibido
CSS inline
style=""
❌ Proibido

Criar:

estilos únicos por página
escalas diferentes
componentes fora do padrão
✅ 10. DEFINIÇÃO FINAL

Frontend operacional deve ser:

compacto
rápido
consistente
previsível
responsivo
🎯 Resultado Esperado

O sistema deve:

reduzir rolagem
aumentar viewport útil
acelerar operação
manter consistência visual
parecer central operacional moderna

e NÃO:

dashboard de marketing
landing page administrativa
SaaS espaçoso genérico.
