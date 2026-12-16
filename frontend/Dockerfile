FROM yiisoftware/yii2-php:8.5-apache

# Change document root for Apache
RUN sed -i -e 's|/app/web|/app/frontend/web|g' /etc/apache2/sites-available/000-default.conf

# Письма из mail() и mailer идут в Mailpit (сервис mailpit в docker-compose, http://localhost:8030), наружу не уходят
COPY --from=axllent/mailpit:v1.21 /mailpit /usr/local/bin/mailpit
RUN echo 'sendmail_path="/usr/local/bin/mailpit sendmail -S mailpit:1025"' > /usr/local/etc/php/conf.d/zz-mailpit.ini
