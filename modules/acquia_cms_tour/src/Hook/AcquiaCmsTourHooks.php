<?php

declare(strict_types=1);

namespace Drupal\acquia_cms_tour\Hook;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\State\StateInterface;
use Drupal\user\RoleInterface;

/**
 * Hook implementations for acquia_cms_tour.
 */
class AcquiaCmsTourHooks {

  /**
   * Constructs a new AcquiaCmsTourHooks instance.
   */
  public function __construct(
    protected StateInterface $state,
    protected EntityTypeManagerInterface $entityTypeManager,
  ) {}

  /**
   * Implements hook_menu_links_discovered_alter().
   */
  #[Hook('menu_links_discovered_alter')]
  public function menuLinksDiscoveredAlter(array &$links): void {
    if (array_key_exists('help.main', $links)) {
      $links['help.main']['route_name'] = $links['acquia_cms_tour.tour']['route_name'];
      $links['help.main']['title'] = $links['acquia_cms_tour.tour']['title'];
      unset($links['acquia_cms_tour.tour']);
    }
  }

  /**
   * Implements hook_theme().
   */
  #[Hook('theme')]
  public function theme(): array {
    return [
      'acquia_cms_tour_checklist_form' => [
        'render element' => 'form',
      ],
      'acquia_cms_tour_title_markup' => [
        'variables' => [
          'module_name' => NULL,
          'current_step' => NULL,
        ],
      ],
      'acquia_cms_starter_kit_title_markup' => [
        'variables' => [
          'label' => NULL,
        ],
      ],
    ];
  }

  /**
   * Implements hook_modules_uninstalled().
   */
  #[Hook('modules_uninstalled')]
  public function modulesUninstalled(array $modules): void {
    foreach ($modules as $module) {
      $this->state->delete('acms_' . $module . '_configured');
    }
  }

  /**
   * Implements hook_ENTITY_TYPE_insert() for user_role.
   */
  #[Hook('user_role_insert')]
  public function userRoleInsert(RoleInterface $role): void {
    if (!$role->isSyncing() && $role->id() == 'content_administrator') {
      $role = $this->entityTypeManager->getStorage('user_role')->load('content_administrator');
      $role->grantPermission('access acquia cms tour dashboard')->trustData()->save();
    }
  }

}
