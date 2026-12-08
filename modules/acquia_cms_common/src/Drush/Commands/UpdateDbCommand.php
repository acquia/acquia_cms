<?php

declare(strict_types=1);

namespace Drupal\acquia_cms_common\Drush\Commands;

use Drupal\acquia_cms_common\Command\UpdateDbCommand as BaseCommand;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Drush 13/14 wrapper for the UpdateDbCommand console command.
 */
#[AsCommand(
  name: 'acquia-cms-common:update-db',
  description: 'Command to perform update for pending database.',
  aliases: ['acms:update-db', 'aupdb'],
  help: 'Applies pending database updates and logs the update messages to the "acquia_cms_db_update" channel.',
)]
final class UpdateDbCommand extends BaseCommand {}
