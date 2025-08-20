<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

-   [Simple, fast routing engine](https://laravel.com/docs/routing).
-   [Powerful dependency injection container](https://laravel.com/docs/container).
-   Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
-   Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
-   Database agnostic [schema migrations](https://laravel.com/docs/migrations).
-   [Robust background job processing](https://laravel.com/docs/queues).
-   [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

You may also try the [Laravel Bootcamp](https://bootcamp.laravel.com), where you will be guided through building a modern Laravel application from scratch.

If you don't feel like reading, [Laracasts](https://laracasts.com) can help. Laracasts contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

## Laravel Sponsors

We would like to extend our thanks to the following sponsors for funding Laravel development. If you are interested in becoming a sponsor, please visit the [Laravel Partners program](https://partners.laravel.com).

### Premium Partners

-   **[Vehikl](https://vehikl.com)**
-   **[Tighten Co.](https://tighten.co)**
-   **[Kirschbaum Development Group](https://kirschbaumdevelopment.com)**
-   **[64 Robots](https://64robots.com)**
-   **[Curotec](https://www.curotec.com/services/technologies/laravel)**
-   **[DevSquad](https://devsquad.com/hire-laravel-developers)**
-   **[Redberry](https://redberry.international/laravel-development)**
-   **[Active Logic](https://activelogic.com)**

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

# Sistema de Transações Financeiras Multi-Tenant

Sistema backend em Laravel 11 com arquitetura multi-tenant para gerenciamento de transações financeiras.

## 🚀 **Configuração Inicial**

### 1. **Instalar dependências e executar migrations:**

```bash
docker-compose exec app composer install
docker-compose exec app php artisan migrate:fresh --seed
```

### 2. **Verificar se o sistema está rodando:**

```bash
docker-compose ps
```

## 🔐 **Autenticação e Usuários de Teste**

### **Credenciais disponíveis:**

#### **Empresa A (tenant-001):**

-   **Admin:** `admin@empresa-a.com` / `123456`
-   **Usuário:** `user@empresa-a.com` / `123456`

#### **Empresa B (tenant-002):**

-   **Admin:** `admin@empresa-b.com` / `123456`
-   **Usuário:** `user@empresa-b.com` / `123456`

## 📡 **Endpoints da API**

### **Base URL:** `http://localhost:8080/api/v1`

---

## 🔑 **Autenticação**

### **1. Login**

```http
POST /api/v1/login
Content-Type: application/json

{
  "email": "admin@empresa-a.com",
  "password": "123456"
}
```

**Resposta:**

```json
{
    "success": true,
    "message": "Login realizado com sucesso",
    "data": {
        "user": {
            "id": 1,
            "name": "Admin Empresa A",
            "email": "admin@empresa-a.com",
            "role": "admin",
            "tenant": {
                "id": "tenant-001",
                "name": "Empresa A"
            }
        },
        "token": "1|abc123...",
        "token_type": "Bearer"
    }
}
```

### **2. Logout**

```http
POST /api/v1/logout
Authorization: Bearer {token}
```

### **3. Meus Dados**

```http
GET /api/v1/me
Authorization: Bearer {token}
```

### **4. Renovar Token**

```http
POST /api/v1/refresh
Authorization: Bearer {token}
```

---

## 🏢 **Tenants**

### **1. Listar Tenants**

```http
GET /api/v1/tenants
```

### **2. Buscar Tenant por ID**

```http
GET /api/v1/tenants/{id}
```

---

## 💰 **Transações**

### **1. Listar Transações**

```http
GET /api/v1/transactions
Authorization: Bearer {token}

# Filtros opcionais:
?status=processing&search=12345678901&per_page=10
```

### **2. Criar Transação**

```http
POST /api/v1/transactions
Authorization: Bearer {token}
Content-Type: multipart/form-data

{
  "amount": "150.50",
  "cpf": "123.456.789-01",
  "notes": "Pagamento de serviço",
  "document": [arquivo PDF/IMG opcional]
}
```

### **3. Visualizar Transação**

```http
GET /api/v1/transactions/{id}
Authorization: Bearer {token}
```

### **4. Atualizar Transação**

```http
PUT /api/v1/transactions/{id}
Authorization: Bearer {token}
Content-Type: application/json

{
  "amount": "200.00",
  "notes": "Valor atualizado"
}
```

### **5. Excluir Transação (Soft Delete)**

```http
DELETE /api/v1/transactions/{id}
Authorization: Bearer {token}
```

### **6. Aprovar Transação (Apenas Admin)**

```http
PATCH /api/v1/transactions/{id}/approve
Authorization: Bearer {token}
```

### **7. Negar Transação (Apenas Admin)**

```http
PATCH /api/v1/transactions/{id}/deny
Authorization: Bearer {token}
```

---

## 🧪 **Testando no Insomnia**

### **1. Configurar Environment:**

-   **Base URL:** `http://localhost:8080/api/v1`
-   **Token:** Criar variável para armazenar o token de autenticação

### **2. Fluxo de Teste:**

#### **Passo 1: Login**

1. Criar request `POST /login`
2. Body JSON com email e senha
3. Salvar o token da resposta na variável `Token`

#### **Passo 2: Testar Endpoints Protegidos**

1. Adicionar header: `Authorization: Bearer {{Token}}`
2. Testar `/me`, `/transactions`, etc.

#### **Passo 3: Testar Multi-Tenant**

1. Fazer login com usuário da Empresa A
2. Criar transações
3. Fazer login com usuário da Empresa B
4. Verificar que não vê transações da Empresa A

### **3. Headers Importantes:**

```
Content-Type: application/json
Authorization: Bearer {token}
```

### **4. Validações a Testar:**

-   **CPF:** Formato 000.000.000-00
-   **Amount:** Maior que zero
-   **Document:** PDF, JPG, PNG, máximo 5MB
-   **Permissions:** Usuário só pode modificar suas próprias transações
-   **Admin:** Pode aprovar/negar qualquer transação do tenant

---

## 🏗️ **Arquitetura**

### **SOLID Principles:**

-   **S:** Single Responsibility - Cada classe tem uma responsabilidade
-   **O:** Open/Closed - Extensível sem modificação
-   **L:** Liskov Substitution - Interfaces bem definidas
-   **I:** Interface Segregation - Interfaces específicas
-   **D:** Dependency Inversion - Dependências injetadas

### **Camadas:**

-   **Controllers:** Apenas orquestração
-   **Services:** Lógica de negócio
-   **Requests:** Validação de entrada
-   **Models:** Relacionamentos e scopes
-   **Exceptions:** Tratamento de erros customizado

---

## 🐛 **Debug e Logs**

### **Verificar logs:**

```bash
docker-compose exec app tail -f storage/logs/laravel.log
```

### **Acessar Tinker:**

```bash
docker-compose exec app php artisan tinker
```

### **Verificar banco:**

```bash
docker-compose exec app php artisan migrate:status
```

---

## 📝 **Notas Importantes**

1. **Multi-Tenant:** Cada tenant tem dados isolados
2. **Soft Delete:** Transações excluídas não são removidas fisicamente
3. **Upload:** Documentos salvos em `storage/app/tenants/{tenant_id}/documents/`
4. **Cache:** Redis configurado para cache, sessões e filas
5. **Validações:** CPF único por tenant, amount > 0, status enum

---

## 🚀 **Próximos Passos**

1. ✅ **Models e Relacionamentos** - Concluído
2. ✅ **Controllers e Services** - Concluído
3. ✅ **Form Requests e Validações** - Concluído
4. ✅ **Rotas da API** - Concluído
5. ✅ **Autenticação Sanctum** - Concluído
6. ✅ **Seeders** - Concluído
7. 🔄 **Testes no Insomnia** - Em andamento
8. 📋 **Frontend (opcional)** - Para o final

---

**🎯 Sistema pronto para testes! Use as credenciais acima no Insomnia para validar todas as funcionalidades.**
