FROM php:8.1-apache

# Instalar extensões PHP necessárias
RUN docker-php-ext-install mysqli pdo pdo_mysql

# Copiar arquivos do projeto PHP
COPY login-php/ /var/www/html/

# Configurar permissões
RUN chown -R www-data:www-data /var/www/html/

EXPOSE 80
