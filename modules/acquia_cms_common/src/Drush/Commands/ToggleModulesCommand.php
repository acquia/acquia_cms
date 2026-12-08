<?php

declare(strict_types=1);

namespace Drupal\acquia_cms_common\Drush\Commands;

use Drupal\acquia_cms_common\Command\ToggleModulesCommand as BaseCommand;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Drush 13/14 wrapper for the ToggleModulesCommand console command.
 */
#[AsCommand(
  name: 'acquia-cms-common:toggle-modules',
  description: 'Toggles modules based on the current environment.',
  aliases: ['acms:toggle:modules', 'atm'],
)]
final class ToggleModulesCommand extends BaseCommand {}
