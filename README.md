![phpVMS](resources/images/readme_hero.png)

# phpVMS 8 - Build, Fly, Extend

![Build](https://github.com/phpvms/phpvms/actions/workflows/build.yml/badge.svg) ![License](https://poser.pugx.org/nabeel/phpvms/license)

phpVMS is a PHP application to run and simulate an airline. It lets users register, view flight schedules that you create, and file flight reports, built on the Laravel framework. The latest documentation, with installation instructions, is available on the [phpVMS documentation](https://docs.phpvms.net/docs/v8) site.

## Installation

A full distribution, with all the composer dependencies, is available at this [GitHub Releases](https://github.com/phpvms/phpvms/releases) link.

### Requirements

- PHP 8.4.1+, extensions:
  - bcmath
  - cURL
  - dom
  - fileinfo
  - intl
  - JSON
  - mbstring
  - openssl
  - pdo
  - simplexml
  - sodium
  - tokenizer
  - zip

- Database:
  - PostgreSQL 17+
  - MySQL 8.0+
  - MariaDB 10.3+
  - Redis 6.0+ (optional, recommended)

[View more details on requirements](https://docs.phpvms.net/docs/v8/getting-started/requirements)

## Production Deployment with Docker

The reference production stack is `compose.deploy.yml`. It runs the official phpvms image (built from the repo `Dockerfile.prod`, based on `serversideup/php:8.5-frankenphp`) with Laravel Octane worker mode enabled, plus a scheduler and a queue worker. Bring your own database and Redis, or uncomment the MariaDB and Redis services and their `database` and `redis` entries under `volumes:` at the bottom of the file. No separate web-server sidecar is needed — FrankenPHP serves HTTP/HTTPS directly.

```shellscript
docker compose -f compose.deploy.yml up -d
```

### Octane worker mode

The image itself ships with serversideup's default classic FrankenPHP entry point (one PHP worker per request). `compose.deploy.yml` opts into Laravel Octane worker mode via a `command:` override on the `app` service — the [pattern documented upstream](https://serversideup.net/open-source/docker-php/docs/framework-guides/laravel/octane).

To fall back to classic FrankenPHP + PHP-worker mode (matches the prior PHP-FPM request semantics — slower per request but bulletproof if a worker-mode bug hits), delete the `command:` line from the `app` service and recreate the container:

```yaml
services:
  app:
    # command: [...octane:start...]   # remove this line
```

Addon authors: under Octane the framework stays booted across requests, so avoid per-request data in singleton-bound services, `static` array accumulators, and `boot()`-time toggles without a matching per-request reset. See `app/Http/Middleware/DisableActivityLoggingByDefault.php` for the pattern used to keep activity logging request-scoped.

## Development Environment

The development environment uses mise. You can read about mise and install it from [here](https://mise.jdx.dev/). If you want mise to handle installing the correct PHP version, you can run:

```shellscript
mise install
```

If you install the `mise` shell script integration, the correct PHP version will automatically be selected for you.

A full development environment can be brought up using Docker and [Laravel Sail](https://laravel.com/docs/sail), without having to install composer/npm locally

```shellscript
docker run --rm \
    -u "$(id -u):$(id -g)" \
    -v "$(pwd):/var/www/html" \
    -w /var/www/html \
    laravelsail/php84-composer:latest \
    composer install --ignore-platform-reqs

# Then you can start sail
./vendor/bin/sail up
```

Then go to `http://localhost`.

Instead of repeatedly typing vendor/bin/sail to execute Sail commands, you may wish to configure a shell alias that allows you to execute Sail's commands more easily:

```shellscript
alias sail='[ -f sail ] && sh sail || sh vendor/bin/sail'
```

Then you can execute php, artisan, composer, npm, etc. commands using the sail prefix:

```shellscript
# PHP commands within Laravel Sail...
sail php --version

# Artisan commands within Laravel Sail...
sail artisan about

# Composer commands within Laravel Sail...
sail composer install

# pnpm commands within Laravel Sail...
sail pnpm run dev
```

To interact with databases (PostgreSQL, Redis...), please refer to the Laravel Sail documentation

### Building JS/CSS assets

pnpm is required, run:

```shellscript
pnpm install
pnpm run build
php artisan filament:assets
```

This will build all the assets with Vite, then publish the admin panel's components to `public/`.

### Laravel Boost

If you want to use AI agents for your development workflow, please ensure you install [Laravel Boost](https://laravel.com/ai/boost) by running the following command:

```shellscript
php artisan boost:install
```

## Building Addons

Start from the [phpVMS Addon Kit](https://github.com/phpvms/addon-kit), a template repository. Run `php configure.php` to set up your addon, `composer test` to test it, and `composer build` to build a release ZIP. Install its AI skills with:

```shellscript
npx skills add phpvms/addon-kit
```

---

## Contributors

Thank you to everyone who've contributed to phpVMS!

<a href="https://github.com/phpvms/phpvms/graphs/contributors">
  <img src="https://contrib.rocks/image?repo=phpvms/phpvms" />
</a>

Made with [contrib.rocks](https://contrib.rocks).
