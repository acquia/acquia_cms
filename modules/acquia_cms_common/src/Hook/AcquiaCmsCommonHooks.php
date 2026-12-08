<?php

declare(strict_types=1);

namespace Drupal\acquia_cms_common\Hook;

use Acquia\DrupalEnvironmentDetector\AcquiaDrupalEnvironmentDetector as Environment;
use Drupal\acquia_cms_common\Facade\MetatagFacade;
use Drupal\acquia_cms_common\Facade\PermissionFacade;
use Drupal\acquia_cms_common\Facade\SitemapFacade;
use Drupal\acquia_cms_common\Facade\WorkflowFacade;
use Drupal\acquia_cms_common\Services\AcmsUtilityService;
use Drupal\Core\Breadcrumb\Breadcrumb;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Config\ConfigInstallerInterface;
use Drupal\Core\DependencyInjection\ClassResolverInterface;
use Drupal\Core\Extension\ExtensionPathResolver;
use Drupal\Core\Extension\ModuleExtensionList;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Installer\InstallerKernel;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\node\NodeTypeInterface;
use Drupal\user\RoleInterface;

/**
 * General hook implementations for acquia_cms_common.
 */
class AcquiaCmsCommonHooks {

  use StringTranslationTrait;

  /**
   * Constructs a new AcquiaCmsCommonHooks instance.
   */
  public function __construct(
    protected ConfigFactoryInterface $configFactory,
    protected ModuleHandlerInterface $moduleHandler,
    protected ClassResolverInterface $classResolver,
    protected ExtensionPathResolver $extensionPathResolver,
    protected ConfigInstallerInterface $configInstaller,
    protected ModuleExtensionList $moduleExtensionList,
    protected AcmsUtilityService $acmsUtility,
  ) {}

  /**
   * Implements hook_config_schema_info_alter().
   */
  #[Hook('config_schema_info_alter')]
  public function configSchemaInfoAlter(array &$definitions): void {
    $schemaMapping = [
      'type' => 'mapping',
      'mapping' => [
        'default_value' => ['type' => 'boolean'],
        'disable' => ['type' => 'boolean'],
        'hidden' => ['type' => 'boolean'],
      ],
    ];
    if ($this->moduleHandler->moduleExists('entity_clone')) {
      $definitions['entity_clone.settings']['mapping']['form_settings']['mapping']['cohesion_layout'] = $schemaMapping;
      $definitions['entity_clone.settings']['mapping']['form_settings']['mapping']['component_content'] = $schemaMapping;
      $definitions['entity_clone.settings']['mapping']['form_settings']['mapping']['content_moderation_state'] = $schemaMapping;
      $definitions['entity_clone.settings']['mapping']['form_settings']['mapping']['crop'] = $schemaMapping;
      $definitions['entity_clone.settings']['mapping']['form_settings']['mapping']['media'] = $schemaMapping;
      $definitions['entity_clone.settings']['mapping']['form_settings']['mapping']['path_alias'] = $schemaMapping;
      $definitions['entity_clone.settings']['mapping']['form_settings']['mapping']['redirect'] = $schemaMapping;
      $definitions['entity_clone.settings']['mapping']['form_settings']['mapping']['search_api_task'] = $schemaMapping;
    }
  }

  /**
   * Implements hook_content_model_role_presave_alter().
   */
  #[Hook('content_model_role_presave_alter')]
  public function contentModelRolePresaveAlter(RoleInterface &$role): void {
    // Update permissions to specified role on the basis of the module.
    $modules_permission = [
      'shield' => 'administer shield',
      'honeypot' => 'administer honeypot',
      'captcha' => 'administer CAPTCHA settings',
      'recaptcha' => 'administer recaptcha',
    ];
    switch ($role->id()) {
      case 'user_administrator':
        foreach ($modules_permission as $module => $permission) {
          if ($this->moduleHandler->moduleExists($module)) {
            $role->grantPermission($permission);
          }
        }
        break;

      case 'content_administrator':
      case 'content_author':
      case 'content_editor':
        if ($this->moduleHandler->moduleExists('entity_clone')) {
          $role->grantPermission('clone node entity');
        }
        break;
    }
  }

  /**
   * Implements hook_form_FORM_ID_alter() for user_login_form.
   */
  #[Hook('form_user_login_form_alter')]
  public function formUserLoginFormAlter(array &$form): void {
    if ($this->configFactory->get('acquia_cms_common.settings')->get('user_login_redirection')) {
      $form['#submit'][] = '\Drupal\acquia_cms_common\RedirectHandler::submitForm';
    }
  }

  /**
   * Implements hook_ENTITY_TYPE_insert() for node_type.
   */
  #[Hook('node_type_insert')]
  public function nodeTypeInsert(NodeTypeInterface $node_type): void {
    $this->classResolver->getInstanceFromDefinition(WorkflowFacade::class)->addNodeType($node_type);
    $this->classResolver->getInstanceFromDefinition(MetatagFacade::class)->addNodeType($node_type);
    $this->classResolver->getInstanceFromDefinition(SitemapFacade::class)->enableSitemap($node_type);
  }

  /**
   * Implements hook_form_alter().
   */
  #[Hook('form_alter')]
  public function formAlter(array &$form, FormStateInterface $form_state, string $form_id): void {
    if ($form_id == 'views_exposed_form') {
      $form['edit-keywords-label'] = [
        '#type' => 'markup',
        '#markup' => '<label for="edit-keywords" class="visually-hidden">' . $this->t('Search') . '</label>',
        '#allowed_tags' => [
          'label',
        ],
      ];
    }
  }

  /**
   * Implements hook_views_data().
   */
  #[Hook('views_data')]
  public function viewsData(): array {
    return [
      'views' => [
        'main_listing_pages_view' => [
          'title' => $this->t('Main listing pages - Text area'),
          'help' => $this->t('Insert a text area inside a main view listing pages if the search server is available. If the view is not based on a Search API index, this behaves like a standard text area.'),
          'area' => [
            'id' => 'main_listing_pages_view',
          ],
        ],
      ],
    ];
  }

  /**
   * Implements hook_mail_alter().
   */
  #[Hook('mail_alter')]
  public function mailAlter(array &$message): void {
    if (strpos($message['key'], 'template::') === 0) {
      if ((!empty($message['from'])) && ($message['from'] === 'no-reply@example.com')) {
        $message['send'] = 'false';
      }
    }
  }

  /**
   * Implements hook_library_info_alter().
   */
  #[Hook('library_info_alter')]
  public function libraryInfoAlter(array &$libraries, string $module): void {
    if ($module === 'eu_cookie_compliance' && isset($libraries['eu_cookie_compliance_default'])) {
      $acquia_cms_common_path = $this->extensionPathResolver->getPath('module', 'acquia_cms_common');
      $libraries['eu_cookie_compliance_default']['css']['state'] = [
        '/' . $acquia_cms_common_path . '/css/cookie-compliance.css' => [],
      ];
    }
  }

  /**
   * Implements hook_system_breadcrumb_alter().
   */
  #[Hook('system_breadcrumb_alter')]
  public function systemBreadcrumbAlter(Breadcrumb &$breadcrumb, RouteMatchInterface $route_match, array $context): void {
    if ($route_match->getRouteName() == "node.add" || $route_match->getRouteName() == "entity.node.edit_form") {
      foreach ($breadcrumb->getLinks() as &$link) {
        if (!$link->getText() && $link->getUrl()->getRouteName() == "view.frontpage.page_1") {
          $link->setText($this->t("Node"));
          break;
        }
      }
      $breadcrumb->addCacheTags(['config:views.view.frontpage']);
    }
  }

  /**
   * Implements hook_modules_installed().
   */
  #[Hook('modules_installed')]
  public function modulesInstalled(array $modules, bool $is_syncing): void {
    if (!$is_syncing) {
      if (in_array('imagemagick', $modules) && Environment::isAhEnv()) {
        $this->configFactory->getEditable('imagemagick.settings')
          ->set('path_to_binaries', '/usr/bin/')
          ->save();
        $this->configFactory->getEditable('system.image')
          ->set('toolkit', 'imagemagick')
          ->save();
      }
      $content_model_modules = [
        'acquia_cms_article',
        'acquia_cms_dam',
        'acquia_cms_event',
        'acquia_cms_page',
        'acquia_cms_person',
        'acquia_cms_place',
      ];
      $media_modules = [
        'acquia_cms_audio',
        'acquia_cms_video',
        'acquia_cms_image',
        'acquia_cms_document',
      ];
      $roles_to_create = $roles_to_update = [];
      if (count(array_intersect($content_model_modules, $modules)) > 0) {
        $roles_to_create = [
          'content_administrator',
          'content_author',
          'content_editor',
        ];
      }
      if (count(array_intersect($media_modules, $modules)) > 0) {
        $roles = [
          'content_author',
          'content_editor',
        ];
        $roles_to_update = array_merge($roles_to_update, array_diff($roles, $roles_to_update));
      }
      if (in_array('acquia_cms_site_studio', $modules)) {
        $roles = [
          'content_administrator',
          'content_author',
          'content_editor',
          'site_builder',
        ];
        $roles_to_update = array_merge($roles_to_update, array_diff($roles, $roles_to_update));
      }
      if (in_array('shield', $modules) || in_array('honeypot', $modules) || in_array('recaptcha', $modules)) {
        $roles = [
          'user_administrator',
        ];
        $roles_to_update = array_merge($roles_to_update, array_diff($roles, $roles_to_update));
      }

      if ($roles_to_create || $roles_to_update) {
        $permission_facade = $this->classResolver->getInstanceFromDefinition(PermissionFacade::class);
        if ($roles_to_create) {
          foreach ($roles_to_create as $role) {
            $permission_facade->createOrUpdateRole($role);
            $this->configInstaller->installOptionalConfig(NULL, ['config' => "user.role.$role"]);
          }
        }
        if ($roles_to_update) {
          $roles_to_update = array_diff($roles_to_update, $roles_to_create);
          foreach ($roles_to_update as $role) {
            $permission_facade->updateRole($role);
          }
        }
      }

      // Prevent installation of site studio package on module install
      // during site installation from other modules, this causes issue.
      $cohesion_settings = $this->configFactory->get('cohesion.settings');
      if (!InstallerKernel::installationAttempted() &&
        $cohesion_settings->get('api_key') &&
        $cohesion_settings->get('organization_key')) {

        $acms_modules = [
          'acquia_cms_article',
          'acquia_cms_audio',
          'acquia_cms_dam',
          'acquia_cms_event',
          'acquia_cms_image',
          'acquia_cms_page',
          'acquia_cms_person',
          'acquia_cms_place',
          'acquia_cms_search',
          'acquia_cms_video',
        ];

        if (array_intersect($acms_modules, $modules) &&
          $this->moduleHandler->moduleExists('acquia_cms_site_studio') &&
          !in_array('acquia_cms_site_studio', $modules)) {
          $module_path = $this->moduleExtensionList->getPath('acquia_cms_site_studio');
          $packages = $module_path . COHESION_SYNC_DEFAULT_MODULE_PACKAGES;
          // Kept via \Drupal::service() since cohesion_sync is an optional module.
          \Drupal::service('cohesion_sync.package_import_handler')->importPackagesFromPath($packages);
        }
      }

      if (in_array('entity_clone', $modules)) {
        $this->acmsUtility->rewriteConfiguration('entity_clone.settings', 'acquia_cms_common');
      }
    }
  }

}
