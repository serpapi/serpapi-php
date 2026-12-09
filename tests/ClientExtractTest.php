<?php

namespace SerpApi\Tests;

use SerpApi\Client;
use SerpApi\SerpApiException;

/**
 * extract() and extractMarkdown() call the Extract API.
 * Runs without an API key and without network access.
 */
class ClientExtractTest extends SerpApiTestCase
{
  private const URL = 'https://example.com/';

  private const PAGE = '{"search_metadata":{"id":"abc123","status":"Success"},'
    . '"page_information":{"title":"Example Domain"},"markdown":"# Example Domain"}';

  protected function requiresApiKey(): bool
  {
    return false;
  }

  public function testExtractForcesTheEngineAndPassesTheUrl()
  {
    $client = (new RecordingClient('secret'))->willReturn(self::PAGE);
    $page = $client->extract(['url' => self::URL]);

    $this->assertEquals('Example Domain', $page->page_information->title);
    $this->assertEquals('/search', $client->lastPath());

    $query = $client->lastQuery();
    $this->assertEquals('extract', $query['engine']);
    $this->assertEquals(self::URL, $query['url']);
    $this->assertEquals('json', $query['output']);
    $this->assertEquals(Client::SOURCE, $query['source']);
  }

  public function testExtractPassesModesAndTheirSettingsThrough()
  {
    $client = new RecordingClient('secret');
    $client->extract([
      'url' => self::URL,
      'mode' => 'crawl',
      'max_pages' => 3,
      'max_depth' => 1,
      'include_subdomains' => 'true',
    ]);

    $query = $client->lastQuery();
    $this->assertEquals('crawl', $query['mode']);
    $this->assertEquals('3', $query['max_pages']);
    $this->assertEquals('1', $query['max_depth']);
    $this->assertEquals('true', $query['include_subdomains']);
  }

  public function testExtractOverridesAConflictingEngine()
  {
    $client = new RecordingClient('secret');
    $client->extract(['url' => self::URL, 'engine' => 'google']);

    $this->assertEquals('extract', $client->lastQuery()['engine']);
  }

  public function testExtractIgnoresTheClientsDefaultEngine()
  {
    $client = new RecordingClient('secret', 'google_news');
    $client->extract(['url' => self::URL]);

    $this->assertEquals('extract', $client->lastQuery()['engine']);
    $this->assertEquals('google_news', $client->getEngine(), 'the client itself must not change');
  }

  public function testExtractSendsItsOwnTimeoutToTheApi()
  {
    $client = new RecordingClient('secret', 'google', 30);
    $client->extract(['url' => self::URL, 'timeout' => 30000]);

    $this->assertEquals('30000', $client->lastQuery()['timeout']);
    $this->assertEquals([30], $client->timeouts);
  }

  public function testExtractMarkdownUsesTheMarkdownEndpoint()
  {
    $client = (new RecordingClient('secret'))->willReturn('# Example Domain');
    $markdown = $client->extractMarkdown(['url' => self::URL]);

    $this->assertEquals('# Example Domain', $markdown);
    $this->assertEquals('/search.md', $client->lastPath());

    $query = $client->lastQuery();
    $this->assertEquals('extract', $query['engine']);
    $this->assertEquals('md', $query['output']);
  }

  public function testExtractKeepsJsonOutputWhenPassedAnotherFormat()
  {
    $client = new RecordingClient('secret');
    $client->extract(['url' => self::URL, 'output' => 'md']);

    $this->assertEquals('/search', $client->lastPath());
    $this->assertEquals('json', $client->lastQuery()['output']);
  }

  public function testExtractMarkdownKeepsMarkdownOutputWhenPassedAnotherFormat()
  {
    $client = (new RecordingClient('secret'))->willReturn('# Example Domain');
    $client->extractMarkdown(['url' => self::URL, 'output' => 'json']);

    $this->assertEquals('/search.md', $client->lastPath());
    $this->assertEquals('md', $client->lastQuery()['output']);
  }

  public function testExtractDoesNotChangeTheCallersEngineReference()
  {
    $engine = 'google';
    $params = ['url' => self::URL, 'engine' => &$engine];

    $client = new RecordingClient('secret');
    $client->extract($params);

    $this->assertEquals('extract', $client->lastQuery()['engine']);
    $this->assertEquals('google', $engine);
  }

  public function testExtractUsesTheClientsDefaultUrl()
  {
    $client = (new RecordingClient(['api_key' => 'secret', 'url' => self::URL]))->willReturn(self::PAGE);
    $client->extract(['mode' => 'map']);

    $this->assertEquals(self::URL, $client->lastQuery()['url']);
    $this->assertEquals('extract', $client->lastQuery()['engine']);

    $client->willReturn('# Example Domain')->extractMarkdown([]);

    $this->assertEquals(self::URL, $client->lastQuery()['url']);
    $this->assertEquals('md', $client->lastQuery()['output']);
  }

  public function testExtractCanBeCalledWithoutArguments()
  {
    foreach (['extract', 'extractMarkdown'] as $method) {
      $client = new RecordingClient('secret');

      try {
        $client->{$method}();
        $this->fail("{$method}() without a url must throw");
      } catch (SerpApiException $e) {
        $this->assertEquals('url must be present', $e->getMessage(), $method);
      }

      $this->assertEmpty($client->urls, "nothing must be sent ({$method})");

      $client = (new RecordingClient(['api_key' => 'secret', 'url' => self::URL]))
        ->willReturn($method === 'extract' ? self::PAGE : '# Example Domain');
      $client->{$method}();

      $this->assertEquals(self::URL, $client->lastQuery()['url'], $method);
    }
  }

  public function testANullUrlClearsTheClientsDefaultUrl()
  {
    foreach (['extract', 'extractMarkdown'] as $method) {
      $client = new RecordingClient(['api_key' => 'secret', 'url' => self::URL]);

      try {
        $client->{$method}(['url' => null]);
        $this->fail("{$method}() must reject a cleared url");
      } catch (SerpApiException $e) {
        $this->assertEquals('url must be present', $e->getMessage(), $method);
      }

      $this->assertEmpty($client->urls, "nothing must be sent ({$method})");
    }
  }

  public function testExtractRequiresAUrl()
  {
    foreach (self::missingUrls() as $case => $params) {
      foreach (['extract', 'extractMarkdown'] as $method) {
        $client = new RecordingClient('secret');

        try {
          $client->{$method}($params);
          $this->fail("{$method}() must reject a missing url ({$case})");
        } catch (SerpApiException $e) {
          $this->assertEquals('url must be present', $e->getMessage(), "{$method}, {$case}");
        }

        $this->assertEmpty($client->urls, "nothing must be sent ({$method}, {$case})");
      }
    }
  }

  /**
   * @return array<string, array<string, mixed>>
   */
  private static function missingUrls(): array
  {
    return [
      'no url' => ['mode' => 'map'],
      'empty url' => ['url' => ''],
      'null url' => ['url' => null],
      'not a string' => ['url' => ['https://example.com/']],
    ];
  }

  public function testAPageThatCannotBeExtractedThrowsWithStatus200()
  {
    $client = (new RecordingClient('secret'))->willReturn(
      '{"search_metadata":{"id":"abc123","status":"Success"},"error":"The URL did not return an HTML document."}'
    );

    try {
      $client->extract(['url' => 'https://example.com/file.pdf']);
      $this->fail('a 200 with an error must throw');
    } catch (SerpApiException $e) {
      $this->assertEquals(200, $e->getResponseStatus());
      $this->assertEquals('abc123', $e->getSearchId());
      $this->assertEquals('The URL did not return an HTML document.', $e->getSerpApiError());
    }
  }
}
