# Decisões de produto e arquitetura

Registro contínuo das decisões que o código não mostra. Quando duas discordarem, vale a mais nova. Cada nova decisão ganha uma seção com data; nunca reescreva o histórico, substitua.

## 2026-11-26 — Decisões iniciais

### Produto

- **O que é:** controle de contas a pagar e orçamento mensal, substituindo a planilha anual (uma aba por mês + uma aba de fatura do cartão por mês).
- **Primeiro usuário: só o dono.** Roda no computador dele no começo.
- **Venda futura como serviço:** o sistema será vendido com servidor e manutenção cuidados por nós (modelo SaaS). Nada pessoal fica fixo no código: categorias, pessoas, cartões e contas são dados.
- **Idioma:** código, comentários e mensagens de commit sempre em **inglês**. Documentação do projeto (`docs/`) em **português**. Interface em **pt-BR**, com os textos escritos direto nos componentes. Biblioteca de tradução só quando surgir um segundo idioma. As mensagens de validação do Laravel ficam em `lang/pt_BR`.
- **Começa do zero em janeiro de 2027.** Sem importar planilhas antigas.
- **Fora do escopo:** o bloco "Casa mês" (outra casa) continua no Excel.

### Dores que o sistema precisa eliminar

1. **Copiar a aba do mês** e editar à mão (parcela `35/48` → `36/48`, contas recorrentes redigitadas).
2. **Somar a fatura do cartão à mão** (supermercado, combustível, alimentação… em fórmulas `=a+b+c+…`).
3. **Separar gastos por pessoa** (compras de outras pessoas nos meus cartões, que depois me reembolsam) e acompanhar o que ainda devem.

### Mês de pagamento

- **O mês do sistema é o mês em que eu pago.** Compras feitas em novembro (fatura que fecha em novembro) são pagas em dezembro e entram no **mês de dezembro**.
- **"Abrir mês"** substitui copiar a aba: cria o mês e já traz todas as contas recorrentes e parcelas daquele mês.

### Modelo de domínio

O que hoje está escrito dentro do texto da linha vira campo.

- **Categoria e subcategoria:** são **dois níveis fixos**, não uma árvore livre. Ambos são cadastrados pelo usuário (criar, renomear, ordenar, arquivar).
    - **Categoria** é o bloco da planilha: Casa, Transporte, Lazer, Empresa, Estudos…
    - **Subcategoria** é a linha dentro do bloco. Ex.: Casa → Supermercado geral, Supermercado limpeza, Energia, Água, Gás, Internet, Financiamento.
    - **Toda despesa aponta para uma subcategoria:** conta recorrente, parcela, conta avulsa ou lançamento do cartão. A categoria vem da subcategoria.
    - **A linha "Supermercado geral" do mês = soma de todos os lançamentos do cartão nessa subcategoria.** A linha "Energia" = a conta de energia do mês. **Subtotal da categoria** = soma das suas subcategorias.
    - **Subcategoria com uso é arquivada, não apagada:** some das listas de escolha, mas o histórico e os gráficos continuam certos.
    - **Cada categoria tem um ícone,** escolhido numa lista curada de ícones Lucide no cadastro. A conta nova já vem com ícones na lista padrão. Subcategorias não têm ícone.
    - **Conta nova** (SaaS) começa com uma lista padrão genérica de categorias e subcategorias, que o cliente edita à vontade.
- **Pessoa:** familiares e terceiros. Aparece em dois papéis diferentes num lançamento:
    - **"para quem"**: o gasto é meu, mas é para aquela pessoa (ex.: brinquedo de um filho). **Conta** nas minhas despesas. É um eixo separado da categoria: "gastos do fulano" é um filtro, não uma categoria.
    - **"reembolsado por"**: a pessoa usou meu cartão e me paga de volta. **Não conta** nas minhas despesas (veja _Gastos de terceiros no meu cartão_).
    - A mesma pessoa pode estar nos dois papéis em lançamentos diferentes, então a regra é **por lançamento**, não por pessoa.
- **Forma de pagamento:** cartões de crédito (dia de fechamento e de vencimento) e outros meios (boleto, PIX, débito automático, dinheiro).
- **Conta recorrente:** nome, subcategoria, pessoa, valor previsto, dia de vencimento, forma de pagamento, ativa de/até. Aparece sozinha em todo mês aberto.
- **Parcelamento:** valor da parcela, número de parcelas, primeiro mês, forma de pagamento. A posição `k/n` é **calculada, nunca digitada**, e acaba sozinha na última parcela.
- **Dois tipos de parcelamento:**
    - **Manual** (financiamento, boleto, carnê): cadastrado na tela de Cadastros. Todo mês aberto gera uma conta a pagar própria, com `k/n` calculado.
    - **De cartão:** criado sozinho na importação, quando a descrição traz `k/n` (ex.: "LOJA X 1/3"). Se o primeiro lançamento visto já for o 2/3, o início é recuado para o mês certo. **Não gera conta a pagar própria**, porque a parcela já está na fatura e isso evita cobrar em dobro. Nas importações seguintes, o lançamento é ligado ao parcelamento existente (pela descrição normalizada + `k/n` + cartão). O parcelamento alimenta a projeção (parcelas futuras dentro da fatura) e mostra o andamento. Na tela só dá para ajustar (subcategoria, para quem, reembolsado por), não criar.
- **Parcelamento de fatura** (quando o mês aperta): na fatura do mês, **"Parcelar fatura"** pede a entrada, o número de parcelas e o valor de cada parcela (com juros, como o banco oferece). Antes de confirmar, mostra o custo extra (total pago − valor da fatura).
    - **No mês atual:** a conta a pagar da fatura passa a ser **só a entrada**. Os lançamentos continuam nas suas categorias, porque o consumo não muda. Uma linha **"Parcelado para os próximos meses"** tira o valor adiado das despesas do mês, e o saldo previsto reflete o que será pago de fato.
    - **Nos meses seguintes:** vira um **terceiro tipo de parcelamento** (origem "Parcelamento de fatura"). As parcelas entram na fatura de cada mês, na categoria **"Encargos financeiros"**, criada sozinha. A projeção mostra as parcelas futuras.
    - **Terceiros:** quem usou o cartão continua devendo o valor cheio da sua parte. O parcelamento é uma decisão minha e não muda o "a receber".
    - **Na importação:** as linhas de parcelamento de fatura e os juros/IOF do CSV são ligados sozinhos a esse parcelamento.
- **Débito automático:** a conta é marcada como **paga sozinha no dia do vencimento**. Se o débito não aconteceu, dá para desfazer à mão.
- **Conta a pagar:** uma conta num mês, com valor previsto, valor real, vencimento, forma de pagamento, linha digitável do boleto (opcional) e data do pagamento.
- **Fatura do cartão:** um cartão num mês. É uma conta a pagar cujo valor é a soma dos seus lançamentos.
- **Lançamento do cartão:** data, descrição, valor, parcela `k/n` (quando o banco informa), **subcategoria**, **para quem** (opcional) e **reembolsado por** (opcional). Vem do CSV do banco.
- **Vínculo (memória de categorização):** a descrição normalizada do lançamento fica ligada a uma **subcategoria** e, opcionalmente, a "para quem" e "reembolsado por". Sem parcela, maiúsculas, espaços nem números variáveis. **É criado sozinho quando eu categorizo um lançamento.** Na importação seguinte, lançamentos com vínculo já chegam categorizados e só os novos ficam para eu escolher. Sem tela de "regras" no começo.
- **Receita (faturamento):** um mês tem **quantas receitas eu quiser**, cada uma com descrição, valor previsto e valor recebido (ex.: "Empresa A: 12.000", "Serviço extra: 1.500"). Pode ser **recorrente** (vem sozinha ao abrir o mês, como as contas) ou **avulsa** (lançada só naquele mês).
- **A receber:** dinheiro que me devem. Vem da soma dos lançamentos "reembolsado por" de cada pessoa naquele mês ou de empréstimos manuais, com previsto e recebido.

### Recebimentos

- **Um pagamento abate primeiro a dívida mais antiga** daquela pessoa. O usuário informa só o valor e a data, e a tela mostra antes o que será quitado. Pagamento parcial deixa o item como **Parcial**, com "recebido X de Y".
- **Empréstimo manual** tem valor, data e uma **data combinada opcional**. Passada essa data com saldo em aberto, o empréstimo aparece como **Vencido**.
- **"Copiar resumo"** gera um texto com o que a pessoa deve, para mandar por mensagem.
- Parcelas futuras de terceiros aparecem como **Previsto** e não entram no "em aberto".

### Gastos de terceiros no meu cartão

- Um lançamento com **"reembolsado por"** preenchido **não entra** nas despesas do mês, no saldo previsto nem nos gráficos de gastos.
- **A fatura continua mostrando o valor cheio**, porque o banco cobra tudo de mim, dividida em **"minha parte"** e **"de terceiros"** (por pessoa).
- O valor de terceiros vira **a receber** daquela pessoa no mesmo mês de pagamento.
- **Saldo realizado** (dinheiro de verdade): conta a fatura cheia como saída e o reembolso como entrada quando ele chega. Assim fica visível se alguém ainda não pagou.
- Parcelamentos de terceiros (ex.: conserto do carro de alguém, em 10x) seguem a mesma regra: cada parcela é "reembolsado por" e gera seu a receber.

### Saldo do mês

- **Saldo = receitas − despesas**, mostrado no topo da tela do mês e recalculado a cada lançamento: em **verde** se sobra e em **vermelho** se falta.
- Dois saldos lado a lado:
    - **previsto:** receitas previstas − **minhas** despesas previstas (sem gastos de terceiros). Responde "vou ficar no vermelho?";
    - **realizado:** o que já entrou (incluindo reembolsos recebidos) − o que já foi pago (faturas cheias).

### Projeção dos próximos meses

- **Tela de projeção** com os **próximos 5 meses** após o mês atual: receitas, despesas por categoria → subcategoria, e saldo previsto de cada mês em verde/vermelho.
- **Calculada na hora, não gravada.** Os meses futuros não são "abertos". Quando um mês é aberto de verdade, os valores reais tomam o lugar da projeção.
- **De onde vem cada valor** (cada valor mostra se é **certo** ou **estimado**):
    - **certo:** contas recorrentes ativas (valor previsto), receitas recorrentes, parcelas restantes dos parcelamentos (`k/n` até `n/n`), e **parcelas futuras do cartão** (uma compra em `2/5` na fatura importada gera `3/5`, `4/5` e `5/5` nos meses seguintes);
    - **estimado:** gastos variáveis do cartão (supermercado, combustível…) pela **média dos últimos 3 meses** daquela subcategoria, sem contar as parcelas, que já entram como certas.
- **Parcelas de terceiros** ("reembolsado por") ficam fora das despesas projetadas, como no mês atual.
- **Parcela que termina** some sozinha do mês seguinte: a projeção mostra o alívio no saldo.
- **Saldo acumulado:** a projeção soma, mês a mês, o que sobra a partir do saldo previsto do mês atual. Responde se um mês no vermelho é coberto pelos anteriores.
- **Média com menos de 3 meses** (começo em 2027) usa os meses que existirem. Sem nenhum mês, a subcategoria variável fica zerada e marcada como "sem histórico".

### Formulários de cadastro em modal (2026-11-27)

- **Substitui o painel lateral dos mockups.** Criar e editar (categorias, formas de pagamento, recorrentes, parcelamentos, receitas) abrem num **modal** (shadcn Dialog), e a lista ocupa a largura toda. Salvar, arquivar ou excluir fecham o modal. O formulário monta do zero a cada abertura. Pessoas e subcategorias continuam com edição na própria linha.

### Mês de pagamento, contas e receitas do mês (dados, 2026-11-27)

- **Mês aberto é uma linha própria** (`payment_months`: conta + primeiro dia do mês, único por conta). "Abrir mês" cria essa linha, e a projeção sabe quais meses já são reais.
- **Contas (`bills`) e receitas (`incomes`) do mês apontam para o mês pela dupla `(account_id, payment_month)`**, não pelo `id` do mês. É uma exceção consciente ao padrão `(id, account_id)`: o banco continua impedindo uma linha num mês de outra conta, e somar por mês não precisa de join.
- **Cada linha guarda a própria cópia** (nome, subcategoria, pessoa, forma de pagamento, valores, datas). A origem (`recurring_bill_id`, `installment_plan_id`, `recurring_income_id`) é só um vínculo: excluir a recorrente, o parcelamento ou a receita recorrente apaga o vínculo (`ON DELETE SET NULL` só da coluna de origem) e mantém a linha do mês.
- **Sem duplicar ao abrir de novo:** a mesma origem entra no máximo uma vez por mês (únicos por conta + mês + origem). Uma linha tem no máximo uma origem; a avulsa não tem nenhuma.
- **Pago e recebido:** valor real e data andam juntos (os dois preenchidos ou os dois vazios), garantido no banco.
- **Status não é gravado:** paga (tem data de pagamento), vencida (sem pagamento e com vencimento antes de hoje) ou pendente.
- **Linha digitável** guardada só com dígitos (47 ou 48), formatada na tela.
- **`k/n` da conta de um parcelamento** é calculado pelo parcelamento ligado. Se o parcelamento for excluído, a conta do mês fica sem `k/n`.

### Abrir mês (2026-11-27)

- **`POST /months {month: "2027-01"}`** (`OpenMonthAction`). O botão entra com a tela do mês.
- **Traz para o mês:** contas recorrentes ativas no período (início ≤ mês ≤ fim), a parcela do mês de cada **parcelamento manual** e as receitas recorrentes ativas. Parcelamentos de cartão e de fatura não viram conta, porque já estão na fatura.
- **Abrir de novo não duplica e completa o que falta:** só copia origens que ainda não estão no mês. Uma recorrente cadastrada depois entra na próxima vez que o mês for aberto. O que já foi lançado (pagamento, valor alterado) não é tocado.
- **Dia que não existe no mês** (31 em abril, 29–31 em fevereiro) cai no último dia do mês, tanto no vencimento quanto na data prevista da receita.
- **Resolvido na tela do mês (2026-11-28):** o botão "Abrir mês" só aparece enquanto o mês não existe, então uma conta ou receita excluída não volta. Em troca, uma recorrente cadastrada depois de o mês ser aberto entra à mão, com "Nova conta". A tela precisa decidir: esconder "Abrir mês" quando o mês já existe, ou lembrar o que foi excluído.
- **Em aberto para a fase 2:** uma recorrente paga no cartão (ex.: assinatura) vira conta própria e, depois da importação, também aparece dentro da fatura, contando duas vezes.

### Receitas do mês (2026-11-28)

- **Rotas:** `POST /months/{2027-01}/incomes` (avulsa), `PATCH /incomes/{id}`, `PATCH /incomes/{id}/received` e `DELETE /incomes/{id}`. O mês vai na URL como `YYYY-MM` e precisa estar aberto pela conta; senão a resposta é 404.
- **Avulsa ou recorrente** é só a origem: a recorrente tem `recurring_income_id`, a avulsa não. As duas são editadas e excluídas do mesmo jeito, e editar a cópia do mês não muda o cadastro.
- **Marcar como recebida** grava o valor recebido e a data juntos (a tela sugere o valor previsto e hoje). Mandar os dois vazios volta a receita para prevista.
- **Data prevista é opcional** na avulsa.
- **A interface** (card "Receitas" do mockup) entra com a tela do mês.

### Débito automático (2026-11-28)

- **Tarefa** `bills:pay-auto-debits`, que roda **de hora em hora** (o agendador não repete execuções perdidas, e a máquina pode estar desligada num horário fixo). Rodar várias vezes no dia não muda nada. Passa conta por conta (cada uma no seu escopo) e marca como paga toda conta do mês com forma de pagamento **débito automático**, ainda não paga e com vencimento **até hoje**. O valor pago é o previsto, e a data é o próprio vencimento.
- **Dias perdidos são recuperados:** com a máquina desligada, a próxima execução paga o que venceu nesse meio-tempo.
- **Desfazer** é o mesmo "marcar como paga" com valor e data vazios (`PATCH /bills/{id}/paid`). A conta guarda `auto_debited_at` quando o débito é aplicado, então a tarefa não paga de novo uma conta desfeita. Uma conta paga à mão antes do vencimento não é tocada.
- **A produção local precisa do agendador rodando** (`schedule:work`), senão a tarefa nunca roda.

### Tela do mês (2026-11-28)

- **Rota `/months/2027-01`.** `/dashboard` (destino depois do login e do item "Mês" do menu) leva ao mês atual. Setas passam para o mês anterior e o seguinte; um mês ainda não aberto mostra só o convite "Abrir mês".
- **Saldo previsto = receitas − despesas, usando o valor real quando ele existe:** conta paga entra pelo valor pago, receita recebida pelo valor recebido; o resto entra pelo previsto. Assim o previsto fica mais certo conforme o mês anda.
- **Saldo realizado = recebido − pago.** Pendentes e vencidas são contadas no topo.
- **Despesas em blocos por categoria** (na ordem das categorias), cada conta em ordem de vencimento, com `k/n` dos parcelamentos, status por cor e texto ("vence", "venceu", "paga em") e botão de copiar a linha digitável. Expandir e recolher todas.
- **Clicar numa conta ou receita** abre o modal de edição com a seção de pagamento/recebimento: valor e data já sugeridos (previsto e hoje) e "Desfazer" quando já está paga. É o mesmo desfazer do débito automático.
- **Conta avulsa** ("Nova conta"): nome, valor, vencimento, subcategoria, forma de pagamento, para quem e linha digitável. A linha é colada com pontos e espaços e guardada só com os dígitos.
- **Totais por pessoa** ("para quem") num card ao lado, só quando há conta com pessoa.
- **Seletor de data próprio** (`DatePicker`), no mesmo estilo do seletor de mês, para não depender de um componente de calendário novo.
- **Ficam para as próximas fases:** fatura do cartão, importação, parcelar fatura e "a receber".

### Desfazer a abertura do mês (2026-11-28)

- **"Desfazer abertura"** (`DELETE /months/{2027-01}`) apaga o mês com todas as contas e receitas dele, inclusive pagamentos e recebimentos marcados, e o mês volta a "ainda não foi aberto". Os cadastros não mudam. Pede confirmação, dizendo quantas linhas e quantos pagamentos saem.
- **Serve para** um mês aberto sem querer ou antes da hora: ajusta-se o que faltou nos cadastros e abre-se de novo. Substitui o "entra à mão com Nova conta" como caminho para trazer uma recorrente cadastrada depois.

### Produção local só no fim (2026-11-28)

- **A produção local** (imagem, compose com o agendador, backup e a conferência com a planilha) **sai da fase 1 e vira a fase 6**, depois de todas as outras. O sistema só passa a guardar dados reais quando estiver completo (cartão, projeção, gráficos, a receber e outros bancos).
- **Substitui "começa do zero em janeiro de 2027":** o começo passa a ser o mês corrente quando a fase 6 terminar. Até lá, a planilha continua sendo usada.
- **Consequência:** migrations e seeders continuam editados no lugar (`migrate:fresh --seed`) até a primeira subida da produção. A primeira subida foi em 2026-11-30: daí em diante, só migrations novas.

### Sobras do starter kit removidas (2026-11-28)

- **Sem "Excluir conta" em Configurações → Perfil.** Apagava só o usuário e deixava a conta (tenant) e os dados financeiros no banco, sem ninguém para entrar. Excluir uma conta inteira volta quando existir a gestão de contas da venda.
- **Sem a página Configurações → Aparência.** O seletor Sistema/Claro/Escuro fica só no topo de todas as telas.
- **Sem o layout com sidebar** e os layouts de login alternativos do kit; o app usa só o menu no topo.

### Fatura do cartão e importação do Nubank (2026-11-30)

- **A fatura é uma tabela própria** (`card_statements`: conta + mês + cartão, único), não uma linha de `bills`. É paga como uma conta (valor pago e data juntos, com desfazer), entra nas despesas, no saldo e na contagem de pendentes/vencidas do mês, e aparece como card ao lado das receitas. Motivos: a conta do mês exige subcategoria e cai num bloco de categoria; a fatura soma lançamentos de várias categorias, pode ficar negativa só com estornos e, mais adiante, os totais por categoria vão somar os lançamentos, o que contaria a fatura duas vezes.
- **O valor da fatura não é gravado:** é a soma dos lançamentos (`card_transactions`). O vencimento é o dia de vencimento do cartão no mês de pagamento (dia que não existe cai no último dia do mês).
- **CSV do Nubank:** cabeçalho `date,title,amount`, datas ISO, valores no formato brasileiro e crédito com sinal separado (`"- 1,23"`). A linha **"Pagamento recebido"** é o pagamento da fatura anterior (conferido: é igual ao total da fatura do mês anterior) e é ignorada. Estornos (ex.: "IOF de volta de …") entram como valores negativos. O sufixo ` - Parcela k/n` vira dois campos do lançamento.
- **Sem duplicar na reimportação:** cada lançamento é identificado por data + descrição + valor + posição entre linhas iguais do mesmo arquivo. Duas compras iguais no mesmo dia continuam sendo duas, e um arquivo exportado de novo, mais completo, só acrescenta as linhas novas.
- **A data do lançamento é a do banco** (compra, ou o mês da parcela) e nunca define o mês: o mês de pagamento e o cartão são escolhidos na importação, e o mês precisa estar aberto.
- **Tela "Importar"** (item do menu): mês aberto, cartão, arquivo; mostra quantos entraram, quantos eram duplicados e o total da fatura. A categorização entra no próximo passo.
- **Resolve o "em aberto para a fase 2" de 2026-11-27:** contas recorrentes e parcelamentos manuais cuja forma de pagamento é cartão de crédito **não viram conta ao abrir o mês**; o valor chega pela fatura. O cadastro continua valendo para a projeção.
- **Para o passo dos parcelamentos de cartão:** descrição normalizada + `k/n` + cartão não identifica um parcelamento sozinho. Numa fatura real aparecem duas compras diferentes com a mesma descrição e a mesma parcela, com valores diferentes. A ligação vai precisar do valor também, com tolerância de alguns centavos, porque a última parcela costuma diferir por arredondamento.

### Vínculos: memória de categorização (2026-11-30)

- **Chave do vínculo:** a descrição do banco sem o sufixo ` - Parcela k/n`, sem acentos, em minúsculas, com pontuação virando espaço e sem palavras só de números ("Loja X - Parcela 2/3", "LOJA X" e "Loja* X 1234" viram `loja x`). Números dentro de uma palavra ficam (`99express`). Uma descrição só de números não gera vínculo. Conferido nas faturas reais: só se juntam variações da mesma loja (parcelas e compra à vista).
- **Sem semelhança aproximada:** nomes que o banco corta de jeitos diferentes ("…Primaver" e "…Primavera") continuam sendo vínculos diferentes.
- **Um vínculo por chave e por conta** (`description_links`), com subcategoria (obrigatória), "para quem" e "reembolsado por". **Categorizar cria ou substitui o vínculo:** vale a última escolha. Categorizar não muda outros lançamentos já gravados; a tela manda todos os lançamentos do grupo de uma vez.
- **O vínculo só age na importação:** lançamentos novos com vínculo chegam categorizados e marcados como "pelo vínculo". Reimportar não toca lançamentos que já existem, então uma categorização feita à mão nunca é desfeita por um vínculo.
- **Rota:** `PATCH /card-transactions/classification` (`ids`, `subcategory_id`, `person_id`, `reimbursed_by_id`). A tela de categorização rápida é o próximo passo.

### Tela de categorização rápida (2026-11-30)

- **Fica na própria tela "Importar"** (agora "Importar e categorizar"), abaixo do envio do arquivo, como no mockup: resumo (pelo vínculo, para categorizar, última importação, total), a lista "Para categorizar" e a seção recolhida "Categorizados pelo vínculo".
- **Cada escolha é salva na hora,** sem botão de salvar. Por isso não há "Salvar e continuar depois": dá para sair e voltar quando quiser. "Concluir importação" leva ao mês, e os lançamentos que ficaram sem subcategoria são avisados.
- **Grupos:** lançamentos da fatura com a mesma chave de vínculo, em ordem alfabética. Um grupo categorizado à mão continua na lista (para conferir ou corrigir), com a subcategoria escolhida. Corrigir um grupo da seção do vínculo o traz para a lista principal.
- **Categorizar só envia os campos escolhidos:** dá para marcar "para quem" ou "reembolsado por" antes da subcategoria. O vínculo só é gravado quando o lançamento tem subcategoria.
- **Limpar a subcategoria** (2026-12-10): o seletor de subcategoria da categorização tem "Sem subcategoria". O lançamento volta a ficar sem subcategoria e o vínculo da descrição é apagado, porque vale a última escolha; "para quem" e "reembolsado por" não mudam.
- **Teclado:** ↑/↓ movem entre os grupos, Espaço seleciona, Enter abre a subcategoria, P "para quem" e R "reembolsado por". Escolher a subcategoria leva o foco ao próximo grupo sem subcategoria. Com grupos selecionados, a escolha vale para todos eles (também pela barra "Aplicar aos selecionados").
- **Criar sem sair da tela:** "Criar subcategoria 'X'" pede a categoria, que pode ser uma existente ou "Nova categoria…". "Criar pessoa 'X'" existe nos dois campos de pessoa. A categoria criada assim recebe o ícone **"tag" (Outros)**, novo na lista de ícones, e pode ser trocada em Cadastros.

### Parcelamento de cartão (2026-11-30)

- **Criado sozinho na importação** quando a linha traz ` - Parcela k/n`. O primeiro mês é o mês de pagamento da fatura menos k − 1 meses, então um parcelamento visto pela primeira vez em 2/5 começa um mês antes e importar faturas fora de ordem funciona.
- **Ligação nas importações seguintes:** mesma chave de descrição, mesmo cartão, mesmo número de parcelas, mesmo primeiro mês e **valor com diferença menor que 1 centavo por parcela** (o banco arredonda: 101,47 na 1ª e 101,45 nas outras). Entre os candidatos, vale o de valor mais próximo, e um parcelamento recebe no máximo uma parcela por fatura. Isso separa duas compras diferentes na mesma loja com a mesma parcela, e duas compras iguais viram dois parcelamentos. Substitui a regra "descrição normalizada + `k/n` + cartão" de 2026-11-26. Conferido nas faturas reais: outubro gera 13 parcelamentos e, em novembro, 9 parcelas se ligam a eles e 5 compras são novas, sem nenhuma ambiguidade.
- **Sem conta a pagar própria** (já era assim ao abrir o mês). Estornos com "Parcela k/n" e mais de 600 parcelas não geram parcelamento.
- **Classificação:** o parcelamento nasce com a subcategoria e a pessoa do lançamento (pode nascer **sem subcategoria**; só o manual exige). Categorizar a parcela na tela de importação atualiza a subcategoria e a pessoa do parcelamento. A parcela seguinte de um parcelamento conhecido copia a classificação da parcela anterior, inclusive "reembolsado por", em vez do vínculo da loja, porque uma loja pode ter vários parcelamentos ao mesmo tempo, cada um categorizado de um jeito.
- **"Desfazer abertura"** apaga os parcelamentos de cartão que ficaram sem nenhuma parcela; reimportar a fatura os cria de novo.
- **Cadastros → Parcelamentos** mostra os de cartão sem categoria como "Sem categoria".

### Parcelar fatura (2026-11-30)

- **Na fatura do mês,** "Parcelar fatura" pede a entrada, o número de parcelas (1 a 60) e o valor de cada parcela, e mostra antes de confirmar o total pago e o custo (entrada + parcelas − fatura). Só dá para parcelar uma fatura com valor, ainda não paga e ainda não parcelada, com entrada menor que a fatura.
- **A fatura guarda a entrada e o parcelamento criado** (`down_payment_cents`, `split_plan_id`). Neste mês, a conta da fatura passa a ser a entrada: é o que entra nas despesas, no saldo previsto e no valor sugerido ao pagar ("Marcar entrada paga"). O card mostra a fatura cheia, a entrada e as parcelas, com o selo "Parcelada".
- **"Parcelado para os próximos meses"** aparece em Despesas com o valor adiado (fatura − entrada), as parcelas, os juros e o botão "Desfazer", que volta a fatura inteira para o mês e apaga o parcelamento.
- **O parcelamento é de origem "Parcelamento de fatura"**, começa no mês seguinte, fica no mesmo cartão e na subcategoria **"Encargos financeiros → Parcelamento de fatura"**, criadas na primeira vez (ícone "tag"). Não vira conta a pagar: as parcelas chegam dentro das próximas faturas.
- **Na importação,** uma linha "Parcela k/n" do mesmo cartão, com o mesmo número de parcelas, o mesmo primeiro mês e o valor da parcela (com a mesma tolerância de arredondamento) é ligada a esse parcelamento e categorizada em Encargos financeiros, sem olhar a descrição, que é texto do banco. Isso é conferido antes dos parcelamentos de compra.
- **"Desfazer abertura"** do mês apaga também o parcelamento de fatura das faturas daquele mês.
- **Ainda não incluído:** a soma por categoria com os lançamentos do cartão (próximo item) é que vai mostrar a fatura cheia nas categorias, com a linha "Parcelado" descontando o valor adiado.

### Cartão nos totais do mês e terceiros (2026-11-30)

- **As despesas do mês vêm em blocos por categoria** montados no servidor, na ordem das categorias: as contas e, para cada subcategoria, cartão e "para quem", a soma dos lançamentos do cartão daquele mês ("Supermercado · Nubank · 38 lançamentos"). Estornos entram negativos. Lançamentos ainda sem subcategoria formam o último bloco, **"Sem categoria"**. Cada linha do cartão leva à tela de importação daquele mês e cartão.
- **Lançamentos "reembolsado por" ficam fora** dos blocos e das despesas do mês. A fatura continua mostrando o **valor cheio**, com a barra "Minha parte" e uma linha por pessoa que reembolsa, na cor de terceiros.
- **Despesas do mês = soma dos blocos − o que faturas parceladas deixam para os próximos meses.** Para a fatura, isso equivale a: minha parte (sem terceiros) − adiado (fatura − entrada). Com muito de terceiros numa fatura parcelada, essa conta pode ficar negativa, e é assim mesmo.
- **Substitui, para a fatura, "conta paga entra pelo valor pago" (2026-11-28):** no saldo previsto a fatura entra pela minha parte dos lançamentos, nunca pelo valor pago, porque o valor pago inclui terceiros. O valor pago conta só no saldo realizado, que continua sendo recebido − pago (faturas cheias). Contas comuns seguem a regra antiga.
- **Ainda fora:** o card "Por pessoa" soma só as contas, não os lançamentos do cartão com "para quem".

### Editar ou remover vínculos (2026-11-30)

- **Nova aba "Vínculos" em Cadastros:** lista os vínculos da conta em ordem alfabética, com busca (sem diferença de acento ou maiúsculas). Em cada um dá para trocar a subcategoria, "para quem" e "reembolsado por" na própria linha (inclusive criando subcategoria, categoria ou pessoa) e excluir com confirmação.
- **Corrigir ou excluir um vínculo vale para as próximas importações.** Os lançamentos já importados não mudam: eles se corrigem na tela de importação, o que também atualiza o vínculo.
- **Substitui "sem tela de regras no começo" (2026-11-26).**

### Como o Nubank escreve o parcelamento de fatura (2026-11-30)

- **Conferido num arquivo real** (fatura de fevereiro, depois de parcelar a de janeiro em 3x): a fatura seguinte traz duas linhas com o mesmo texto, "Parcelamento de Fatura (15/Janeiro) - 1/3". Uma é a **parcela** (débito). A outra é um **crédito do saldo parcelado**, que só compensa o saldo trazido da fatura anterior, saldo esse que não aparece como linha. A entrada aparece como "Pagamento recebido".
- **O leitor ignora esse crédito**, como já ignorava "Pagamento recebido". Com isso, a soma das linhas bate com o total da fatura informado pelo banco. A parcela é lida como `k/n` (o banco escreve "- 1/3", sem "Parcela") e, se a fatura anterior foi parcelada no sistema, liga-se ao parcelamento de fatura.
- **Não há linhas separadas de juros nem de IOF do parcelamento:** os juros já estão dentro do valor da parcela. Resolve o "em aberto" de "Parcelar fatura".
- **OFX × CSV:** o OFX do Nubank traz as mesmas descrições e um id por lançamento (`FITID`), mas o id não é único: o IOF de uma compra internacional repete o id da compra, e a parcela e o crédito do parcelamento dividem o mesmo id. Continuamos com o CSV no Nubank; para os outros bancos, decide-se olhando o CSV e o OFX de cada um.

### Parcelamento de fatura reaproveita a subcategoria anterior (2026-11-30)

- **O segundo parcelamento de fatura em diante usa a subcategoria do anterior**, em vez de procurar "Encargos financeiros" pelo nome. Assim, renomear ou mover essa categoria em Cadastros não cria outra igual. "Encargos financeiros → Parcelamento de fatura" só é criada no primeiro parcelamento. A linha "Parcelado para os próximos meses" mostra o nome dessa subcategoria.
- **As regras de quando uma fatura pode ser parcelada ficam no servidor** (já parcelada, já paga, sem valor); a tela só mostra o botão quando o servidor permite.

### Projeção dos próximos 5 meses (2026-11-30)

- **Rota `/projection`** (item "Projeção" do menu). Mostra os 5 meses depois do mês atual. O mês atual também é calculado, só para servir de ponto de partida do saldo acumulado.
- **Linhas por subcategoria e "para quem"**, como os blocos da tela do mês, nos blocos por categoria. Receitas, uma linha por receita recorrente (ou avulsa, num mês aberto).
- **Certo:** contas recorrentes ativas (inclusive as pagas no cartão), receitas recorrentes e as parcelas de todos os parcelamentos (manual, cartão e fatura), com `k/n` quando a linha tem uma parcela só.
- **Estimado:** a média dos lançamentos do cartão por subcategoria e "para quem", **sem parcelas e sem terceiros**, nas **3 últimas faturas importadas até o mês atual**. A soma é dividida pelo número de meses de histórico, mesmo se a linha não apareceu em todos (uma compra única fica diluída). Com menos de 3 meses, usa os que houver; sem nenhum, não há estimativa e a tela avisa "sem histórico do cartão". Uma célula com qualquer parte estimada é mostrada como estimada.
- **Recorrente paga no cartão conta uma vez só:** o valor dela sai da média daquela linha (a assinatura também aparece nos lançamentos do cartão). Se a média for menor, a linha fica só com o valor certo.
- **Parcelamento de cartão de terceiros fica fora:** vale o "reembolsado por" da última parcela importada.
- **Mês já aberto usa só os valores reais**, iguais aos da tela do mês: contas e minha parte do cartão, menos o que uma fatura parcelada deixa para os meses seguintes. Esse valor aparece numa linha própria, "Parcelado para os próximos meses", logo acima das despesas, e não como um bloco de categoria. Um mês aberto antes de a fatura chegar fica sem os gastos do cartão até a importação.
- **"Parcelas que terminam":** parcelamentos (sem terceiros) cuja última parcela cai entre o mês atual e o penúltimo mês projetado, com o valor liberado no mês seguinte. O card de cada mês cita os que terminam nele.
- **Em aberto:** um parcelamento manual cadastrado com forma de pagamento cartão também vira parcelamento de cartão na importação e conta duas vezes na projeção. Decidir quando aparecer um caso real.

### Curva de gastos (2026-11-30)

- **Rota `/charts`** (item "Gráficos" do menu, entre Projeção e Cadastros). A página começa com a curva de gastos; os outros gráficos entram nela depois.
- **Meses:** os 6 últimos meses de pagamento **abertos** até o mês atual. Mês aberto antes da hora (no futuro) fica de fora, porque ainda é projeção. Sem mês aberto, a tela pede para abrir um.
- **Valores iguais aos da tela do mês:** despesas = contas + minha parte do cartão (sem terceiros), menos o que uma fatura parcelada deixa para os meses seguintes; receitas = recebido ou previsto. Categorias e subcategorias arquivadas continuam contando.
- **Total:** linha de despesas com a de receitas tracejada e o saldo no tooltip. Rótulos só no mês mais caro e no último.
- **Por categoria:** colunas empilhadas. As 4 categorias mais caras do período ganham cor própria e o resto vira **"Outras"** (a paleta tem 5 cores). Com até 5 categorias, cada uma tem a sua. Lançamento sem subcategoria entra como "Sem categoria".
- **Fatura parcelada por categoria** entra inteira, como nos blocos do mês. Por isso, num mês com fatura parcelada, a soma das categorias passa do total, e a tela avisa.
- **Gráficos com shadcn-vue chart** (`@unovis/vue` e `@unovis/ts`). O tooltip é montado por nós, sem `componentToString` do kit, que gerava ids diferentes no SSR e no navegador. A paleta vem dos tokens `--chart-1` a `--chart-5` em `brand.css`.

### Comparação com o mês anterior (2026-11-30)

- **Compara o último mês da curva com o mês anterior**, e só quando os dois estão abertos. Se o anterior não foi aberto, o card pede para abri-lo em vez de comparar com zero.
- **Por categoria:** todas as categorias com gasto em um dos dois meses, na ordem das categorias ("Sem categoria" por último), com barras divergentes (subiu à direita, em vermelho ▲; caiu à esquerda, em azul ▼) e o valor da diferença. Sem diferença, mostra "sem mudança".
- **"Contas que mais subiram":** as 3 subcategorias com o maior aumento, com a categoria ao lado. Lançamentos sem subcategoria ficam de fora, porque não dizem qual conta subiu.
- **Abrir uma categoria** (2026-12-10): clicar no nome mostra as subcategorias dela com gasto em um dos dois meses, na ordem do cadastro, com a mesma barra e a mesma escala. Assim dá para ver uma conta que não está entre as que mais subiram (como a água dentro de Casa). "Sem categoria" não abre, porque não tem subcategorias.
- **Mesmos valores da curva:** contas e minha parte do cartão, sem terceiros. A fatura parcelada entra inteira, como nos blocos do mês.
- O seletor de mês de referência do mockup entra quando houver mais de um card dependendo dele; por enquanto vale o último mês aberto até o mês atual.
- As cores de subiu e caiu são os tokens `--chart-up` e `--chart-down` em `brand.css`.

### Contas mais caras do mês (2026-11-30)

- **Cada conta e cada lançamento do cartão conta sozinho**, sem somar por subcategoria (isso já aparece por categoria e em "Contas que mais subiram"). Uma compra parcelada conta pelo valor da parcela do mês.
- **Só a minha parte:** lançamentos de terceiros ficam de fora. Conta paga vale pelo valor pago.
- **Mês:** o último da curva, o mesmo da comparação. Mostra as 8 maiores, com barra proporcional à maior.
- O card fica ao lado da comparação (2/3 e 1/3 da largura), como no mockup; no celular, um embaixo do outro.

### Onde economizar (2026-11-30)

- **Por subcategoria (conta), como no mockup**, não por categoria: "Supermercado acima da média" diz onde agir; "Casa acima da média", não.
- **Média:** dos até 3 meses abertos antes do último mês da curva. Divide pelo número desses meses, então uma conta que não apareceu num deles conta zero ali. Com só um mês aberto, o card pede para abrir mais um.
- **Entra quem gastou mais que a própria média**, ordenado pelo valor acima dela, até 5 contas. "Economize" é a diferença para a média. Lançamentos sem subcategoria ficam de fora.
- Mesmos valores da curva: contas e minha parte do cartão, sem terceiros.

### Período, mês de referência e destaques nos gráficos (2026-11-30)

- **Substitui o "seletor entra depois" da comparação:** a página tem os seletores do mockup. **Período** de 3, 6 ou 12 meses (padrão 6) e **mês** entre os meses abertos (padrão: o último aberto até hoje). Os dois ficam na URL (`/charts?period=12&month=2026-10`), então dá para voltar ou compartilhar a visão.
- **O mês escolhido manda em tudo:** a curva termina nele, e a comparação, as contas mais caras e "onde economizar" olham para ele. Pode ser um mês aberto no futuro, se escolhido.
- **"Onde economizar" usa sempre os 3 meses antes do mês escolhido**, qualquer que seja o período da curva.
- **Mês não aberto pela conta** volta para o padrão; período fora da lista ou mês mal escrito é recusado na validação.
- **Destaques (os 4 cards do topo do mockup):** gasto do mês com a variação em relação ao mês anterior (só se ele estiver aberto; caiu em verde, subiu em vermelho), média do período, maior categoria com a fatia nos gastos do mês, e economia possível = soma do "economize" de "onde economizar".

### Gráfico da projeção (2026-11-30)

- **Fica na tela de Projeção**, entre o alerta e as parcelas que terminam, e não na página de gráficos: usa os mesmos números da projeção e fica ao lado deles. Os mockups não tinham esse gráfico.
- **Barras com o saldo de cada mês** (verde quando sobra, vermelho quando falta) e **linha com o saldo acumulado**, no mesmo eixo (dinheiro), com o rótulo só no último acumulado.
- **A visão em tabela é a própria tabela mês a mês** da tela, que já traz saldo do mês e acumulado; o gráfico não repete a tabela.

### A receber: empréstimos e recebimentos (2026-11-30)

- **Só duas tabelas novas:** `loans` (pessoa, descrição, valor, data do empréstimo, data combinada opcional) e `repayments` (pessoa, valor, data do recebimento). Nenhuma das duas depende de um mês aberto, e "Desfazer abertura" não mexe nelas.
- **O que vem do cartão não é gravado:** é sempre a soma dos lançamentos "reembolsado por" de cada pessoa, calculada na hora. Reimportar, trocar o "reembolsado por" ou desfazer a abertura do mês corrige o a receber sozinho.
- **O recebimento não aponta para uma dívida:** quem diz o que ele quitou é o abatimento do mais antigo, calculado na hora (status Parcial e Vencido entram com o painel).
- **Recebimento acima do que a pessoa deve é recusado** ("O valor passa do que a pessoa deve (R$ X)."). Deve = lançamentos "reembolsado por" de todas as faturas importadas + empréstimos − recebimentos.
- **Saldo realizado do mês:** entra o que as pessoas devolveram com data dentro do mês e sai o que eu emprestei com data dentro do mês. Realizado = recebido + devolvido − pago − emprestado. O saldo previsto não muda.
- **Card "A receber neste mês"** na tela do mês: o que cada pessoa pôs nas faturas daquele mês, somando os cartões.

### Painel "A receber" (2026-11-30)

- **Rota `/receivables`, item "A receber" no menu.** Uma seção por pessoa, somando todos os meses: em aberto, recebido e os itens de cada uma, do mais novo para o mais antigo. O filtro "Em aberto" esconde o que já foi recebido; "Tudo" mostra também.
- **Itens:** uma linha por fatura com os lançamentos avulsos da pessoa ("2 lançamentos no cartão", ou a descrição quando é um só), uma linha por parcela ("Óculos 1/3") e uma por empréstimo. Clicar no empréstimo abre a edição.
- **Abatimento do mais antigo, calculado na hora** (`RepaymentAllocation`): a ordem é o vencimento da fatura (cartão) ou a data do empréstimo. Um mês com saldo negativo (estorno) vira crédito para os outros itens. Status: **Recebido**, **Parcial**, **Pendente** e **Vencido** (empréstimo com data combinada passada e saldo em aberto, mesmo parcial).
- **Previsto:** as parcelas que ainda vão chegar de um parcelamento de cartão cuja última parcela importada tem "reembolsado por". Não entram no "em aberto" nem recebem abatimento.
- **Resumo no topo:** em aberto (e quantas pessoas devem), recebido no mês corrente, vencido e o que os terceiros puseram nas faturas do mês corrente.
- **Registrar recebimento:** pessoa, valor e data, com o aviso do que será quitado antes de confirmar ("Quita maio (R$ 213,40) e abate R$ 86,60 de junho. Restam R$ 93,40."). O botão do card da pessoa já a escolhe no formulário. Os 5 recebimentos mais recentes aparecem ao lado, com "Excluir" (com confirmação) para corrigir um engano.
- **Sem forma de pagamento no recebimento** (o mockup mostrava "PIX"): fica como decidido em 2026-11-26, só valor e data.
- **"Copiar resumo"** copia um texto com cada item em aberto e o total, para mandar por mensagem.

### Outros bancos ficam para depois (2026-11-30)

- **A antiga fase 5 (Mercado Pago, Santander, Porto) vai para "Depois (sem data)".** A produção local passa a ser a fase 5 e não espera mais pelos outros bancos: o sistema começa a guardar dados reais só com o Nubank. Substitui, na decisão "Produção local só no fim" (2026-11-28), a lista do que precisa estar pronto antes: cartão, projeção, gráficos e a receber, sem outros bancos.

### Imagem e compose da produção local (2026-11-30)

- **Imagem:** `Dockerfile` na raiz, gerada com `docker build -t financial-management:<tag> .` (tag por data, ex.: `2026.12.01`). O build dos assets precisa de PHP também, porque o plugin do Wayfinder roda `php artisan wayfinder:generate`; por isso a etapa de build é `serversideup/php:8.5-cli` com o Node copiado da imagem oficial. A imagem final é `serversideup/php:8.5-fpm-nginx` (porta 8080 no container), sem dependências de dev, com OPcache e a extensão **`intl`** (não vem na imagem base e o `Number::currency` precisa dela).
- **Sem SSR na produção:** sem o bundle de SSR, o Inertia renderiza só no navegador, sem precisar mudar `config/inertia.php`.
- **`deploy/compose.production.yaml`:** `app` (roda migrations, `storage:link` e `optimize` na subida), `scheduler` (mesma imagem, `schedule:work`, sem migrations) e `pgsql` com volume próprio. Sem worker de fila: nada é enfileirado. A porta do banco não é publicada.
- **Pasta de produção** (fora do repositório): `.env` real (modelo em `deploy/.env.example`) e `compose.override.yaml` (modelo em `deploy/compose.override.example.yaml`, porta só em `127.0.0.1`). O `.env` define `COMPOSE_FILE` com o override **primeiro**, para os caminhos relativos saírem da pasta de produção; assim basta `docker compose up -d` lá dentro.
- **Usuário inicial:** `docker compose exec app php artisan db:seed --force` uma vez, na primeira subida. O seeder não roda sozinho a cada subida, para que trocar o e-mail no `.env` não crie outra conta.
- **Logs** vão para `docker compose logs` (`LOG_CHANNEL=stderr`).
- **Deploy:** `deploy/deploy.sh <pasta-de-backup>`, rodado da pasta de produção: gera a imagem com a tag da data e hora, faz o backup, troca o `APP_IMAGE_TAG` no `.env` e sobe de novo (as migrations rodam na subida). Voltar atrás: a tag anterior no `.env` e `docker compose up -d`. A imagem é gerada da pasta do repositório como ela estiver, então o deploy vem depois do commit.
- **Migrations só novas a partir da primeira subida da produção (2026-11-30):** encerra o "migrations e seeders editados no lugar" da decisão "Produção local só no fim". Toda mudança no banco é uma migration nova, porque a produção nunca roda `migrate:fresh`.
- **Backup:** `deploy/backup.sh <pasta>`, rodado da pasta de produção: `pg_dump -Fc` num arquivo temporário, que só vira backup se o dump terminar; mantém os 30 mais novos. A cópia do `.env` de produção fica junto dos backups, porque o `APP_KEY` é necessário para os segredos de 2FA.

### Ajustes da categorização após o uso real (2026-12-01)

- **Parcelas nunca se agrupam**, mesmo na mesma loja: cada parcela é uma compra diferente (ex.: duas compras parceladas na farmácia).
- **Desagrupar:** um grupo pode ser aberto nos seus lançamentos (botão "Desagrupar" ou tecla `D`), para ver cada um e categorizar, escolher "para quem" ou "reembolsado por" de forma diferente. "Agrupar" volta a uma linha só. Grupos cujos lançamentos já têm classificações diferentes abrem desagrupados.
- **Busca** por descrição ou valor na tela de importação, filtrando os lançamentos para categorizar e os categorizados pelo vínculo.
- **"Para categorizar" (2026-12-02)** mostra o que estava sem subcategoria ao abrir a tela. O que eu categorizo fica ali até sair da tela, para a linha não sumir enquanto uso o teclado. Na próxima visita vai para a seção recolhida "Já categorizados", junto com o que veio pelo vínculo.

### Deploy com um comando (2026-12-01)

- **`deploy/deploy.sh`, sem argumentos e de qualquer pasta.** As pastas de produção e de backup ficam em `deploy/deploy.env`, fora do git (modelo em `deploy/deploy.env.example`), porque são caminhos desta máquina e o repositório é público.
- **O deploy recusa rodar com alterações não commitadas**, porque a imagem é gerada da pasta do repositório como ela estiver.

### "Reembolsado por" em parcelamentos e contas recorrentes (2026-12-01)

- **Parcelamentos manuais e contas recorrentes ganham "reembolsado por"**, só quando a forma de pagamento é cartão de crédito. No boleto, Pix e afins eles viram conta minha ao abrir o mês, então o campo não aparece e o servidor recusa.
- **Ficam fora da projeção** (despesas e "parcelamentos que terminam"), como os lançamentos de terceiros do cartão.
- **No "a receber", cada mês do cadastro segue o que o sistema sabe dele:**
    - **mês aberto sem a fatura daquele cartão importada:** a pessoa deve (em aberto);
    - **mês aberto com a fatura importada:** não entra, porque o lançamento da fatura já carrega o "reembolsado por" (pelo vínculo) e contaria duas vezes;
    - **mês ainda não aberto, do atual em diante:** "Previsto", só para parcelamentos. A recorrente não tem previsto, porque pode não ter fim;
    - **meses passados que nunca foram abertos** (antes de usar o sistema): não entram. Dívida antiga entra como empréstimo.
- **A dívida é calculada do cadastro, não guardada:** mudar o valor, excluir o parcelamento ou pausar a recorrente muda também o que já era devido.

### Terceiros não mexem no saldo realizado (2026-12-01)

- **Substitui a regra do saldo realizado de 2026-11-30** ("realizado = recebido + devolvido − pago − emprestado"). **Realizado = recebido − pago**, e a fatura paga entra **sem a parte de terceiros**. Devoluções e empréstimos ficam só no "A receber".
- **Por quê:** o dinheiro de terceiros não é meu, nem para mais nem para menos. Contar a devolução e não contar a saída (ex.: a parcela num cartão cuja fatura não está no sistema) deixava o realizado melhor do que de fato foi.

### Cartão com ou sem fatura importada (2026-12-02)

- **Substitui a regra de 2026-11-30** ("cartão de crédito não vira conta ao abrir o mês"). Cada cartão diz se **a fatura chega por arquivo** (opção no cadastro, ligada nos cartões que já existiam).
- **Com importação:** o mês mostra o espaço da fatura ("Importar CSV"), e recorrentes e parcelamentos manuais do cartão **não viram conta**: chegam pela fatura. A projeção desconta essas linhas da média do cartão.
- **Sem importação:** o mês não espera fatura e a importação recusa o cartão. Recorrentes e parcelamentos do cartão **viram conta ao abrir o mês**, como no boleto.
- **"Reembolsado por" nunca vira conta**, em nenhum cartão: fica só no "A receber" (terceiros não mexem nos meus números).
- Mês já aberto não muda: o que faltar entra à mão com "Nova conta", como qualquer cadastro feito depois de abrir o mês.

### Sincronizar o mês com o cadastro (2026-12-02)

- **Botão "Sincronizar" no mês aberto.** Roda a abertura de novo: traz o que falta do cadastro (recorrentes e parcelamentos manuais) e atualiza **nome, subcategoria, para quem, forma de pagamento e vencimento** das contas **ainda não pagas** que vieram do cadastro.
- **Nunca muda valor nem exclui:** o valor da conta no mês continua o que estava (eu posso tê-lo ajustado), e conta paga não é tocada.
- **Efeito colateral aceito:** uma conta que excluí do mês, mas cuja origem ainda vale para ele, volta ao sincronizar. Basta excluí-la de novo. Uma conta que passou para um cartão com fatura importada não sai do mês; excluo à mão se a fatura já a trouxer.

### "Reembolsado por" em qualquer forma de pagamento (2026-12-05)

- **Substitui, na decisão de 2026-12-01, "só quando a forma de pagamento é cartão de crédito".** Contas recorrentes e parcelamentos manuais têm "reembolsado por" em qualquer forma de pagamento (ex.: um boleto no meu nome que outra pessoa me repassa).
- **Mesma regra do cartão sem importação:** a linha **não vira conta** ao abrir o mês e fica só no "A receber" (em aberto nos meses abertos, previsto nos parcelamentos futuros) e fora da projeção. Como não há fatura importada fora do cartão, o mês aberto sempre conta como devido.
- **Efeito aceito:** o boleto reembolsado não aparece no mês como conta a pagar, então o vencimento não fica visível na tela do mês. Uma conta já copiada para um mês aberto antes de ganhar "reembolsado por" continua lá (sincronizar não exclui); excluo à mão.

### Status e cores

- Hoje a conta paga é marcada **por cor** na planilha. No sistema, cada conta tem status com cor: **paga**, **pendente** e **vencida** (pendente com vencimento passado).

### Importação do cartão

- **Começa pelo CSV do Nubank** (cartão principal). Os outros bancos entram depois, um por vez, a partir de um arquivo real de cada um.
- **Fluxo:** escolho o mês de pagamento e o cartão → envio o CSV → os lançamentos com vínculo chegam categorizados → os outros aparecem numa lista para eu categorizar.
- **Categorizar tem que ser rápido:** lançamentos com a mesma descrição aparecem agrupados (categoriza uma vez, vale para todos). A categoria é escolhida pelo teclado (busca ao digitar), dá para selecionar várias linhas e aplicar de uma vez, e categorizar já avança para a próxima linha.
- **Criar sem sair da tela:** se a busca não acha nada, aparece **"Criar subcategoria 'X'"**. Em seguida eu escolho a categoria dela, que pode ser uma existente ou **"Nova categoria…"** criada ali mesmo. A nova subcategoria já é aplicada ao lançamento (e ao grupo selecionado) e já vale como vínculo. O mesmo vale para **pessoa** nos campos "para quem" e "reembolsado por".
- **Reimportar o mesmo arquivo não duplica** lançamentos.
- **Dá para concluir a importação com lançamentos sem subcategoria.** O valor entra na fatura do mesmo jeito e aparece como **"Sem categoria"** no mês até ser categorizado. Também dá para salvar e continuar depois. A tela de importação mostra quantos faltam.
- **Os lançamentos categorizados pelo vínculo** ficam recolhidos numa seção própria, para revisar ou corrigir quando quiser.
- O arquivo enviado não fica guardado depois da importação (só os lançamentos).

### Gráficos

- **Página dedicada** com:
    - curva de gastos mês a mês (total e por categoria);
    - comparação com o mês anterior: o que subiu e o que caiu, por categoria e por conta;
    - contas e lançamentos mais caros do mês;
    - onde economizar: categorias acima da própria média dos últimos meses.

- **Cores dos gráficos:** paleta categórica fixa (azul, laranja, verde-água, amarelo, magenta, nessa ordem), validada contra os fundos claro e escuro. Subiu = vermelho ▲ e caiu = azul ▼, sempre com seta e valor. Todo gráfico tem legenda, rótulos seletivos, tooltip ao passar o mouse e visão em tabela, porque no tema claro algumas cores têm pouco contraste. Nunca dois eixos Y no mesmo gráfico.

### Regras de dados

- **Dinheiro em centavos (inteiro).** Valores digitados no formato brasileiro ("1.234,56").
- **Fuso `America/Sao_Paulo`**; vencimentos são datas simples.
- **Restrições no banco** (chaves estrangeiras, checks, uniques), não só no código.
- **Migrations e seeders:** até a primeira ida para produção, **sempre os mesmos arquivos**. Uma mudança de esquema edita a migration original (`create_*`), uma mudança de dados edita o seeder existente, e o banco de dev é recriado com `migrate:fresh --seed`. **A partir da primeira ida para produção** (a produção local com dados reais conta), cada mudança vira uma **nova** migration ou um **novo** seeder, e nunca se edita um que já rodou em produção.
- **Multi-tenant desde a primeira migration:** toda tabela do domínio tem `account_id`, e toda consulta é filtrada pela conta do usuário logado (escopo global no model). Um usuário pertence a uma conta. **Tabela `accounts` própria, sem o `--teams` do starter kit:** troca de time e convites não são necessários agora. Se um dia uma conta tiver vários usuários, os convites entram sobre a nossa tabela.
- **Como o tenant é aplicado (implementado):**
    - `accounts` é o tenant. `users.account_id` aponta para ele, e apagar a conta apaga os usuários.
    - `App\Support\Tenancy\CurrentAccount` informa a conta atual: em requisições, vem do usuário logado; em seeders, comandos e jobs, é preciso chamar `set()`.
    - O trait `BelongsToAccount` filtra toda consulta pela conta atual e preenche `account_id` ao criar. **Sem conta atual, a consulta não traz nada e criar lança erro** (falha fechada). `account_id` nunca é `fillable`.
    - **Filho aponta para o pai pela dupla `(id, account_id)`:** a chave estrangeira composta faz o próprio banco impedir uma subcategoria de outra conta. Esse padrão vale para toda tabela filha do domínio.
- **Categorias e subcategorias (dados):** nome único por conta (categoria) e por categoria (subcategoria); `position` para ordenar; `archived_at` para arquivar; categoria com subcategorias não pode ser apagada (só arquivada). O ícone é um enum (`CategoryIcon`, 12 ícones Lucide) com `CHECK` no banco.
- **Tela de categorias (implementada):**
    - Rota `/categories`, no item **Cadastros** do menu. As abas dos outros cadastros entram quando cada um existir.
    - **Ordenar:** arrastando ou com **setas ↑/↓ na alça** (acessível pelo teclado). A ordem é salva logo ao soltar.
    - **Arquivar é reversível**, por isso não pede confirmação. Arquivadas ficam escondidas, e o interruptor **"Mostrar arquivadas"** traz de volta, com o botão Restaurar.
    - Subcategoria é criada e renomeada **na própria linha** (Enter salva, Esc cancela).
    - **Lista padrão para conta nova:** Casa, Transporte, Alimentação, Saúde, Lazer, Educação e Compras, com subcategorias genéricas (`CreateDefaultCategoriesAction`).
    - Nome único: por conta (categoria) e por categoria (subcategoria), validado antes de chegar ao banco.
- **Cadastros (implementados):**
    - Abas: Categorias, Pessoas, Formas de pagamento, Recorrentes, Parcelamentos e Receitas, todas sob o item **Cadastros** do menu.
    - **Dinheiro:** digitado como "1.234,56" e convertido para centavos uma única vez (`MoneyCast` + `Money::PATTERN`). "1234.56" é recusado, para não haver ambiguidade.
    - **Mês:** campo `<input type="month">` ("2027-01"), guardado como o primeiro dia (`MonthCast`). O banco recusa datas que não sejam dia 1.
    - **Referências** (subcategoria, pessoa, forma de pagamento) sempre validadas com `TenantRule::exists` e protegidas no banco por chave composta com `account_id`.
    - **Pessoas e formas de pagamento** são arquivadas, não apagadas. **Recorrentes, parcelamentos manuais e receitas** podem ser excluídos (com confirmação): meses já abertos guardam a própria cópia.
    - **Conta nova** começa também com as formas de pagamento Boleto, PIX, Débito automático e Dinheiro. Cartões são cadastrados pelo usuário, com o dia de fechamento e o de vencimento (o banco exige os dois para cartão).
    - Parcelamentos de cartão e de fatura aparecem na lista, mas só os manuais são editados na tela (rota ligada só a manuais).
    - **Arquivar e ativar** usam um único endpoint por recurso: `PATCH …/archived {archived}` e `PATCH …/active {active}`.
    - **Tipos do front gerados** a partir dos Data e enums PHP (`spatie/laravel-typescript-transformer`), para o front quebrar no `types:check` quando um Data muda.
    - **Conta nova** é criada por um caso de uso só (`CreateAccountAction`): conta, primeiro usuário, categorias e formas de pagamento padrão.
- **Repositório público:** nenhum dado pessoal real no repositório. Seeders, factories, testes e arquivos de exemplo de CSV usam dados fictícios. `.env` nunca vai para o git.

### Stack

- **Monolito Laravel 13** (PHP 8.3+). Um app e um deploy. Uma API (Sanctum) pode ser adicionada depois no mesmo app, se surgir um app de celular.
- **Frontend: Inertia + Vue 3 + TypeScript + Tailwind + shadcn-vue**, pelo starter kit oficial de Vue do Laravel.
- **Como o Inertia funciona aqui:** as rotas e os controllers são do Laravel, e cada controller devolve uma página Vue com os dados (`Inertia::render('Month/Show', [...])`). O primeiro acesso carrega a página inteira. Depois, a navegação troca só os dados, como uma SPA, **sem API separada e sem rotas no frontend**. **Sem SSR do Inertia:** o sistema fica atrás de login e não precisa de SEO, então o processo Node extra não se paga.
- **UI definida antes do código:** mockups aprovados são a referência das telas.
- **Identidade visual:**
    - **Fonte única: Geist**, a mesma do shadcn. Valores em peso 600, com espaçamento apertado e números tabulares. A Geist Mono aparece só nos atalhos de teclado. Uma serifa de destaque (Instrument Serif) foi testada e rejeitada.
    - **Paleta neutra quente** (tons "stone"). O primário é quase preto no tema claro e quase branco no escuro. Os ícones das categorias ficam num quadrado neutro. O dourado foi testado e retirado, porque no escuro parecia laranja. Positivo/negativo e paga/pendente/vencida têm sempre uma versão clara e uma escura.
    - **Saldo previsto em destaque:** um card escuro nos dois temas, com borda neutra e sem detalhe colorido.
    - **Tema claro:** fundo cinza-quente (`#F2F1EE`) com cards brancos, para os cards se destacarem do fundo.
    - **Os componentes seguem as regras do shadcn** (Card, Button, Badge, Select, Command, Checkbox, Switch, Tabs, Collapsible), com tamanhos, raios e espaçamentos padrão: botão de 36px (32 no `sm`), raio de 8px nos controles e de 14px nos cards, padding de 24px nos cards e **um só espaçamento de 16px entre cards e seções** em todas as telas (12px no celular).
- **Tailwind com classes padrão:** os mockups usam CSS com pixels. Na implementação, cada valor vira a classe padrão do Tailwind mais próxima (`gap-4`, `p-6`, `rounded-xl`, `text-sm`), mesmo que fique um ou dois pixels diferente do mockup. **Valores arbitrários são proibidos** (`p-[16px]`, `text-[13px]`, `bg-[#...]`). As cores vêm sempre dos tokens do tema.
- **Tema: Sistema, Claro e Escuro**, com **Sistema como padrão** (segue o sistema operacional e muda sozinho quando ele muda). O seletor fica no topo de todas as telas, com ícone e texto. É a configuração de aparência do starter kit, movida para o cabeçalho. As cores são tokens semânticos com valor claro e escuro (fundo, superfície, texto, borda, destaque, positivo/negativo, paga/pendente/vencida, terceiros).
- **Gráficos:** os componentes de chart do shadcn-vue, para manter um único sistema visual. A escolha é revista na fase de gráficos se faltar algo.
- **Camadas:** Rota → Data (spatie/laravel-data) → Action → Model. Controllers só orquestram HTTP. Regras de negócio (abrir mês, parcelas, importação, vínculos) ficam em Actions, com testes.
- **Login:** o starter kit já traz autenticação por sessão (Fortify), mantida desde o início com um usuário criado pelo `.env`. Tokens (Sanctum) só se um dia houver um cliente fora do navegador.
- **Banco: PostgreSQL** via Sail.
- **Sem Redis, filas ou Horizon.** A importação é síncrona.
- **Testes:** Pest. **Formatação:** Pint. **Commits:** Conventional Commits.
- **Gerenciador do front: pnpm**, travado pelo `packageManager` do `package.json` (corepack), o mesmo no container e no CI. Node 24. Ferramentas do front (vite-plus, lint, build) rodam só no container, porque o WSL tem glibc 2.31.

### Autenticação (Fortify)

- **Ativos:** login, recuperação de senha (o e-mail vai para o log por enquanto), **autenticação em dois fatores** (cada usuário liga nas configurações) e **confirmação de senha** antes de ações sensíveis.
- **Removidos do starter kit:** cadastro público, verificação de e-mail e passkeys, com telas, rotas e testes. Há um teste garantindo que `/register`, `/email/verify` e as rotas de passkey respondem 404. A coluna `email_verified_at` continua na tabela, porque é padrão do Laravel e serve se a verificação voltar com a venda.
- **Usuário inicial:** criado pelo `DatabaseSeeder` a partir de `INITIAL_USER_NAME`, `INITIAL_USER_EMAIL` e `INITIAL_USER_PASSWORD` (lidos em `config('app.initial_user')`). Ele não duplica se rodar de novo e não cria nada se as variáveis estiverem vazias. A conta (tenant) entra junto com a tabela `accounts`, na fase 1.
- **`/` redireciona para `/dashboard`**, e quem não está logado cai no login. A página de boas-vindas do kit foi removida.

### Skills do agente

- **Skills próprias em `.claude/skills/`** (em inglês, como o código), escritas para um monolito Inertia multi-tenant:
    - `architecture`: fluxo Route → Data → Action → Model → Inertia, regras de tenant (`BelongsToAccount`, `exists`/`unique` sempre filtrados pela conta, teste de isolamento em toda feature), dinheiro em centavos, mês como data do primeiro dia, testes e código limpo;
    - `security`: login por sessão, isolamento entre contas, upload do CSV (validado, lido em memória, não guardado), nada de dados financeiros em log;
    - `ui`: mockups como referência, `useForm`, `formatMoney`, cores de status semânticas, uso pelo teclado na categorização, tema claro/escuro;
    - `conventional-commit`: escopos deste domínio; o agente nunca commita, só propõe a mensagem.
- **Skills de terceiros instaladas depois do scaffold:**
    - **Laravel Boost** (oficial): diretrizes de Laravel, Inertia/Vue, Pest e Tailwind, mais o MCP com esquema do banco, logs e busca na documentação da versão instalada. Substitui escrever à mão skills genéricas de Laravel;
    - **shadcn-vue** (oficial, `unovue/shadcn-vue`).
- **Skills do usuário usadas neste projeto** (instaladas no `~/.claude` do dono, não versionadas aqui):
    - **ponytail** (plugin): a solução mais simples que funciona, sem abstração especulativa. **As regras das skills próprias vencem o ponytail quando conflitam:** as camadas Data → Action, o filtro por tenant e os testes de isolamento são obrigatórios, mesmo quando "um arquivo a menos" parecer mais simples;
    - **agent-browser**: conferir cada tela contra o seu mockup (desktop e celular, claro e escuro) e testar os fluxos no navegador antes de dar a tela como pronta;
    - **find-skills**: procurar uma skill pronta antes de escrever uma nova;
    - **untangle-codebase**: refatoração do projeto inteiro. Só é chamada à mão (`/untangle-codebase`), **ao fim de cada fase**, com os testes passando antes e depois.
- **`.claude/settings.json`** (permissões dos comandos do Docker + hook do Pint após editar) entra depois do scaffold, porque o hook precisa de `vendor/bin/pint`.

### Infraestrutura

- **Dois ambientes na mesma máquina, totalmente separados** (banco, volume, porta e `.env` próprios). Os dados reais nunca ficam no banco de desenvolvimento, porque lá rodam `migrate:fresh`, seeders e testes.
    - **Dev:** Laravel Sail (Docker) nesta pasta, com código montado, Vite com hot reload e só dados fictícios dos seeders. Comandos sempre no container, pelo script do Sail (alias `sail`): `sail artisan …`, `sail composer …`, `sail pnpm …`, `sail test`. Ele já roda como o usuário `sail`, então os arquivos criados ficam no seu usuário.
    - **Produção local:** a **imagem de produção** (Dockerfile com `serversideup/php`), com `APP_ENV=production`, `APP_DEBUG=false` e assets compilados. Roda pelo `deploy/compose.production.yaml` do repositório mais um override local que publica a porta, numa pasta **fora do repositório** com o `.env` real. Tem PostgreSQL próprio, com volume próprio.
- **A produção local é a mesma imagem que irá para o servidor** quando o sistema for vendido. Sair da máquina vira só trocar onde ela roda.
- **Migrations rodam na subida do container de produção** (`migrate --force`). **Atualizar:** gerar a imagem com uma tag nova → `docker compose up -d` na pasta de produção.
- **Backup da produção local:** `pg_dump` diário para uma pasta fora do WSL (disco do Windows), mantendo os últimos 30. É dinheiro real: perder o banco não pode acontecer por causa de um `docker volume rm`.
- **Repositório público no GitHub.** Nenhum segredo commitado. CI (testes + Pint + lint) em push e pull request.
- Deploy, backup e domínio são decididos quando o sistema sair da máquina local.

### Pendente

- **Licença do repositório público:** adiada por decisão do dono. O modelo é vender o serviço hospedado, não o código.
- **Orçamento por subcategoria** (ex.: limite de R$ 3.000 para supermercado, com alerta quando passar): fica para depois. Os gráficos de "onde economizar" usam a média dos últimos meses até lá.
- **Formatos dos outros bancos** (Mercado Pago, Santander, Porto): decididos quando chegar um arquivo real de cada um.
