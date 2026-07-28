# Changelog

All notable changes to this project will be documented in this file.

## [0.1.0-beta.3] - 2026-07-28

- Fixed the final Laravel Pint style violations in the link-comment job and content policy.
- Replaced ambiguous unary negations with explicit boolean comparisons without changing behaviour.

## [Unreleased]

## [0.1.0-beta.2] - 2026-07-28

- Fixed all Laravel Pint issues reported by the CI style job.
- Normalized concatenation spacing, imports, interface ordering, class attribute separation, empty bodies, and nowdoc usage.
- No runtime behaviour changes.

## [0.1.0-beta.1] - 2026-07-28

- Initial public beta.
- Automated product post preparation and scheduled publishing.
- Safe OpenAI copy generation with a deterministic template fallback.
- Public-caption policy that removes prices, URLs, and empty-spec placeholders.
- Product link in the first Page comment.
- Private Messenger reply and optional public comment reply.
- Signed Meta webhook endpoint.
- Queue jobs with uniqueness, retries, and duplicate-post protection.
- Filament 5 settings, posts, auto-replies, and reply logs.
- Generic configurable product provider plus a custom contract for advanced projects.
