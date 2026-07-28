# Publishing to GitHub and Packagist

## 1. Create the repository

Create a public repository named:

```text
laravel-facebook-automation
```

Recommended URL:

```text
https://github.com/fenixthelord/laravel-facebook-automation
```

## 2. Push this package

Extract the ZIP, open a terminal inside the extracted directory, then run:

```bash
git init
git branch -M main
git remote add origin https://github.com/fenixthelord/laravel-facebook-automation.git
git add .
git commit -m "Initial public beta"
git push -u origin main
```

## 3. Validate before tagging

```bash
composer validate --strict
composer install
composer check
```

Do not commit `.env`, Meta tokens, OpenAI keys, screenshots containing secrets, or a `vendor` directory.

## 4. Create the first release tag

The package is a beta. Use:

```bash
git tag -a v0.1.0-beta.1 -m "First public beta"
git push origin v0.1.0-beta.1
```

Do not put a `version` field in `composer.json`; Packagist reads versions from Git tags.

## 5. Submit to Packagist

1. Sign in to Packagist with GitHub.
2. Open **Submit**.
3. Paste the public GitHub repository URL.
4. Submit the package.

Package name:

```text
fenixthelord/laravel-facebook-automation
```

Users can then install it with:

```bash
composer require fenixthelord/laravel-facebook-automation:^0.1@beta
```

## 6. Automatic Packagist updates

When Packagist is connected to GitHub, it can configure the push hook automatically. A manual GitHub webhook can also use:

```text
Payload URL: https://packagist.org/api/github?username=YOUR_PACKAGIST_USERNAME
Content type: application/json
Event: push
Secret: your Packagist API token
```

## 7. Future releases

Use semantic versioning:

```text
v0.1.1-beta.1  bug-fix beta
v0.2.0-beta.1  new backward-compatible beta features
v1.0.0         stable public API
v1.0.1         stable bug fix
v1.1.0         stable backward-compatible features
v2.0.0         breaking changes
```
