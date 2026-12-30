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

Esses requisitos descrevem trabalho futuro. A estrutura atual de vítimas e agentes é por ocorrência e ainda não reconhece uma identidade compartilhada.
