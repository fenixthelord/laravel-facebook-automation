# Publishing v0.2.0-beta.1

Repository: `fenixthelord/laravel-facebook-automation`

## Release gate

Do not tag until the release-candidate branch has completed the CI matrix successfully and `BUILD_REPORT.md` reflects the final result.

Required checks:

```bash
composer validate --strict
composer install --prefer-dist --no-interaction
vendor/bin/pint --test
vendor/bin/phpunit
```

The GitHub Actions matrix validates PHP 8.3/8.4 with Laravel 12/13.

## Security gate

Before tagging:

- confirm no `.env`, token, app secret, OpenAI key, Slack webhook, or archive artifact is tracked;
- rotate any credential that was ever exposed in a screenshot, log, issue, or commit;
- keep webhook signature validation enabled unless the host application provides an equivalent trusted boundary.

## Tag

After the release gate is green:

```bash
git tag -a v0.2.0-beta.1 -m "v0.2.0-beta.1"
git push origin v0.2.0-beta.1
```

Do not add a `version` field to `composer.json`; Packagist derives versions from Git tags.

## Packagist

Package name:

```text
fenixthelord/laravel-facebook-automation
```

Install the beta with:

```bash
composer require fenixthelord/laravel-facebook-automation:^0.2@beta
```
