# Ideias para specs futuras

**Estado:** registradas, não aprovadas para implementação. Não fazem parte da spec `001-core-doc`.

**Registrado em:** 30 de dezembro de 2026

**Origem:** versão histórica do sistema, commit `5b5bd5e` de `origin/master` (ver `origin-master-historico.md`). O código de lá é apenas referência: usa MySQL e não deve ser copiado.

Quando uma ideia for priorizada, criar uma spec própria com `/speckit-specify`. A triagem de PDFs pode merecer uma spec separada das demais.

## Ações de Segurança

Registrar uma operação ou ação (estatal, paraestatal, de milícia, comunitária ou indefinida) e ligá-la a várias ocorrências.

- Dados: nome, período e precisão temporal, motivação declarada, motivação inferida pela pesquisa, descrição, situação e visibilidade.
- Vínculo com a ocorrência: momento (antes, durante ou depois), justificativa, responsável e data.
- Referência: `app/Models/AcaoSegurancaModel.php` e `app/Controllers/AcoesSeguranca.php` em `5b5bd5e`.
- Em aberto: quem pode criar e vincular; se alguma parte pode ser pública; como distinguir motivação declarada de análise.

## Investigação

Acompanhar o andamento oficial do caso.

- Dados: situação da investigação, número do inquérito, delegacia responsável, denúncia do Ministério Público, fase processual, resultado e data da última atualização.
- Em aberto: um caso pode ter vários procedimentos; quais dados permitem reidentificação; qual fonte sustenta cada informação.

## Versões do fato

Guardar separadamente a versão oficial e a versão das testemunhas, sem misturá-las ao relato interno.

- Restritas por padrão; nunca copiadas automaticamente para o resumo público.
- Em aberto: vínculo de cada versão com fontes e depoimentos, já previstos na spec 001.

## Triagem de PDFs

Catalogar documentos do acervo, sugerir dados e criar um rascunho somente após revisão humana.

- Aproveitáveis como ideia: detecção de duplicados por SHA-256; extração de data, veículo e identificador a partir do nome do arquivo; situação do documento (pendente, em análise, importado ou descartado).
- Referência: `app/Services/PdfIndexerService.php` e `app/Services/PdfAnalysisService.php` em `5b5bd5e`.
- Restrição: a versão histórica podia enviar texto a um serviço externo de IA. Isso exige justificativa, avaliação de privacidade e aprovação prévia, conforme a constituição.
- Em aberto: onde estão os PDFs originais; direitos de uso; relação com a tabela de arquivos prevista na spec 001.
