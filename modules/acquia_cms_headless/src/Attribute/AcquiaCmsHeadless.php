<?php

declare(strict_types=1);

namespace Drupal\acquia_cms_headless\Attribute;

use Drupal\Component\Plugin\Attribute\Plugin;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Defines an AcquiaCmsHeadless attribute object.
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
class AcquiaCmsHeadless extends Plugin {

  public function __construct(
    public readonly string $id,
    public readonly ?TranslatableMarkup $label = NULL,
    public readonly ?TranslatableMarkup $title = NULL,
    public readonly ?int $weight = NULL,
    public readonly ?string $deriver = NULL,
  ) {}

}
