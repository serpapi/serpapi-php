<?php

namespace SerpApi\Tests;

use SerpApi\Client;
use SerpApi\SerpApiException;
use PHPUnit\Framework\TestCase;

abstract class SerpApiTestCase extends TestCase
{
  /** @var string|null */
  protected $apiKey;

  protected function setUp(): void
  {
    parent::setUp();
    $resolved = $this->resolveApiKey();

    if ($resolved === null && $this->requiresApiKey()) {
      $this->markTestSkipped('SERPAPI_API_KEY is not set');
      return;
    }

    $this->apiKey = $resolved;
  }

  protected function requiresApiKey(): bool
  {
    return true;
  }

  protected function resolveApiKey(): ?string
  {
    $env = $_ENV['SERPAPI_API_KEY'] ?? null;

    if (!empty($env)) {
      return $env;
    }

    $value = getenv('SERPAPI_API_KEY');
    if (!empty($value)) {
      return $value;
    }

    return null;
  }

  protected function serpApiClient(string $engine = 'google'): Client
  {
    return new Client($this->apiKey ?? '', $engine);
  }

  protected function assertResponseHasProperty(object $response, string $property, string $message = ''): void
  {
    if (method_exists($this, 'assertObjectHasProperty')) {
      $this->assertObjectHasProperty($property, $response, $message);
      return;
    }

    $this->assertTrue(
      property_exists($response, $property),
      $message ?: "Failed asserting that object has property '{$property}'"
    );
  }

  /**
   * @param array<string, string> $params
   */
  protected function liveSearch(Client $client, array $params): object
  {
    try {
      return $client->search($params);
    } catch (SerpApiException $e) {
      if ($e->getResponseStatus() === 200) {
        $this->markTestSkipped("{$params['engine']} returned an error with status 200: {$e->getSerpApiError()}");
      }

      throw $e;
    }
  }

  /**
   * @param array<string, string> $params
   */
  protected function assertSearchSucceeded(object $response, array $params): void
  {
    $this->assertEquals('Success', $response->search_metadata->status);
    $this->assertNotEmpty($response->search_metadata->id);

    foreach ($params as $key => $value) {
      $this->assertEquals($value, $response->search_parameters->{$key}, "search_parameters.{$key}");
    }
  }
}
