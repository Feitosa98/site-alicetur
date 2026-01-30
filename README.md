# 🚌 Alicetur - Sistema de Gestão de Transportes

Sistema web completo para gestão de frota, turismo e fretamento, desenvolvido para a **Alicetur Transportes & Turismo**.

![Status](https://img.shields.io/badge/Status-Produção-green)
![PHP](https://img.shields.io/badge/PHP-8.2-blue)
![Database](https://img.shields.io/badge/MySQL-MariaDB-orange)

## 📋 Visão Geral do Sistema

O sistema é dividido em duas partes principais:
1.  **Portal Institucional (Site)**: Página pública moderna para apresentação da empresa, serviços e frota.
2.  **Painel Administrativo (ERP)**: Sistema restrito para gestão operacional e financeira.

### 🚀 Funcionalidades Principais

*   **Gestão de Frota**: Cadastro de veículos, controle de manutenções preventivas e corretivas.
*   **Gestão de Motoristas**: Controle de cadastro e escalas.
*   **Ordens de Serviço (OS)**: Emissão de OS para fretamentos e viagens, com geração de PDF.
*   **Financeiro**: Fluxo de caixa, contas a pagar/receber, emissão de recibos e relatórios.
*   **Backup & Restore**: Ferramenta integrada para backup do banco de dados e restauração rápida.
*   **Portal do Cliente**: Área (em breve) para clientes acompanharem contratos.

---

## 🛠️ Instalação e Configuração

### Pré-requisitos
*   **XAMPP** (Apache + MySQL/MariaDB) instalado no Windows.
*   **Git** (para versionamento).

### Passo a Passo

1.  **Clonar o Repositório**:
    ```bash
    cd c:/xampp/htdocs/site-elshadai/
    git clone https://github.com/Feitosa98/site-alicetur.git site-alice
    ```

2.  **Configurar Banco de Dados**:
    *   Acesse `http://localhost/phpmyadmin`
    *   Crie um banco chamado `alicetur_db`.
    *   Importe o arquivo `.sql` mais recente localizado na pasta `backups/` ou execute o script `setup_db.php` acessando:
        `http://localhost/site-elshadai/site-alice/setup_db.php`

3.  **Configuração de Conexão**:
    *   Verifique o arquivo `config/db_alice.php` se a senha do root está correta (padrão vazio no XAMPP).

4.  **Acessando o Sistema**:
    *   **Site**: `http://localhost/site-elshadai/site-alice/`
    *   **Painel**: `http://localhost/site-elshadai/site-alice/login.php`

---

## ☁️ Acesso Externo (Cloudflare Tunnel)

Este projeto está configurado para acesso remoto seguro via **Cloudflare Tunnel**, sem necessidade de abrir portas no roteador.

1.  **Comando de Inicialização** (Windows/PowerShell):
    ```powershell
    .\cloudflared.exe tunnel run --token [SEU_TOKEN_AQUI]
    ```
2.  **URL de Acesso**: https://alicetur.feitosasolucoes.com.br

---

## 💾 Backup e Segurança

O sistema possui um módulo de segurança robusto:

*   **Backup do Banco**: Acesse `Dashboard > Sistema > Realizar Backup`. Gera um arquivo `.sql` instantâneo.
*   **Restore**: Permite restaurar o sistema para um ponto anterior enviando o arquivo `.sql`.
*   **Código Fonte**: Versionado no GitHub. Para atualizar o backup do código:
    ```bash
    git add .
    git commit -m "Backup atualização"
    git push origin main
    ```

---

## 📂 Estrutura de Arquivos

*   `index.php`: Página incial (Landing Page).
*   `dashboard.php`: Painel de controle principal.
*   `ordens_servico.php`: Módulo de OS.
*   `financeiro.php`: Controle de caixa.
*   `frota.php` / `manutencoes.php`: Gestão de veículos.
*   `config/`: Arquivos de configuração de banco.
*   `backups/`: Armazenamento local dos dumps SQL.

---

**Desenvolvido por Feitosa Soluções** © 2026
