# Larabikes

[Larabikes](https://larabikes.laravel.cloud) is a gallery of road, gravel, mountain and time trial bikes from the Laravel community.

## Local development

Use PHP 8.4 with GD, SQLite and the usual Laravel extensions, Composer, and Node.js 22.12 or newer. In a fresh checkout, run:

```sh
composer setup
php artisan serve
```

Open `http://localhost:8000` and register a rider. Optionally run `php artisan db:seed` for eight fictional bikes with AI-generated images. Run `npm run dev` while editing assets and `composer test` to run the suite.

## Integrations

The [developer guide](https://larabikes.laravel.cloud/developers) covers OAuth with PKCE, JSON API endpoints, read-only MCP tools and revocation. The website uses Laravel sessions. API and MCP clients need scoped Passport tokens.

Keep `.env` and signing keys out of Git. Production needs persistent `APP_KEY`, `PASSPORT_PRIVATE_KEY` and `PASSPORT_PUBLIC_KEY` secrets, a database and a public S3-compatible disk with `AWS_URL` set to its public origin. Uploaded images are re-encoded as WebP.
