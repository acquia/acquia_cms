<?php

declare(strict_types=1);

namespace Drupal\acquia_cms_headless\Drush\Commands;

use Drupal\acquia_cms_headless\Command\NewNextjsCommand as BaseCommand;
use Symfony\Component\Console\Attribute\AsCommand;

/**
 * Drush 13/14 wrapper for the NewNextjsCommand console command.
 */
#[AsCommand(
  name: 'acquia-cms-headless:new-nextjs',
  description: 'Sets up a next.js app backend.',
  aliases: ['acms:headless:new-nextjs'],
  help: "Initializes a next.js app backend. Usage: acms:headless:new-nextjs --site-url='http://localhost:3000' --site-name='Headless site'",
)]
final class NewNextjsCommand extends BaseCommand {}
