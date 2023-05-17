<?php

namespace Drupal\appsearch\Utility;

use Drupal\appsearch\Entity\EngineInterface;
use Elastic\EnterpriseSearch\AppSearch\Request\DeleteDocuments;
use Drupal\Core\Messenger\MessengerTrait;

/**
 * {@inheritdoc}
 */
class BatchHelper {

  use MessengerTrait;

  const DEFAULTS = [
    'batch_size' => NULL,
    'limit' => -1,
  ];

  /**
   * {@inheritdoc}
   */
  public static function setup(EngineInterface $engine, $jobs, $options) {

    $options = array_merge(static::DEFAULTS, $options);
    if ($engine->status() && $options['batch_size'] !== 0 && $options['limit'] !== 0) {
      // Define the search index batch definition.
      $batch_definition = [
        'operations' => static::getJobFuntions($jobs, [$engine, $options]),
        'finished' => [__CLASS__, 'finish'],
        'title' => 'Processing Engine to index nodes',
        'init_message' => 'Hold tight as we prepare to launch.',
        'error_message' => 'Oh! Something went wrong!!',
        'progress_message' => 'Completed about @percentage% of the indexing operation (@current of @total).',
      ];
      // Schedule the batch.
      batch_set($batch_definition);
    }
  }

  /**
   * {@inheritdoc}
   */
  public static function getJobFuntions($jobs, $args) {
    $operations = [];
    foreach ($jobs as $job) {
      $operations[] = [[__CLASS__, $job], $args];
    }
    return $operations;
  }

  /**
   * {@inheritdoc}
   */
  public static function index($engine, $options, &$context) {

    if (!isset($context['sandbox']['progress'])) {
      $context['sandbox']['progress'] = 0;
      $context['sandbox']['current_node'] = 0;
      $context['sandbox']['batch_size'] = $options['batch_size'];
      $context['sandbox']['max'] = $engine->getIndexItemsCount();
    }

    // Index documents.
    $indexNodeCollection = [];
    $_fields = $engine->getEngineFields();

    $process_nodes = $engine->getTrackerInstance()->getRemainingItems($options['batch_size']);
    if ($process_nodes) {
      foreach ($process_nodes as $nid) {
        $indexNodeCollection[] = Database::prepareNodeToIndex($nid, $_fields);
        $context['sandbox']['progress']++;
        $context['sandbox']['current_node'] = $nid;
        $context['message'] = 'Processing node items to index ' . $nid;
      }
      if (!empty($indexNodeCollection)) {
        $results = $engine->indexDocuments($indexNodeCollection);
      }

      foreach ($results as $result) {
        // If there are no errors in the results array then update tracker.
        if (count($result['errors']) === 0) {
          $engine->getTrackerInstance()->trackItemsIndexed($process_nodes);
        }
        else {
          (new self)->messenger()->addError("Unable to index Node Id: " . $result['id'] . ". App Search Response: " . implode(", ", $result['errors']) );
        }
      }
      if ($context['sandbox']['progress'] != $context['sandbox']['max']) {
        $context['finished'] = ($context['sandbox']['progress'] / $context['sandbox']['max']);
      }
      else {
        $context['finished'] = 1;
        $context['message'] = 'Items indexed successfully.';
      }
    }
  }

  /**
   * {@inheritdoc}
   */
  public static function wipe_all($engine, $options, &$context) {

    $batch_size = $options['batch_size'];

    // Get document count.
    $documents = $engine->listDocuments($engine->id(), 1, $batch_size);
    $max = $documents['meta']['page']['total_results'];
    $page_count = $documents['meta']['page']['total_pages'];

    if (!isset($context['sandbox']['progress'])) {
      $context['sandbox']['progress'] = 0;
      $context['sandbox']['current_node'] = 0;
      $context['sandbox']['batch_size'] = $batch_size;
      $context['sandbox']['max'] = $max;
    }

    // Delete documents in batch.
    $delete_ids = [];
    foreach ($documents['results'] as $document) {
      array_push($delete_ids, $document['id']);
      $context['sandbox']['progress']++;
      $context['sandbox']['current_node'] = $document['id'];
      $context['message'] = 'Deleting Node items from index: ' . $document['id'] . '.';
    }
    if (!empty($delete_ids)) {
      $engine->getClient()->deleteDocuments(new DeleteDocuments($engine->id(), $delete_ids));
    }
    unset($delete_ids);

    $engine->getTrackerInstance()->trackAllItemsDeleted();

    if ($context['sandbox']['progress'] != $context['sandbox']['max']) {
      $context['finished'] = ($context['sandbox']['progress'] / $context['sandbox']['max']);
    }
    else {
      // Set all items to be availble for indexing again.
      $engine->setItemsTrackable();
      $context['finished'] = 1;
      $context['message'] = 'All documents deleted successfully';
    }

  }

  /**
   * {@inheritdoc}
   */
  public static function clear($engine, $options, &$context) {
    // Mark all for re indexing.
    $engine->getTrackerInstance()->trackAllItemsUpdated();

    if (!isset($context['sandbox']['progress'])) {
      $context['sandbox']['progress'] = 0;
      $context['sandbox']['current_node'] = 0;
      $context['sandbox']['batch_size'] = $options['batch_size'];
      $context['sandbox']['max'] = $engine->getIndexItemsCount();
    }

    // Clear documents.
    $deleteNodeCollection = [];
    $process_nodes = $engine->getTrackerInstance()->getRemainingItems($options['batch_size']);
    if ($process_nodes) {
      foreach ($process_nodes as $nid) {
        $deleteNodeCollection[] = Database::filterNodeId($nid);
        $context['sandbox']['progress']++;
        $context['sandbox']['current_node'] = $nid;
        $context['message'] = 'Deleting node items from index : ' . $nid;
      }
      if (!empty($deleteNodeCollection)) {
        $engine->getClient()->deleteDocuments(new DeleteDocuments($engine->id(), $deleteNodeCollection));
      }

      $engine->getTrackerInstance()->trackItemsDeleted($process_nodes);

      if ($context['sandbox']['progress'] != $context['sandbox']['max']) {
        $context['finished'] = ($context['sandbox']['progress'] / $context['sandbox']['max']);
      }
      else {
        $engine->setItemsTrackable();
        $context['finished'] = 1;
        $context['message'] = 'Items cleared from engine successfully.';
      }
    }
    else {
      $engine->setItemsTrackable();
      $context['finished'] = 1;
      $context['message'] = 'Items cleared from engine successfully.';
    }
  }

  /**
   * {@inheritdoc}
   */
  public static function finished() {
    \Drupal::logger('appsearch')->notice("Finished in style");
  }

}
