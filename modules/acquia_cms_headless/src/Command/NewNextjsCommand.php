<?php

declare(strict_types=1);

namespace Drupal\acquia_cms_headless\Command;

use Drupal\acquia_cms_headless\Service\StarterkitNextjsService;
use Drupal\acquia_cms_headless\Traits\HeadlessCommandTrait;
use Drupal\Core\DependencyInjection\AutowireTrait;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\File\FileSystemInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\simple_oauth\Service\Exception\ExtensionNotLoadedException;
use Drupal\simple_oauth\Service\Exception\FilesystemValidationException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Sets up a Next.js app backend.
 */
#[AsCommand(
  name: 'acquia-cms-headless:new-nextjs',
  description: 'Sets up a next.js app backend.',
  aliases: ['acms:headless:new-nextjs'],
  help: "Initializes a next.js app backend. Usage: acms:headless:new-nextjs --site-url='http://localhost:3000' --site-name='Headless site'",
)]
class NewNextjsCommand {

  use AutowireTrait;
  use HeadlessCommandTrait;
  use StringTranslationTrait;

  /**
   * Constructs a NewNextjsCommand object.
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
   * Sets up a Next.js app backend.
   *
   * @param \Symfony\Component\Console\Input\InputInterface $input
   *   The console input.
   * @param \Symfony\Component\Console\Output\OutputInterface $output
   *   The console output.
   * @param string|null $siteUrl
   *   The base URL of the site.
   * @param string|null $siteName
   *   The site name.
   * @param string|null $envFile
   *   The file where the generated environment variables should be written.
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
    #[Option(description: 'The base URL of the site.', name: 'site-url')]
    ?string $siteUrl = NULL,
    #[Option(description: 'The site name for setting up.', name: 'site-name')]
    ?string $siteName = NULL,
    #[Option(description: 'The file where the generated environment variables should be written.', name: 'env-file')]
    ?string $envFile = NULL,
  ): int {
    $io = new SymfonyStyle($input, $output);

    $messages = [];
    if ($siteUrl === NULL) {
      $messages[] = (string) $this->t('Missing required parameter site URL.');
    }
    if ($siteName === NULL) {
      $messages[] = (string) $this->t('Missing required parameter site name.');
    }
    if ($siteUrl !== NULL && $siteName !== NULL && $this->starterKit->getHeadlessSite($this->getSiteMachineName($siteName))) {
      $messages[] = (string) $this->t('Site with name [@site] already exists!', ['@site' => $siteName]);
    }
    if ($messages) {
      $io->getErrorStyle()->error($messages);
      return Command::INVALID;
    }
    if ($envFile !== NULL) {
      $envFile = $this->prepareEnvironmentFileDirectory($envFile);
    }

    $site_id = $this->getSiteMachineName($siteName);
    $data = [
      'site-name' => $siteName,
      'site-url' => $siteUrl,
    ];
    // Initialize the starter kit if there's no Next.js site available yet.
    if (empty($this->entityTypeManager->getStorage('next_site')->loadMultiple())) {
      try {
        $site = $this->starterKit->initStarterkitNextjs($site_id, $data);
      }
      catch (ExtensionNotLoadedException | FilesystemValidationException $e) {
        $io->getErrorStyle()->error($e->getMessage());
        return Command::FAILURE;
      }
    }
    else {
      $this->starterKit->createHeadlessConsumer($data);
      $site = $this->starterKit->createHeadlessSite($site_id, $data);
    }
    $this->outputEnvironmentVariables($site, $io, $output, $envFile);
    return Command::SUCCESS;
  }

}
