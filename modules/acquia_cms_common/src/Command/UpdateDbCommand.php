<?php

declare(strict_types=1);

namespace Drupal\acquia_cms_common\Command;

use Drupal\acquia_cms_common\Traits\UpdateDbProcessTrait;
use Drupal\Core\DependencyInjection\AutowireTrait;
use Drupal\Core\Logger\LoggerChannelFactoryInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Applies pending database updates and logs the output.
 */
#[AsCommand(
  name: 'acquia-cms-common:update-db',
  description: 'Command to perform update for pending database.',
  aliases: ['acms:update-db', 'aupdb'],
  help: 'Applies pending database updates and logs the update messages to the "acquia_cms_db_update" channel.',
)]
class UpdateDbCommand {

  use AutowireTrait;
  use UpdateDbProcessTrait;

  /**
   * Constructs an UpdateDbCommand object.
   *
   * @param \Drupal\Core\Logger\LoggerChannelFactoryInterface $loggerFactory
   *   The logger channel factory.
   */
  public function __construct(
    #[Autowire(service: 'logger.factory')]
    protected LoggerChannelFactoryInterface $loggerFactory,
  ) {}

  /**
   * Applies pending database updates.
   *
   * @param \Symfony\Component\Console\Input\InputInterface $input
   *   The console input.
   * @param \Symfony\Component\Console\Output\OutputInterface $output
   *   The console output.
   *
   * @return int
   *   The command exit code.
   */
  public function __invoke(InputInterface $input, OutputInterface $output): int {
    $io = new SymfonyStyle($input, $output);
    try {
      $process = $this->createUpdateDbProcess();
    }
    catch (\RuntimeException $e) {
      $io->error($e->getMessage());
      return Command::FAILURE;
    }
    $process->run();

    // Log the update messages so they are available in the system log, for
    // example to external log aggregators.
    $logger = $this->loggerFactory->get('acquia_cms_db_update');
    foreach (array_filter(explode(PHP_EOL, $process->getErrorOutput())) as $message) {
      $logger->notice(str_replace('> ', '', $message));
    }

    if (!$process->isSuccessful()) {
      $io->error('Database updates failed. See the "acquia_cms_db_update" log messages for details.');
      return Command::FAILURE;
    }
    return Command::SUCCESS;
  }

}
