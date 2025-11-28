# 🔗 Integração Login PHP + K.A.R.E.N (Python)

Este projeto integra um sistema de login em PHP com o assistente virtual K.A.R.E.N desenvolvido em Python usando Docker.

## 📋 Pré-requisitos

- Docker instalado
- Docker Compose instalado
- Chave da API Grok (obtenha em https://console.grok.ai/)

## 🚀 Como executar

### 1. Configurar a chave da API

Edite o arquivo `.env` e adicione sua chave da API Grok:

```bash
GROK_API_KEY=sua_chave_aqui
```

### 2. Executar a integração

```bash
# Opção 1: Usar o script automatizado (Linux/Mac)
./run_integrated.sh

# Opção 2: Executar manualmente
docker-compose up --build -d
```

### 3. Acessar o sistema

- **Login**: http://localhost:8080
- **K.A.R.E.N** (após login): Acessível via iframe no sistema de login

## 📁 Estrutura do projeto

```
.
├── Dockerfile.php          # Container PHP + Apache
├── Dockerfile.python       # Container Python + Gradio
├── docker-compose.yml      # Orquestração dos serviços
├── init.sql               # Script de inicialização do banco
├── .env                   # Variáveis de ambiente
├── run_integrated.sh      # Script de execução automatizada
├── login-php/             # Sistema de login PHP
│   ├── index.html
│   ├── login.php
│   ├── karen.php          # Página que integra com Python
│   ├── conexao.php
│   └── ...
└── TCC-sem-login-main/
    └── project/           # Projeto Python K.A.R.E.N
        ├── app.py
        ├── requirements.txt
        └── ...
```

## 🔧 Serviços

### MySQL Database
- **Porta**: 3306
- **Banco**: karen
- **Usuário**: user / password
- **Root**: root / root

### PHP Login System
- **Porta**: 8080
- **Tecnologias**: PHP 8.1, Apache, MySQLi

### Python K.A.R.E.N App
- **Porta**: 7860
- **Tecnologias**: Python 3.9, Gradio, Grok API

## 📝 Usuário de teste

- **Usuário**: admin
- **Senha**: 123456

## 🛠️ Comandos úteis

```bash
# Ver logs
docker-compose logs -f

# Parar serviços
docker-compose down

# Reconstruir e reiniciar
docker-compose up --build -d

# Acessar container MySQL
docker-compose exec mysql-db mysql -u user -p karen
```

## 🔍 Solução de problemas

### Erro de conexão com banco
- Verifique se o container MySQL está rodando: `docker-compose ps`
- Aguarde alguns segundos após iniciar os containers

### Erro na API Grok
- Verifique se a chave da API está correta no `.env`
- Certifique-se de que a chave tem permissões para usar a API

### Porta ocupada
- Altere as portas no `docker-compose.yml` se necessário

## 📞 Suporte

Para dúvidas ou problemas, verifique os logs dos containers:

```bash
docker-compose logs php-login
docker-compose logs python-app
docker-compose logs mysql-db
