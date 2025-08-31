# Use official PHP image with Apache
FROM php:8.2-apache

# Enable Apache mod_rewrite (for .htaccess if needed)
RUN a2enmod rewrite

# Set working directory
WORKDIR /var/www/html

# Copy all project files
COPY . .

# Set permissions for storage files
RUN chmod 666 users.json || true
RUN touch error.log debug.txt && chmod 666 error.log debug.txt

# Expose port
EXPOSE 80
