<?php

declare(strict_types=1);

use Drupal\bc_convert_client\Service\ConvertClient;
use Drupal\bc_convert_client\Service\CredentialFile;

require __DIR__ . '/../src/Service/CredentialFile.php';
require __DIR__ . '/../src/Service/ConvertClient.php';

function check(bool $result, string $test): void {
  if (!$result) {
    throw new RuntimeException('FAIL: ' . $test);
  }
  echo 'OK: ' . $test . PHP_EOL;
}

function rejected(callable $operation): bool {
  try {
    $operation();
  }
  catch (RuntimeException | InvalidArgumentException) {
    return TRUE;
  }
  return FALSE;
}

$base = sys_get_temp_dir() . '/bc-convert-client-test-' . bin2hex(random_bytes(12));
if (!mkdir($base, 0700) || !mkdir($base . '/web', 0700)) {
  throw new RuntimeException('Cannot create temporary test directories.');
}
$file = $base . '/test.token';
$public = $base . '/web/test.token';
$token = 'test_client.' . bin2hex(random_bytes(32));
$credential = new CredentialFile($file, $base . '/web');
try {
  check(rejected(fn() => $credential->read()), 'Missing token is rejected');
  file_put_contents($file, $token . "\n");
  chmod($file, 0600);
  check($credential->read() === $token, 'Private token is read correctly');
  chmod($file, 0644);
  clearstatcache(TRUE, $file);
  check(rejected(fn() => $credential->read()), 'Public-readable token is rejected');
  chmod($file, 0600);
  clearstatcache(TRUE, $file);
  file_put_contents($file, $token . "\nInjected: value");
  check(rejected(fn() => $credential->read()), 'Header injection is rejected');
  file_put_contents($public, $token);
  chmod($public, 0600);
  check(rejected(fn() => (new CredentialFile($public, $base . '/web'))->read()), 'File under web root is rejected');
  check(ConvertClient::normalizeBaseUrl('https://convert.example.test/') === 'https://convert.example.test', 'HTTPS base URL normalized');
  foreach (['http://convert.example.test', 'https://user:pass@convert.example.test', 'https://convert.example.test/?token=example', 'https://convert.example.test/#fragment', 'not-a-url'] as $url) {
    check(rejected(fn() => ConvertClient::normalizeBaseUrl($url)), 'Unsafe or malformed endpoint rejected');
  }
  echo 'All credential tests passed.' . PHP_EOL;
}
finally {
  foreach ([$file, $public] as $path) {
    if (file_exists($path)) {
      unlink($path);
    }
  }
  rmdir($base . '/web');
  rmdir($base);
}
