<?php

namespace Drupal\appsearch\Tracker;

use Drupal\appsearch\Utility\Common;

/**
 * Class TrackerService provides a service for tracking items to be indexed.
 */
class Tracker {

  /**
   * Status value that represents items which are indexed in their latest form.
   */
  const STATUS_INDEXED = 0;

  /**
   * Status value that represents items which still need to be indexed.
   */
  const STATUS_NOT_INDEXED = 1;

  /**
   * The database connection used by this plugin.
   *
   * @var \Drupal\Core\Database\Connection
   */
  protected $connection;

  /**
   * The time service.
   *
   * @var \Drupal\Component\Datetime\TimeInterface|null
   */
  protected $timeService;

  /**
   * The elstic appsearch engine instance.
   *
   * @var \Drupal\appsearch\Entity\EngineInterface|null
   */
  protected $engine;

  /**
   * Return engine instance.
   */
  public function getInstance($engine = NULL) {

    if ($engine) {
      $this->engine = $engine;
    }

    return $this;
  }

  /**
   * Retrieves the database connection.
   *
   * @return \Drupal\Core\Database\Connection
   *   The database connection used by this plugin.
   */
  public function getDatabaseConnection() {
    return $this->connection ?: \Drupal::database();
  }

  /**
   * Retrieves the time service.
   *
   * @return \Drupal\Component\Datetime\TimeInterface
   *   The time service.
   */
  public function getTimeService() {
    return $this->timeService ?: \Drupal::time();
  }

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return ['indexing_order' => 'fifo'];
  }

  /**
   * Creates a SELECT statement for this tracker.
   *
   * @return \Drupal\Core\Database\Query\SelectInterface
   *   A SELECT statement.
   */
  protected function createSelectStatement() {
    $select = $this->getDatabaseConnection()->select('appsearch_item', 'eap');
    $select->condition('eap.engine_id', $this->engine->id());
    return $select;
  }

  /**
   * Creates an INSERT statement for this tracker.
   *
   * @return \Drupal\Core\Database\Query\Insert
   *   An INSERT statement.
   */
  protected function createInsertStatement() {
    return $this->getDatabaseConnection()->insert('appsearch_item')
      ->fields(['engine_id', 'datasource', 'bundle', 'item_id', 'lang_code', 'changed', 'status']);
  }

  /**
   * Creates an UPDATE statement for this tracker.
   *
   * @return \Drupal\Core\Database\Query\Update
   *   An UPDATE statement.
   */
  protected function createUpdateStatement() {
    return $this->getDatabaseConnection()->update('appsearch_item')
      ->condition('engine_id', $this->engine->id());
  }

  /**
   * Creates a DELETE statement for this tracker.
   *
   * @return \Drupal\Core\Database\Query\Delete
   *   A DELETE Statement.
   */
  protected function createDeleteStatement() {
    return $this->getDatabaseConnection()->delete('appsearch_item')
      ->condition('engine_id', $this->engine->id());
  }

  /**
   * Creates a SELECT statement which filters on the not indexed items.
   *
   * @param string|null $engine_id
   *   (optional) If specified, only items of the datasource with that ID are
   *   retrieved.
   *
   * @return \Drupal\Core\Database\Query\SelectInterface
   *   A SELECT statement.
   */
  protected function createRemainingItemsStatement($engine_id = NULL) {
    $select = $this->createSelectStatement();
    $select->fields('eap', ['datasource','bundle','item_id','lang_code']);
    if ($engine_id) {
      $select->condition('eap.engine_id', $engine_id);
    }
    $select->condition('eap.status', $this::STATUS_NOT_INDEXED, '=');
    // Use the same direction for both sorts to avoid performance problems.
    $order = 'DESC';
    $select->orderBy('eap.changed', $order);
    // Add a secondary sort on Satasource and item ID to make the order completely predictable.
    $select->orderBy('eap.datasource', $order);
    $select->orderBy('eap.item_id', $order);

    return $select;
  }

  /**
   * {@inheritdoc}
   */
  public function trackItemsInserted(array $ids, $status = NULL) {
    $transaction = $this->getDatabaseConnection()->startTransaction();
    try {
      $engine_id = $this->engine->id();
      // Process the IDs in chunks so we don't create an overly large INSERT
      // statement.
      foreach (array_chunk($ids, 1000) as $ids_chunk) {
        // We have to make sure we don't try to insert duplicate items.
        $select = $this->createSelectStatement()
          ->fields('eap', ['datasource', 'bundle','item_id', 'lang_code']);
        $datasource = array_column($ids_chunk, 'datasource');
        $select->condition('eap.datasource', array_unique(array_column($ids_chunk, 'datasource')), 'IN');
        $select->condition('eap.bundle', array_unique(array_column($ids_chunk, 'bundle')), 'IN');
        $select->condition('eap.item_id', array_unique(array_column($ids_chunk, 'item_id')), 'IN');
        $select->condition('eap.lang_code', array_unique(array_column($ids_chunk, 'lang_code')), 'IN');
        $existing = $select
          ->execute()->fetchAll();
        $existing = array_map(['Drupal\appsearch\Utility\Common', 'to_array'], $existing);
        $insert = $this->createInsertStatement();
        foreach ($ids_chunk as $item) {
          if (array_search($item, $existing) === FALSE) {
            $insert->values([
              'engine_id' => $engine_id,
              'datasource' => $item['datasource'],
              'bundle' => $item['bundle'],
              'item_id' => $item['item_id'],
              'lang_code' => $item['lang_code'],
              'changed' => $this->getTimeService()->getRequestTime(),
              'status' => ($status) ? $status : $this::STATUS_NOT_INDEXED,
            ]);
          }
        }
        if ($insert->count()) {
          $insert->execute();
        }
      }
    }
    catch (\Exception $e) {
      $this->logException($e);
      $transaction->rollBack();
    }
  }


  /**
   * {@inheritdoc}
   */
  public function trackItemsUpdated(array $ids = NULL) {

    $transaction = $this->getDatabaseConnection()->startTransaction();
    try {
      // Process the IDs in chunks so we don't create an overly large UPDATE
      // statement.
      $ids_chunks = ($ids !== NULL ? array_chunk($ids, 1000) : [NULL]);
      foreach ($ids_chunks as $ids_chunk) {
        $update = $this->createUpdateStatement();
        $update->fields([
          'changed' => $this->getTimeService()->getRequestTime(),
          'status' => $this::STATUS_NOT_INDEXED,
        ]);
        if ($ids_chunk) {
          $update->condition('item_id', $ids_chunk, 'IN');
        }
        // Update the status of unindexed items only if the item order is LIFO.
        // (Otherwise, an item that's regularly being updated might never get
        // indexed.)
        // $update->condition('status', self::STATUS_INDEXED);.
        $update->execute();
      }
    }
    catch (\Exception $e) {
      $this->logException($e);
      $transaction->rollBack();
    }
  }

  /**
   * {@inheritdoc}
   */
  public function trackAllItemsUpdated($datasource_id = NULL) {
    $transaction = $this->getDatabaseConnection()->startTransaction();
    try {
      $update = $this->createUpdateStatement();
      $update->fields([
        'changed' => $this->getTimeService()->getRequestTime(),
        'status' => $this::STATUS_NOT_INDEXED,
      ]);
      if ($datasource_id) {
        $update->condition('datasource', $datasource_id);
      }
      $update->execute();
    }
    catch (\Exception $e) {
      $this->logException($e);
      $transaction->rollBack();
    }
  }

  /**
   * {@inheritdoc}
   */
  public function trackItemsIndexed(array $ids) {
    $transaction = $this->getDatabaseConnection()->startTransaction();
    try {
      foreach ($ids as $id) {
        $update = $this->createUpdateStatement();
        $update->fields(['status' => $this::STATUS_INDEXED]);
        $update->condition('datasource', $id['datasource'], '=');
        $update->condition('bundle', $id['bundle'], '=');
        $update->condition('item_id', $id['item_id'], '=');
        $update->condition('lang_code', $id['lang_code'], '=');
        $update->execute();
      }
    }
    catch (\Exception $e) {
      $this->logException($e);
      $transaction->rollBack();
    }
  }

  /**
   * {@inheritdoc}
   */
  public function trackItemsDeleted(array $ids = NULL) {
    $transaction = $this->getDatabaseConnection()->startTransaction();
    try {
      // Process the IDs in chunks so we don't create an overly large DELETE
      // statement.
      $ids_chunks = ($ids !== NULL ? array_chunk($ids, 1000) : [NULL]);
      foreach ($ids_chunks as $ids_chunk) {
        $delete = $this->createDeleteStatement();
        if ($ids_chunk) {
          $delete->condition('item_id', $ids_chunk['datasource'], 'IN');
          $delete->condition('item_id', $ids_chunk['bundle'], 'IN');
          $delete->condition('item_id', $ids_chunk['item_id'], 'IN');
          $delete->condition('item_id', $ids_chunk['lang_code'], 'IN');
        }
        $delete->execute();
      }
    }
    catch (\Exception $e) {
      $this->logException($e);
      $transaction->rollBack();
    }
  }

  /**
   * {@inheritdoc}
   */
  public function trackAllItemsDeleted($datasource_id = NULL) {
    $transaction = $this->getDatabaseConnection()->startTransaction();
    try {
      $delete = $this->createDeleteStatement();
      if ($datasource_id) {
        $delete->condition('datasource', $datasource_id);
      }
      $delete->execute();
    }
    catch (\Exception $e) {
      $this->logException($e);
      $transaction->rollBack();
    }
  }

  /**
   * {@inheritdoc}
   */
  public function getRemainingItems($limit = -1) {
    try {
      $select = $this->createRemainingItemsStatement();
      if ($limit >= 0) {
        $select->range(0, $limit);
      }
      $result = $select->execute()->fetchAll();
      return array_map(['Drupal\appsearch\Utility\Common', 'to_array'], $result);
    }
    catch (\Exception $e) {
      $this->logException($e);
      return [];
    }
  }

  /**
   * {@inheritdoc}
   */
  public function getTotalItemsCount($datasource_id = NULL) {
    try {
      $select = $this->createSelectStatement();
      if ($datasource_id) {
        $select->condition('datasource', $datasource_id);
      }
      return (int) $select->countQuery()->execute()->fetchField();
    }
    catch (\Exception $e) {
      $this->logException($e);
      return 0;
    }
  }

  /**
   * {@inheritdoc}
   */
  public function getIndexedItemsCount($datasource_id = NULL) {
    try {
      $select = $this->createSelectStatement();
      $select->condition('eap.status', $this::STATUS_INDEXED);
      if ($datasource_id) {
        $select->condition('datasource', $datasource_id);
      }
      return (int) $select->countQuery()->execute()->fetchField();
    }
    catch (\Exception $e) {
      $this->logException($e);
      return 0;
    }
  }

  /**
   * {@inheritdoc}
   */
  public function getRemainingItemsCount($datasource_id = NULL) {
    try {
      $select = $this->createRemainingItemsStatement();
      if ($datasource_id) {
        $select->condition('datasource', $datasource_id);
      }

      return (int) $select->countQuery()->execute()->fetchField();
    }
    catch (\Exception $e) {
      $this->logException($e);
      return 0;
    }
  }

  /**
   * {@inheritdoc}
   */
  public function onEntityDelete($entity_id) {
    $transaction = $this->getDatabaseConnection()->startTransaction();
    try {
      $this->getDatabaseConnection()
        ->delete('appsearch_item')
        ->condition('item_id', $entity_id)
        ->execute();
    }
    catch (\Exception $e) {
      $this->logException($e);
      $transaction->rollBack();
      return 0;
    }
  }

  /**
   * {@inheritdoc}
   */
  public function entityInsert($item_id, $engine_id) {
    $transaction = $this->getDatabaseConnection()->startTransaction();
    try {
      $insert = $this->createInsertStatement();
      [$datasource_id] = Common::splitCombinedId($item_id);
      $insert->values([
        'engine_id' => $engine_id,
        'datasource' => $datasource_id,
        'item_id' => $item_id,
        'changed' => $this->getTimeService()->getRequestTime(),
        'status' => $this::STATUS_INDEXED,
      ]);

      if ($insert->count()) {
        $insert->execute();
      }
    }
    catch (\Exception $e) {
      $this->logException($e);
      $transaction->rollBack();
      return 0;
    }
  }

  /**
   * {@inheritdoc}
   */
  public function logException($e) {
    \Drupal::logger('appsearch')->error($e->getMessage());
  }

}
