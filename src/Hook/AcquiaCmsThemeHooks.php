<?php

declare(strict_types=1);

namespace Drupal\acquia_cms\Hook;

use Drupal\Core\Extension\ModuleExtensionList;
use Drupal\Core\Hook\Attribute\Hook;

/**
 * Theme and preprocess hook implementations for acquia_cms.
 */
class AcquiaCmsThemeHooks {

  /**
   * Constructs a new AcquiaCmsThemeHooks instance.
   */
  public function __construct(
    protected ModuleExtensionList $moduleExtensionList,
  ) {}

  /**
   * Implements hook_preprocess_HOOK() for status_report_general_info.
   */
  #[Hook('preprocess_status_report_general_info')]
  public function preprocessStatusReportGeneralInfo(array &$variables): void {
    $extensionInfo = $this->moduleExtensionList->getExtensionInfo('acquia_cms');
    $variables['acquia_cms']['value'] = $extensionInfo['version'];
  }

  /**
   * Implements hook_preprocess_HOOK() for maintenance_page.
   */
  #[Hook('preprocess_maintenance_page')]
  public function preprocessMaintenancePage(array &$variables): void {
    $variables['#attached']['library'][] = 'seven/install-page';
    $acquia_cms_path = $this->moduleExtensionList->getPath('acquia_cms');
    $variables['install_page_logo_path'] = '/' . $acquia_cms_path . '/acquia_cms.png';
  }

}
