<?php

namespace Drupal\elastic_enterprise_search\Entity;

use Drupal\Core\Config\Entity\ConfigEntityInterface;

/**
 * Provides an interface for defining Engine entities.
 */
interface EngineInterface extends ConfigEntityInterface {

  /**
   * Add get/set methods for your configuration properties here.
   */
  public function getLanguage();

  /**
   * {@inheritdoc}
   */
  public function getFields();

  /**
   * {@inheritdoc}
   */
  public function getEngineFields();

}
