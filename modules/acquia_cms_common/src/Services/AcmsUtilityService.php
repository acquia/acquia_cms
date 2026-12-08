<?php

namespace Drupal\acquia_cms_common\Services;

use Drupal\acquia_cms_common\Traits\CliBatchProcessTrait;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Config\StorageCacheInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Extension\ModuleExtensionList;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Drupal\Core\State\StateInterface;
use Drupal\editor\Entity\Editor;
use Symfony\Component\Yaml\Yaml;

/**
 * Defines a service for ACMS.
 */
class AcmsUtilityService {

  use CliBatchProcessTrait;

  /**
   * The module handler.
   *
   * @var \Drupal\Core\Extension\ModuleHandlerInterface
   */
  protected $moduleHandler;

  /**
   * The config factory.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected $configFactory;

  /**
   * The module preinstall triggered status.
   *
   * @var string
   *
   * @see \Drupal\acquia_cms_common\Services\AcmsUtilityService::setModulePreinstallTriggered()
   * @see acquia_cms_article_modules_installed()
   * @see acquia_cms_event_modules_installed()
   * @see acquia_cms_person_modules_installed()
   * @see acquia_cms_place_modules_installed()
   * @see acquia_cms_search_modules_installed()
   */
  protected static $modulePreinstallTriggered;

  /**
   * The state service.
   *
   * @var \Drupal\Core\State\StateInterface
   */
  protected $state;

  /**
   * The module extension list.
   *
   * @var \Drupal\Core\Extension\ModuleExtensionList
   */
  protected $moduleExtensionList;

  /**
   * The config storage.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected $configStorage;

  /**
   * The entity type manager.
   *
   * @var \Drupal\Core\Entity\EntityTypeManagerInterface
   */
  protected $entityTypeManager;

  /**
   * The logger factory.
   *
   * @var \Drupal\Core\Logger\LoggerChannelFactoryInterface
   */
  protected $loggerFactory;

  /**
   * Constructs a new AcmsService object.
   *
   * @param \Drupal\Core\Extension\ModuleHandlerInterface $moduleHandler
   *   The ModuleHandlerInterface.
   * @param \Drupal\Core\Config\ConfigFactoryInterface $config_factory
   *   The config factory.
   * @param \Drupal\Core\State\StateInterface $state
   *   The state service.
   * @param \Drupal\Core\Extension\ModuleExtensionList $moduleExtensionList
   *   The module extension list.
   * @param \Drupal\Core\Config\StorageCacheInterface $config_storage
   *   The config storage.
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager.
   * @param \Drupal\Core\Logger\LoggerChannelFactoryInterface $logger_factory
   *   The logger factory.
   */
  public function __construct(
    ModuleHandlerInterface $moduleHandler,
    ConfigFactoryInterface $config_factory,
    StateInterface $state,
    ModuleExtensionList $moduleExtensionList,
    StorageCacheInterface $config_storage,
    EntityTypeManagerInterface $entity_type_manager,
    LoggerChannelFactoryInterface $logger_factory,
  ) {
    $this->moduleHandler = $moduleHandler;
    $this->configFactory = $config_factory;
    $this->state = $state;
    $this->moduleExtensionList = $moduleExtensionList;
    $this->configStorage = $config_storage;
    $this->entityTypeManager = $entity_type_manager;
    $this->loggerFactory = $logger_factory;
  }

  /**
   * Fetch acquia cms profile with list of enabled modules of ACMS.
   */
  public function getAcquiaCmsModuleList(): array {
    $profile_modules = $this->moduleHandler->getModuleList();
    return array_filter($profile_modules, function ($key) {
      return str_starts_with($key, 'acquia_cms');
    }, ARRAY_FILTER_USE_KEY);
  }

  /**
   * Build and import site studio packages.
   */
  public function siteStudioPackageImport() {
    if ($this->moduleHandler->moduleExists('acquia_cms_site_studio')) {
      $config = $this->configFactory->get('cohesion.settings');
      if ($config->get('api_key') && $config->get('organization_key')) {
        batch_set(_acquia_cms_site_studio_install_initialize());
        _acquia_cms_site_studio_import_ui_kit();
        _acquia_cms_site_studio_update_settings();
        $this->processBatchInCli();
      }
    }
  }

  /**
   * Validates an array of config data that contains dependency information.
   *
   * Copied from Drupal/Core/Config/ConfigInstaller.php.
   *
   * @param string $config_name
   *   The name of the configuration object that is being validated.
   * @param array $data
   *   Configuration data.
   * @param array $enabled_extensions
   *   A list of all the currently enabled modules and themes.
   * @param array $all_config
   *   A list of all the active configuration names.
   *
   * @return bool
   *   TRUE if all dependencies are present, FALSE otherwise.
   */
  public function validateDependencies(string $config_name, array $data, array $enabled_extensions, array $all_config): bool {
    if (!isset($data['dependencies'])) {
      // Simple config or a config entity without dependencies.
      [$provider] = explode('.', $config_name, 2);
      return in_array($provider, $enabled_extensions, TRUE);
    }

    $missing = $this->getMissingDependencies($config_name, $data, $enabled_extensions, $all_config);
    return empty($missing);
  }

  /**
   * Returns an array of missing dependencies for a config object.
   *
   * Copied from Drupal/Core/Config/ConfigInstaller.php.
   *
   * @param string $config_name
   *   The name of the configuration object that is being validated.
   * @param array $data
   *   Configuration data.
   * @param array $enabled_extensions
   *   A list of all the currently enabled modules and themes.
   * @param array $all_config
   *   A list of all the active configuration names.
   *
   * @return array
   *   A list of missing config dependencies.
   */
  protected function getMissingDependencies(string $config_name, array $data, array $enabled_extensions, array $all_config): array {
    $missing = [];
    if (isset($data['dependencies'])) {
      [$provider] = explode('.', $config_name, 2);
      $all_dependencies = $data['dependencies'];

      // Ensure enforced dependencies are included.
      if (isset($all_dependencies['enforced'])) {
        $all_dependencies = array_merge($all_dependencies, $data['dependencies']['enforced']);
        unset($all_dependencies['enforced']);
      }
      // Ensure the configuration entity type provider is in the list of
      // dependencies.
      if (!isset($all_dependencies['module']) || !in_array($provider, $all_dependencies['module'])) {
        $all_dependencies['module'][] = $provider;
      }

      foreach ($all_dependencies as $type => $dependencies) {
        $list_to_check = [];
        switch ($type) {
          case 'module':
          case 'theme':
            $list_to_check = $enabled_extensions;
            break;

          case 'config':
            $list_to_check = $all_config;
            break;
        }
        if (!empty($list_to_check)) {
          $missing = array_merge($missing, array_diff($dependencies, $list_to_check));
        }
      }
    }

    return $missing;
  }

  /**
   * Gets the list of enabled extensions including both modules and themes.
   *
   * Copied from Drupal/Core/Config/ConfigInstaller.php.
   *
   * @return array
   *   A list of enabled extensions which includes both modules and themes.
   */
  public function getEnabledExtensions(): array {
    // Read enabled extensions directly from configuration to avoid circular
    // dependencies on ModuleHandler and ThemeHandler.
    $extension_config = $this->configFactory->get('core.extension');
    $enabled_extensions = (array) $extension_config->get('module');
    $enabled_extensions += (array) $extension_config->get('theme');
    // Core can provide configuration.
    $enabled_extensions['core'] = 'core';
    return array_keys($enabled_extensions);
  }

  /**
   * Set module preinstall triggered state variable.
   *
   * As service will be rebuild during the module install,
   * set a private static variable is used to store this information.
   *
   * @param string $module
   *   The module name.
   */
  public function setModulePreinstallTriggered(string $module) {
    static::$modulePreinstallTriggered = $module;
  }

  /**
   * Get module preinstall triggered state variable.
   *
   * @return string|null
   *   The module name or null.
   */
  public function getModulePreinstallTriggered(): ?string {
    if (static::$modulePreinstallTriggered !== NULL) {
      return static::$modulePreinstallTriggered;
    }
    return NULL;
  }

  /**
   * Get selected starter-kit.
   *
   * @return string|null
   *   The starter-kit name or null.
   */
  public function getStarterKit(): ?string {
    // List of available starter kits.
    $starter_kits = [
      'acquia_cms_enterprise_low_code' => 'Acquia CMS Enterprise Low Code',
      'acquia_cms_headless' => 'Acquia CMS Headless' ,
      'acquia_cms_community' => 'Acquia CMS Community',
      'acquia_cms_existing_site' => 'Acquia CMS Existing Site',
      'no_starter_kit' => 'Custom Installation',
    ];

    // Check for the starter kit selection.
    $starter_kit = $this->configFactory->get('acquia_cms_common.settings')->get('starter_kit_name');
    if ($starter_kit) {
      // Return starter-kit value.
      return $starter_kits[$starter_kit];
    }

    return NULL;
  }

  /**
   * Writes configuration from a module's config/optional directory.
   */
  public function rewriteConfiguration(string $config, string $module): void {
    $module_path = $this->moduleExtensionList->getPath($module);
    $module_path .= '/config/optional/' . $config . '.yml';
    $content = file_get_contents($module_path);
    $parsed_yml = Yaml::parse($content);

    $this->configStorage->write($config, $parsed_yml);
  }

  /**
   * Updates a view's display_options style to cohesion_layout.
   */
  public function updateViewDisplayOptionsStyle(string $view_name, string $display_id = 'default', ?string $views_template = NULL): void {
    $view_storage = $this->entityTypeManager->getStorage('view');
    /** @var \Drupal\views\ViewEntityInterface|null $view */
    $view = $view_storage->load($view_name);
    if (!$view) {
      return;
    }
    $display = &$view->getDisplay($display_id);
    $style_type = $display['display_options']['style']['type'] ?? NULL;
    if ($style_type && $style_type !== 'cohesion_layout') {
      $display['display_options']['style']['type'] = 'cohesion_layout';
      $display['display_options']['style']['options'] = [
        'views_template' => $views_template ?? 'view_tpl_' . $view_name,
        'master_template' => 'master_template_boxed',
      ];
      $view_storage->save($view);
    }
  }

  /**
   * Updates configuration keys if their values differ.
   */
  public function updatePageConfigurations(string $config_name, array $configurations): void {
    $config = $this->configFactory->getEditable($config_name);
    $need_save = FALSE;
    if ($config) {
      foreach ($configurations as $key => $value) {
        if ($config->get($key) != $value) {
          $config->set($key, $value);
          $need_save = TRUE;
        }
      }
      if ($need_save) {
        $config->save();
      }
    }
  }

  /**
   * Rewrites filtered_html & full_html text editor configurations.
   */
  public function editorConfigRewrite(bool $include_imce_plugin = FALSE): void {
    $editors = [
      'filtered_html',
      'full_html',
    ];
    foreach ($editors as $editor) {
      try {
        $editorObject = $this->entityTypeManager->getStorage('editor')->load($editor);
        if ($editorObject instanceof Editor) {
          $settings = $editorObject->getSettings();
          $items = &$settings['toolbar']['items'];
          $plugins = &$settings['plugins'];
          if (!in_array('drupalMedia', $items)) {
            $items[] = 'drupalMedia';
          }
          if ($include_imce_plugin && !in_array('imce_image', $items)) {
            $items[] = 'imce_image';
          }
          if (!in_array('<drupal-media data-align data-caption title>', $plugins['ckeditor5_sourceEditing']['allowed_tags'])) {
            $plugins['ckeditor5_sourceEditing']['allowed_tags'][] = '<drupal-media data-align data-caption title>';
          }
          if (isset($plugins['media_media']['allow_view_mode_override']) &&
            $plugins['media_media']['allow_view_mode_override'] === FALSE) {
            $plugins['media_media']['allow_view_mode_override'] = TRUE;
          }
          $editorObject->setSettings($settings)->save();
        }
      }
      catch (\Exception $e) {
        $this->loggerFactory->get('acquia_cms_config_rewrite')->error($e->getMessage());
      }
    }
  }

}
