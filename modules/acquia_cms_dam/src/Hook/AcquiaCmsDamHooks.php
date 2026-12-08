<?php

declare(strict_types=1);

namespace Drupal\acquia_cms_dam\Hook;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Hook\Attribute\Hook;

/**
 * Hook implementations for acquia_cms_dam.
 */
class AcquiaCmsDamHooks {

  /**
   * Constructs a new AcquiaCmsDamHooks instance.
   */
  public function __construct(
    protected ModuleHandlerInterface $moduleHandler,
    protected ConfigFactoryInterface $configFactory,
  ) {}

  /**
   * Implements hook_modules_installed().
   */
  #[Hook('modules_installed')]
  public function modulesInstalled(array $modules, bool $is_syncing): void {
    if (!$is_syncing) {
      $content_model = [
        'acquia_cms_article',
        'acquia_cms_event',
        'acquia_cms_page',
        'acquia_cms_person',
        'acquia_cms_place',
      ];
      if (in_array('acquia_cms_dam', $modules) || $content_model = array_intersect($modules, $content_model)) {
        foreach ($content_model as $module) {
          if ($this->moduleHandler->moduleExists($module)) {
            $node_type = explode('_', $module);
            // Update content type image field to support Acquia DAM.
            $this->updateContentTypeImageField(end($node_type));
          }
        }
        // Flush cache to reflect Acquia CMS DAM configs.
        drupal_flush_all_caches();
      }

      // Update site studio settings to use DAM media.
      if ($this->moduleHandler->moduleExists('acquia_cms_site_studio')) {
        $config = $this->configFactory->getEditable('cohesion.settings');
        $config->set('image_browser', [
          'config' => [
            'type' => 'medialib_imagebrowser',
            'dx8_entity_browser' => 'media_browser',
            'cohesion_media_lib_types' => [
              'image',
              'acquia_dam_image_asset',
            ],
          ],
          'content' => [
            'type' => 'medialib_imagebrowser',
            'dx8_entity_browser' => 'media_browser',
            'cohesion_media_lib_types' => [
              'image',
              'acquia_dam_image_asset',
            ],
          ],
        ]);
        $config->save();
      }
    }
  }

  /**
   * Updates content type image field configuration for DAM integration.
   *
   * @param string $node_type
   *   The node type.
   */
  protected function updateContentTypeImageField(string $node_type): void {
    if ($node_type) {
      $field = 'field.field.node.' . $node_type . '.field_' . $node_type . '_image';
      if ($field_config = $this->configFactory->getEditable($field)) {
        if (!array_intersect($field_config->get('dependencies.config'), ['media.type.acquia_dam_image_asset'])) {
          $field_config->set('dependencies.config', array_merge($field_config->get('dependencies.config'), ['media.type.acquia_dam_image_asset']));
        }
        if (!$field_config->get('settings.handler_settings.target_bundles.acquia_dam_image_asset')) {
          $field_config->set('settings.handler_settings.target_bundles.acquia_dam_image_asset', 'acquia_dam_image_asset');
        }
        if (!$field_config->get('settings.handler_settings.sort.direction')) {
          $field_config->set('settings.handler_settings.sort.direction', 'ASC');
        }
        $field_config->save();
      }
    }
  }

}
