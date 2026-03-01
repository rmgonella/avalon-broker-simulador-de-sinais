# Guia de Instalação Rápida - Hostinger

## Opção A: Upload via Gerenciador de Arquivos (Recomendado)

### Estrutura no servidor Hostinger:

```
/home/usuario/
├── public_html/          ← Pasta pública do domínio
│   ├── index.php         ← Copiar de public/index.php
│   ├── .htaccess         ← Copiar de public/.htaccess
│   ├── install.php       ← Copiar de public/install.php
│   └── assets/           ← Copiar de public/assets/
│
└── avalonbroker/         ← Pasta FORA do public_html (mais seguro)
    ├── app/
    ├── config/
    ├── cron/
    ├── database/
    ├── storage/
    ├── views/
    └── bootstrap.php
```

### Passo a passo:

1. **Crie a pasta** `avalonbroker` na raiz do seu usuário (fora de `public_html`)

2. **Faça upload** de todas as pastas (`app/`, `config/`, `cron/`, `database/`, `storage/`, `views/`) e do arquivo `bootstrap.php` para `/home/usuario/avalonbroker/`

3. **Faça upload** dos arquivos da pasta `public/` diretamente para `public_html/`

4. **Edite** `public_html/index.php` e ajuste o caminho:
   ```php
   define('APP_ROOT', '/home/usuario/avalonbroker');
   ```

5. **Edite** `avalonbroker/config/config.php` com suas credenciais MySQL

6. **Acesse** `https://seudominio.com/install.php` para instalar o banco

7. **Configure o Cron Job** no painel Hostinger:
   ```
   * * * * * /usr/local/bin/php /home/usuario/avalonbroker/cron/run_engine.php
   ```

---

## Opção B: Upload simplificado (tudo em public_html)

Se preferir colocar tudo dentro de `public_html`:

1. Faça upload de TODOS os arquivos para `public_html/`

2. O `.htaccess` raiz já redireciona para `public/`

3. **Atenção:** As pastas `app/`, `config/`, `views/` ficam acessíveis, mas o `.htaccess` bloqueia o acesso direto a elas.

---

## Configuração do Banco MySQL na Hostinger

1. Acesse o painel Hostinger → **Banco de Dados MySQL**
2. Crie um novo banco de dados
3. Crie um usuário e atribua ao banco
4. Anote: host (geralmente `localhost`), nome do banco, usuário e senha
5. Edite `config/config.php` com essas informações

---

## Cron Job na Hostinger

1. Acesse o painel Hostinger → **Cron Jobs**
2. Adicione um novo cron:
   - **Comando:** `/usr/local/bin/php /home/usuario/avalonbroker/cron/run_engine.php`
   - **Frequência:** A cada minuto (`* * * * *`)
3. Salve

> O motor de sinais será executado a cada minuto automaticamente.

---

## Credenciais Padrão

| Campo | Valor |
|-------|-------|
| E-mail | admin@avalonbroker.com |
| Senha | password |

**Altere a senha após o primeiro login!**
