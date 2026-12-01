<?php

declare(strict_types=1);

namespace Drupal\acquia_cms_page\Hook;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\user\RoleInterface;

/**
 * Hook implementations for acquia_cms_page.
 */
class AcquiaCmsPageHooks {

  /**
   * Constructs a new AcquiaCmsPageHooks instance.
   */
  public function __construct(
    protected ConfigFactoryInterface $configFactory,
  ) {}

  /**
   * Implements hook_modules_installed().
   */
  #[Hook('modules_installed')]
  public function modulesInstalled(array $modules, bool $is_syncing): void {
    if ($is_syncing) {
      return;
    }
    // Update the label and description of 'body' field for 'page' content type
    // if the 'acquia_cms_site_studio' module is installed.
    // This is to ensure that the field is correctly labeled for search purposes.
    if (in_array('acquia_cms_site_studio', $modules)) {
      $config = $this->configFactory->getEditable('field.field.node.page.body');
      if ($config && !$config->isNew()) {
        $config->set('label', 'Search Description')
          ->set('description', 'A short description or teaser which will be displayed in search results.')
          ->save();
      }
    }
  }

  /**
   * Implements hook_content_model_role_presave_alter().
   */
  #[Hook('content_model_role_presave_alter')]
  public function contentModelRolePresaveAlter(RoleInterface &$role): void {
    switch ($role->id()) {
      case 'content_author':
        foreach ([
          'create page content',
          'edit own page content',
          'delete own page content',
        ] as $permission) {
          $role->grantPermission($permission);
        }
        break;

      case 'content_editor':
        foreach (['edit any page content', 'delete any page content'] as $permission) {
          $role->grantPermission($permission);
        }
        break;
    }
  }

}
