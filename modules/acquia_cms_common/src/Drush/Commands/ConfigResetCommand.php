<?php

declare(strict_types=1);

namespace Drupal\acquia_cms_common\Drush\Commands;

use Drupal\acquia_cms_common\Command\ConfigResetCommand as BaseCommand;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Drush 13/14 wrapper for the ConfigResetCommand console command.
 */
#[AsCommand(
  name: 'acquia-cms-common:config-reset',
  description: 'Reset configurations to default.',
  aliases: ['acms:config-reset', 'acr'],
  help: <<<'HELP'
Resets configuration for ACMS modules to the default canonical config, as
exported in code.

Usage:
  acms:config-reset
  acms:config-reset acquia_cms_article acquia_cms_person --scope=all --delete-list=search_api.index.acquia_search_index
HELP,
)]
final class ConfigResetCommand extends BaseCommand {}
