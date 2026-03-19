<?php

declare(strict_types=1);

namespace Behold;

use Behold\BeholdClient;

/**
 * Behold Variable
 *
 * Access data from the Behold API endpoint with support for multiple URLs
 */
class BeholdVariable
{
  /**
   * Cache for multiple feed data keyed by endpoint hash.
   *
   * @var array<string, array>
   */
  private array $feeds = [];

  /**
   * Get cached Behold feed data for a specific endpoint.
   *
   * @param string $endpoint The Behold API endpoint URL
   * @return array Array of BeholdPost objects
   */
  public function all(string $endpoint): array
  {
    $feedKey = md5($endpoint);

    if (!isset($this->feeds[$feedKey])) {
      $this->feeds[$feedKey] = BeholdClient::getFeed($endpoint);
    }

    return $this->feeds[$feedKey];
  }

  /**
   * Clear persistent cache for a specific endpoint.
   * This clears the Craft cache and the in-memory cache.
   *
   * @param string $endpoint The Behold API endpoint URL
   * @return void
   */
  public function clearCache(string $endpoint): void
  {
    BeholdClient::clearCache($endpoint);
    $this->clearMemoryCache();
  }

  /**
   * Clear all cached feed data from memory.
   */
  private function clearMemoryCache(): void
  {
    $this->feeds = [];
  }
}
