<?php

namespace SerpApi\Tests;

class ExampleSearchGoogleMapsTest extends SerpApiTestCase
{
  /** @var array<string, string> */
  private $searchParams;

  protected function setUp(): void
  {
    parent::setUp();
    $this->searchParams = [
      'engine' => 'google_maps',
      'q' => 'pizza',
      'll' => '@40.7455096,-74.0083012,15.1z',
      'type' => 'search',
    ];
  }

  public function testResultExists()
  {
    $client = $this->serpApiClient();
    $response = $this->liveSearch($client, $this->searchParams);
    $this->assertSearchSucceeded($response, $this->searchParams);
  }
}
