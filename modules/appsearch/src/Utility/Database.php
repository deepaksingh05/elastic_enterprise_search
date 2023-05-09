<?php

namespace Drupal\appsearch\Utility;

use Drupal\node\Entity\Node;
use Drupal\media\Entity\Media;
use Drupal\image\Entity\ImageStyle;

/**
 * {@inheritdoc}
 */
class Database {

  /**
   * {@inheritdoc}
   */
  public static function getNodeCount($datasources) {
    $query = \Drupal::database()->select('node_field_data', 'n')
      ->fields('n', ['nid'])
      ->condition('n.type', $datasources, 'IN')
      ->condition('n.status', 1, '=');
    return $query->countQuery()->execute()->fetchField();
  }

  /**
   * {@inheritdoc}
   */
  public static function getNodes($datasources) {

    $collection = [];
    $query = \Drupal::database()->select('node_field_data', 'n')
      ->fields('n', ['type', 'nid', 'langcode'])
      ->condition('n.type', $datasources, 'IN')
      ->condition('n.status', 1, '=')
      ->execute();

    foreach ($query as $node) {
      $collection[] = Common::createCombinedId($node);
    }

    return $collection;

  }

  /**
   * {@inheritdoc}
   */
  public static function getEntities($datasources) {
    $collection = [];
    foreach($datasources as $entity_type=>$bundle) {
      $query = \Drupal::entityQuery($entity_type);
      switch($entity_type) {
      case 'comment':
        $query->condition('comment_type', $bundle, 'IN');
        $query->condition('status', 1);
        break;
      case 'taxonomy_term':
        $query->condition('vid', $bundle, 'IN');
        $query->condition('status', 1);
        break;
      case 'contact_message':
      case 'file':
      case 'path_alias':
      case 'user':
        $query->condition('status', 1);
        break;
      case 'shortcut':
      case 'menu_link_content':
        break;
      default:
        $query->condition('type', $bundle, 'IN');
        $query->condition('status', 1);
      }
      $result = $query->execute();

        foreach ($result as $entity_id) {
          $entity = \Drupal::service('entity_type.manager')->getStorage($entity_type)->load($entity_id);

          $collection[] = Common::createCombinedId($entity);
        }
        unset($query);
    }

    // $collection = [];
    // $query = \Drupal::database()->select('node_field_data', 'n')
    //   ->fields('n', ['type', 'nid', 'langcode'])
    //   ->condition('n.type', $datasources, 'IN')
    //   ->condition('n.status', 1, '=')
    //   ->execute();

    // foreach ($query as $node) {
    //   $collection[] = Common::createCombinedId($node);
    // }

    return $collection;

  }

  /**
   * {@inheritdoc}
   */
  public static function filterNodeId($node_id) {
    return filter_var($node_id, FILTER_SANITIZE_NUMBER_INT);
  }

  /**
   * {@inheritdoc}
   */
  public static function prepareNodeToIndex($nid, $_fields) {
    $response = [];
    $node_id = static::filterNodeId($nid);
    $node = Node::load($node_id);
    $response['id'] = $node_id;
    foreach ($node->getFields() as $name => $field) {
      if (isset($_fields[$name])) {
        $field_type = $node->get($name)->getFieldDefinition()->getType();
        static::mapFieldValues($node, $field_type, $name, $field, $response);
      }
    }
    return $response;
  }

  /**
   * Map Field Values.
   */
  public static function mapFieldValues($node, $field_type, $name, $field, &$response) {
    switch ($field_type) {
      case 'text_with_summary':
        $summary = $node->get($name)->summary;
        $response[$name . '_summary'] = $summary ? html_entity_decode($summary) : "";
        try {
          $render_array = $node->$name->view('full');
          $rendered = \Drupal::service('renderer')->renderRoot($render_array);
          if (is_object($rendered)) {
            $response[$name] = trim(html_entity_decode(strip_tags($rendered->__toString())));
          }
          else {
            $response[$name] = trim(html_entity_decode(strip_tags($field->getString())));
          }
        }
        catch (\Exception $e) {
          \Drupal::logger('appsearch')->notice('Failed to render HTML Body for node : ' . $node->id());
          \Drupal::logger('appsearch')->error($e->getMessage());
          $response[$name] = trim(html_entity_decode(strip_tags($field->getString())));
        }

        break;

      case 'path':
        // If url alias exists then use it, Otherwise use node url.
        $response[$name] = \Drupal::service('path_alias.manager')->getAliasByPath('/node/' . $node->id());
        break;

      case 'text':
      case 'text_long':
        $response[$name] = html_entity_decode($field->getString());
        break;

      case 'entity_reference':
        self::setEntityReference($node, $field_type, $name, $field, $response);
        break;

      case 'image':
        $response[$name] = ImageStyle::load('medium')->buildUrl($field->entity->getFileUri());
        break;

      // If created or changed field then convert timestamp to ISO 8601 format.
      // @See https://www.elastic.co/guide/en/elasticsearch/reference/current/date.html#date-epoch-seconds
      case 'created':
      case 'changed':
        $timestamp = $field->getString();
        $dt = new \DateTime("@$timestamp");
        $response[$name] = $dt->format('c');
        break;

      default:
        $response[$name] = html_entity_decode($field->getString());
    }
  }

  /**
   * Set Entity Reference.
   */
  public static function setEntityReference($node, $field_type, $name, $field, &$response) {
    if ($field->getFieldDefinition()->getSetting('target_type') == 'taxonomy_term') {
      foreach ($field->referencedEntities() as $entity_reference) {
        $response[$name][] = $entity_reference->getName();
      }
    }
    elseif ($field->getFieldDefinition()->getSetting('target_type') == 'media') {
      foreach ($field->referencedEntities() as $entity_reference) {
        try {
          $target_id = $field->getString();
          $media = Media::load($target_id);
          $media_url = !is_null($media->image->entity) ? ImageStyle::load('medium')->buildUrl($media->image->entity->getFileUri()) : [];
          $response[$name] = $media_url;
        }
        catch (\Throwable $e) {
          $message = $e->getMessage();
          // Capturing logs.
          \Drupal::logger('appsearch')->error($message . ' file is deleted for this node ID ' . $node->id());
        }
      }
    }
    else {
      $response[$name] = $field->getString();
    }
  }

  /**
   * {@inheritdoc}
   */
  public function getNodesByTaxonomyTermIds($termIds) {
    $termIds = (array) $termIds;
    if (empty($termIds)) {
      return NULL;
    }

    $query = \Drupal::database()->select('taxonomy_index', 'ti');
    $query->fields('ti', ['nid']);
    $query->condition('ti.tid', $termIds, 'IN');
    $query->distinct(TRUE);
    $result = $query->execute();

    if ($nodeIds = $result->fetchCol()) {
      return Node::loadMultiple($nodeIds);
    }
    return NULL;
  }

}
