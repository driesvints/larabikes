# Larabikes

[Larabikes](https://larabikes.driesvints.com) is a gallery of road, gravel, mountain and time trial bikes from the Laravel community.

## Local development

Use PHP 8.4 with GD, SQLite and the usual Laravel extensions, Composer, and Node.js 22.12 or newer. In a fresh checkout, run:

```sh
composer setup
php artisan serve
```

Open `http://localhost:8000` and register a rider. Run `npm run dev` while editing assets and `composer test` to run the suite.

## Integrations

The [developer guide](https://larabikes.driesvints.com/developers) covers personal API tokens, OAuth with PKCE, JSON endpoints, MCP tools and revocation. MCP is read-only unless you grant `mcp:write`. Riders can turn on authenticator-based two-factor login under Security.

Keep `.env` and signing keys out of Git. Production needs persistent `APP_KEY`, `PASSPORT_PRIVATE_KEY` and `PASSPORT_PUBLIC_KEY` secrets, a database and a public S3-compatible disk with `AWS_URL` set to its public origin. Uploaded images are re-encoded as WebP.
