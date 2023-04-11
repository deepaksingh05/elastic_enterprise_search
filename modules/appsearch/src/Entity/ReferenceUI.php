<?php

namespace Drupal\appsearch\Entity;

use Drupal\Core\Config\Entity\ConfigEntityBase;

/**
 * Defines the Search ui entity.
 *
 * @ConfigEntityType(
 *   id = "appsearch_referenceui",
 *   label = @Translation("Search ui"),
 *   handlers = {
 *     "view_builder" = "Drupal\Core\Entity\EntityViewBuilder",
 *     "list_builder" = "Drupal\appsearch\ReferenceUIListBuilder",
 *     "form" = {
 *       "add" = "Drupal\appsearch\Form\ReferenceUIForm",
 *       "edit" = "Drupal\appsearch\Form\ReferenceUIForm",
 *       "delete" = "Drupal\appsearch\Form\ReferenceUIDeleteForm"
 *     },
 *     "route_provider" = {
 *       "html" = "Drupal\appsearch\ReferenceUIHtmlRouteProvider",
 *     },
 *   },
 *   config_prefix = "appsearch_referenceui",
 *   admin_permission = "administer site configuration",
 *   entity_keys = {
 *     "id" = "id",
 *     "label" = "label",
 *     "uuid" = "uuid",
 *     "engine" = "engine",
 *     "field_title" = "field_title",
 *     "field_url" = "field_url",
 *     "fields_filter" = "fields_filter",
 *     "fields_filter_searchable" = "fields_filter_searchable",
 *     "fields_filter_disjunctive" = "fields_filter_disjunctive",
 *     "fields_sort" = "fields_sort",
 *     "fields_sort_table" = "fields_sort_table",
 *   },
 *   config_export = {
 *     "id",
 *     "label",
 *     "uuid",
 *     "engine",
 *     "field_title",
 *     "field_url",
 *     "fields_filter",
 *     "fields_filter_searchable",
 *     "fields_filter_disjunctive",
 *     "fields_sort",
 *     "fields_sort_table",
 *   },
 *   links = {
 *     "canonical" = "/admin/config/search/enterprise-search/appsearch/referenceui/{appsearch_referenceui}",
 *     "add-form" = "/admin/config/search/enterprise-search/appsearch/referenceui/add",
 *     "edit-form" = "/admin/config/search/enterprise-search/appsearch/referenceui/{appsearch_referenceui}/edit",
 *     "delete-form" = "/admin/config/search/enterprise-search/appsearch/referenceui/{appsearch_referenceui}/delete",
 *     "collection" = "/admin/config/search/enterprise-search/appsearch/referenceui"
 *   }
 * )
 */
class ReferenceUI extends ConfigEntityBase implements ReferenceUIInterface {

  /**
   * The Search ui ID.
   *
   * @var string
   */
  protected $id;

  /**
   * The Search ui label.
   *
   * @var string
   */
  protected $label;

  /**
   * The Search ui engine.
   *
   * @var string
   */
  protected $engine;

  /**
   * The Search ui field title.
   *
   * @var string
   */
  protected $field_title;

  /**
   * The Search ui field url.
   *
   * @var string
   */
  protected $field_url;

  /**
   * The Search ui field filters.
   *
   * @var sequence
   */
  protected $fields_filter;

  /**
   * The Search searchable field filters.
   *
   * @var sequence
   */
  protected $fields_filter_searchable;

  /**
   * The Search ui field filters.
   *
   * @var sequence
   */
  protected $fields_filter_disjunctive;

  /**
   * The Search ui fields sort.
   *
   * @var sequence
   */
  protected $fields_sort;

  /**
   * The Search ui fields with their format and status
   *
   * @var sequence
   */
  protected $fields_sort_table;

  /**
   * {@inheritdoc}
   */
  public function getEngine() {
    return $this->engine;
  }

  /**
   * {@inheritdoc}
   */
  public function getEngineInstance() {
    return \Drupal::entityTypeManager()->getStorage('appsearch_engine')->load($this->getEngine());
  }

  /**
   * {@inheritdoc}
   */
  public function getFieldTitle() {
    return $this->field_title;
  }

  /**
   * {@inheritdoc}
   */
  public function getFieldUrl() {
    return $this->field_url;
  }

  /**
   * {@inheritdoc}
   */
  public function getFieldsFilter() {
    return $this->fields_filter;
  }

  /**
   * {@inheritdoc}
   */
  public function getFieldsSort() {
    return $this->fields_sort;
  }

  /**
   * {@inheritdoc}
   */
  public function getFieldSortTable() {
    return $this->fields_sort_table;
  }

  /**
   * {@inheritdoc}
   */
  public function getFieldsFilterSearchable() {
    return $this->fields_filter_searchable;
  }

  /**
   * {@inheritdoc}
   */
  public function getFieldsFilterDisjunctive() {
    return $this->fields_filter_disjunctive;
  }

}
