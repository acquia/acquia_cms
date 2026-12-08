<?php

declare(strict_types=1);

namespace Drupal\acquia_cms_headless\Drush\Commands;

use Drupal\acquia_cms_headless\Command\RegenerateEnvCommand as BaseCommand;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Drush 13/14 wrapper for the RegenerateEnvCommand console command.
 */
#[AsCommand(
  name: 'acquia-cms-headless:regenerate-env',
  description: 'Regenerate consumer secret.',
  aliases: ['acms:headless:regenerate-env'],
  help: "Regenerates the consumer secret. Usage: acms:headless:regenerate-env --site-url='http://localhost:3000' --env-file='../frontend/.env.local'",
)]
final class RegenerateEnvCommand extends BaseCommand {}
