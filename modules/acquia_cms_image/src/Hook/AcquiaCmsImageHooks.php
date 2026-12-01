<?php

declare(strict_types=1);

namespace Drupal\acquia_cms_image\Hook;

use Drupal\acquia_cms_common\Services\AcmsUtilityService;
use Drupal\acquia_cms_image\SiteLogo;
use Drupal\Core\DependencyInjection\ClassResolverInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\user\RoleInterface;

/**
 * Hook implementations for acquia_cms_image.
 */
class AcquiaCmsImageHooks {

  /**
   * Constructs a new AcquiaCmsImageHooks instance.
   */
  public function __construct(
    protected ClassResolverInterface $classResolver,
    protected AcmsUtilityService $acmsUtility,
  ) {}

  /**
   * Implements hook_modules_installed().
   */
  #[Hook('modules_installed')]
  public function modulesInstalled(array $modules, bool $is_syncing): void {
    if (!$is_syncing && in_array('acquia_cms_image', $modules)) {
      $this->acmsUtility->editorConfigRewrite(TRUE);
      $this->classResolver->getInstanceFromDefinition(SiteLogo::class)->createLogo()->setLogo();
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
          'create image media',
          'edit own image media',
          'delete own image media',
        ] as $permission) {
          $role->grantPermission($permission);
        }
        break;

      case 'content_editor':
        foreach (['edit any image media', 'delete any image media'] as $permission) {
          $role->grantPermission($permission);
        }
        break;
    }
  }

}
