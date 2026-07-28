# Build report

Release candidate: `v0.1.0-beta.1`

Checks performed before packaging:

- PHP syntax validation for every package PHP file.
- PHP syntax validation for the migration stub.
- JSON validation for `composer.json` and `pint.json`.
- XML validation for `phpunit.xml.dist`.
- Internal namespace/import scan.
- Secret-pattern scan; no real Meta or OpenAI credentials are included.
- ZIP integrity validation.

Runtime dependency installation and the PHPUnit suite still need to run in GitHub Actions or a Laravel application because this build environment has no Composer network access.
