<?php

declare(strict_types=1);

namespace Drupal\acquia_cms_headless_ui\Hook;

use Drupal\acquia_cms_headless_ui\Menu\ViewJsonTask;
use Drupal\acquia_cms_headless_ui\Redirect;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Extension\ExtensionPathResolver;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\File\FileUrlGeneratorInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Render\Element;
use Drupal\Core\Render\ElementInfoManagerInterface;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Url;
use Drupal\node\NodeTypeInterface;
use Drupal\user\UserInterface;
use Drupal\views\ViewEntityInterface;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * Hook implementations for acquia_cms_headless_ui.
 */
class AcquiaCmsHeadlessUiHooks {

  use StringTranslationTrait;

  /**
   * Constructs a new AcquiaCmsHeadlessUiHooks instance.
   */
  public function __construct(
    protected RouteMatchInterface $routeMatch,
    protected RequestStack $requestStack,
    protected ElementInfoManagerInterface $elementInfo,
    protected ModuleHandlerInterface $moduleHandler,
    protected ConfigFactoryInterface $configFactory,
    protected ExtensionPathResolver $extensionPathResolver,
    protected FileUrlGeneratorInterface $fileUrlGenerator,
  ) {}

  /**
   * Implements hook_help().
   */
  #[Hook('help')]
  public function help(string $route_name): ?TranslatableMarkup {
    switch ($route_name) {
      case 'admin.access_control':
        return $this->t('<p>Anonymous access to the API is allowed in the same way that Drupal allows anonymous access to content. Generally, published content is available while unpublished content is not. If your application needs more privileged access (for example, accessing unpublished or creating new content) you will need to authenticate. Authentication involves a client, which is associated with a role, and a user which is assigned the same role as the client. Once you have a client and user set up, you can obtain an access token like this:</p><pre><code>curl -X POST -d "grant_type=password&client_id=api_test{CLIENT_ID}&client_secret={SECRET}&username={USERNAME}&password={PASSWORD}" https://{YOURDOMAIN}/oauth/token</code></pre>');

      default:
        return NULL;
    }
  }

  /**
   * Implements hook_user_login().
   */
  #[Hook('user_login')]
  public function userLogin(UserInterface $account): void {
    // Ignore password reset.
    $route_name = $this->routeMatch->getRouteName();
    if ($route_name !== 'user.reset.login') {
      // Do not interfere if a destination was already set.
      $current_request = $this->requestStack->getCurrentRequest();
      if (!$current_request->query->get('destination')) {
        // Default login destination to the dashboard.
        $current_request->query->set(
          'destination',
          Url::fromRoute('<front>')->toString()
        );
      }
    }
  }

  /**
   * Implements hook_ENTITY_TYPE_presave() for view.
   */
  #[Hook('view_presave')]
  public function viewPresave(ViewEntityInterface $view): void {
    if (\Drupal::isConfigSyncing()) {
      return;
    }
    elseif ($view->isNew()) {
      $display = &$view->getDisplay('default');
      $fields = &$display['display_options']['fields'];

      switch ($view->id()) {
        case 'content':
          if (isset($fields['title'])) {
            $fields['title']['settings']['link_to_entity'] = FALSE;
          }
          if (isset($fields['name'])) {
            $fields['name']['settings']['link_to_entity'] = FALSE;
          }
          break;

        case 'user_admin_people':
        case 'media':
          if (isset($fields['name'])) {
            $fields['name']['settings']['link_to_entity'] = FALSE;
          }
          break;

        default:
          break;
      }
    }
  }

  /**
   * Implements hook_form_BASE_FORM_ID_alter() for node_form.
   */
  #[Hook('form_node_form_alter')]
  public function formNodeFormAlter(array &$form, FormStateInterface $form_state): void {
    Redirect::entityForm($form, $form_state);

    // Remove the Promote and Sticky checkboxes.
    if (isset($form['#type'])) {
      $form += [
        '#process' => $this->elementInfo->getInfoProperty($form['#type'], '#process',),
      ];
    }
    $form['#process'][] = 'acquia_cms_headless_ui_process_node_type_workflow_options';
  }

  /**
   * Implements hook_form_BASE_FORM_ID_alter() for media_form.
   */
  #[Hook('form_media_form_alter')]
  public function formMediaFormAlter(array &$form, FormStateInterface $form_state): void {
    Redirect::entityForm($form, $form_state);
  }

  /**
   * Implements hook_form_BASE_FORM_ID_alter() for user_form.
   */
  #[Hook('form_user_form_alter')]
  public function formUserFormAlter(array &$form, FormStateInterface $form_state): void {
    Redirect::entityForm($form, $form_state);
  }

  /**
   * Implements hook_entity_operation_alter().
   */
  #[Hook('entity_operation_alter')]
  public function entityOperationAlter(array &$operations, EntityInterface $entity): void {
    unset($operations['manage-display']);

    if (isset($operations['edit'])) {
      // Add the title of the node to the Edit link so our tests have something
      // to target.
      $operations['edit']['attributes']['title'] = $this->t('Edit @title', [
        '@title' => $entity->label(),
      ]);
    }
  }

  /**
   * Implements hook_ENTITY_TYPE_create() for node_type.
   */
  #[Hook('node_type_create')]
  public function nodeTypeCreate(NodeTypeInterface $node_type): void {
    $node_type->setDisplaySubmitted(FALSE);
    $node_type->setPreviewMode(DRUPAL_DISABLED);
    $node_type->unsetThirdPartySetting('menu_ui', 'available_menus');
    $node_type->unsetThirdPartySetting('menu_ui', 'parent');
  }

  /**
   * Implements hook_form_FORM_ID_alter() for node_type_add_form.
   */
  #[Hook('form_node_type_add_form_alter')]
  public function formNodeTypeAddFormAlter(array &$form): void {
    $form['display']['#access'] = FALSE;
    $form['submission']['preview_mode']['#access'] = FALSE;

    $options = &$form['workflow']['options'];
    if (isset($options['#type'])) {
      $options += [
        '#process' => $this->elementInfo->getInfoProperty($options['#type'], '#process',),
      ];
    }
    $options['#process'][] = 'acquia_cms_headless_ui_process_node_type_workflow_options';
  }

  /**
   * Implements hook_form_FORM_ID_alter() for taxonomy_overview_terms.
   */
  #[Hook('form_taxonomy_overview_terms_alter')]
  public function formTaxonomyOverviewTermsAlter(array &$form): void {
    foreach (Element::children($form['terms']) as $key) {
      $term = &$form['terms'][$key]['term'];

      $term['#type'] = 'markup';
      $term['#markup'] = $term['#title'];
    }
  }

  /**
   * Implements hook_local_tasks_alter().
   */
  #[Hook('local_tasks_alter')]
  public function localTasksAlter(array &$local_tasks): void {
    if ($this->moduleHandler->moduleExists('media')) {
      $media_url = $this->configFactory->get('media.settings')->get('standalone_url');
    }

    foreach (array_keys($local_tasks) as $id) {
      $matches = [];

      if (strpos($id, 'field_ui.fields:display_overview_') === 0) {
        $local_tasks[$id]['parent_id'] = 'system.admin_structure';
      }

      if (preg_match('/^content_moderation\.workflows\:(\S*)\.latest_version_tab$/', $id)) {
        $local_tasks[$id]['parent_id'] = 'system.admin_structure';
      }
      elseif ($this->moduleHandler->moduleExists('media') && $id === 'media.tasks:entity.media.canonical' && empty($media_url)) {
        continue;
      }
      elseif (preg_match('/^(media\.tasks:)?entity\.(\S*)\.canonical$/', $id, $matches)) {
        $local_tasks[$id]['title'] = $this->t('API');
        $local_tasks[$id]['class'] = ViewJsonTask::class;
        $local_tasks[$id]['entity_type_id'] = $matches[2];
      }
    }
    $local_tasks['oauth2_token.settings_tab']['title'] = $this->t('API settings');
    $local_tasks['oauth2_token.settings_tab']['base_route'] = 'admin.access_control';
    $local_tasks['oauth2_token.settings_tab']['weight'] = 1;

    $local_tasks['entity.consumer.collection']['base_route'] = 'admin.access_control';
    $local_tasks['entity.consumer.collection']['weight'] = 2;

    $local_tasks['entity.user_role.collection']['base_route'] = 'admin.access_control';
    $local_tasks['entity.user_role.collection']['weight'] = 3;

    $local_tasks['entity.oauth2_token.collection']['base_route'] = 'admin.access_control';
    $local_tasks['entity.oauth2_token.collection']['weight'] = 4;

    $local_tasks['entity.node_type.collection']['title'] = $this->t('Content types');
    $local_tasks['entity.node_type.collection']['base_route'] = 'admin.content_models';
    $local_tasks['entity.node_type.collection']['weight'] = 1;

    $local_tasks['entity.media_type.collection']['title'] = $this->t('Media types');
    $local_tasks['entity.media_type.collection']['base_route'] = 'admin.content_models';
    $local_tasks['entity.media_type.collection']['weight'] = 3;

    if ($this->moduleHandler->moduleExists('block_content')) {
      $local_tasks['entity.block_content_type.collection']['title'] = $this->t('Block types');

      if (version_compare(\Drupal::VERSION, '10.1', '<')) {
        $local_tasks['entity.block_content_type.collection']['base_route'] = 'admin.content_models';
      }

      $local_tasks['entity.block_content_type.collection']['parent_id'] = NULL;
      $local_tasks['entity.block_content_type.collection']['weight'] = 2;

      $local_tasks['entity.block_content.collection']['title'] = $this->t('Blocks');
      $local_tasks['entity.block_content.collection']['base_route'] = 'system.admin_content';
      $local_tasks['entity.block_content.collection']['weight'] = 0;
    }
  }

  /**
   * Implements hook_menu_links_discovered_alter().
   */
  #[Hook('menu_links_discovered_alter')]
  public function menuLinksDiscoveredAlter(array &$links): void {
    // Refactor CMS admin into a single menu item.
    foreach ($links as $name => &$link) {
      $bypass = [
        'admin.cms',
        'admin.access_control',
        'admin.content_models',
        'acquia_cms_tour.tour',
        'system.admin_content',
        'admin_toolbar_tools.help',
      ];
      if (in_array($name, $bypass)) {
        continue;
      }
      if (isset($link['parent']) && $link['parent'] == 'system.admin') {
        $link['parent'] = 'admin.cms';
      }
    }

    $links['system.themes_page']['enabled'] = FALSE;

    // Move headless dashboard under the API menu.
    $links['acquia_cms_headless.dashboard']['parent'] = 'admin.access_control';
    $links['acquia_cms_headless.dashboard']['weight'] = 1;
    $links['acquia_cms_headless.dashboard']['title'] = $this->t('Dashboard');

    foreach ($links as &$link) {
      if (isset($link['icon'])) {
        $icon = $this->extensionPathResolver->getPath('module', $link['provider']) . '/' . $link['icon'];
        $icon = $this->fileUrlGenerator->generateAbsoluteString($icon);
        $icon = $this->fileUrlGenerator->transformRelative($icon);

        $link['options']['attributes']['style'][] = "background-image: url($icon);";
      }
    }

    // Move OAuth under the API menu.
    $links['oauth2_token.admin.config.people.settings']['title'] = $this->t('OAuth settings');
    $links['oauth2_token.admin.config.people.settings']['parent'] = 'admin.access_control';
    $links['oauth2_token.admin.config.people.settings']['description'] = $this->t('Allows you to configure certain settings for the API, including token expiration and the location of your keys.');
    $links['oauth2_token.admin.config.people.settings']['weight'] = 2;

    if ($this->moduleHandler->moduleExists('block_content')) {
      $links['entity.block_content.collection'] = [
        'title' => $this->t('Block Content'),
        'route_name' => 'entity.block_content.collection',
        'description' => $this->t('Allows users to manage custom block content.'),
        'parent' => 'system.admin_content',
        'weight' => '2',
      ];
    }

    $content_models = [
      'entity.menu.collection',
      'entity.media_type.collection',
      'entity.node_type.collection',
      'entity.taxonomy_vocabulary.collection',
      'entity.block_content_type.collection',
    ];

    $theme_items = [
      'system.themes_page',
      'system.theme_install',
      'system.theme_uninstall',
      'system.theme_settings',
    ];

    // Unset any other admin menu items.
    foreach ($links as $link_key => $link_value) {
      if (in_array($link_key, $content_models)) {
        $links[$link_key]['parent'] = 'admin.content_models';
      }
      if (in_array($link_key, $theme_items)) {
        unset($links[$link_key]);
        continue;
      }
      if (strpos($link_key, 'entity.entity_view_display') !== FALSE) {
        unset($links[$link_key]);
      }
      if (!isset($link_value['parent'])) {
        continue;
      }
      if (in_array($link_value['parent'], $theme_items)) {
        unset($links[$link_key]);
      }
    }
  }

  /**
   * Implements hook_toolbar_alter().
   */
  #[Hook('toolbar_alter')]
  public function toolbarAlter(array &$items): void {
    unset($items['home']);

    if (isset($items['administration'])) {
      $items['administration']['tray']['#attached']['library'][] = 'acquia_cms_headless_ui/toolbar';
    }
  }

}
