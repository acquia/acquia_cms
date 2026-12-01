<?php

declare(strict_types=1);

namespace Drupal\acquia_cms_starter\Install\Requirements;

use Drupal\Core\Extension\InstallRequirementsInterface;
use Drupal\Core\Extension\Requirement\RequirementSeverity;
use Drupal\Core\StringTranslation\StringTranslationTrait;

/**
 * Install-time requirements for the Acquia CMS Starter module.
 */
class AcquiaCmsStarterRequirements implements InstallRequirementsInterface {

  use StringTranslationTrait;

  /**
   * {@inheritdoc}
   */
  public static function getRequirements(): array {
    $requirements = [];

    // Block install if the Google Maps API keys aren't set in the Geocoder
    // provider.
    $entity_type_manager = \Drupal::entityTypeManager();
    if ($entity_type_manager->hasDefinition('geocoder_provider')) {
      /** @var \Drupal\geocoder\GeocoderProviderInterface|null $provider */
      $provider = $entity_type_manager->getStorage('geocoder_provider')
        ->load('googlemaps');

      if ($provider) {
        $configuration = $provider->get('configuration');
        if (empty($configuration['apiKey'])) {
          // If the install is via Drush, just assume the user knows what
          // they're doing and display a warning.
          if (PHP_SAPI === 'cli') {
            $requirements['acquia_cms_starter_google_maps_api_key'] = [
              'title' => t('Google Maps API Key is missing!'),
              'description' => t("The Google API key is not set, and you will see errors below. They're technically harmless, but the maps will not work. You can set the key later and resave your starter content to generate them."),
              'severity' => RequirementSeverity::Warning,
            ];
          }
        }
      }
    }

    return $requirements;
  }

}
