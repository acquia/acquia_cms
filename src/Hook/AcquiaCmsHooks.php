<?php

declare(strict_types=1);

namespace Drupal\acquia_cms\Hook;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Hook\Attribute\Hook;

/**
 * General hook implementations for acquia_cms.
 */
class AcquiaCmsHooks {

  /**
   * Constructs a new AcquiaCmsHooks instance.
   */
  public function __construct(
    protected ConfigFactoryInterface $configFactory,
  ) {}

  /**
   * Implements hook_form_FORM_ID_alter() for user_login_form.
   */
  #[Hook('form_user_login_form_alter')]
  public function formUserLoginFormAlter(array &$form): void {
    if ($this->configFactory->get('acquia_cms.settings')->get('user_login_redirection')) {
      $form['#submit'][] = '\Drupal\acquia_cms\RedirectHandler::submitForm';
    }
  }

}
