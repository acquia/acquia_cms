<?php

declare(strict_types=1);

namespace Drupal\acquia_cms_site_studio\Hook;

use Drupal\acquia_cms_common\Facade\ConfigHandlerFacade;
use Drupal\acquia_cms_site_studio\Form\AcquiaCmsSiteStudioSiteConfigureForm;
use Drupal\acquia_cms_site_studio\Helper\SiteStudioPermissionHelper;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\DependencyInjection\ClassResolverInterface;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\editor\EditorInterface;
use Drupal\user\RoleInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Hook implementations for acquia_cms_site_studio.
 */
class AcquiaCmsSiteStudioHooks {

  /**
   * Constructs a new AcquiaCmsSiteStudioHooks instance.
   */
  public function __construct(
    protected ClassResolverInterface $classResolver,
    protected ConfigFactoryInterface $configFactory,
    protected ModuleHandlerInterface $moduleHandler,
    protected EntityTypeManagerInterface $entityTypeManager,
    protected ContainerInterface $container,
  ) {}

  /**
   * Implements hook_form_FORM_ID_alter() for install_configure_form.
   */
  #[Hook('form_install_configure_form_alter')]
  public function formInstallConfigureFormAlter(array &$form, FormStateInterface $form_state): void {
    $acquiaSiteStudioForm = $this->classResolver->getInstanceFromDefinition(AcquiaCmsSiteStudioSiteConfigureForm::class);
    $form = $acquiaSiteStudioForm->buildForm($form, $form_state);
    $form['#submit'][] = [$acquiaSiteStudioForm, 'submitForm'];
  }

  /**
   * Implements hook_form_alter().
   */
  #[Hook('form_alter')]
  public function formAlter(array &$form, FormStateInterface $form_state, string $form_id): void {
    $allowed_form_ids = [
      'cohesion_account_settings_form',
      'acquia_cms_site_studio_core_form',
      'acquia_cms_tour_installation_wizard',
    ];
    if (in_array($form_id, $allowed_form_ids)) {
      $config = $this->configFactory->get('cohesion.settings');
      $cohesion_configured = $config->get('api_key') && $config->get('organization_key');
      if (!$cohesion_configured) {
        $form['#submit'][] = '_acquia_cms_site_studio_init';
      }
    }
  }

  /**
   * Implements hook_content_model_role_presave_alter().
   */
  #[Hook('content_model_role_presave_alter')]
  public function contentModelRolePresaveAlter(RoleInterface &$role): void {
    if ($this->container->has('cohesion.utils') &&
      $this->container->get('cohesion.utils')->usedx8Status() &&
      in_array($role->id(), [
        'content_administrator',
        'content_editor',
        'content_author',
        'site_builder',
      ])) {
      $permissions = SiteStudioPermissionHelper::getSiteStudioPermissionsByRole($role->id());
      foreach ($permissions as $permission) {
        $role->grantPermission($permission);
      }
    }
  }

  /**
   * Implements hook_ENTITY_TYPE_insert() for cohesion_helper_category and cohesion_component_category.
   */
  #[Hook('cohesion_helper_category_insert')]
  #[Hook('cohesion_component_category_insert')]
  public function cohesionCategoryInsert(EntityInterface $entity): void {
    $this->addPermissions($entity);
  }

  /**
   * Implements hook_modules_installed().
   */
  #[Hook('modules_installed')]
  public function modulesInstalled(array $modules, bool $is_syncing): void {
    if (!$is_syncing) {
      if (in_array('cohesion_style_guide', $modules)) {
        user_role_grant_permissions('developer', [
          'administer style_guide',
        ]);
        user_role_grant_permissions('site_builder', [
          'administer style_guide',
        ]);
      }
      if (in_array('node_revision_delete', $modules)) {
        $config_handler = $this->classResolver->getInstanceFromDefinition(ConfigHandlerFacade::class);
        $config_handler->setModuleName('node_revision_delete');
        $default_settings = [
          'defaults' => [
            'amount' => [
              'status' => TRUE,
              'settings' => [
                'amount' => 50,
              ],
            ],
            'created' => [
              'status' => TRUE,
              'settings' => [
                'age' => 12,
              ],
            ],
            'drafts' => [
              'status' => TRUE,
              'settings' => [
                'age' => 12,
              ],
            ],
          ],
        ];
        $config_handler->processConfigSettings($default_settings);
        if ($this->moduleHandler->moduleExists('acquia_cms_page')) {
          $third_party_settings = [
            'amount' => [
              'status' => TRUE,
              'settings' => [
                'amount' => 30,
              ],
            ],
            'created' => [
              'status' => FALSE,
              'settings' => [
                'age' => 0,
              ],
            ],
            'drafts' => [
              'status' => FALSE,
              'settings' => [
                'age' => 0,
              ],
            ],
            'drafts_only' => [
              'status' => FALSE,
              'settings' => [
                'age' => 0,
              ],
            ],
          ];
          $config_handler->processThirdPartySettings([
            'entity_type' => 'node_type',
            'bundle' => 'page',
          ], $third_party_settings);
        }
      }
    }
  }

  /**
   * Implements hook_library_info_alter().
   */
  #[Hook('library_info_alter')]
  public function libraryInfoAlter(array &$libraries, string $module): void {
    if ($module == 'collapsiblock' && isset($libraries['core']['css'])) {
      unset($libraries['core']['css']);
    }
  }

  /**
   * Implements hook_ENTITY_TYPE_insert() for editor.
   */
  #[Hook('editor_insert')]
  public function editorInsert(EditorInterface $editor): void {
    if (!$editor->isSyncing()) {
      $role = $this->entityTypeManager->getStorage('user_role')->load('developer');
      $role->grantPermission('use text format ' . $editor->id())->save(TRUE);
    }
  }

  /**
   * Helper method to add Site Studio component permissions to roles.
   */
  public function addPermissions(EntityInterface $entity): void {
    $roles = [
      'content_administrator',
      'content_author',
      'content_editor',
    ];
    $role_storage = $this->entityTypeManager->getStorage('user_role');
    foreach ($roles as $role) {
      $permissions = SiteStudioPermissionHelper::getDynamicPermissionsByRole($role);
      $permissionToProvide = 'access ' . $entity->id() . ' ' . $entity->bundle() . ' group';
      if (in_array($permissionToProvide, $permissions)) {
        /** @var \Drupal\user\RoleInterface|null $roleObject */
        $roleObject = $role_storage->load($role);
        if ($roleObject) {
          $roleObject->grantPermission($permissionToProvide);
          $roleObject->save();
        }
      }
    }
  }

}
