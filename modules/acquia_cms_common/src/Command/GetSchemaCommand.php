<?php

declare(strict_types=1);

namespace Drupal\acquia_cms_common\Command;

use Drupal\Core\DependencyInjection\AutowireTrait;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\KeyValueStore\KeyValueFactoryInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Displays the installed schema version of one, some, or all active modules.
 */
#[AsCommand(
  name: 'acquia-cms-common:get-schema',
  description: 'Get installed schema version of modules.',
  aliases: ['acms:get-schema', 'ags'],
  help: 'Usage: acms:get-schema --modules=acquia_cms_article,acquia_cms_common',
)]
class GetSchemaCommand {

  use AutowireTrait;
  use StringTranslationTrait;

  /**
   * Constructs a GetSchemaCommand object.
   *
   * @param \Drupal\Core\Extension\ModuleHandlerInterface $moduleHandler
   *   The module handler.
   * @param \Drupal\Core\KeyValueStore\KeyValueFactoryInterface $keyValue
   *   The key value factory.
   */
  public function __construct(
    #[Autowire(service: 'module_handler')]
    protected ModuleHandlerInterface $moduleHandler,
    #[Autowire(service: 'keyvalue')]
    protected KeyValueFactoryInterface $keyValue,
  ) {}

  /**
   * Displays the installed schema version of modules.
   *
   * @param \Symfony\Component\Console\Input\InputInterface $input
   *   The console input.
   * @param \Symfony\Component\Console\Output\OutputInterface $output
   *   The console output.
   * @param string|null $modules
   *   A comma-separated list of modules.
   *
   * @return int
   *   The command exit code.
   */
  public function __invoke(
    InputInterface $input,
    OutputInterface $output,
    #[Option(description: 'A comma-separated list of modules.')]
    ?string $modules = NULL,
  ): int {
    $io = new SymfonyStyle($input, $output);
    $module_list = [];
    if ($modules !== NULL && $modules !== '') {
      $module_list = array_filter(explode(',', $modules));
      if (empty($module_list)) {
        $io->error((string) $this->t('Invalid value for module options'));
        return Command::INVALID;
      }
    }

    $rows = [];
    $schema = $this->keyValue->get('system.schema');
    if (empty($module_list)) {
      $module_list = array_keys($this->moduleHandler->getModuleList());
    }
    foreach ($module_list as $module) {
      $rows[] = $this->moduleHandler->moduleExists($module)
        ? [$module, $schema->get($module)]
        : [$module, (string) $this->t('Module is not installed.')];
    }

    if ($rows) {
      $io->table(['Module name', 'Installed schema version'], $rows);
    }
    return Command::SUCCESS;
  }

}
