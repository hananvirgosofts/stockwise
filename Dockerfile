FROM dunglas/frankenphp:1-php8.4-alpine

WORKDIR /app

COPY . /app
COPY Caddyfile /etc/caddy/Caddyfile

RUN php /app/sql/build-sqlite.php

ENV DB_DRIVER=sqlite
ENV DB_PATH=/tmp/stockwise.sqlite
ENV PORT=80

EXPOSE 80

CMD ["frankenphp", "run", "--config", "/etc/caddy/Caddyfile"]
