<?php

declare(strict_types=1);

namespace Drupal\acquia_cms_common\Drush\Commands;

use Drupal\acquia_cms_common\Command\GetSchemaCommand as BaseCommand;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Drush 13/14 wrapper for the GetSchemaCommand console command.
 */
#[AsCommand(
  name: 'acquia-cms-common:get-schema',
  description: 'Get installed schema version of modules.',
  aliases: ['acms:get-schema', 'ags'],
  help: 'Usage: acms:get-schema --modules=acquia_cms_article,acquia_cms_common',
)]
final class GetSchemaCommand extends BaseCommand {}
