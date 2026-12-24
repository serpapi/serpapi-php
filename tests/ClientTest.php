<?php

namespace SerpApi\Tests;

use SerpApi\Client;
use SerpApi\SerpApiException;

class ClientTest extends SerpApiTestCase
{
  protected function requiresApiKey(): bool
  {
    return false;
  }

  public function testThrowsWhenApiKeyMissing()
  {
    $this->expectException(SerpApiException::class);
    $this->expectExceptionMessage('api_key must be present');
    $client = new Client();
    $client->search(['q' => 'Coffee']);
  }

  public function testThrowsWhenEngineEmpty()
  {
    $this->expectException(SerpApiException::class);
    $this->expectExceptionMessage('engine must be present');
    new Client('test_key', '');
  }

  public function testThrowsWhenApiKeyInvalid()
  {
    $this->expectException(SerpApiException::class);
    $this->expectExceptionMessageMatches('/Invalid API key/i');
    $client = new Client('not_valid_key');
    $client->search(['q' => 'Coffee']);
  }

  public function testSearchArchiveThrowsWhenIdEmpty()
  {
    $this->expectException(SerpApiException::class);
    $this->expectExceptionMessage('search_id must be present');
    $client = new Client('test_key');
    $client->searchArchive('');
  }

  public function testSearchArchiveThrowsWhenFormatInvalid()
  {
    $this->expectException(SerpApiException::class);
    $this->expectExceptionMessage('format must be json, html, or md');
    $client = new Client('test_key');
    $client->searchArchive('abc', 'xml');
  }

  public function testTextOutputErrorsKeepSerpApiErrorAndSearchId()
  {
    $requests = [
      'html()' => ['html', static function (Client $client) {
        return $client->html(['q' => 'coffee']);
      }],
      'extract() as md' => ['md', static function (Client $client) {
        return $client->extract(['url' => 'https://example.com/', 'output' => 'md']);
      }],
      'searchArchive() as html' => ['html', static function (Client $client) {
        return $client->searchArchive('abc123', 'html');
      }],
      'searchArchive() as md' => ['md', static function (Client $client) {
        return $client->searchArchive('abc123', 'md');
      }],
    ];

    foreach ($requests as $case => [$format, $request]) {
      $client = (new RecordingClient('secret'))->willReturn(
        '{"error":"Invalid API key.","search_metadata":{"id":"abc123"}}',
        401
      );

      $e = self::catchSerpApiException($client, $request);

      $this->assertNotNull($e, $case);
      $this->assertStringContainsString('status: 401 error: Invalid API key.', $e->getMessage(), $case);
      $this->assertEquals('Invalid API key.', $e->getSerpApiError(), $case);
      $this->assertEquals('abc123', $e->getSearchId(), $case);
      $this->assertEquals(401, $e->getResponseStatus(), $case);
      $this->assertEquals($format, $e->getDecoder(), $case);
    }
  }

  public function testTextOutputErrorsWithoutJsonReportOnlyTheStatus()
  {
    foreach (['<html>Bad gateway</html>', ''] as $body) {
      $client = (new RecordingClient('secret'))->willReturn($body, 502);

      $e = self::catchSerpApiException($client, static function (Client $client) {
        return $client->html(['q' => 'coffee']);
      });

      $this->assertNotNull($e);
      $this->assertStringContainsString('HTTP request failed with status: 502 from url:', $e->getMessage());
      $this->assertNull($e->getSerpApiError());
      $this->assertNull($e->getSearchId());
      $this->assertEquals(502, $e->getResponseStatus());
      $this->assertEquals('html', $e->getDecoder());
    }
  }

  private static function catchSerpApiException(Client $client, callable $request): ?SerpApiException
  {
    try {
      $request($client);
    } catch (SerpApiException $e) {
      return $e;
    }

    return null;
  }

  public function testSetApiKeyThrowsWhenEmpty()
  {
    $this->expectException(SerpApiException::class);
    $this->expectExceptionMessage('api_key must have a value');
    $client = new Client('test_key');
    $client->setApiKey('');
  }

  public function testSetApiKeyUpdatesValue()
  {
    $client = new Client('initial_key');
    $client->setApiKey('updated_key');
    $this->assertEquals('updated_key', $client->getApiKey());
  }

  public function testGetEngineReturnsEngine()
  {
    $client = new Client('test_key', 'bing');
    $this->assertEquals('bing', $client->getEngine());
  }
}
