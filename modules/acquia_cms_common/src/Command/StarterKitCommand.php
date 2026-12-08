<?php

declare(strict_types=1);

namespace Drupal\acquia_cms_common\Command;

use Drupal\acquia_cms_common\Services\AcmsUtilityService;
use Drupal\Component\Serialization\Json;
use Drupal\Component\Serialization\Yaml;
use Drupal\Core\DependencyInjection\AutowireTrait;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Displays the installed starter kit.
 */
#[AsCommand(
  name: 'acquia-cms-common:starter-kit',
  description: 'Display starter-kit name.',
  aliases: ['acms:starter-kit', 'askt'],
)]
class StarterKitCommand {

  use AutowireTrait;

  /**
   * The supported output formats.
   */
  protected const FORMATS = ['table', 'json', 'yaml', 'string'];

  /**
   * Constructs a StarterKitCommand object.
   *
   * @param \Drupal\acquia_cms_common\Services\AcmsUtilityService $acmsUtilityService
   *   The Acquia CMS utility service.
   */
  public function __construct(
    #[Autowire(service: 'acquia_cms_common.utility')]
    protected AcmsUtilityService $acmsUtilityService,
  ) {}

  /**
   * Displays the installed starter kit.
   *
   * @param \Symfony\Component\Console\Input\InputInterface $input
   *   The console input.
   * @param \Symfony\Component\Console\Output\OutputInterface $output
   *   The console output.
   * @param string $format
   *   The output format.
   *
   * @return int
   *   The command exit code.
   */
  public function __invoke(
    InputInterface $input,
    OutputInterface $output,
    #[Option(description: 'Format the result data. Available formats: table, json, yaml, string.', suggestedValues: self::FORMATS)]
    string $format = 'table',
  ): int {
    $io = new SymfonyStyle($input, $output);
    if (!in_array($format, static::FORMATS, TRUE)) {
      $io->error(sprintf('Invalid format "%s". Available formats: %s.', $format, implode(', ', static::FORMATS)));
      return Command::INVALID;
    }

    $starter_kit = $this->acmsUtilityService->getStarterKit();
    if (!$starter_kit) {
      $output->writeln('Starter-kit is not installed yet.');
      return Command::SUCCESS;
    }

    $data = ['starter-kit' => $starter_kit];
    match ($format) {
      'json' => $output->writeln(Json::encode($data)),
      'yaml' => $output->write(Yaml::encode($data)),
      'string' => $output->writeln($starter_kit),
      default => $io->horizontalTable(['Starter-kit'], [[$starter_kit]]),
    };
    return Command::SUCCESS;
  }

}
