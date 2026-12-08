<?php

declare(strict_types=1);

namespace Drupal\acquia_cms_headless\Command;

use Drupal\acquia_cms_headless\Service\StarterkitNextjsService;
use Drupal\acquia_cms_headless\Traits\HeadlessCommandTrait;
use Drupal\Core\DependencyInjection\AutowireTrait;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\File\FileSystemInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Regenerates the consumer secret of a Next.js site.
 */
#[AsCommand(
  name: 'acquia-cms-headless:regenerate-env',
  description: 'Regenerate consumer secret.',
  aliases: ['acms:headless:regenerate-env'],
  help: "Regenerates the consumer secret. Usage: acms:headless:regenerate-env --site-url='http://localhost:3000' --env-file='../frontend/.env.local'",
)]
class RegenerateEnvCommand {

  use AutowireTrait;
  use HeadlessCommandTrait;
  use StringTranslationTrait;

  /**
   * Constructs a RegenerateEnvCommand object.
   *
   * @param \Drupal\acquia_cms_headless\Service\StarterkitNextjsService $starterKit
   *   The next.js starter kit service.
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entityTypeManager
   *   The entity type manager.
   * @param \Drupal\Core\File\FileSystemInterface $fileSystem
   *   The file system.
   */
  public function __construct(
    #[Autowire(service: 'acquia_cms_headless.starterkit_nextjs')]
    protected StarterkitNextjsService $starterKit,
    #[Autowire(service: 'entity_type.manager')]
    protected EntityTypeManagerInterface $entityTypeManager,
    #[Autowire(service: 'file_system')]
    protected FileSystemInterface $fileSystem,
  ) {}

  /**
   * Regenerates the consumer secret.
   *
   * @param \Symfony\Component\Console\Input\InputInterface $input
   *   The console input.
   * @param \Symfony\Component\Console\Output\OutputInterface $output
   *   The console output.
   * @param string|null $siteUrl
   *   The site URL for which the consumer secret has to be regenerated.
   * @param string|null $envFile
   *   The file where the generated consumer secret should be written.
   *
   * @return int
   *   The command exit code.
   *
   * @throws \Drupal\Core\Entity\EntityStorageException
   * @throws \Drupal\Component\Plugin\Exception\InvalidPluginDefinitionException
   * @throws \Drupal\Component\Plugin\Exception\PluginNotFoundException
   */
  public function __invoke(
    InputInterface $input,
    OutputInterface $output,
    #[Option(description: 'The site url for which consumer key has to re-regenerate.', name: 'site-url')]
    ?string $siteUrl = NULL,
    #[Option(description: 'The file where generated consumer secret should be written.', name: 'env-file')]
    ?string $envFile = NULL,
  ): int {
    $io = new SymfonyStyle($input, $output);
    $consumer_storage = $this->entityTypeManager->getStorage('consumer');

    $messages = [];
    if (empty($this->entityTypeManager->getStorage('next_site')->loadMultiple())) {
      $messages[] = (string) $this->t("There's no Next.js site found, at least one Next.js site should exists in order to generate the secret.");
    }
    $site = NULL;
    $consumer = NULL;
    if ($siteUrl === NULL) {
      $messages[] = (string) $this->t('Missing required parameter site URL.');
    }
    else {
      $site = $this->starterKit->getHeadlessSiteByBaseUrl($siteUrl);
      if (!$site) {
        $messages[] = (string) $this->t('No site with base url [@url] found.', ['@url' => $siteUrl]);
      }
      else {
        $consumer_data = $this->starterKit->getHeadlessConsumerDataByUri($siteUrl);
        $consumer = $consumer_data ? $consumer_storage->load($consumer_data->id()) : NULL;
        if (!$consumer) {
          $messages[] = (string) $this->t('No consumer with redirect url [@url] found.', ['@url' => $siteUrl]);
        }
      }
    }
    if ($messages) {
      $io->getErrorStyle()->error($messages);
      return Command::INVALID;
    }
    if ($envFile !== NULL) {
      $envFile = $this->prepareEnvironmentFileDirectory($envFile);
    }

    /** @var \Drupal\consumers\Entity\Consumer $consumer */
    $secret = $this->starterKit->createHeadlessSecret();
    $consumer->set('secret', $secret);
    $this->starterKit->setConsumerSecret($secret);
    $consumer->save();

    $this->outputEnvironmentVariables($site, $io, $output, $envFile);
    return Command::SUCCESS;
  }

}
