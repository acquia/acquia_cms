<?php

declare(strict_types=1);

namespace Drupal\acquia_cms_common\Drush\Commands;

use Drupal\acquia_cms_common\Command\RerunSchemaCommand as BaseCommand;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Drush 13/14 wrapper for the RerunSchemaCommand console command.
 */
#[AsCommand(
  name: 'acquia-cms-common:rerun-schema',
  description: 'Set schema version of particular module.',
  aliases: ['acms:rerun-schema', 'ars'],
  help: 'Sets the schema version of a module and applies pending database updates. Usage: acms:rerun-schema acquia_cms_article 8000',
)]
final class RerunSchemaCommand extends BaseCommand {}
