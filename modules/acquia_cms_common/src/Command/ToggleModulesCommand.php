<?php

declare(strict_types=1);

namespace Drupal\acquia_cms_common\Command;

use Drupal\acquia_cms_common\Services\ToggleModulesService;
use Drupal\Core\DependencyInjection\AutowireTrait;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Toggles modules based on the current environment.
 */
#[AsCommand(
  name: 'acquia-cms-common:toggle-modules',
  description: 'Toggles modules based on the current environment.',
  aliases: ['acms:toggle:modules', 'atm'],
)]
class ToggleModulesCommand {

  use AutowireTrait;

  /**
   * Constructs a ToggleModulesCommand object.
   *
   * @param \Drupal\acquia_cms_common\Services\ToggleModulesService $toggleModulesService
   *   The toggle modules service.
   */
  public function __construct(
    #[Autowire(service: 'acquia_cms_common.toggle_modules')]
    protected ToggleModulesService $toggleModulesService,
  ) {}

  /**
   * Toggles modules based on the current environment.
   *
   * @return int
   *   The command exit code.
   */
  public function __invoke(): int {
    $this->toggleModulesService->toggleModules();
    return Command::SUCCESS;
  }

}
