# 🚀 Sistema Financeiro Multi-Tenant - Laravel 11

## 📋 Visão Geral

Sistema de transações financeiras multi-tenant desenvolvido com **Laravel 11**, **PHP 8.3**, **PostgreSQL** e **Redis**. Implementa arquitetura robusta seguindo princípios SOLID, com autenticação via Sanctum e sistema de cache.

## 🎯 Funcionalidades Principais

### **CRUD de Transações**

1. **Criar Transação:**

    - Validação de CPF único por tenant
    - Upload de documentos (PDF, JPG, PNG)
    - Status padrão: "processing"

2. **Listar Transações:**

    - Paginação inteligente
    - Filtros por status
    - Busca por CPF ou valor
    - Ordenação por data

3. **Editar Transação:**

    - Apenas criador ou admin pode editar
    - Validação de permissões
    - Atualização de documentos

4. **Excluir Transação:**
    - Soft delete
    - Histórico preservado
    - Auditoria mantida

## 🔧 Tecnologias Utilizadas

-   **Backend:** Laravel 11 + PHP 8.3
-   **Banco:** PostgreSQL 15
-   **Cache:** Redis 7
-   **Autenticação:** Laravel Sanctum
-   **Multi-Tenant:** stancl/tenancy
-   **Containerização:** Docker + Docker Compose
-   **Testes:** PHPUnit
-   **Frontend:** HTML + CSS + JavaScript

## 🚀 Como Executar

### **1. Clonar e Configurar:**

```bash
git clone git@github.com:IAbrahanArley/desafio_financeiro.git
cd financas
```

### **2. Subir Containers:**

```bash
docker-compose up -d
```

### **3. Instalar Dependências:**

```bash
docker-compose exec app composer install
```

### **4. Configurar Banco:**

```bash
docker-compose exec app php artisan migrate
docker-compose exec app php artisan db:seed
```

### **5. Acessar:**

-   **Frontend:** http://localhost
-   **API:** http://localhost/api/v1

## 📊 Dados de Teste

### **Credenciais de Acesso:**

**Empresa A:**

-   Admin: `admin@empresa-a.com` / `123456`
-   Usuário: `user@empresa-a.com` / `123456`

**Empresa B:**

-   Admin: `admin@empresa-b.com` / `123456`
-   Usuário: `user@empresa-b.com` / `123456`
