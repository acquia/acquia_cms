<?php

namespace Drupal\acquia_cms_tour\Annotation;

use Drupal\Component\Annotation\Plugin;

/**
 * Defines acquia_cms_tour annotation object.
 *
 * @deprecated in acquia_cms_tour:2.2.0 and is removed from
 * acquia_cms_tour:3.0.0. Use the
 * \Drupal\acquia_cms_tour\Attribute\AcquiaCmsStarterKit attribute instead.
 *
 * @see https://git.drupalcode.org/project/acquia_cms_tour/-/work_items/3594572
 *
 * @Annotation
 */
class AcquiaCmsStarterKit extends Plugin {

  /**
   * The plugin ID.
   *
   * @var string
   */
  public $id;

  /**
   * The human-readable name of the plugin.
   *
   * @var \Drupal\Core\Annotation\Translation
   *
   * @ingroup plugin_translatable
   */
  public $title;

  /**
   * An integer to determine the weight of this plugin.
   *
   * @var int
   */
  public $weight = NULL;

}
