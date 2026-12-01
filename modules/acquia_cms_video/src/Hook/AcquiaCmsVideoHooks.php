<?php

declare(strict_types=1);

namespace Drupal\acquia_cms_video\Hook;

use Drupal\Core\Hook\Attribute\Hook;
use Drupal\user\RoleInterface;

/**
 * Hook implementations for acquia_cms_video.
 */
class AcquiaCmsVideoHooks {

  /**
   * Implements hook_content_model_role_presave_alter().
   */
  #[Hook('content_model_role_presave_alter')]
  public function contentModelRolePresaveAlter(RoleInterface &$role): void {
    switch ($role->id()) {
      case 'content_author':
        foreach ([
          'create video media',
          'edit own video media',
          'delete own video media',
        ] as $permission) {
          $role->grantPermission($permission);
        }
        break;

      case 'content_editor':
        foreach (['edit any video media', 'delete any video media'] as $permission) {
          $role->grantPermission($permission);
        }
        break;
    }
  }

}
