FROM node:22-alpine AS frontend-build
WORKDIR /app/frontend
COPY frontend/package*.json ./
RUN npm ci
COPY frontend/ ./
RUN npm run build

FROM php:8.3-apache
RUN a2enmod rewrite
COPY --from=frontend-build /app/frontend/dist/ /var/www/html/
COPY backend/index.php /var/www/html/backend/index.php
COPY .htaccess /var/www/html/.htaccess
RUN mkdir -p /var/lib/keyhub && chown -R root:root /var/www/html && chown -R www-data:www-data /var/lib/keyhub
ENV DB_PATH=/var/lib/keyhub/marketplace.sqlite
ENV PORT=10000
EXPOSE 10000
CMD ["/bin/sh", "-c", "sed -i \"s/Listen 80/Listen ${PORT}/\" /etc/apache2/ports.conf && sed -i \"s/:80/:${PORT}/g\" /etc/apache2/sites-available/000-default.conf && exec apache2-foreground"]
