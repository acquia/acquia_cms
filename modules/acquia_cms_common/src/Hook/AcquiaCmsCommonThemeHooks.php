<?php

declare(strict_types=1);

namespace Drupal\acquia_cms_common\Hook;

use Drupal\acquia_cms_common\Services\AcmsUtilityService;
use Drupal\Component\Utility\DeprecationHelper;
use Drupal\Core\Extension\ModuleExtensionList;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Path\CurrentPathStack;
use Drupal\Core\Render\RendererInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\imce\Imce;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Theme and preprocess hook implementations for acquia_cms_common.
 */
class AcquiaCmsCommonThemeHooks {

  use StringTranslationTrait;

  /**
   * Constructs a new AcquiaCmsCommonThemeHooks instance.
   */
  public function __construct(
    #[Autowire(service: 'path.current')]
    protected CurrentPathStack $currentPath,
    protected ModuleHandlerInterface $moduleHandler,
    #[Autowire(service: 'acquia_cms_common.utility')]
    protected AcmsUtilityService $acmsUtility,
    protected RendererInterface $renderer,
    protected ModuleExtensionList $moduleExtensionList,
  ) {}

  /**
   * Implements hook_preprocess_HOOK() for html.
   */
  #[Hook('preprocess_html')]
  public function preprocessHtml(array &$variables): void {
    $path = $this->currentPath->getPath();
    if ($this->moduleHandler->moduleExists('imce') && Imce::access() && $path == '/imce') {
      $variables['attributes']['class'][] = 'acquia-cms';
      $variables['#attached']['library'][] = 'acquia_cms_common/imce';
    }
  }

  /**
   * Implements hook_theme().
   */
  #[Hook('theme')]
  public function theme(array $existing, string $type, string $theme, string $path): array {
    return [
      'status_report_general_info_starter_kit' => [
        'template' => 'status-report-general-info-starter-kit',
        'path' => $path . '/templates',
        'variables' => [
          'acquia_cms' => NULL,
        ],
      ],
      'page__system__403' => [
        'template' => 'page--system--403',
        'path' => $path . '/templates',
        'variables' => [
          'headline' => $this->t('Access denied!'),
          'message' => $this->t('You are not authorized to access this page.'),
          'button_home' => $this->t('Back to home'),
          'button_search' => NULL,
        ],
      ],
      'page__system__404' => [
        'template' => 'page--system--404',
        'path' => $path . '/templates',
        'variables' => [
          'headline' => $this->t('Whoops!'),
          'message' => $this->t("We can't find the page you are looking for. You may find what you need on the home page:"),
          'button_home' => $this->t('Back to home'),
          'button_search' => NULL,
        ],
      ],
    ];
  }

  /**
   * Implements hook_preprocess_HOOK() for status_report_general_info.
   */
  #[Hook('preprocess_status_report_general_info')]
  public function preprocessStatusReportGeneralInfo(array &$variables): void {
    if ($starter_kit = $this->acmsUtility->getStarterKit()) {
      $starter_kit_template = [
        '#theme' => 'status_report_general_info_starter_kit',
        '#acquia_cms' => [
          'starter_kit' => $starter_kit,
        ],
      ];
      $starter_kit_element = DeprecationHelper::backwardsCompatibleCall(
        \Drupal::VERSION,
        '10.3.0',
        fn () => $this->renderer->renderInIsolation($starter_kit_template),
        fn () => $this->renderer->renderPlain($starter_kit_template),
      );

      $variables['drupal']['description'] = [
        '#markup' => isset($variables['drupal']['description']) ? $starter_kit_element . $variables['drupal']['description'] : $starter_kit_element,
      ];
    }
  }

  /**
   * Implements hook_preprocess_HOOK() for maintenance_page.
   */
  #[Hook('preprocess_maintenance_page')]
  public function preprocessMaintenancePage(array &$variables): void {
    $acquia_cms_path = $this->moduleExtensionList->getPath('acquia_cms_common');
    $variables['install_page_logo_path'] = '/' . $acquia_cms_path . '/acquia_cms.png';
  }

}
