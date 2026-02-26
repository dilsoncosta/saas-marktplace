# SellSense — E-commerce Intelligence SaaS

## Visão Geral
Sistema SaaS multitenant de inteligência para e-commerce e marketplaces, desenvolvido em PHP 8.2 com arquitetura MVC limpa e escalável.

## 🌐 URLs
- **Demo ao vivo**: https://3000-iy39xv9rym88tkvu0fy0u-de59bda9.sandbox.novita.ai
- **Login demo**: `demo@sellsense.com.br` / `demo123456`

## ✅ Funcionalidades Implementadas

### 🔐 Autenticação SaaS
- Cadastro de empresa (nome, CNPJ, email, senha, plano)
- Login seguro com hash `password_hash()` e sessões seguras
- Regeneração de session ID (prevenção de session fixation)
- CSRF Token em todos os formulários
- Recuperação de senha com token de 1 hora
- Controle de planos (Free, Basic, Pro)
- Middleware de autenticação em todas as rotas protegidas

### 📊 Dashboard — Visão de Vendas
- Faturamento HOJE, SEMANA, MÊS
- Comparativo com período anterior (% crescimento/queda)
- Total de pedidos e ticket médio
- Previsão de faturamento do mês (baseada no ritmo atual)
- Gráfico de linha: faturamento diário × quantidade de pedidos
- Filtros: 7, 30, 90 dias e período personalizado
- Breakdown por marketplace

### 📦 Análise de Produtos
- **Ranking de Produtos**: ordena por receita, quantidade ou margem
- **Curva ABC automática**: A (top 50% receita), B (50-80%), C (restante)
- **Produtos Parados**: filtro por 7, 30, 90, 180 dias; valor imobilizado

### 💰 Lucratividade
- Receita bruta, CMV, lucro bruto e margem por produto
- Alertas de margem negativa
- Identificação de produtos com margem baixa (<20%)

### 📦 Projeção de Estoque
- Média de vendas: 30d, 60d, 90d
- Dias restantes de estoque calculados automaticamente
- Classificação: 🔴 Crítico (<7 dias), 🟡 Atenção (7-15), 🟢 Saudável (+15)

## 🏗️ Arquitetura

### Stack
- **Backend**: PHP 8.2
- **Banco de Dados**: SQLite (pronto para migrar para MySQL)
- **Frontend**: HTML5 + CSS3 + Vanilla JS + Chart.js
- **Padrão**: MVC com PDO + Prepared Statements

### Estrutura Multitenant
- Banco único com `tenant_id` em todas as tabelas
- Middleware obrigatório validando tenant em TODAS as queries
- Isolamento completo de dados por empresa

### Estrutura de Pastas
```
/app
  /controllers     AuthController, DashboardController, ProductsController
                   ProfitabilityController, StockController
  /models          CompanyModel, OrderModel, ProductModel, BaseModel
  /middleware      AuthMiddleware (auth + CSRF + tenant)
  /services        DemoSeeder
  /helpers         Database, Router, functions

/public
  index.php        Entry point
  /assets/css      app.css (Design System completo)
  /assets/js       app.js, auth.js

/config            app.php, database.php
/routes            web.php
/database          schema.sql
/views             layouts, auth, dashboard, products, profitability, stock
```

## 🔒 Segurança
- PDO com Prepared Statements (100% protegido contra SQLi)
- CSRF Token em todos os formulários POST
- `password_hash()` com bcrypt (cost=12)
- Session ID regenerada no login
- Cookies: `httponly`, `samesite=Lax`
- Sanitização de todos os inputs com `htmlspecialchars`
- Tenant obrigatório em todas as queries

## 🗄️ Dados de Demonstração
- 15 produtos com SKUs, categorias, custos e preços reais
- 90 dias de histórico de pedidos (~940 pedidos)
- 4 marketplaces: Mercado Livre, Shopee, Amazon, Magalu
- Tendência crescente nos últimos 30 dias
- Volume maior nos fins de semana (realista)

## 🚀 Preparado para Escalar
- Base estrutural para APIs: Mercado Livre, Shopee, Amazon, Bling, Olist
- Campo `marketplace` padronizado em todas as tabelas
- `product_costs` para histórico de custos
- `stock_movements` para rastreabilidade
- Service layer para jobs e webhooks futuros

## 📈 Próximos Passos
1. Integração com API do Mercado Livre
2. Sistema de alertas automáticos por email
3. Módulo de ADS Intelligence (ROI por canal)
4. Dashboard de importação/exportação CSV
5. Modo multi-usuário por empresa (roles: admin, manager, viewer)
6. Relatórios exportáveis em PDF/Excel

## 🖥️ Como Rodar Localmente
```bash
# Requisitos: PHP 8.2, PDO SQLite
cd webapp
php8.2 -S localhost:3000 -t public/
# Acesse http://localhost:3000
```

## Planos
| Plano | Produtos | Pedidos/mês | Preço |
|-------|----------|-------------|-------|
| Free  | 50       | 200         | R$ 0  |
| Basic | 500      | 5.000       | R$ 97 |
| Pro   | Ilimitado| Ilimitado   | R$ 297|

---
**Versão**: 1.0.0 | **Stack**: PHP 8.2 + SQLite + Vanilla JS | **Arquitetura**: MVC Multitenant
