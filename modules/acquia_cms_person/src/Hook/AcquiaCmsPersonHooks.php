<?php

declare(strict_types=1);

namespace Drupal\acquia_cms_person\Hook;

use Drupal\Core\Hook\Attribute\Hook;
use Drupal\user\RoleInterface;

/**
 * Hook implementations for acquia_cms_person.
 */
class AcquiaCmsPersonHooks {

  /**
   * Implements hook_content_model_role_presave_alter().
   */
  #[Hook('content_model_role_presave_alter')]
  public function contentModelRolePresaveAlter(RoleInterface &$role): void {
    switch ($role->id()) {
      case 'content_author':
        foreach ([
          'create person content',
          'edit own person content',
          'delete own person content',
        ] as $permission) {
          $role->grantPermission($permission);
        }
        break;

      case 'content_editor':
        foreach (['edit any person content', 'delete any person content'] as $permission) {
          $role->grantPermission($permission);
        }
        break;
    }
  }

}
