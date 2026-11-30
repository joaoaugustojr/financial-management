# Plano de desenvolvimento

Decisões por trás deste plano: [decisions.md](decisions.md).

Passos marcados com **(você)** são feitos à mão, com orientação passo a passo; o resto é código escrito juntos. Marque cada caixa quando a etapa entrar.

**Ao fim de cada fase:** **(você)** rodar `/untangle-codebase` com os testes passando, revisar o diff e commitar a limpeza separada do trabalho da fase.

## Fase 0 — Preparação

- [x] **UI primeiro** (aprovada em 26/11/2026) (canvas: https://claude.ai/artifact/3C1eXqjrQfihsH3T6ni7f6): mockups das telas principais, aprovados antes de qualquer código. Depois de aprovados, viram a referência e cada tela é conferida contra o seu mockup.
    - [x] Mês de pagamento (saldo previsto/realizado, blocos categoria → subcategoria em acordeon com expandir/recolher todas, status por cor, receitas, faturas, a receber)
    - [x] Importação + categorização rápida (agrupado, teclado, seleção múltipla, criar na hora)
    - [x] Projeção dos próximos 5 meses (saldo por mês, tabela certo/estimado, saldo acumulado, parcelas que terminam)
    - [x] Gráficos (destaques, curva total/por categoria com tooltip e tabela, mês vs anterior, contas mais caras, onde economizar)
    - [x] A receber (por pessoa, parcial/vencido/previsto, registrar recebimento, copiar resumo)
    - [x] Cadastros (abas: categorias/subcategorias com ícone e ordem, pessoas, formas de pagamento, recorrentes, parcelamentos manual/cartão, receitas)
    - [x] Parcelar fatura (botão e diálogo na fatura do mês, com o custo dos juros)
    - [x] Navegação geral com ícones e seletor de tema Sistema/Claro/Escuro (padrão Sistema) — definida junto com a tela do mês
    - [ ] Conferir cada tela no celular (390×844), feito na implementação de cada tela
- [x] **(você)** Setup inicial seguindo [setup.md](setup.md), passo a passo: pré-requisitos, repositório, app com o starter kit de Vue, `.env`/fuso/locale, Sail com PostgreSQL e portas próprias, testes passando, primeiro commit.
- [x] Ferramentas: Pest, Pint (+ hook), PHPStan, vite-plus (lint + formatação do front), CI do kit no GitHub Actions com pnpm.
- [x] Skills próprias em `.claude/skills/`: `architecture`, `security`, `ui`, `conventional-commit`.
- [x] Instalar Laravel Boost (diretrizes + MCP) e a skill oficial do shadcn-vue. Revisar se alguma diretriz do Boost conflita com as skills próprias; as próprias vencem.
- [x] Revisar as skills próprias contra a estrutura real gerada pelo starter kit (pastas, Wayfinder, appearance, nomes de pacotes).
- [x] `CLAUDE.md` (o que é o projeto, comandos, tabela "skill → quando carregar", regras inegociáveis) e `.claude/settings.json` (permissões + hook do Pint).
- [x] `.gitignore` cobrindo `.env` e `.mcp.json`; `.claude/`, `AGENTS.md`, `CLAUDE.md` e `boost.json` versionados.

## Fase 1 — Base e mês de pagamento (MVP)

- [x] Base do multi-tenant: `accounts`, `users.account_id`, `CurrentAccount`, trait `BelongsToAccount` (falha fechada) e testes de isolamento.
- [x] Dados de categorias e subcategorias: migrations, models, factories, FK composta por conta e `CHECK` do ícone.
- [x] Pessoas, formas de pagamento, contas recorrentes, parcelamentos manuais e receitas recorrentes: dados, telas (abas de Cadastros) e testes de isolamento.
- [x] Contas a pagar e receitas do mês (entram com "Abrir mês").
- [x] Usuário e conta iniciais criados pelo `.env`; painel atrás do login.
- [x] Categorias e subcategorias (tela "Cadastros → Categorias"): criar, renomear, trocar ícone, ordenar (arrastar ou setas do teclado), arquivar e restaurar ("Mostrar arquivadas"); lista padrão de 7 categorias para conta nova.
- [x] Cadastros: pessoas, formas de pagamento, contas recorrentes, parcelamentos, receitas recorrentes.
- [x] Receitas do mês: lançar várias (descrição, previsto, recebido), recorrentes ou avulsas; marcar como recebida. (Rotas e regras; o card entra com a tela do mês.)
- [x] Parcelas com `k/n` calculado + testes (primeira e última parcela, virada de ano): `InstallmentSchedule`.
- [x] **Abrir mês:** cria o mês de pagamento e traz as contas recorrentes ativas, as parcelas do mês e as receitas recorrentes. Rodar duas vezes não duplica nada. Com testes.
- [x] Débito automático marcado como pago no dia do vencimento (tarefa agendada diária, com possibilidade de desfazer) + teste.
- [x] Tela do mês: card de receitas (adicionar, editar, marcar como recebida, excluir); saldo previsto e realizado no topo (verde/vermelho, atualiza a cada lançamento); receitas e despesas em blocos por categoria → subcategoria com subtotal (como a planilha); totais por pessoa; lista de contas com status colorido (paga / pendente / vencida); marcar como paga (valor real e data); linha digitável do boleto com botão de copiar; adicionar uma conta avulsa.

## Fase 2 — Importar fatura do cartão (Nubank)

- [x] **(você)** Exportar um CSV real da fatura do Nubank e guardar fora do repositório. Criar uma cópia com dados fictícios para os testes.
- [x] Fatura do cartão: uma por cartão por mês de pagamento, como conta a pagar com valor = soma dos lançamentos.
- [x] Importação do CSV do Nubank: escolher mês e cartão, enviar o arquivo, ler os lançamentos (incluindo `k/n`, guardado em campos para a projeção usar), sem duplicar na reimportação. Com testes.
- [x] Vínculos: a descrição normalizada é ligada à categoria (e à pessoa) e criada sozinha ao categorizar. Na importação seguinte, os lançamentos já chegam categorizados. Testes da normalização (parcela, maiúsculas, espaços).
- [x] Tela de categorização rápida: só o que falta categorizar, agrupado por descrição; categoria escolhida pelo teclado com busca; seleção múltipla; avança sozinha para a próxima linha; campos "para quem" e "reembolsado por" no lançamento; criar subcategoria, categoria e pessoa na própria busca, sem sair da tela.
- [x] Parcelamento de cartão: criado sozinho quando a descrição traz `k/n` (recuando o início se o primeiro visto não for o 1), ligado nas importações seguintes, sem gerar conta a pagar própria. Testes: 1/3 → 2/3 → 3/3, primeiro visto em 2/3, reimportação sem duplicar.
- [x] Parcelar fatura: entrada + N parcelas (com juros) a partir da fatura do mês; a fatura do mês vira a entrada, linha "Parcelado para os próximos meses", parcelas futuras em "Encargos financeiros", custo dos juros mostrado antes de confirmar; ligação das linhas de parcelamento/juros/IOF na importação. Testes: saldo previsto do mês, projeção dos meses seguintes, juros = total − fatura.
    - [x] **(você)** Exportar o CSV de uma fatura que venha depois de um parcelamento de fatura (guardado fora do repositório), para ver como o Nubank escreve as linhas de parcela, juros e IOF. As parcelas já se ligam pelo `k/n` e pelo valor; juros e IOF ainda chegam como lançamentos comuns.
- [x] Totais por categoria no mês passam a somar os lançamentos do cartão, **sem os de terceiros**. A fatura mostra o valor cheio, dividido em "minha parte" e "de terceiros". Testes da regra (saldo previsto ignora terceiros; fatura soma tudo).
- [x] Editar ou remover um vínculo existente (corrigir uma categorização errada).

## Fase 3 — Projeção e gráficos

- [x] Projeção dos próximos 5 meses: recorrentes, receitas, parcelas restantes (parcelamentos e cartão), média de 3 meses para variáveis; cada valor marcado certo/estimado; saldo por mês em verde/vermelho. Testes (parcela que termina no meio, virada de ano, menos de 3 meses de histórico, terceiros fora).
- [x] Página de gráficos: curva de gastos mês a mês (total e por categoria).
- [x] Comparação com o mês anterior: o que subiu e o que caiu, por categoria e por conta.
- [x] Contas e lançamentos mais caros do mês.
- [x] Onde economizar: categorias acima da própria média dos últimos meses (por subcategoria, como no mockup).
- [x] Gráfico da projeção: saldo previsto dos próximos 5 meses (na tela de Projeção).
- [x] Gráficos: seletores de período e mês e linha de destaques do mockup.

## Fase 4 — A receber

- [x] A receber gerado pela soma dos lançamentos "reembolsado por" de cada pessoa no mês, mais empréstimos manuais. O reembolso recebido entra no saldo realizado. Previsto, recebido e pagamentos parciais. (Rotas e regras, e o card "A receber neste mês"; o abatimento do mais antigo com os status Parcial/Vencido/Previsto entra com o painel.)
- [ ] Painel "A receber": saldo em aberto por pessoa, somando os meses.

## Fase 5 — Outros bancos

- [ ] **(você)** Um arquivo real de cada: Mercado Pago, Santander, Porto.
- [ ] Um leitor por banco, com o mesmo fluxo de importação e categorização.

## Fase 6 — Produção local

Só quando as fases anteriores estiverem prontas. Até lá, a planilha continua sendo a fonte, e migrations e seeders seguem editados no lugar.

- [ ] **Produção local:** Dockerfile (`serversideup/php`), `deploy/compose.production.yaml` (com o agendador `schedule:work` rodando, para o débito automático), migrations na subida e script de backup (`pg_dump` diário, mantém 30).
- [ ] **(você)** Criar a pasta de produção local fora do repositório (`.env` real, override com a porta), subir e agendar o backup (cron no WSL ou Agendador do Windows). Restaurar um backup uma vez para provar que funciona.
- [ ] **(você) Conferência:** lançar o mês corrente **na produção local** e confirmar que receitas, despesas, fatura e saldo batem com o que a planilha daria.

## Depois (sem data)

- Orçamento (limite) por subcategoria, com alerta.
- Lembretes de vencimento (e-mail / push).
- Resumo anual e relatórios entre anos.
- Deploy fora da máquina local (backup, domínio).
- Venda: cadastro de novos clientes, cobrança, gestão de contas.
