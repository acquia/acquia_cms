<?php

declare(strict_types=1);

namespace Drupal\acquia_cms_common\Drush\Commands;

use Drupal\acquia_cms_common\Command\StarterKitCommand as BaseCommand;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Drush 13/14 wrapper for the StarterKitCommand console command.
 */
#[AsCommand(
  name: 'acquia-cms-common:starter-kit',
  description: 'Display starter-kit name.',
  aliases: ['acms:starter-kit', 'acms:sk', 'askt'],
)]
final class StarterKitCommand extends BaseCommand {}
