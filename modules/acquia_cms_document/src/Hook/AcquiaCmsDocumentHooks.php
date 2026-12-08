<?php

declare(strict_types=1);

namespace Drupal\acquia_cms_document\Hook;

use Drupal\Core\Hook\Attribute\Hook;
use Drupal\user\RoleInterface;

/**
 * Hook implementations for acquia_cms_document.
 */
class AcquiaCmsDocumentHooks {

  /**
   * Implements hook_content_model_role_presave_alter().
   */
  #[Hook('content_model_role_presave_alter')]
  public function contentModelRolePresaveAlter(RoleInterface &$role): void {
    switch ($role->id()) {
      case 'content_author':
        foreach ([
          'create document media',
          'edit own document media',
          'delete own document media',
        ] as $permission) {
          $role->grantPermission($permission);
        }
        break;

      case 'content_editor':
        foreach (['edit any document media', 'delete any document media'] as $permission) {
          $role->grantPermission($permission);
        }
        break;
    }
  }

}
