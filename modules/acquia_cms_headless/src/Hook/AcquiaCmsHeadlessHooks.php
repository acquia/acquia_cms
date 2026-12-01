<?php

declare(strict_types=1);

namespace Drupal\acquia_cms_headless\Hook;

use Drupal\Core\Hook\Attribute\Hook;
use Drupal\user\RoleInterface;

/**
 * Hook implementations for acquia_cms_headless.
 */
class AcquiaCmsHeadlessHooks {

  /**
   * Implements hook_content_model_role_presave_alter().
   */
  #[Hook('content_model_role_presave_alter')]
  public function contentModelRolePresaveAlter(RoleInterface &$role): void {
    $role_id = $role->id();
    switch ($role->id()) {
      case 'content_administrator':
      case 'content_author':
      case 'content_editor':
        $user = user_load_by_name('headless');
        $user->addRole($role_id);
        $user->save();
        break;
    }
  }

  /**
   * Implements hook_field_formatter_info_alter().
   */
  #[Hook('field_formatter_info_alter')]
  public function fieldFormatterInfoAlter(array &$info): void {
    if (isset($info['oembed'])) {
      $info['oembed']['class'] = 'Drupal\acquia_cms_headless\Plugin\Field\FieldFormatter\OEmbedAdvanceFormatter';
    }
  }

}
