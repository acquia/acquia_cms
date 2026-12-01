<?php

namespace Drupal\acquia_cms_headless\Annotation;

use Drupal\Component\Annotation\Plugin;

/**
 * Defines acquia_cms_headless annotation object.
 *
 * @deprecated in acquia_cms_headless:1.5.0 and is removed from
 *  acquia_cms_tour:2.0.0. Use the
 *  \Drupal\acquia_cms_headless\Attribute\AcquiaCmsHeadless attribute instead.
 *
 * @see https://git.drupalcode.org/project/acquia_cms_headless/-/work_items/3594558
 *
 * @Annotation
 */
class AcquiaCmsHeadless extends Plugin {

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
