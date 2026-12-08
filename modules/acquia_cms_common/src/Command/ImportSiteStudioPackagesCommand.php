<?php

declare(strict_types=1);

namespace Drupal\acquia_cms_common\Command;

use Drupal\acquia_cms_common\Services\AcmsUtilityService;
use Drupal\Core\DependencyInjection\AutowireTrait;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Imports and rebuilds Site Studio packages.
 */
#[AsCommand(
  name: 'acquia-cms-common:import-site-studio-packages',
  description: 'Import and rebuild site studio packages.',
  aliases: ['acms:import-site-studio-packages', 'aissp'],
)]
class ImportSiteStudioPackagesCommand {

  use AutowireTrait;

  /**
   * Constructs an ImportSiteStudioPackagesCommand object.
   *
   * @param \Drupal\acquia_cms_common\Services\AcmsUtilityService $acmsUtilityService
   *   The Acquia CMS utility service.
   */
  public function __construct(
    #[Autowire(service: 'acquia_cms_common.utility')]
    protected AcmsUtilityService $acmsUtilityService,
  ) {}

  /**
   * Imports and rebuilds Site Studio packages.
   *
   * @return int
   *   The command exit code.
   */
  public function __invoke(): int {
    $this->acmsUtilityService->siteStudioPackageImport();
    return Command::SUCCESS;
  }

}
