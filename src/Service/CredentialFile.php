<?php

declare(strict_types=1);

namespace Drupal\bc_convert_client\Service;

use Drupal\Core\Site\Settings;

/**
 * Reads a dedicated API credential from a private file, never Drupal config.
 */
final class CredentialFile {

  public function __construct(
    private readonly string $configuredFile,
    private readonly string $webRoot,
  ) {}

  public static function fromSettings(string $appRoot): self {
    $path = Settings::get('bc_convert_client_token_file', '');
    return new self(is_string($path) ? $path : '', $appRoot);
  }

  public function read(): string {
    if ($this->configuredFile === '' || $this->configuredFile[0] !== '/' || is_link($this->configuredFile)) {
      throw new \RuntimeException('The API token file is not configured.');
    }
    $path = realpath($this->configuredFile);
    $root = realpath($this->webRoot);
    if ($path === FALSE || $root === FALSE || !is_file($path) || str_starts_with($path, $root . '/')) {
      throw new \RuntimeException('The API token file must be outside the web root.');
    }
    $mode = fileperms($path);
    if ($mode === FALSE || !in_array($mode & 0777, [0400, 0600], TRUE) || !is_readable($path)) {
      throw new \RuntimeException('The API token file must have owner-only read permissions.');
    }
    if (function_exists('posix_geteuid') && fileowner($path) !== posix_geteuid()) {
      throw new \RuntimeException('The API token file must belong to the PHP runtime user.');
    }
    $raw = @file_get_contents($path, FALSE, NULL, 0, 132);
    if ($raw === FALSE || preg_match('/\A([a-z][a-z0-9_]{2,63}\.[a-f0-9]{64})\r?\n?\z/', $raw, $matches) !== 1) {
      throw new \RuntimeException('The API token file has an invalid format.');
    }
    return $matches[1];
  }

}
