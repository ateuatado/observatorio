# Proposta da ficha de vítimas e grupos afetados

**Estado:** proposta para validação; não descreve funcionalidades já concluídas.

**Implementação parcial:** a ficha foi ampliada com os nove catálogos recuperados, dados restritos para administradores autorizados e vínculos a violações cadastradas no caso. A ficha detalhada de violações permite registrar conduta, enquadramento indicativo, meios e partes do corpo. Permanecem em aberto o fluxo de vítimas coletivas, a interpretação de desfecho, condições múltiplas e as decisões colegiadas de acesso. Esta seção distingue o que existe do restante da proposta.

## Objetivo e princípios

Recuperar as informações relevantes da ficha anterior e permitir documentar uma ou mais vítimas ou grupos por ocorrência, inclusive quando a identidade ou os fatos ainda são desconhecidos. Cada registro pertence a um caso; uma pessoa confirmada poderá ter participações em vários casos, com papéis distintos.

O formulário deve funcionar em celular, permitir salvar rascunho em qualquer etapa, usar escolhas padronizadas e não transformar informação desconhecida em resposta negativa. Nenhum nome individual, documento, relato restrito ou outro dado identificável integra automaticamente a área pública.

## Campos propostos

Legenda: **Rascunho** = regra para salvar; **Revisão** = regra proposta para enviar o caso à curadoria. Campos não preenchidos não devem adquirir valores presumidos.

| Seção / campo | Controle e multiplicidade | Rascunho | Revisão / regras | Visibilidade prevista |
| --- | --- | --- | --- | --- |
| Tipo de vítima/grupo | Seleção única: indivíduo, coletividade ou outro tipo do catálogo; incluir não informado | Opcional | Informar tipo ou registrar que é desconhecido; validar regra institucional | Interno; eventual projeção pública após curadoria |
| Nome conhecido | Texto; aplicável a indivíduo; identidade ainda não confirmada é permitida | Opcional | Não exigir nome; registrar apenas se disponível e sustentado por fonte | Restrito; nunca público |
| Nome da mãe | Texto | Opcional | Necessário apenas para confirmação de identidade compartilhada | Restrito; nunca público |
| Documento | Tipo e número; CPF, RG ou CNH; RG com UF | Opcional | Um documento, nome e nome da mãe são condições mínimas para analisar identificação; não requeridos para documentar a vítima | Restrito; nunca público |
| Estado da identidade | Informação apresentada pelo sistema: não identificada, correspondência em análise ou confirmada | Sem exigência de preenchimento | Confirmação somente por curadoria humana autorizada, com justificativa e fonte; identificação não é conclusão sobre autoria | Interno restrito conforme perfil |
| Idade no momento do fato | Número inteiro entre 0 e 120; quando conhecido | Opcional | Não obrigatória; evitar presumir data de nascimento | Idade exata restrita; apenas faixa ampla pode ser publicada após análise |
| Faixa etária | Seleção única padronizada, podendo ser informada sem idade exata | Opcional | Não obrigatória; se ambas informadas, indicar conflito sem substituir informação silenciosamente | Interno; eventual publicação após análise de reidentificação |
| Gênero | Seleção única padronizada, com não informado e outro conforme catálogo | Opcional | Não obrigatório; não presumir | Interno; eventual projeção pública segura |
| Raça/cor | Seleção única padronizada, com não informado | Opcional | Não obrigatória; preservar a origem da informação quando disponível | Interno; eventual projeção pública segura |
| Sob tutela do Estado | Manter as opções existentes no sistema anterior: sim e não | Opcional | Preservar a possibilidade de ausência de informação; confirmar como representá-la sem alterar silenciosamente o legado | Restrito |
| Pessoa com deficiência | Manter as opções existentes no sistema anterior: sim e não | Opcional | Coletar quando necessário; preservar a possibilidade de ausência de informação | Restrito |
| Condições ou grupos afetados | Seleção múltipla por catálogo | Opcional | Não obrigatória; permitir registrar várias condições sem deduzi-las a partir de outros campos | Restrito por padrão; eventual categoria ampla após análise |
| Ocupação | Seleção do catálogo; possibilidade de sugestão conforme governança | Opcional | Não obrigatória | Restrito |
| Escolaridade | Seleção única por catálogo, com não informado e não se aplica | Opcional | Não obrigatória | Interno; divulgação sujeita à política de privacidade |
| Habitação | Manter o controle e as opções do sistema anterior; confirmar se aceita uma ou várias escolhas | Opcional | Não obrigatória; preservar todos os valores legados | Interno/restrito |
| Nacionalidade | Seleção única por catálogo, com não informado | Opcional | Não obrigatória | Interno/restrito |
| Orientação sexual | Seleção única com não informado e opção de não declarar | Opcional | Coletar apenas quando necessário e disponível; não inferir | Restrito; não público |
| Religião ou credo | Seleção única com não informado e opção de não declarar | Opcional | Coletar apenas quando necessário e disponível; não inferir | Restrito; não público |
| Violações relacionadas | Seleção múltipla de violações já cadastradas na mesma ocorrência | Opcional; mostrar pendência se ainda não houver vínculo | Se houver uma única violação, permitir vínculo automático explícito e reversível; com várias, identificar as aplicáveis ou registrar pendência conforme regras de revisão | Interno; divulgação somente por projeção pública aprovada |
| Desfecho | Seleção padronizada, com não informado; avaliar se múltiplos desfechos por violação são necessários | Opcional | Não obrigatório; preservar fato e fonte sem antecipar conclusão | Interno; eventual divulgação curada |
| Observações sobre a vítima | Texto livre, com aviso para evitar dados pessoais desnecessários | Opcional | Não obrigatório; associar fonte quando disponível | Restrito; nunca copiado automaticamente para a área pública |
| Fonte da informação | Referência a uma ou mais fontes do mesmo caso; observação temporária se ainda não cadastradas | Opcional | Destacar informações que precisam de fonte para curadoria; regras por campo ainda devem ser homologadas | Fonte interna por padrão; divulgação sujeita a direitos e curadoria |

## Vocabulários iniciais e decisões

- Raça/cor: branca, preta, parda, amarela, indígena e não informado, conforme especificação existente. A definição final e o tratamento de origem e autodeclaração devem ser validados.
- Gênero, faixa etária, condições e desfechos: usar os vocabulários previstos em `spec.md` como ponto de partida, sujeitos à homologação; não excluir valores históricos não mapeados.
- Tipo de vítima, ocupação, escolaridade, habitação, nacionalidade, religião e orientação sexual: preservar todas as opções dos catálogos do sistema anterior. É necessário obter os valores completos e seus códigos antes de implantá-los; as imagens não constituem um inventário completo.
- **Não informado**, **não se aplica** e **não declarado** têm significados diferentes; apresentar cada opção somente quando fizer sentido para o campo. Uma resposta negativa precisa de evidência, não pode ser o padrão de informação ausente.
- Confirmar se condição social e condições/grupos afetados se sobrepõem; preservar o campo legado até existir mapeamento que não perca informação.
- Confirmar se desfecho é único por vítima, múltiplo por vítima ou específico de cada relação vítima–violação. Não presumir equivalência entre desfecho e tipo de violação.

## Organização da tela

1. **Quem ou o que foi afetado:** tipo da vítima ou grupo e situação da identificação; campos individuais quando aplicáveis.
2. **Perfil e condições:** idade ou faixa, raça/cor, gênero, tutela, deficiência e condições; ocupação, escolaridade, habitação e nacionalidade em seção expansível.
3. **Informações sensíveis:** orientação sexual e religião em seção recolhida, com indicação de finalidade e acesso restrito.
4. **Violações e desfecho:** selecionar as violações relevantes do caso e informar o desfecho conhecido.
5. **Fontes e observações:** referências e texto interno restrito.
6. **Ações:** salvar rascunho, voltar ao caso e, para perfis autorizados, acessar o fluxo de curadoria de identidade.

Na implementação parcial, informações de identificação não confirmada e observações são cifradas; o acesso é provisoriamente restrito a administradores autorizados no caso e auditado. Os IDs dos catálogos sensíveis ficam em tabela restrita. A tela de confirmação existente exige nome, nome da mãe e documento; os dados parciais ainda não são automaticamente enviados à curadoria.

## Restrições e trabalho técnico

- Gênero, raça/cor e escolaridade podem usar os novos catálogos; os valores textuais anteriores são preservados quando não mapeados. Condição social e desfecho continuam como texto livre, enquanto suas definições não forem validadas.
- A tabela legada já contém nome, idade, escolaridade, profissão e relato. A existência desses campos não garante proteção de acesso ou auditoria de leitura; revisar e migrar dados restritos antes de expor novas telas.
- A ficha permite associar vítima a violações detalhadas já existentes no caso, preservando histórico de alterações. A informação textual do caso não gera automaticamente uma violação; ela deve ser cadastrada nos detalhes do caso.
- Implementar campos ausentes por migrations aditivas, mantendo registros e identificadores. Distinguir `NULL` de respostas explícitas quando necessário para pesquisa.
- Validar autorização por ocorrência, proteção CSRF, histórico das alterações, acesso restrito auditado e projeção pública sem dados identificáveis. Testar cadastro, edição, múltiplas vítimas, múltiplas violações, não informado, permissões e migração de valores legados.
- Comparar a proposta com o banco e com os vocabulários do sistema anterior antes da importação; as imagens isoladas não mostram todos os valores ou regras do legado.

## Decisões e questões registradas

1. **Catálogos:** preservar todas as opções do sistema anterior e sua rastreabilidade. Os nove catálogos de vítimas existentes no backup local foram extraídos, com identificadores e valores, em `catalogos-legado-vitimas.md`. Verificar se o sistema anterior contém alterações posteriores ao backup ou opções definidas no código do formulário.
2. **Vítimas coletivas:** fluxo e separação das informações serão discutidos com especialistas. Não presumir campos individuais aplicáveis nem excluir dados ou opções legadas enquanto a questão estiver aberta.
3. **Certeza da idade:** proposta do usuário de graduar a certeza da informação. Separar precisão (idade exata informada, estimativa ou faixa) de confiança na fonte; valores e regras concretas aguardam discussão. Não tratar a fonte como comprovada automaticamente.
4. **Tutela e deficiência:** manter o que já existe no sistema anterior; confirmar como preservar informação ausente e as opções efetivas do legado.
5. **Habitação e desfecho:** cardinalidade significa quantas opções podem ser registradas: uma ou várias. A definição de desfecho e seu eventual vínculo com cada violação estão em discussão; o campo existente é texto livre e seus dados devem ser preservados. A forma de habitação deve seguir o legado até que sua regra seja examinada.
6. **Obrigatoriedades para revisão:** não definidas nesta conversa; manter rascunhos parciais e não alterar os requisitos vigentes sem decisão da equipe.
7. **Identificação não confirmada:** proposta provisória de permitir registro e consulta por administradores, sujeita à decisão colegiada posterior. A funcionalidade atual não oferece armazenamento parcial de identidade; os controles existentes de curadoria e identificação confirmada não devem ser silenciosamente relaxados.

## Administração dos catálogos

O usuário solicitou que administradores possam gerenciar integralmente as opções de cada lista, com descrição de sua finalidade e indicação dos formulários onde é usada. A primeira entrega administra os nove catálogos da ficha de vítimas e carrega os valores encontrados no backup. A administração de listas de outros formulários ainda precisa ser implementada.

Uma mesma tabela de catálogo pode atender a vários campos que tenham o mesmo significado, mantendo seu uso documentado; listas com significados diferentes devem permanecer separadas. Cada valor deve guardar sua origem e código legado. Criar, consultar, editar e inativar requer permissão administrativa e auditoria. A exclusão física de valores já utilizados deve ser impedida, preservando o histórico; itens sem uso podem ter exclusão definida conforme a política aprovada. Mudanças de significado e fusão de categorias exigem decisão explícita, sem reunir automaticamente valores semelhantes.

As descrições e os locais de utilização devem refletir o uso real no sistema e precisam ser revisados quando houver mudança. A tela deve distinguir catálogos de valores sensíveis, mostrar estado ativo/inativo e preservar a possibilidade de selecionar ou visualizar corretamente registros históricos.
