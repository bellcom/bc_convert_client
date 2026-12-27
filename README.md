# BC Convert Client

Drupal 10.3+/11 client for the authenticated BC Convert API. The initial stage provides server configuration and a status connection check, not document conversion.

## Install

Install `bc_convert_client` under your normal custom module path, enable it and rebuild caches. Assign the restricted `administer bc convert client` permission to trusted administrators only.

Create a private token file outside the web root, owned by the Drupal PHP runtime user, with mode `0600` (or `0400`). Its content is the single token issued in the BC Convert server administration UI, optionally followed by one newline. Do not put the token into exported Drupal configuration, Git, URLs, command-line arguments, logs or shared messages.

In the site's private `settings.php`, configure the file path:

```php
$settings['bc_convert_client_token_file'] = '/var/lib/bc_convert_client/client.token';
```

Open `/admin/config/services/bc-convert-client` and set the trusted HTTPS base URL for the BC Convert server. Save and use **Test saved connection**. A successful response proves the token can authenticate, not that documents can be converted. HTTPS validation remains enabled and redirects are not followed. The token is read from the file on each call, allowing rotation without a configuration change. To rotate, replace the local token file securely after issuing the new token on the server.

## Tests

From the module directory run `php tests/credential_test.php` and lint all PHP files. Test the saved connection on both supported Drupal major versions with a dedicated test token. Verify that absent, invalid or revoked credentials are rejected. Do not enable production document processing until the full conversion API and worker have been implemented and tested.
