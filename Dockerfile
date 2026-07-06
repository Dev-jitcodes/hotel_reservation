FROM php:8.2-apache

# Install PDO MySQL extension required for db connection
RUN docker-php-ext-install pdo pdo_mysql

# Configure Apache to listen on port 10000 instead of 80 (matching Render defaults)
RUN sed -i 's/80/10000/g' /etc/apache2/sites-available/000-default.conf /etc/apache2/ports.conf

# Enable rewrite module for modern URL patterns/routing
RUN a2enmod rewrite

# Set the working directory inside the container
WORKDIR /var/www/html

# Copy all application files to the container
COPY . .

# Set correct ownership for Apache
RUN chown -R www-data:www-data /var/www/html

# Expose port 10000
EXPOSE 10000

# Run Apache in foreground
CMD ["apache2-foreground"]
