<?php

declare(strict_types=1);

namespace Drupal\acquia_cms_search\Hook;

use Drupal\acquia_cms_search\Facade\AcquiaSearchFacade;
use Drupal\acquia_cms_search\Facade\FacetFacade;
use Drupal\acquia_cms_search\Facade\SearchFacade;
use Drupal\acquia_cms_search\Plugin\views\query\SearchApiQuery;
use Drupal\acquia_search\Helper\Runtime;
use Drupal\Core\DependencyInjection\ClassResolverInterface;
use Drupal\Core\DestructableInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\field\FieldConfigInterface;
use Drupal\node\NodeTypeInterface;
use Drupal\search_api\Entity\Index;
use Drupal\search_api\ServerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Hook implementations for acquia_cms_search.
 */
class AcquiaCmsSearchHooks {

  use StringTranslationTrait;

  /**
   * Constructs a new AcquiaCmsSearchHooks instance.
   */
  public function __construct(
    protected ModuleHandlerInterface $moduleHandler,
    protected ClassResolverInterface $classResolver,
    #[Autowire(service: 'search_api.post_request_indexing')]
    protected mixed $postRequestIndexer,
  ) {}

  /**
   * Implements hook_views_data().
   */
  #[Hook('views_data')]
  public function viewsData(): array {
    return [
      'views' => [
        'view_fallback' => [
          'title' => $this->t('Fallback view area'),
          'help' => $this->t('Insert a view inside an area if the search server is unavailable. If the view is not based on a Search API index, this behaves like a standard view area.'),
          'area' => [
            'id' => 'view_fallback',
          ],
        ],
      ],
    ];
  }

  /**
   * Implements hook_views_plugins_query_alter().
   */
  #[Hook('views_plugins_query_alter')]
  public function viewsPluginsQueryAlter(array &$definitions): void {
    if ($this->moduleHandler->moduleExists('facets_pretty_paths')) {
      $definitions['search_api_query']['class'] = SearchApiQuery::class;
    }
  }

  /**
   * Implements hook_views_plugins_cache_alter().
   */
  #[Hook('views_plugins_cache_alter')]
  public function viewsPluginsCacheAlter(array &$definitions): void {
    if (!isset($definitions['search_api_none'])) {
      $definitions['search_api_none_bc']['id'] = 'search_api_none';
      $definitions['search_api_none'] = $definitions['search_api_none_bc'];
    }
    unset($definitions['search_api_none_bc']);
  }

  /**
   * Implements hook_ENTITY_TYPE_insert() for node_type.
   */
  #[Hook('node_type_insert')]
  public function nodeTypeInsert(NodeTypeInterface $node_type): void {
    $this->classResolver->getInstanceFromDefinition(SearchFacade::class)->addNodeType($node_type);
  }

  /**
   * Implements hook_ENTITY_TYPE_insert() for field_config.
   */
  #[Hook('field_config_insert')]
  public function fieldConfigInsert(FieldConfigInterface $field_config): void {
    /** @var \Drupal\Core\Field\FieldConfigBase $field_storage */
    $field_storage = $field_config->getFieldStorageDefinition();

    if ($field_storage->getType() === 'text_with_summary' && $field_storage->id() === 'node.body') {
      $field_storage->setThirdPartySetting('acquia_cms_common', 'search_index', 'content')
        ->setThirdPartySetting('acquia_cms_common', 'search_label', 'Body')
        ->save();
    }

    if ($field_storage->getType() === 'entity_reference' && $field_storage->getSetting('target_type') === 'taxonomy_term') {
      $this->classResolver->getInstanceFromDefinition(SearchFacade::class)->addTaxonomyField($field_storage);
    }

    $allowed_fields_type = [
      'datetime',
      'string',
      'email',
      'telephone',
      'address',
      'text_with_summary',
    ];

    if (in_array($field_storage->getType(), $allowed_fields_type)) {
      $this->classResolver->getInstanceFromDefinition(SearchFacade::class)->addFields($field_storage);
    }
  }

  /**
   * Implements hook_entity_insert().
   */
  #[Hook('entity_insert')]
  public function entityInsert(): void {
    if ($this->postRequestIndexer instanceof DestructableInterface) {
      $this->postRequestIndexer->destruct();
    }
  }

  /**
   * Implements hook_ENTITY_TYPE_insert() for search_api_server.
   */
  #[Hook('search_api_server_insert')]
  public function searchApiServerInsert(ServerInterface $server): void {
    if (\Drupal::isConfigSyncing()) {
      return;
    }

    $indexes = Index::loadMultiple();
    /** @var \Drupal\search_api\IndexInterface $index */
    foreach ($indexes as $index) {
      if ($index->status() || $index->isServerEnabled()) {
        continue;
      }

      $server_name = $index->getThirdPartySetting('acquia_cms_common', 'search_server');
      if ($server_name && $server->id() === $server_name) {
        $index->setServer($server)
          ->enable()
          ->unsetThirdPartySetting('acquia_cms_common', 'search_server')
          ->save();
      }
    }
  }

  /**
   * Implements hook_config_schema_info_alter().
   */
  #[Hook('config_schema_info_alter')]
  public function configSchemaInfoAlter(array &$definitions): void {
    $key = 'node.type.*.third_party.acquia_cms_common';
    if (array_key_exists($key, $definitions)) {
      $definitions[$key]['mapping']['search_index'] = [
        'type' => 'string',
        'label' => 'The machine name of the search index to which this content type should be added',
      ];
    }
  }

  /**
   * Implements hook_ENTITY_TYPE_update() for search_api_server.
   */
  #[Hook('search_api_server_update')]
  public function searchApiServerUpdate(ServerInterface $entity): void {
    if ($this->moduleHandler->moduleExists('acquia_search') && Runtime::isAcquiaServer($entity)) {
      $this->classResolver->getInstanceFromDefinition(AcquiaSearchFacade::class)->submitSettingsForm();
    }
  }

  /**
   * Implements hook_form_FORM_ID_alter() for acquia_cms_search_form.
   */
  #[Hook('form_acquia_cms_search_form_alter')]
  public function formAcquiaCmsSearchFormAlter(array &$form): void {
    $form['#submit'][] = AcquiaSearchFacade::class . '::submitSettingsForm';
  }

  /**
   * Implements hook_modules_installed().
   */
  #[Hook('modules_installed')]
  public function modulesInstalled(array $modules, bool $is_syncing): void {
    if (!$is_syncing) {
      $this->addCategoryFacet($modules);
    }
  }

  /**
   * Adds search_category facet, if any acms search dependent module is installed.
   */
  public function addCategoryFacet(array $modules): void {
    $acquiaCmsSearchModules = [
      'acquia_cms_person',
      'acquia_cms_place',
      'acquia_cms_article',
      'acquia_cms_event',
      'acquia_cms_page',
    ];
    if (array_intersect($acquiaCmsSearchModules, $modules)) {
      $this->classResolver->getInstanceFromDefinition(FacetFacade::class)->addFacet([
        'id' => 'search_category',
        'name' => 'Category',
        'url_alias' => 'category',
        'field_identifier' => 'field_categories',
      ]);
    }
  }

}
