#!/bin/bash

echo " Configurando Sistema Financeiro Multi-Tenant..."

if ! docker info > /dev/null 2>&1; then
    echo " Docker não está rodando. Inicie o Docker e tente novamente."
    exit 1
fi

if ! command -v docker-compose &> /dev/null; then
    echo " docker-compose não está instalado. Instale o docker-compose."
    exit 1
fi

echo " Docker e docker-compose verificados"

if [ ! -f .env ]; then
    echo "📝 Criando arquivo .env..."
    cp env.example .env
    echo " Arquivo .env criado"
else
    echo " Arquivo .env já existe"
fi

echo " Parando containers existentes..."
docker-compose down

echo " Construindo e iniciando containers..."
docker-compose up -d --build

echo " Aguardando containers estarem prontos..."
sleep 10

if ! docker-compose ps app | grep -q "Up"; then
    echo " Container da aplicação não está rodando. Verificando logs..."
    docker-compose logs app
    exit 1
fi

echo " Containers iniciados com sucesso!"

echo " Instalando Laravel..."
docker-compose exec -T app composer install --no-interaction

if [ $? -ne 0 ]; then
    echo " Erro ao instalar dependências do Composer"
    exit 1
fi

echo " Dependências instaladas"

echo " Gerando chave da aplicação..."
docker-compose exec -T app php artisan key:generate --no-interaction

echo " Configurando permissões..."
docker-compose exec -T app chmod -R 775 storage bootstrap/cache
docker-compose exec -T app chown -R www-data:www-data storage bootstrap/cache

echo " Permissões configuradas"

