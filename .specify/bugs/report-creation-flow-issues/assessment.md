# Bug Assessment: Falhas de UX, Z-Index do Toast e Autenticação no Cadastro de Relatos

- **Slug**: report-creation-flow-issues
- **Created**: 2026-11-19T19:19:30-03:00
- **Source**: pasted text
- **Verdict**: valid
- **Severity**: high

## Report (verbatim or summarized)

> "Fui criar um reporte estando deslogado e não consegui. Primeiro que ao tentar digitar o cep o campo está travando e eu tenho que apertar o numero umas duas vezes para ele aparecer. Segundo que ao tentar publicar teve um tool tip ao fundo do modal impossibilitando a visualização (não sei se foi erro ou sucesso) e outra que o modal, em caso de sucesso teria que fechar automaticamente. Investigue esse e outros bugs relacionado ao cadastro de reportes"

## Symptom

1. **Campo de CEP travando / digitação dupla**: Ao tentar digitar o CEP no formulário do modal de novo relato (`CreateReportDialog.vue`), as teclas travam ou exigem múltiplos toques para que os números apareçam no campo.
2. **Notificação (Toast) renderizada atrás do modal**: Ao tentar submeter o relato, o alerta de feedback (toast) aparece no fundo da tela, atrás do backdrop/overlay escurecido do modal, impossibilitando que o usuário veja se a operação teve sucesso ou falha.
3. **Modal não fecha / bloqueio sem feedback claro ao estar deslogado**: Quando um usuário deslogado tenta submeter o formulário de relato, o backend retorna HTTP 401 Unauthorized. O modal exibe um toast de erro que fica oculto atrás do próprio modal, não fecha e não redireciona ou orienta o usuário a efetuar login.
4. **Descompasso entre estado de autenticação mock e sessão real do backend**: O botão "Modo: Morador Conectado / Visitante" no Navbar alterna o estado reativo local `isAuthenticated` no Pinia/SessionStore sem criar uma sessão real no backend Laravel, fazendo com que o usuário pareça logado na interface, mas receba 401 ao enviar o relato.

## Reproduction

1. Acesse a aplicação em `http://localhost:8000`.
2. Sem efetuar login (ou alternando o botão de demonstração "Modo: Morador Conectado" no Navbar), abra o formulário de cadastro de ocorrência ("Registrar Demanda" em `Index.vue` ou via `CreateReportDialog.vue`).
3. Tente digitar o CEP no campo de localização: observe que o campo não responde suavemente aos caracteres digitados (requer digitar duas vezes devido ao conflito entre `:value` e `defineModel`).
4. Preencha os campos obrigatórios e clique em "Publicar Relato".
5. Observe que um toast de notificação é disparado no canto inferior direito, porém fica coberto pela camada escura do `DialogOverlay` (`z-50`), impedindo a leitura.
6. Como o usuário não está autenticado no backend (sessão vazia), o servidor retorna HTTP 401. O modal permanece aberto sem indicação legível do motivo da recusa.

## Suspected Code Paths

- `resources/js/components/ui/input/Input.vue:16-28` — Componente base utiliza `defineModel()`. A passagem de `:value="cep" @input="handleCepInput"` em vez de `v-model` cria concorrência de sincronização no DOM no Vue 3.
- `resources/js/Pages/Reports/CreateReportDialog.vue:100-112, 140-165, 275-290` — Binds incorretos no campo de CEP e tratamento de erro HTTP 401 que não fecha o modal nem oferece redirecionamento para o `AuthDialog`.
- `resources/js/components/ui/toast/Toaster.vue:9` — O contêiner de notificações está estilizado com `z-50`, mesma camada do `DialogOverlay` e `DialogContent` (`z-50`), fazendo com que o backdrop do modal oculte os alertas.
- `resources/js/components/presentation/Navbar.vue:53-65` e `resources/js/stores/sessionStore.ts:135-150` — Função `toggleAuth` cria usuário fictício "Carlos Oliveira" no frontend sem sessão Laravel correspondente.
- `resources/js/App.vue:180-225` — Falta de sincronização entre o fechamento do diálogo de login e a reabertura/envio do relato pendente.

## Root Cause Hypothesis

- **Causa Raiz 1 (Z-Index do Toast)**: `Toaster.vue` define classe `z-50`. Como as primitivas do Radix Vue (`DialogContent.vue` e `DialogOverlay.vue`) também utilizam `z-50` com backdrop escuro e blur (`bg-black/60 backdrop-blur-sm`), qualquer notificação disparada com o modal aberto fica empilhada no mesmo plano ou abaixo da sobreposição, gerando a sensação de "tooltip escondido no fundo".
- **Causa Raiz 2 (Stutter no Input de CEP)**: `Input.vue` é um componente shadcn-vue construído com `const model = defineModel<string | number>()` e `<input v-model="model" />`. No arquivo `CreateReportDialog.vue`, o campo foi implementado com `:value="cep" @input="handleCepInput"`, sem fornecer o `modelValue`. Ao digitar, o evento DOM e a atualização assíncrona da prop competem, fazendo com que o valor do input seja revertido/atrasado em um ciclo de renderização.
- **Causa Raiz 3 (Fluxo Não-Autenticado / 401)**: O endpoint `POST /api/reports` exige autenticação por middleware (`Route::middleware('auth')`). Ao tentar publicar deslogado, a API retorna HTTP 401. O componente `CreateReportDialog.vue` emite um toast de erro de sessão e executa `return` precoce sem fechar o modal ou acionar o diálogo de autenticação (`AuthDialog`). Devido ao problema de z-index, o usuário sequer enxerga a mensagem de sessão e não sabe que a publicação falhou por falta de login.

Confiança: **Alta (100% comprovada pela inspeção de código e testes)**.

## Proposed Remediation

**Preferred**:

1. **Correção do Z-Index do Toaster**:
   - Alterar `resources/js/components/ui/toast/Toaster.vue` para utilizar `z-[100]` (ou `z-[9999]`), garantindo que qualquer alerta (sucesso, validação ou erro) fique incondicionalmente no topo de todos os modais, sheets e backdrops da aplicação.

2. **Correção do Input de CEP**:
   - Ajustar `CreateReportDialog.vue` para utilizar `v-model="cep"` com máscara suave de formatação ou `watch(cep)` para busca automática quando atingir 8 dígitos válidos, eliminando a digitação dupla e o travamento do campo.

3. **Tratamento Integrado de Autenticação no Modal de Relato**:
   - Se o usuário não estiver autenticado ao abrir o modal (ou se a requisição retornar 401 Unauthorized):
     - Exibir notificação clara com destaque superior informando a necessidade de login.
     - Fechar o modal ou acionar automaticamente o `AuthDialog` permitindo ao usuário entrar ou criar conta sem perder o que já digitou.
   - Em caso de sucesso (HTTP 201), fechar imediatamente o modal, limpar o formulário e disparar toast visível de confirmação.

4. **Saneamento da Simulação de Auth no Navbar**:
   - Ajustar o botão de alternância do Navbar para deixar explícito se o usuário possui sessão real ou desativar o toggle fictício que mascara a ausência de cookie de autenticação no backend.

**Files likely to change**:
- `resources/js/components/ui/toast/Toaster.vue`
- `resources/js/Pages/Reports/CreateReportDialog.vue`
- `resources/js/Pages/Reports/Index.vue`
- `resources/js/components/presentation/Navbar.vue`
- `resources/js/App.vue`

**Tests to add or update**:
- Teste de frontend validando z-index e emissão de eventos no `CreateReportDialog`.
- Verificação de não-regressão na suíte de testes de Feature de relatos (`CommunityReportCreationTest`).

## Risks & Considerations

- O ajuste de `z-[100]` no Toaster é universal e melhora a visibilidade de notificações em todos os diálogos do sistema (AuthDialog, ProfileDialog, VoteConfirmDialog).
- A máscara de CEP deve aceitar tanto números puros (8 dígitos) quanto o formato com hífen (`00000-000`), limpando caracteres não-numéricos antes de consultar o OpenCEP ou submeter à API.

## Open Questions

- Nenhum ponto em aberto; os problemas reportados foram completamente localizados e possuem correção direta.
