<?php

namespace Drupal\elastic_enterprise_search\Entity;

use Drupal\Core\Config\Entity\ConfigEntityBase;
use Drupal\Core\Entity\EntityStorageInterface;
use Drupal\elastic_enterprise_search\ElasticSearchInterface;
use Drupal\elastic_enterprise_search\Utility\Database;
use Drupal\elastic_enterprise_search\Utility\BatchHelper;

/**
 * Defines the Engine entity.
 *
 * @ConfigEntityType(
 *   id = "elastic_enterprise_search_engine",
 *   label = @Translation("Engine"),
 *   handlers = {
 *     "view_builder" = "Drupal\Core\Entity\EntityViewBuilder",
 *     "list_builder" = "Drupal\elastic_enterprise_search\EngineListBuilder",
 *     "form" = {
 *       "add" = "Drupal\elastic_enterprise_search\Form\EngineForm",
 *       "edit" = "Drupal\elastic_enterprise_search\Form\EngineForm",
 *       "delete" = "Drupal\elastic_enterprise_search\Form\EngineDeleteForm",
 *       "schema" = "Drupal\elastic_enterprise_search\Form\FieldSchemaForm",
 *       "reindex" = "Drupal\elastic_enterprise_search\Form\EngineReindexConfirmForm",
 *       "clear" = "Drupal\elastic_enterprise_search\Form\EngineClearIndexConfirmForm",
 *       "wipe_all" = "Drupal\elastic_enterprise_search\Form\EngineWipeAllConfirmForm",
 *     },
 *     "route_provider" = {
 *       "html" = "Drupal\elastic_enterprise_search\EngineHtmlRouteProvider",
 *     },
 *   },
 *   config_prefix = "elastic_enterprise_search_engine",
 *   admin_permission = "administer site configuration",
 *   entity_keys = {
 *     "id" = "id",
 *     "label" = "label",
 *     "uuid" = "uuid",
 *     "language" = "language",
 *     "server" = "server",
 *     "datasources" = "datasources",
 *     "schema" = "schema",
 *     "status" = "status",
 *   },
 *   config_export = {
 *     "id",
 *     "label",
 *     "uuid",
 *     "language",
 *     "server",
 *     "datasources",
 *     "schema",
 *     "status",
 *   },
 *   links = {
 *     "canonical" = "/admin/config/search/elastic-enterprise-search/engine/{elastic_enterprise_search_engine}",
 *     "schema" = "/admin/config/search/elastic-enterprise-search/engine/{elastic_enterprise_search_engine}/schema",
 *     "sync" = "/admin/config/search/elastic-enterprise-search/engine/{elastic_enterprise_search_engine}/sync",
 *     "add-form" = "/admin/config/search/elastic-enterprise-search/engine/add",
 *     "edit-form" = "/admin/config/search/elastic-enterprise-search/engine/{elastic_enterprise_search_engine}/edit",
 *     "delete-form" = "/admin/config/search/elastic-enterprise-search/engine/{elastic_enterprise_search_engine}/delete",
 *     "collection" = "/admin/config/search/elastic-enterprise-search/engine"
 *   }
 * )
 */
class Engine extends ConfigEntityBase implements EngineInterface {

  /**
   * The Engine ID.
   *
   * @var string
   */
  protected $id;

  /**
   * The Engine label.
   *
   * @var string
   */
  protected $label;

  /**
   * The Engine language.
   *
   * @var string
   */
  protected $language;

  /**
   * The Engine Server refrence.
   *
   * @var string
   */
  protected $server;

  /**
   * The Engine datasources refrence.
   *
   * @var string
   */
  protected $datasources;

  /**
   * The Engine datasources field schema.
   *
   * @var string
   */
  protected $schema;

  /**
   * The Engine status.
   *
   * @var bool
   */
  protected $status;

  /**
   * Elastic appsearch client.
   *
   * @var Drupal\elastic_enterprise_search\ElasticSearchInterface
   */
  protected $client;

  /**
   * {@inheritdoc}
   */
  protected $trackerInstance;

  /**
   * {@inheritdoc}
   */
  public function getLanguage() {
    return $this->language;
  }

  /**
   * {@inheritdoc}
   */
  public function getServer() {
    return $this->server;
  }

  /**
   * {@inheritdoc}
   */
  public function datasources() {
    return $this->datasources;
  }

  /**
   * {@inheritdoc}
   */
  public function getServerInstance() {
    return \Drupal::entityTypeManager()
      ->getStorage('elastic_enterprise_search_server')
      ->load($this->getServer());
  }

  /**
   * {@inheritdoc}
   */
  public function getClient() {
    if ($_server = $this->getServerInstance()) {
      return $_server->getClient();
    }
  }

  /**
   * {@inheritdoc}
   */
  public function getFields() {
    $collection = [];
    if (!empty($this->datasources())) {
      foreach ($this->datasources() as $bundle) {
        $entityFieldManager = \Drupal::service('entity_field.manager');
        $fields = $entityFieldManager->getFieldDefinitions('node', $bundle);
        foreach ($fields as $key => $field) {
          if (!isset($collection[$key])) {
            $collection[$key]['field'] = $field;
          }
          $collection[$key]['appears_in'][] = $bundle;
        }
      }
    }

    return $collection;
  }

  /**
   * {@inheritdoc}
   */
  public function supportedtypes() {
    return [
      'text' => 'Text',
      'number' => 'Number',
      'date' => 'Date',
      'geolocation' => 'Geolocation'
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function setSchema($settings) {
    $this->schema = $settings;
  }

  /**
   * {@inheritdoc}
   */
  public function getEngineFields($keysonly = FALSE) {
    $collection = [];
    if (!empty($this->schema)) {
      foreach ($this->schema as $schema) {
        if ($keysonly) {
          $collection[] = $schema['field_id'];
        }
        else {
          $collection[$schema['field_id']] = $schema;
        }

      }
    }
    return $collection;
  }

  /**
   * {@inheritdoc}
   */
  public function getSchema() {
    return $this->schema;
  }

  /**
   * {@inheritdoc}
   */
  public function getStatus() {
    return $this->status;
  }

  /**
   * {@inheritdoc}
   */
  public function info() {
    $elasticlient = $this->getClient();

    if (!$elasticlient) {
      return;
    }
    $engine = $elasticlient->getEngine($this->id());

    if ($engine) {
      return $engine;
    }
  }

  /**
   * {@inheritdoc}
   */
  public function preSave(EntityStorageInterface $storage) {
    if ($this->isNew()) {
      try {
        $this->getClient()->createEngine($this->id(), $this->getLanguage());
      }
      catch (\Exception $e) {
        \Drupal::logger('elastic_enterprise_search')->notice('Engine already exists on remote server - ' . $this->id());
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  public function getTrackerInstance() {
    $this->trackerInstance = \Drupal::service('elastic_enterprise_search.tracker')->getInstance($this);
    return $this->trackerInstance;
  }

  /**
   * {@inheritdoc}
   */
  public function getIndexItemsCount() {
    return Database::getNodeCount($this->datasources());
  }

  /**
   * {@inheritdoc}
   */
  public function setItemsTrackable() {
    $nodes = Database::getNodes($this->datasources());
    $this->getTrackerInstance()->trackAllItemsDeleted();
    $this->getTrackerInstance()->trackItemsInserted($nodes);
  }

  /**
   * {@inheritdoc}
   */
  public function indexDocuments($documents) {
    $path = \Drupal::request()->getHost();
    \Drupal::logger('elastic_enterprise_search')->notice('Indexed ' . $this->id() . ' from ' . $path);
    return $this->getClient()->indexDocuments($this->id(), $documents);
  }

  /**
   * {@inheritdoc}
   */
  public function listDocuments() {
    return $this->getClient()->listDocuments($this->id());
  }

  /**
   * {@inheritdoc}
   */
  public function deleteDocuments($documents) {
    return $this->getClient()->deleteDocuments($this->id(), $documents);
  }

  /**
   * {@inheritdoc}
   */
  public function performTasks($tasks) {

    BatchHelper::setup($this, $tasks, ['limit' => 100, 'batch_size' => 100]);

  }

}
