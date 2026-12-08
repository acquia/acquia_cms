<?php

declare(strict_types=1);

namespace Drupal\acquia_cms_common\Drush\Commands;

use Drupal\acquia_cms_common\Command\ImportSiteStudioPackagesCommand as BaseCommand;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Drush 13/14 wrapper for the ImportSiteStudioPackagesCommand console command.
 */
#[AsCommand(
  name: 'acquia-cms-common:import-site-studio-packages',
  description: 'Import and rebuild site studio packages.',
  aliases: ['acms:import-site-studio-packages', 'aissp'],
)]
final class ImportSiteStudioPackagesCommand extends BaseCommand {}
