<?php

declare(strict_types=1);

namespace Drupal\acquia_cms_event\Hook;

use Drupal\Core\Hook\Attribute\Hook;
use Drupal\user\RoleInterface;

/**
 * Hook implementations for acquia_cms_event.
 */
class AcquiaCmsEventHooks {

  /**
   * Implements hook_content_model_role_presave_alter().
   */
  #[Hook('content_model_role_presave_alter')]
  public function contentModelRolePresaveAlter(RoleInterface &$role): void {
    switch ($role->id()) {
      case 'content_author':
        foreach ([
          'create event content',
          'edit own event content',
          'delete own event content',
        ] as $permission) {
          $role->grantPermission($permission);
        }
        break;

      case 'content_editor':
        foreach (['edit any event content', 'delete any event content'] as $permission) {
          $role->grantPermission($permission);
        }
        break;
    }
  }

}
