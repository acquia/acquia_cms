<?php

declare(strict_types=1);

namespace Drupal\acquia_cms_article\Hook;

use Drupal\Core\Hook\Attribute\Hook;
use Drupal\user\RoleInterface;

/**
 * Hook implementations for acquia_cms_article.
 */
class AcquiaCmsArticleHooks {

  /**
   * Implements hook_content_model_role_presave_alter().
   */
  #[Hook('content_model_role_presave_alter')]
  public function contentModelRolePresaveAlter(RoleInterface &$role): void {
    switch ($role->id()) {
      case 'content_author':
        foreach ([
          'create article content',
          'edit own article content',
          'delete own article content',
        ] as $permission) {
          $role->grantPermission($permission);
        }
        break;

      case 'content_editor':
        foreach (['edit any article content', 'delete any article content'] as $permission) {
          $role->grantPermission($permission);
        }
        break;
    }
  }

}
