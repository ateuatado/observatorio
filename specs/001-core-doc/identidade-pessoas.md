# Identificação de pessoas em ocorrências

## Decisão de domínio

Vítimas e agentes continuam como participações de uma ocorrência. Uma pessoa pode ter várias participações em ocorrências diferentes e em papéis distintos. Um vínculo de participação a pessoa identificada é opcional e só pode ser confirmado por curadoria humana autorizada; preencher dados ou gerar uma sugestão não confirma identidade nem autoria dos fatos.

O conjunto mínimo para análise de identificação é nome, nome da mãe e pelo menos um documento (CPF, RG ou habilitação). Não é permitido confirmar o vínculo sem esse conjunto. A identificação pode ser revista e desfeita; devem ser preservados responsável, data, justificativa e fontes. Informações insuficientes não impedem o registro da participação.

Uma correspondência entre dados pode gerar sugestão para curadoria, não associação automática. Homônimos, inconsistências, diferenças de grafia ou documentos e múltiplos candidatos exigem exame técnico. A ausência de correspondência não prova que a pessoa ainda não existe. Documento precisa de tipo e contexto adequado à sua identificação; uma chave normalizada não equivale a prova absoluta.

## Requisitos para implementação

- Criar identidade de pessoa e vínculo opcional nas participações, sem substituir seus identificadores nem alterar silenciosamente os dados existentes.
- Manter a identificação confirmada separada das flags legadas `anonimo` e `identificado`; definir migração e significado dessas flags antes de alterar dados legados.
- Controlar acesso à identidade, documentos, sugestões e histórico caso a caso, sem revelar a existência de outros casos não autorizados.
- Registrar confirmações, recusas, conflitos, correções e desvinculações em auditoria; impedir fusões irreversíveis e preservar proveniência.
- Proteger documentos e demais dados restritos; não expor nomes nem identificação individual na projeção pública.
- Definir e testar concorrência, correções, permissão de pesquisa, critérios de comparação e tratamento de documentos antes da ativação.

## Implementação inicial

A migration `CreatePeopleIdentification` adiciona pessoas, identidade cifrada, vínculos de participação e eventos de confirmação/desfazimento. O serviço usa a biblioteca de cifragem do CodeIgniter, compara as três chaves apenas para sugerir correspondências e exige decisão humana, justificativa e fonte para confirmar. Conflitos de documento geram bloqueio e registro de consulta. As participações e suas flags antigas são preservadas.

O acesso ao fluxo inicial é restrito a curador com permissões de revisão, leitura restrita e consulta de ocorrências, independente do autor do caso. Consultas e decisões são auditadas. A tela deixa de funcionar quando o depurador está ativo, exceto no ambiente de testes, para não expor informações identificáveis na barra de depuração. O histórico apresenta apenas vínculos ativos em ocorrências para as quais o serviço autoriza o acesso.

O ambiente precisa de `encryption.key` estável e protegida no `.env`, cópia de segurança protegida da chave e das versões necessárias para eventual rotação; não regenerar ou substituir uma chave já usada. Sem a chave correta, os dados não poderão ser lidos. A migration e a chave devem ser preparadas antes do uso. A validação inicial verifica o formato básico de CPF/CNH e a UF para RG, não a autenticidade documental.

Limitações da primeira entrega: a busca exige o mesmo tipo e número de documento, além dos nomes; não correlaciona automaticamente CPF, RG e CNH diferentes da mesma pessoa. A comparação percorre as identidades protegidas, o que deve ser avaliado com volume real antes de ampliar o uso. Ainda não existe gestão completa de documentos adicionais, retificação da identidade cifrada, fila para recusa de sugestões ou ferramenta de fusão de pessoas. Havendo múltiplas correspondências, a confirmação é bloqueada. Não se deve concluir que registros sem correspondência sejam necessariamente pessoas diferentes.
