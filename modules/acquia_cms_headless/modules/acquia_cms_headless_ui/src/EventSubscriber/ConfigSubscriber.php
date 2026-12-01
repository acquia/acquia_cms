<?php

namespace Drupal\acquia_cms_headless_ui\EventSubscriber;

use Drupal\acquia_cms_common\Services\AcmsUtilityService;
use Drupal\Core\Config\ConfigCrudEvent;
use Drupal\Core\Config\ConfigEvents;
use Drupal\Core\Menu\LocalTaskManager;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Reacts to config-related events.
 *
 * @internal
 *   This is an internal part of Acquia CMS Headless and may be changed or
 *   removed at any time without warning. External code should not extend or
 *   use this class in any way!
 */
final class ConfigSubscriber implements EventSubscriberInterface {

  /**
   * The local task plugin manager.
   *
   * @var \Drupal\Core\Menu\LocalTaskManager
   */
  private $localTaskManager;

  /**
   * The Acquia CMS utility service.
   *
   * @var \Drupal\acquia_cms_common\Services\AcmsUtilityService
   */
  private $acmsUtilityService;

  /**
   * ConfigSubscriber constructor.
   *
   * @param \Drupal\Core\Menu\LocalTaskManager $local_task_manager
   *   The local task plugin manager.
   * @param \Drupal\acquia_cms_common\Services\AcmsUtilityService $acms_utility_service
   *   The Acquia CMS utility service.
   */
  public function __construct(LocalTaskManager $local_task_manager, AcmsUtilityService $acms_utility_service) {
    $this->localTaskManager = $local_task_manager;
    $this->acmsUtilityService = $acms_utility_service;
  }

  /**
   * Reacts when configuration is saved.
   *
   * @param \Drupal\Core\Config\ConfigCrudEvent $event
   *   The event object.
   */
  public function onSave(ConfigCrudEvent $event) {
    $name = $event->getConfig()->getName();

    if ($name === 'media.settings' && $event->isChanged('standalone_url')) {
      $this->localTaskManager->clearCachedDefinitions();
    }
    // Prevent system front page to get overridden
    // if pure headless mode is on.
    if ($name === 'system.site') {
      $this->acmsUtilityService->updatePageConfigurations('system.site', [
        'page.front' => '/frontpage',
      ]);
    }
  }

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents(): array {
    return [
      ConfigEvents::SAVE => 'onSave',
    ];
  }

}
