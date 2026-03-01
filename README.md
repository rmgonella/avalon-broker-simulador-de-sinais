# AvalonBroker Signal System

Sistema Profissional de Sinais de Trade para a plataforma AvalonBroker.
Desenvolvido em PHP puro com arquitetura MVC, otimizado para hospedagem compartilhada Hostinger.

---

## Requisitos

- PHP 8.0 ou superior
- MySQL 5.7 ou superior (MySQL 8 recomendado)
- Extensões PHP: `pdo_mysql`, `json`, `openssl`, `mbstring`
- Apache com `mod_rewrite` habilitado (padrão na Hostinger)

---

## Instalação na Hostinger

### 1. Upload dos arquivos

Faça o upload de todos os arquivos para o diretório `public_html` do seu domínio na Hostinger.

**Estrutura esperada no servidor:**
```
public_html/
├── app/
├── config/
├── cron/
├── database/
├── storage/
├── views/
├── bootstrap.php
└── public/        ← Conteúdo desta pasta vai para public_html/
    ├── index.php
    ├── .htaccess
    ├── assets/
    └── install.php
```

> **Importante:** O conteúdo da pasta `public/` deve ficar na raiz do `public_html`.
> O restante das pastas (`app/`, `config/`, `views/`, etc.) deve ficar **fora** do `public_html` por segurança, ou em um subdiretório protegido.

### 2. Configurar banco de dados

Edite o arquivo `config/config.php` com suas credenciais MySQL:

```php
define('DB_HOST', 'localhost');
define('DB_NAME', 'seu_banco');
define('DB_USER', 'seu_usuario');
define('DB_PASS', 'sua_senha');
```

### 3. Instalar o banco de dados

Acesse no navegador:
```
https://seudominio.com/install.php
```

Siga os passos do instalador. Após concluir, **delete o arquivo `install.php`**.

Alternativamente, execute o SQL manualmente via phpMyAdmin:
- Importe o arquivo `database/schema.sql`

### 4. Configurar o Cron Job

No painel da Hostinger, vá em **Cron Jobs** e adicione:

```
* * * * * php /home/usuario/public_html/cron/run_engine.php >> /dev/null 2>&1
```

Substitua `/home/usuario/public_html` pelo caminho real do seu servidor.

### 5. Permissões de diretório

```bash
chmod 755 storage/
chmod 755 storage/logs/
chmod 755 storage/cache/
```

---

## Acesso ao Sistema

| URL | Descrição |
|-----|-----------|
| `/login` | Página de login |
| `/register` | Cadastro de usuário |
| `/dashboard` | Dashboard principal com gráfico |
| `/signals` | Sinais ao vivo (tabela) |
| `/history` | Histórico de sinais |
| `/stats` | Estatísticas de assertividade |
| `/admin` | Painel administrativo |
| `/admin/settings` | Configurações do motor |
| `/admin/signals` | Gerenciar sinais |
| `/admin/users` | Gerenciar usuários |
| `/admin/candles` | Gerenciar candles |

**Credenciais padrão:**
- E-mail: `admin@avalonbroker.com`
- Senha: `password`

> **Altere a senha imediatamente após o primeiro login!**

---

## API REST

| Método | Endpoint | Descrição |
|--------|----------|-----------|
| GET | `/api/signals` | Listar sinais |
| GET | `/api/live-signals` | Sinais em tempo real (polling) |
| GET | `/api/candles` | Listar candles |
| GET | `/api/chart-data` | Dados do gráfico com EMAs |
| GET | `/api/stats` | Estatísticas |
| GET | `/api/run-engine` | Executar motor de sinais |
| POST | `/api/candles` | Inserir candles |
| POST | `/api/signal-result` | Atualizar resultado de sinal |

**Autenticação da API:**
```
X-Api-Key: {APP_KEY definido em config.php}
```

### Ingestão via Avalon WebSocket (candle-generated)

O endpoint `POST /api/candles` também aceita o formato bruto capturado do websocket do trade room (mensagens `name = "candle-generated"`).

Exemplo:

```json
{
  "symbol": "USDZAR",
  "candles": [
    {
      "name": "candle-generated",
      "microserviceName": "quotes",
      "msg": {
        "open": 15.907185,
        "close": 15.906655,
        "min": 15.906655,
        "max": 15.907185,
        "from": 1772386230,
        "to": 1772386260,
        "size": 30,
        "volume": 0,
        "active_id": 1380
      }
    }
  ]
}
```

Ele é normalizado automaticamente para OHLC no banco (`max`→`high`, `min`→`low`, `to`→`timestamp`, `size`→`timeframe`).

Um exemplo pronto de “sniffer” (para rodar no Console do DevTools e encaminhar candles para a API) está em: `tools/avalon_ws_to_api_sniffer.js`.

---

## Motor de Sinais

### Indicadores calculados

| Indicador | Configuração |
|-----------|-------------|
| EMA 1 | Período 5 (padrão) |
| EMA 2 | Período 9 (padrão) |
| EMA 3 | Período 21 (padrão) |
| EMA 4 | Período 50 (padrão) |
| RSI | Período 14 (padrão) |

### Sistema de Score (0-100)

| Critério | Pontos |
|----------|--------|
| Tendência forte | +25 |
| EMA alinhada | +25 |
| RSI correto | +20 |
| Candle forte | +20 |
| Distância ideal S/R | +10 |

### Classificação de Força

| Score | Classificação |
|-------|--------------|
| 90-100 | SINAL MUITO FORTE |
| 70-89 | SINAL FORTE |
| 50-69 | SINAL MÉDIO |
| < 50 | Não gerado |

---

## Auto-Aprendizado

O sistema analisa o histórico de sinais WIN/LOSS e ajusta automaticamente os pesos dos padrões, priorizando configurações com maior taxa de acerto e reduzindo sinais de padrões com histórico negativo.

---

## Segurança

- Senhas com hash bcrypt (custo 12)
- Proteção CSRF em todos os formulários
- PDO com prepared statements (anti SQL Injection)
- Headers de segurança HTTP
- Sessões seguras com regeneração de ID
- Bloqueio de acesso a arquivos sensíveis via `.htaccess`

---

## Estrutura de Arquivos

```
avalonbroker/
├── app/
│   ├── Controllers/
│   │   ├── AuthController.php
│   │   ├── DashboardController.php
│   │   ├── AdminController.php
│   │   ├── ApiController.php
│   │   └── ErrorController.php
│   ├── Models/
│   │   ├── UserModel.php
│   │   ├── CandleModel.php
│   │   ├── SignalModel.php
│   │   └── SettingsModel.php
│   ├── Core/
│   │   ├── Autoloader.php
│   │   ├── Controller.php
│   │   ├── Database.php
│   │   ├── Model.php
│   │   └── Router.php
│   └── Services/
│       ├── IndicatorService.php
│       └── SignalEngine.php
├── config/
│   ├── config.php
│   └── routes.php
├── cron/
│   └── run_engine.php
├── database/
│   └── schema.sql
├── public/
│   ├── index.php
│   ├── .htaccess
│   ├── install.php
│   └── assets/
├── storage/
│   ├── logs/
│   └── cache/
├── views/
│   ├── auth/
│   ├── dashboard/
│   ├── admin/
│   └── layouts/
└── bootstrap.php
```

---

## Suporte

Para dúvidas e suporte, consulte a documentação da API ou entre em contato com o desenvolvedor.

**AvalonBroker Signal System v1.0.0**
