# Status de continuidade — 5 de outubro de 2026

## Decisão tomada

A coleta da T011 terminou com uma resposta. A coordenação decidiu continuar porque P001 representa a pessoa de maior influência nas decisões do sistema.

O resultado é aceito como **validação de autoridade do projeto**, não como pesquisa representativa de usuários. A baseline de interface está aprovada com ajustes e a T011 foi concluída.

## Estado do backlog

- versão: 0.4.0;
- total: 190 tarefas;
- concluídas: 14;
- Checkpoint 0: concluído;
- próxima sequência: T015–T019.

## Ajustes obrigatórios herdados da validação

- linguagem orientada à tarefa e glossário contextual;
- contexto do caso visível durante o preenchimento;
- relações entre violações, vítimas, agentes e fontes verificáveis;
- alertas de fonte ausente e duplicidade;
- busca e filtro em listas longas;
- conferência geral antes do envio;
- bloqueios explícitos de publicação para dados pessoais, precisão territorial, direitos documentais, prévia e sustentação por fonte.

## Ressalva

Uma nova rodada de usabilidade deve ocorrer quando a ficha funcional estiver disponível e antes da publicação da Etapa 1. Ela verificará compreensão e eficiência, sem reabrir decisões institucionais salvo risco de privacidade ou impedimento operacional.

## Próxima ação

T012–T014 concluídas: dicionário físico, contratos dos Services e checklist bloqueador de privacidade/publicação estão versionados. A máquina de estados, a separação de responsabilidades e as condições de publicação estão fechadas para implementação.

### Retomada de 25 de novembro — T015–T019 concluídas

O banco isolado `ovpdh_test` foi criado localmente para os testes automatizados e recebeu a extensão PostGIS.

- PostgreSQL 18 está ativo em `127.0.0.1:5432`;
- PHP possui `pgsql` e `pdo_pgsql`;
- as credenciais permanecem apenas no `.env` ignorado pelo Git;
- `PostgresHealthTest` confirmou PostgreSQL, schema `public`, PostGIS e SRID 4326;
- a suíte unitária atual também passou.

Próxima sequência: concluir os testes de autorização T026–T027 e finalizar a fundação visual T030 e T038–T039.

## Gancho de retomada

> Retome a partir das tarefas remanescentes da Fase 1. O PostgreSQL/PostGIS de testes já está disponível em `ovpdh_test`.

