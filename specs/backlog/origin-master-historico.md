# `origin/master` é uma versão histórica

**Decisão registrada em:** 30 de dezembro de 2026

`origin/master` (`49d0679`) é a versão histórica do sistema, de maio de 2026, em MySQL e sem ancestral comum com o código atual.

- **Não juntar** (merge, rebase ou cherry-pick) com os branches atuais.
- **Não sobrescrever** e **não apagar**.
- Serve somente para consulta. Ideias aproveitáveis estão em `ideias-futuras.md`.

O script `install.sh` daquele branch não deve ser usado: ele instala a versão histórica e executa migrations sem backup.

| Commit | Conteúdo |
| --- | --- |
| `5b5bd5e` | Sistema histórico completo |
| `7666f91` | Modelo de configuração de produção para MySQL |
| `49d0679` | Script de instalação |

Este arquivo apenas orienta. A proteção efetiva do branch deve ser configurada no GitHub.
