<?php

namespace Drupal\appsearch\Tracker;

use Drupal\appsearch\Utility\Database;

/**
 * Class TrackingManager to handle tracking of indexed entities.
 */
class TrackingManager {

  /**
   * Constructs a new TrackingManager object.
   */
  public function __construct() {

  }

  /**
   * {@inheritdoc}
   */
  public function trackerInsertEntity($entity) {
    $this->doUpdate($entity, TRUE);
  }

  /**
   * {@inheritdoc}
   */
  public function trackerUpdateEntity($entity) {
    $this->doUpdate($entity);
  }

  /**
   * {@inheritdoc}
   */
  public function trackerDeleteEntity($entity) {
    $engines = $this->getQualifyingEngines($entity->getEntityTypeId(), $entity->bundle());
    $ent_info = [
      'datasource' => $entity->getEntityTypeId(),
      'bundle' => $entity->bundle(),
      'item_id' => $entity->id(),
      'lang_code' => $entity->language()->getId()
    ];
    foreach ($engines as $engine) {
      $ent_id = $entity->getEntityTypeId() . '-' . $entity->language()->getId() . '-' . $entity->id();
      $engine->deleteDocuments([$ent_id]);
      $engine->getTrackerInstance()->trackItemsDeleted([$ent_info]);
    }
  }

  /**
   * {@inheritdoc}
   */
  private function doUpdate($entity, $isNew = FALSE) {
    $engines = $this->getQualifyingEngines($entity->getEntityTypeId(), $entity->bundle());
    $ent_info = [
      'datasource' => $entity->getEntityTypeId(),
      'bundle' => $entity->bundle(),
      'item_id' => $entity->id(),
      'lang_code' => $entity->language()->getId()
    ];
    foreach ($engines as $engine) {
      $data = Database::prepareEntityToIndex($ent_info, $engine->getEngineFields());
      $engine->indexDocuments([$data]);

      if ($isNew) {
        $engine->getTrackerInstance()->trackItemsInserted([$ent_info], 0);
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  private function getQualifyingEngines($entity_type, $bundle) {

    $engines = \Drupal::entityTypeManager()->getStorage('appsearch_engine')->loadMultiple();
    foreach ($engines as $engine) {
      $server = $engine->getServerInstance();
      $data_s = $engine->datasources();
      if (
        !$server->status()
        || !$server->isAvailable()
        || !$engine->datasources()
        || !array_key_exists($entity_type, $data_s)
        || !array_key_exists($bundle, $data_s[$entity_type])
        || !$engine->status() || !$engine->info()
      ) {
        unset($engines[$engine->id()]);
      }
    }
    return $engines;
  }

}
