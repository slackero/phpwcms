# Upgrade guide

## 1.x to 2.0.0

Applies when upgrading from 1.0.4 or earlier to 2.0.0.

### PKCE is now on by default (behaviour change)

Existing code that only calls `getAuthorizationUrl()` and `getAccessToken()` will fail at the token step, because the verifier is not sent. Pick one:

- **Recommended:** add the session handling shown in [Usage](README.md#usage) (store `getPkceCode()`, call `setPkceCode()` in the callback).
- **Temporary:** pass `'pkceMethod' => null` to keep the old behaviour.

If you use PHPMailer's OAuth helper (`get_oauth_token.php` or similar), check that the script keeps the provider's verifier between the redirect and the callback. Scripts that do not do this need the temporary option, or a small change.

### The access token is no longer sent in the URL

`getResourceOwnerDetailsUrl()` used to return `https://graph.microsoft.com/v1.0/me?access_token=...`. It now returns the URL without the token, and the token is sent as `Authorization: Bearer <token>`. This fixes tokens ending up in proxy, web server and Graph access logs.

You are affected only if you:

- call `getResourceOwnerDetailsUrl()` yourself and use the result in your own HTTP request. Add the Bearer header, or use `$provider->getAuthenticatedRequest('GET', $url, $token)`, which does it for you.
- extend `EntraID` and override `getAuthorizationHeaders()` or `getResourceOwnerDetailsUrl()`.

`getResourceOwner($token)` needs no changes.

### Raised minimum versions

| Package | Before | Now | Why |
|---|---|---|---|
| `league/oauth2-client` | ^2.6 | ^2.7 | PKCE support |
| `guzzlehttp/psr7` | ^2.4 | ^2.12.3 | Known security advisories in older versions |

Run `composer update ipwsystems/oauth2-entraid-provider --with-dependencies`.
