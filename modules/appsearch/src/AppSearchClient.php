<?php

namespace Drupal\appsearch;

use GuzzleHttp\ClientInterface;
use Drupal\mysql\Driver\Database\mysql\Connection;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Logger\LoggerChannelTrait;
use Drupal\Core\Messenger\MessengerTrait;
use GuzzleHttp\Exception\RequestException;
use Drupal\appsearch\Entity\ServerInterface;
use Elastic\EnterpriseSearch\Client;
use Elastic\EnterpriseSearch\AppSearch\Request;


/**
 * Class AppSearchClient.
 */
class AppsearchClient implements AppsearchClientInterface {

  use LoggerChannelTrait;
  use MessengerTrait;

  /**
   * GuzzleHttp\ClientInterface definition.
   *
   * @var \GuzzleHttp\ClientInterface
   */
  protected $httpClient;

  /**
   * The HTTP client to fetch the feed data with.
   *
   * @var \GuzzleHttp\Client
   */
  public $client;

  /**
   * Drupal\webprofiler\Config\ConfigFactoryWrapper definition.
   *
   * @var \Drupal\webprofiler\Config\ConfigFactoryWrapper
   */
  protected $configFactory;

  /**
   * Constructs a new AppSearchClient object.
   */
  public function __construct(ClientInterface $http_client, ConfigFactoryInterface $config) {

  }

  /**
   * {@inheritdoc}
   */
  public function getInstance($server) {

    if (!empty($this->client[$server->id()])) {
      return $this->client[$server->id()];
    }

    // $clientBuilder = ClientBuilder::create(
    //   $server->getHost(),
    //   $server->getSecret()
    // );

    $client = new Client([
      'host' => $server->getHost(),
      'app-search' => [
          'token' => $server->getSecret()
      ]
    ]);
    $appSearch = $client->appSearch();

    $this->client[$server->id()] = $appSearch;

    return $this->client[$server->id()];
  }

  /**
   * {@inheritdoc}
   */
  public static function connect($server, $apikey, $engine = FALSE) {
    $client = new Client([
      'host' => $server,
      'app-search' => [
          'token' => $apikey
      ]
    ]);
    $appSearch = $client->appSearch();
    if ($engine) {
      $engine = $appSearch->getEngine(new Request\GetEngine($engine));
      return $engine;
    }
  }

  /**
   * {@inheritdoc}
   */
  public function setEngine($engine) {
    $this->engine = $this->client->getEngine($engine);
    return this;
  }

}
