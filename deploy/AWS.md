# AWS Campus integration (configuration only)

Keep both feature flags false until integration is implemented and tested. Copy `.env.example` to `/etc/campusvidaplena/aws.env` outside the web root. Set owner root and group of the PHP-FPM pool, mode 0640. Never commit credentials. This template is not a runtime loader.

## Storage

Confirm the actual S3 bucket, region, ArcadeCloud user and object prefix in production. Prefer the authenticated Drive upload service so metadata and ownership are registered; direct S3 writes alone may not appear in Drive. If using S3 directly, grant only `s3:PutObject` on `arn:aws:s3:::BUCKET/PREFIX/*` (optionally GetObject and prefix-conditioned ListBucket for reading). Do not grant DeleteObject or public access. Use a dedicated IAM identity; check KMS requirements if applicable.

## Bedrock

Use a separate IAM identity or scoped assumed role with `bedrock:InvokeModel` and optionally `bedrock:InvokeModelWithResponseStream` on the verified model or inference profile and its required destination models. Prefer temporary IAM credentials. For console testing a short-lived Bedrock API key may be used; never reuse administrator credentials. See https://docs.aws.amazon.com/bedrock/latest/userguide/api-keys.html .

## Pending

Implement runtime config loader and AWS SDK dependency with lockfile, Drive metadata integration, authorized backend endpoints, quotas, audit, and tests. No AWS changes or deployment in this configuration phase.
