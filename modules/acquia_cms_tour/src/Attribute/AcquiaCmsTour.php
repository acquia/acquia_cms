<?php

declare(strict_types=1);

namespace Drupal\acquia_cms_tour\Attribute;

use Drupal\Component\Plugin\Attribute\Plugin;
use Drupal\Core\StringTranslation\TranslatableMarkup;

/**
 * Defines an AcquiaCmsTour attribute object.
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
class AcquiaCmsTour extends Plugin {

  public function __construct(
    public readonly string $id,
    public readonly ?TranslatableMarkup $label = NULL,
    public readonly ?TranslatableMarkup $title = NULL,
    public readonly ?int $weight = NULL,
    public readonly ?string $deriver = NULL,
  ) {}

}
