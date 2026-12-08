<?php

declare(strict_types=1);

namespace Drupal\acquia_cms_common\Command;

use Drupal\acquia_cms_common\Traits\UpdateDbProcessTrait;
use Drupal\Core\DependencyInjection\AutowireTrait;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\KeyValueStore\KeyValueFactoryInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Re-runs update hooks by resetting the schema version of a module.
 */
#[AsCommand(
  name: 'acquia-cms-common:rerun-schema',
  description: 'Set schema version of particular module.',
  aliases: ['acms:rerun-schema', 'ars'],
  help: 'Sets the schema version of a module and applies pending database updates. Usage: acms:rerun-schema acquia_cms_article 8000',
)]
class RerunSchemaCommand {

  use AutowireTrait;
  use StringTranslationTrait;
  use UpdateDbProcessTrait;

  /**
   * The minimum schema version that may be set.
   */
  protected const MIN_REQUIRED_VERSION = 8000;

  /**
   * Constructs a RerunSchemaCommand object.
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
   * Sets the schema version of a module and applies database updates.
   *
   * @param \Symfony\Component\Console\Input\InputInterface $input
   *   The console input.
   * @param \Symfony\Component\Console\Output\OutputInterface $output
   *   The console output.
   * @param string $module_name
   *   The name of the module.
   * @param int $schema_version
   *   The module schema version.
   *
   * @return int
   *   The command exit code.
   */
  public function __invoke(
    InputInterface $input,
    OutputInterface $output,
    #[Argument(description: 'The name of module.')]
    string $module_name,
    #[Argument(description: 'The module schema version.')]
    int $schema_version,
  ): int {
    $io = new SymfonyStyle($input, $output);
    $system_schema = $this->keyValue->get('system.schema');

    $messages = [];
    if (!$this->moduleHandler->moduleExists($module_name)) {
      $messages[] = (string) $this->t('Module [@module_name] is not installed.', ['@module_name' => $module_name]);
    }
    else {
      $current_version = $system_schema->get($module_name);
      // Do not allow a schema version smaller than the minimum required
      // version or bigger than the currently installed version.
      if ($schema_version < static::MIN_REQUIRED_VERSION || $schema_version > $current_version) {
        $messages[] = (string) $this->t('Invalid schema version for module [@module_name]', ['@module_name' => $module_name]);
      }
      // No point in explicitly setting the current schema version.
      if ($schema_version == $current_version) {
        $messages[] = (string) $this->t('Currently module [@module_name] has same schema version installed.', ['@module_name' => $module_name]);
      }
    }
    if ($messages) {
      $io->error(implode(' ', $messages));
      return Command::INVALID;
    }

    try {
      $process = $this->createUpdateDbProcess();
    }
    catch (\RuntimeException $e) {
      $io->error($e->getMessage());
      return Command::FAILURE;
    }

    $system_schema->set($module_name, $schema_version);
    $output->writeln((string) $this->t('Schema version set to @version. now executing updatedb', ['@version' => $schema_version]));

    $process->run(static function (string $type, string $buffer) use ($output): void {
      $output->write($buffer);
    });
    return $process->isSuccessful() ? Command::SUCCESS : Command::FAILURE;
  }

}
