# WordPress layout parity

Captures how real WordPress renders our layout snippets, so `packages/core`'s `LayoutSupport` can be tested
against it (`packages/core/tests/Fixtures/wordpress-parity/`). Throwaway: WordPress and its database live only in
Docker volumes here and are never part of Blockberg.

Re-run when the pinned `@wordpress/*` packages change, then run `make test` and review the fixture diff:

```
cd tools/wp-parity
mkdir -p wp && chmod 777 wp
docker compose -p bbparity up -d db
docker compose -p bbparity run --rm cli sh -c '
  php -d memory_limit=1G /usr/local/bin/wp core download --quiet &&
  wp config create --dbname=wp --dbuser=root --dbpass=root --dbhost=db --skip-check --quiet &&
  wp core install --url=http://localhost --title=t --admin_user=a --admin_password=a \
    --admin_email=a@example.com --skip-email --quiet'
docker compose -p bbparity run --rm -v "$PWD/render.php:/render.php:ro" cli wp eval-file /render.php
docker compose -p bbparity down --volumes && rm -rf wp
```

The snippets are our own markup (`snippets.php`); add a case there when `LayoutSupport` learns something new.
