<?php

declare(strict_types=1);

namespace Drupal\acquia_cms_audio\Hook;

use Drupal\Core\Hook\Attribute\Hook;
use Drupal\user\RoleInterface;

/**
 * Hook implementations for acquia_cms_audio.
 */
class AcquiaCmsAudioHooks {

  /**
   * Implements hook_content_model_role_presave_alter().
   */
  #[Hook('content_model_role_presave_alter')]
  public function contentModelRolePresaveAlter(RoleInterface &$role): void {
    switch ($role->id()) {
      case 'content_author':
        foreach ([
          'create audio media',
          'edit own audio media',
          'delete own audio media',
        ] as $permission) {
          $role->grantPermission($permission);
        }
        break;

      case 'content_editor':
        foreach (['edit any audio media', 'delete any audio media'] as $permission) {
          $role->grantPermission($permission);
        }
        break;
    }
  }

}
