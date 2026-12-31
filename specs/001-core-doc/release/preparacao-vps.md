# Preparação da VPS — OVPDH

Esta preparação destina-se inicialmente a um ambiente de homologação protegido em `ovpdh.2gotas.com.br`. A aplicação ainda está em desenvolvimento; a publicação aberta e o uso de dados reais dependem dos testes e correções de segurança pendentes.

## Diagnóstico inicial na VPS

No terminal remoto do VS Code, execute os comandos abaixo. Eles não instalam pacotes nem alteram o servidor. Não envie credenciais, conteúdo de `.env` ou arquivos de configuração completos.

```bash
cat /etc/os-release
whoami
id
command -v php
php -v
php -m | grep -Ei 'pgsql|pdo_pgsql|intl|mbstring|curl|xml|json'
command -v composer && composer --version
command -v psql && psql --version
pg_lsclusters 2>/dev/null || true
sudo -n true && echo 'sudo sem senha disponível' || echo 'sudo requer senha ou não está disponível'
getent ahostsv4 ovpdh.2gotas.com.br
```

Informe também a versão PHP selecionada para o site no CloudPanel e se já existe PostgreSQL com dados na VPS. O PHP usado pelo terminal pode ser diferente do PHP-FPM do site; ambos precisam da extensão PostgreSQL.

## CloudPanel

Crie um site PHP `Generic` para `ovpdh.2gotas.com.br`, selecione uma versão PHP compatível com o `composer.lock` e configure a raiz pública como a pasta `public` do projeto. Use o diretório exato informado pelo painel; o projeto completo deve ficar fora da raiz web, com somente `public` acessível pelo navegador.

Em Security, habilite Basic Authentication para a homologação. Em SSL/TLS, instale um certificado válido depois que o DNS apontar para a VPS. O CloudPanel usa NGINX: `public/.htaccess` é específico do Apache e não configura os redirecionamentos do NGINX. Confira o vhost gerado e ajuste o front controller preservando os blocos PHP-FPM e SSL existentes.

## PostgreSQL e PostGIS

O projeto requer PostgreSQL com PostGIS. O gerenciador de bancos padrão do CloudPanel oferece MySQL/MariaDB; PostgreSQL deve ser instalado e administrado separadamente ou contratado como serviço externo. A escolha dos pacotes depende da distribuição e da versão efetivamente instalada: confirme o diagnóstico antes de instalar ou modificar o servidor.

Mantenha o PostgreSQL acessível somente localmente quando aplicação e banco estiverem na mesma VPS; não exponha a porta 5432 à internet. Crie uma conta específica e um banco vazio de homologação, com senha nova, sem reutilizar segredos locais. Habilitar `postgis` pode exigir privilégios administrativos. Configure backups próprios do PostgreSQL e teste a restauração; não presuma que o backup MySQL do CloudPanel o cobre.

## Aplicação

O arquivo `.env` deve ficar na raiz do projeto, fora de `public`, com leitura limitada ao usuário do site. Exemplo de formato, a preencher apenas na VPS:

```ini
CI_ENVIRONMENT = production
app.baseURL = 'https://ovpdh.2gotas.com.br/'
app.indexPage = ''
database.default.hostname = 127.0.0.1
database.default.database = ovpdh_homologacao
database.default.username = ovpdh_app
database.default.password = 'SENHA_NOVA_APENAS_NA_VPS'
database.default.DBDriver = Postgre
database.default.port = 5432
database.default.charset = UTF8
database.default.schema = public
```

Não publique `phpinfo.txt`, `.env`, backups ou o diretório do projeto acima de `public`. Não copie o `.env` local, que pode conter configurações de desenvolvimento.

## Estado da entrega

- Há alterações locais ainda não versionadas: um `git clone` da branch remota não contém necessariamente o trabalho atual.
- As tabelas e o fluxo de publicação ainda estão em construção. As telas legadas de vítimas e agentes foram desativadas enquanto se implementa a autorização por ocorrência.
- HTTPS e cookies seguros são ativados pelo código quando o ambiente é `production`.
  O `.env` prevalece: não definir `app.forceGlobalSecureRequests` nem `cookie.secure`
  como `false`. Antes de liberar, conferir que HTTP redireciona para HTTPS, que o
  login não entra em laço e que o cookie de sessão tem `Secure`.
- A proteção CSRF está ativa em todas as requisições de escrita; a autocuradoria e a publicação precisam dos fluxos de auditoria e privacidade completos antes de dados reais.
- Antes de executar migrations, confirme o banco e o ambiente de destino, faça backup e valide a sequência completa em homologação. Não execute `migrate:refresh`, `db:wipe` nem importe o legado na VPS de produção.
- Arquivos anexados a fontes ficam em `writable/evidencias_fontes`, fora da pasta pública. O backup PostgreSQL não contém esses arquivos: o plano de backup e restauração precisa preservar tanto o banco quanto esse diretório, de forma protegida e consistente.
- Defina estratégia de publicação do código, backup, rollback e autenticação inicial sem expor senhas no histórico de comandos. A aplicação deve permanecer protegida até a verificação de segurança.

## Atualização de homologação da ficha

O pacote da ficha acrescenta as migrations 018 a 022, incluindo fontes, relações entre participantes e preparação do resumo público. Os anexos permanecem em `writable/evidencias_fontes`. A aprovação e a publicação de casos permanecem bloqueadas; não confundir a preparação do resumo com uma versão aprovada ou publicada.

O versionamento imutável do caso, o fluxo completo de envio e revisão, a classificação completa de privacidade e a projeção pública segura ainda precisam ser implementados. O backlog em `tasks.md` também contém outras fases em aberto, como indicadores e importação do legado. Este pacote destina-se a testes de homologação, não é uma conclusão da Etapa 1.

Antes de atualizar, confira a branch e as alterações locais do servidor com `git branch --show-current` e `git status --short`. Se houver alterações locais, preserve-as e examine-as antes de prosseguir. Confirme o banco configurado sem expor credenciais e gere um backup PostgreSQL legível; preserve também os anexos separadamente. Na branch `codex/homologacao`, use `git pull --ff-only origin codex/homologacao` e, somente após sucesso, execute `sudo -u ovpdh -H php8.4 spark migrate:status`, `sudo -u ovpdh -H php8.4 spark migrate --all` e novamente `migrate:status`. Não use comandos de limpeza do banco.
