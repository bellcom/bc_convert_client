<?php

declare(strict_types=1);

namespace Drupal\bc_convert_client\Service;

use Drupal\Core\Config\ConfigFactoryInterface;
use GuzzleHttp\ClientInterface;

/**
 * Shared HTTP client for the authenticated BC Convert API.
 */
final class ConvertClient {

  public function __construct(
    private readonly ClientInterface $httpClient,
    private readonly ConfigFactoryInterface $configFactory,
    private readonly CredentialFile $credential,
  ) {}

  public static function normalizeBaseUrl(string $url): string {
    $url = trim($url);
    $parts = parse_url($url);
    if ($parts === FALSE || filter_var($url, FILTER_VALIDATE_URL) === FALSE || strtolower($parts['scheme'] ?? '') !== 'https' || empty($parts['host']) || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])) {
      throw new \InvalidArgumentException('Use an HTTPS base URL without credentials, query or fragment.');
    }
    return rtrim($url, '/');
  }

  /**
   * Returns validated status data for the configured client.
   */
  public function status(): array {
    $base = self::normalizeBaseUrl((string) $this->configFactory->get('bc_convert_client.settings')->get('base_url'));
    $token = $this->credential->read();
    $expectedClient = explode('.', $token, 2)[0];
    try {
      $response = $this->httpClient->request('GET', $base . '/api/bc-convert/v1/status', [
        'headers' => ['Authorization' => 'Bearer ' . $token, 'Accept' => 'application/json'],
        'allow_redirects' => FALSE,
        'http_errors' => FALSE,
        'verify' => TRUE,
        'connect_timeout' => 3,
        'timeout' => 10,
        'stream' => TRUE,
        'read_timeout' => 5,
      ]);
      $body = $response->getBody();
      try {
        $status = $response->getStatusCode();
        if ($status === 401) {
          throw new \RuntimeException('BC Convert rejected the API token.');
        }
        if ($status !== 200) {
          throw new \RuntimeException('BC Convert returned HTTP ' . $status . '.');
        }
        $payload = '';
        while (!$body->eof() && strlen($payload) <= 4096) {
          $chunk = $body->read(4097 - strlen($payload));
          if ($chunk === '') {
            break;
          }
          $payload .= $chunk;
        }
        if (strlen($payload) > 4096 || !$body->eof()) {
          throw new \RuntimeException('Invalid status response size.');
        }
      }
      finally {
        $body->close();
      }
    }
    catch (\Exception) {
      // Do not leak request headers, response bodies, or original exceptions.
      throw new \RuntimeException('BC Convert connection failed. Check the URL, token and server status.');
    }
    try {
      $data = json_decode($payload, TRUE, 8, JSON_THROW_ON_ERROR);
    }
    catch (\JsonException) {
      throw new \RuntimeException('BC Convert returned invalid JSON.');
    }
    if (!is_array($data) || ($data['api_version'] ?? NULL) !== '1' || ($data['status'] ?? NULL) !== 'ok' || ($data['client_id'] ?? NULL) !== $expectedClient || !is_bool($data['conversion_available'] ?? NULL)) {
      throw new \RuntimeException('BC Convert returned an incompatible status response.');
    }
    return [
      'api_version' => '1',
      'status' => 'ok',
      'client_id' => $expectedClient,
      'conversion_available' => $data['conversion_available'],
    ];
  }

}
