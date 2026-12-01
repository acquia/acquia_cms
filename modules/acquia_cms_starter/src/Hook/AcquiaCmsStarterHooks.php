<?php

declare(strict_types=1);

namespace Drupal\acquia_cms_starter\Hook;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Extension\ModuleInstallerInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Messenger\MessengerInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpKernel\KernelInterface;

/**
 * Hook implementations for acquia_cms_starter.
 */
class AcquiaCmsStarterHooks {

  use StringTranslationTrait;

  /**
   * Constructs a new AcquiaCmsStarterHooks instance.
   */
  public function __construct(
    protected EntityTypeManagerInterface $entityTypeManager,
    protected MessengerInterface $messenger,
    protected ModuleHandlerInterface $moduleHandler,
    #[Autowire(service: 'kernel')]
    protected KernelInterface $kernel,
    protected ModuleInstallerInterface $moduleInstaller,
  ) {}

  /**
   * Implements hook_modules_installed().
   */
  #[Hook('modules_installed')]
  public function modulesInstalled(array $modules, bool $is_syncing): void {
    if (!$is_syncing) {
      if ($this->entityTypeManager->hasDefinition('geocoder_provider')) {
        /** @var \Drupal\geocoder\GeocoderProviderInterface|null $provider */
        $provider = $this->entityTypeManager->getStorage('geocoder_provider')
          ->load('googlemaps');

        if ($provider) {
          $configuration = $provider->get('configuration');
          if (empty($configuration['apiKey']) && PHP_SAPI !== 'cli') {
            $this->messenger->addWarning($this->t('The Google API key is not set, and you will see warnings below. They are technically harmless, but the maps will not work. You can set the key later <a href="@url">here</a> and resave your starter content to generate them.', [
              '@url' => '/admin/tour/dashboard',
            ]));
          }
        }
      }

      if ($this->moduleHandler->moduleExists('acquia_cms_page') && $this->moduleHandler->moduleExists('acquia_cms_site_studio')) {
        $this->kernel->rebuildContainer();
        $this->moduleInstaller->install(['acquia_cms_site_studio_content']);
      }
    }
  }

}
