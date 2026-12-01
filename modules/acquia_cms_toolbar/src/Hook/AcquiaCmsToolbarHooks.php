<?php

declare(strict_types=1);

namespace Drupal\acquia_cms_toolbar\Hook;

use Acquia\DrupalEnvironmentDetector\AcquiaDrupalEnvironmentDetector as Environment;
use Drupal\acquia_cms_toolbar\EntityOperations\PermissionManager;
use Drupal\Core\DependencyInjection\ClassResolverInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Session\AccountProxyInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\Url;
use Drupal\user\RoleInterface;

/**
 * Hook implementations for acquia_cms_toolbar.
 */
class AcquiaCmsToolbarHooks {

  use StringTranslationTrait;

  /**
   * Constructs a new AcquiaCmsToolbarHooks instance.
   */
  public function __construct(
    protected AccountProxyInterface $currentUser,
    protected ClassResolverInterface $classResolver,
  ) {}

  /**
   * Implements hook_preprocess_HOOK() for html.
   */
  #[Hook('preprocess_html')]
  public function preprocessHtml(array &$variables): void {
    $environment_indicator_settings = $this->getEnvironmentIndicatorColorConfig();
    $variables['attributes']['class'][] = 'acquia-cms-toolbar';
    $variables['attributes']['class'][] = 'acquia-cms-' . $environment_indicator_settings['environment'];
  }

  /**
   * Implements hook_preprocess_HOOK() for page.
   */
  #[Hook('preprocess_page')]
  public function preprocessPage(array &$variables): void {
    $toolbar_access = $this->currentUser->hasPermission('access toolbar') ?? FALSE;

    if ($toolbar_access) {
      $variables['#attached']['library'][] = 'acquia_cms_toolbar/toolbar_styles';
    }
  }

  /**
   * Implements hook_toolbar_alter().
   */
  #[Hook('toolbar_alter')]
  public function toolbarAlter(array &$items): void {
    if (isset($items['user'], $items['admin_toolbar_tools'])) {
      $items['user']['#wrapper_attributes']['class'] = ['user-toolbar-tab'];
      $items['admin_toolbar_tools']['#attached']['library'][] = 'acquia_cms_toolbar/styling';
    }
  }

  /**
   * Implements hook_toolbar().
   */
  #[Hook('toolbar')]
  public function toolbar(): array {
    $environment_indicator_settings = $this->getEnvironmentIndicatorColorConfig();
    $items['environment_indicator'] = [
      '#type' => 'toolbar_item',
      '#weight' => 125,
      'tab' => [
        '#type' => 'link',
        '#title' => $environment_indicator_settings['name'],
        '#url' => Url::fromRoute('<front>'),
        '#attributes' => [
          'title' => $this->t('Environments'),
          'class' => [
            'toolbar-icon',
            'toolbar-icon-environment',
            $environment_indicator_settings['environment'],
          ],
        ],
      ],
    ];

    return $items;
  }

  /**
   * Implements hook_ENTITY_TYPE_insert() for user_role.
   */
  #[Hook('user_role_insert')]
  public function userRoleInsert(RoleInterface $role): void {
    if (!$role->isSyncing()) {
      $this->classResolver->getInstanceFromDefinition(PermissionManager::class)
        ->grantPermissionToRoles([$role->id()]);
    }
  }

  /**
   * Gets environment indicator settings for current environment.
   */
  protected function getEnvironmentIndicatorColorConfig(): array {
    $environment_indicator['name'] = 'Local';
    $environment_indicator['environment'] = 'environment-local';

    if (Environment::isAhEnv()) {
      $environment_indicator['name'] = ucfirst(Environment::getAhEnv());

      if (Environment::isAhIdeEnv()) {
        $environment_indicator['environment'] = 'environment-ide';
      }
      if (Environment::isAhDevEnv()) {
        $environment_indicator['environment'] = 'environment-dev';
      }
      if (Environment::isAhStageEnv()) {
        $environment_indicator['environment'] = 'environment-stage';
      }
      if (Environment::isAhProdEnv()) {
        $environment_indicator['environment'] = 'environment-prod';
      }
    }

    return $environment_indicator;
  }

}
