<?php

declare(strict_types=1);

namespace Drupal\acquia_cms_place\Hook;

use Drupal\Core\Hook\Attribute\Hook;
use Drupal\user\RoleInterface;

/**
 * Hook implementations for acquia_cms_place.
 */
class AcquiaCmsPlaceHooks {

  /**
   * Implements hook_content_model_role_presave_alter().
   */
  #[Hook('content_model_role_presave_alter')]
  public function contentModelRolePresaveAlter(RoleInterface &$role): void {
    switch ($role->id()) {
      case 'content_author':
        foreach ([
          'create place content',
          'edit own place content',
          'delete own place content',
        ] as $permission) {
          $role->grantPermission($permission);
        }
        break;

      case 'content_editor':
        foreach (['edit any place content', 'delete any place content'] as $permission) {
          $role->grantPermission($permission);
        }
        break;
    }
  }

}
