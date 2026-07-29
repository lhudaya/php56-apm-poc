FROM php:5.6-apache

COPY src/ /var/www/src/
COPY public/ /var/www/html/

ENV ZIPKIN_ENDPOINT=http://jaeger:9411
