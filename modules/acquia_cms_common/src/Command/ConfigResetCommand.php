<?php

declare(strict_types=1);

namespace Drupal\acquia_cms_common\Command;

use Drupal\acquia_cms_common\Services\AcmsUtilityService;
use Drupal\acquia_cms_common\Services\ConfigImporterService;
use Drupal\acquia_cms_common\Traits\CliBatchProcessTrait;
use Drupal\acquia_cms_site_studio\Facade\CohesionFacade;
use Drupal\config\StorageReplaceDataWrapper;
use Drupal\Core\Config\FileStorage;
use Drupal\Core\Config\StorageComparer;
use Drupal\Core\Config\StorageInterface;
use Drupal\Core\DependencyInjection\AutowireTrait;
use Drupal\Core\DependencyInjection\ClassResolverInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Psr\Log\LogLevel;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Helper\Table;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Logger\ConsoleLogger;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Question\ChoiceQuestion;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Path;

/**
 * Resets Acquia CMS configuration and Site Studio packages to their defaults.
 */
#[AsCommand(
  name: 'acquia-cms-common:config-reset',
  description: 'Reset configurations to default.',
  aliases: ['acms:config-reset', 'acr'],
  help: <<<'HELP'
Resets configuration for ACMS modules to the default canonical config, as
exported in code.

Usage:
  acms:config-reset
  acms:config-reset acquia_cms_article acquia_cms_person --scope=all --delete-list=search_api.index.acquia_search_index
HELP,
)]
class ConfigResetCommand {

  use AutowireTrait;
  use CliBatchProcessTrait;
  use StringTranslationTrait;

  /**
   * The allowed scopes.
   *
   * @var string[]
   */
  protected array $allowedScope = ['config'];

  /**
   * The Cohesion facade, when acquia_cms_site_studio is installed.
   *
   * @var \Drupal\acquia_cms_site_studio\Facade\CohesionFacade|null
   */
  protected ?object $cohesionFacade = NULL;

  /**
   * The console style.
   */
  protected SymfonyStyle $io;

  /**
   * Constructs a ConfigResetCommand object.
   *
   * @param \Drupal\acquia_cms_common\Services\ConfigImporterService $configImporter
   *   The config importer service.
   * @param \Drupal\Core\Config\StorageInterface $configStorage
   *   The active config storage.
   * @param \Drupal\Core\Extension\ModuleHandlerInterface $moduleHandler
   *   The module handler.
   * @param \Drupal\Core\DependencyInjection\ClassResolverInterface $classResolver
   *   The class resolver.
   * @param \Drupal\acquia_cms_common\Services\AcmsUtilityService $acmsUtilityService
   *   The Acquia CMS utility service.
   */
  public function __construct(
    #[Autowire(service: 'acquia_cms_common.config.importer')]
    protected ConfigImporterService $configImporter,
    #[Autowire(service: 'config.storage')]
    protected StorageInterface $configStorage,
    #[Autowire(service: 'module_handler')]
    protected ModuleHandlerInterface $moduleHandler,
    #[Autowire(service: 'class_resolver')]
    protected ClassResolverInterface $classResolver,
    #[Autowire(service: 'acquia_cms_common.utility')]
    protected AcmsUtilityService $acmsUtilityService,
  ) {
    // Site Studio is optional, so resolve its facade only when available.
    if ($this->moduleHandler->moduleExists('acquia_cms_site_studio')) {
      $this->cohesionFacade = $this->classResolver->getInstanceFromDefinition(CohesionFacade::class);
      $this->allowedScope = ['config', 'site-studio', 'all'];
    }
  }

  /**
   * Resets configuration and Site Studio packages to their defaults.
   *
   * @param \Symfony\Component\Console\Input\InputInterface $input
   *   The console input.
   * @param \Symfony\Component\Console\Output\OutputInterface $output
   *   The console output.
   * @param string[] $package
   *   The names of the modules to reset.
   * @param string|null $scope
   *   The scope to reset.
   * @param string|null $delete_list
   *   A comma-separated list of config to delete during import.
   *
   * @return int
   *   The command exit code.
   */
  public function __invoke(
    InputInterface $input,
    OutputInterface $output,
    #[Argument(description: 'The name of modules separated by space.')]
    array $package = [],
    #[Option(description: 'The scope for particular package to be imported: config, site-studio or all.')]
    ?string $scope = NULL,
    #[Option(name: 'delete-list', description: 'The comma separated list of config files to be deleted during import.')]
    ?string $delete_list = NULL,
  ): int {
    $this->io = new SymfonyStyle($input, $output);

    // The import uses StorageReplaceDataWrapper from the config module.
    if (!$this->moduleHandler->moduleExists('config')) {
      $this->io->error('Config module is not enabled, please enable it.');
      return Command::INVALID;
    }

    $messages = [];
    $is_interactive = $input->isInteractive();
    if ($scope !== NULL && !in_array($scope, $this->allowedScope, TRUE)) {
      $messages[] = 'Invalid scope, allowed values are [' . implode(', ', $this->allowedScope) . ']';
    }
    if ($package && !$this->hasValidPackage($package)) {
      $messages[] = 'Given packages are not valid, try providing a list of ACMS modules separated by space ex: acquia_cms_article acquia_cms_place';
    }
    $delete_list_array = [];
    if ($delete_list) {
      $delete_list_array = array_filter(explode(',', $delete_list));
      if (empty($delete_list_array)) {
        $messages[] = (string) $this->t('The file specified in --delete-list option is in the wrong format.');
      }
    }
    if (!$is_interactive && (!$package || !$scope)) {
      $messages[] = 'In order to run non-interactively (-y / --no-interaction), please provide a package and scope variable.';
    }
    if ($messages) {
      $this->io->error(implode(' ', $messages));
      return Command::INVALID;
    }

    if (!$package) {
      $package = $this->getPackagesFromUserInput();
      if ($package === NULL) {
        $this->io->warning('Aborted.');
        return Command::SUCCESS;
      }
    }
    if (!$scope) {
      $scope = (string) $this->io->choice((string) $this->t('Choose a scope.'), $this->allowedScope);
    }

    $this->io->text([
      'Welcome to the Acquia CMS config reset wizard.',
      'This should be used with extreme caution and can lead to unexpected behavior on your site if not well tested.',
      "Do not run this in production until you've tested it in a safe, non-public environment first.",
    ]);

    try {
      return $this->doImport($package, $scope, $delete_list_array, $output);
    }
    catch (\Exception $e) {
      $this->io->error($e->getMessage());
      return Command::FAILURE;
    }
  }

  /**
   * Asks the user which packages to reset.
   *
   * @return string[]|null
   *   The selected packages, or NULL when the user cancelled.
   */
  protected function getPackagesFromUserInput(): ?array {
    $acms_modules = $this->filterModuleForConfig();
    $choices = array_merge(['Cancel'], $acms_modules, ['All']);
    $question = new ChoiceQuestion(
      (string) $this->t('Choose a module that needs a configuration reset. Separate multiple choices with commas, e.g. "1,2,4".'),
      $choices,
    );
    $question->setMultiselect(TRUE);
    $types = $this->io->askQuestion($question);
    if (in_array('Cancel', $types, TRUE)) {
      return NULL;
    }
    return in_array('All', $types, TRUE) ? $acms_modules : $types;
  }

  /**
   * Filters out modules which do not have config to import.
   *
   * @return string[]
   *   The list of modules which have configuration.
   */
  protected function filterModuleForConfig(): array {
    $acms_filtered_modules = [];
    foreach ($this->getAcmsModules() as $module) {
      $dir = $this->moduleHandler->getModule($module)->getPath();
      if (is_dir("$dir/config/install") || is_dir("$dir/config/optional")) {
        $acms_filtered_modules[] = $module;
      }
    }
    return $acms_filtered_modules;
  }

  /**
   * Gets the list of Acquia CMS modules.
   *
   * @return string[]
   *   The Acquia CMS module names.
   */
  protected function getAcmsModules(): array {
    $acms_modules = [];
    foreach ($this->acmsUtilityService->getAcquiaCmsModuleList() as $key => $module) {
      if ($module->getType() === 'module') {
        $acms_modules[] = $key;
      }
    }
    return $acms_modules;
  }

  /**
   * Imports configuration and Site Studio packages based on scope.
   *
   * @param string[] $package
   *   The module names.
   * @param string $scope
   *   The scope.
   * @param string[] $delete_list
   *   The list of config to be deleted during import.
   * @param \Symfony\Component\Console\Output\OutputInterface $output
   *   The console output.
   *
   * @return int
   *   The command exit code.
   *
   * @throws \Exception
   */
  protected function doImport(array $package, string $scope, array $delete_list, OutputInterface $output): int {
    if (in_array($scope, ['config', 'all'], TRUE)) {
      $config_files = [];
      foreach ($package as $module) {
        $config_files = array_merge($config_files, $this->getConfigFiles($module));
      }
      if (!$this->validDeleteList($config_files, $delete_list)) {
        throw new \Exception('The file specified in --delete-list option is invalid.');
      }
      if (!$this->importPartialConfig($config_files, $delete_list, $output)) {
        return Command::SUCCESS;
      }
    }

    if (in_array($scope, ['site-studio', 'all'], TRUE)) {
      $modules = [];
      foreach ($package as $module_name) {
        $modules[$module_name] = $this->moduleHandler->getModule($module_name);
      }
      $ss_packages = $this->cohesionFacade->buildPackageList($modules);
      if (!$this->buildSiteStudioChangeList($ss_packages)) {
        $this->io->success('No site studio package to import.');
        return Command::SUCCESS;
      }
      if (!$this->io->confirm((string) $this->t('Are you sure you want to reset these site studio packages?'))) {
        $this->io->warning('Aborted.');
        return Command::SUCCESS;
      }
      if ($this->cohesionFacade->importSiteStudioPackages($ss_packages)) {
        $this->processBatchInCli();
      }
    }
    return Command::SUCCESS;
  }

  /**
   * Shows the list of Site Studio packages to import.
   *
   * @param array $ss_config_files
   *   The Site Studio packages.
   *
   * @return bool
   *   TRUE when there are packages to import.
   */
  protected function buildSiteStudioChangeList(array $ss_config_files): bool {
    if (empty($ss_config_files)) {
      return FALSE;
    }
    $rows = [];
    foreach ($ss_config_files as $package) {
      $rows[] = [$package['source']['module_name'], $package['source']['path']];
    }
    $this->io->warning('This can have unintended side effects for existing pages built using previous versions of components, it might literally break them, and should be tested in a non-production environment first.');
    $this->io->table(['Module name', 'Package path'], $rows);
    return TRUE;
  }

  /**
   * Gets the default configuration of a module.
   *
   * @param string $module
   *   The module name.
   *
   * @return array
   *   The config data, keyed by config name.
   */
  protected function getConfigFiles(string $module): array {
    $config_files = [];
    $module_path = $this->moduleHandler->getModule($module)->getPath();
    $source_install = $module_path . '/config/install';
    $source_optional = $module_path . '/config/optional';

    if (file_exists($source_optional)) {
      $source_storage = new FileStorage(Path::canonicalize($source_optional));
      foreach ($source_storage->listAll() as $name) {
        $config_files[$name] = $source_storage->read($name);
      }
      // Optional configuration is skipped when its dependencies are not met.
      $this->removeDependentFiles($config_files);
    }

    if (file_exists($source_install)) {
      $source_storage = new FileStorage(Path::canonicalize($source_install));
      foreach ($source_storage->listAll() as $name) {
        $config_files[$name] = $source_storage->read($name);
      }
    }

    return $config_files;
  }

  /**
   * Removes configuration whose dependencies cannot be met.
   *
   * @param array $config_files
   *   The config data, keyed by config name.
   */
  protected function removeDependentFiles(array &$config_files): void {
    $enabled_extensions = $this->acmsUtilityService->getEnabledExtensions();
    $all_config = $this->configStorage->listAll();
    $all_config = array_combine($all_config, $all_config);
    foreach ($config_files as $config_name => $data) {
      if (!$this->acmsUtilityService->validateDependencies($config_name, $data, $enabled_extensions, $all_config)) {
        unset($config_files[$config_name]);
      }
    }
  }

  /**
   * Imports the given configuration.
   *
   * @param array $config_files
   *   The config data to import, keyed by config name.
   * @param string[] $delete_list
   *   The list of config to be deleted before import.
   * @param \Symfony\Component\Console\Output\OutputInterface $output
   *   The console output.
   *
   * @return bool
   *   TRUE when the import ran, FALSE when there was nothing to import or the
   *   user aborted.
   *
   * @throws \Exception
   */
  protected function importPartialConfig(array $config_files, array $delete_list, OutputInterface $output): bool {
    $active_storage = $this->configStorage;
    $source_storage = new StorageReplaceDataWrapper($active_storage);
    foreach ($config_files as $name => $data) {
      // Re-importing cohesion.settings would override the Site Studio
      // credentials, and search_api.index.content is altered by a facade to
      // add an index field, so neither is reset.
      if ($name === 'cohesion.settings' || $name === 'search_api.index.content') {
        continue;
      }
      $source_storage->replaceData($name, $data);
    }
    foreach ($delete_list as $del_config_item) {
      // Allow for accidental .yml extension.
      if (str_ends_with($del_config_item, '.yml')) {
        $del_config_item = substr($del_config_item, 0, -4);
      }
      if ($source_storage->exists($del_config_item)) {
        $source_storage->delete($del_config_item);
      }
    }

    $storage_comparer = new StorageComparer($source_storage, $active_storage);
    if (!$storage_comparer->createChangelist()->hasChanges()) {
      $this->io->note('There are no changes to import.');
      return FALSE;
    }

    $change_list = [];
    foreach ($storage_comparer->getAllCollectionNames() as $collection) {
      $change_list[$collection] = $storage_comparer->getChangelist(NULL, $collection);
    }
    $this->buildChangesTable($change_list, $output)->render();
    $this->io->warning('Any overridden configurations will be reverted back with the one listed above which may result in unexpected behaviour.');
    if (!$this->io->confirm((string) $this->t('Import these configuration changes?'))) {
      $this->io->warning('Aborted.');
      return FALSE;
    }

    $logger = new ConsoleLogger($output, [
      LogLevel::NOTICE => OutputInterface::VERBOSITY_NORMAL,
      LogLevel::INFO => OutputInterface::VERBOSITY_NORMAL,
    ]);
    $this->configImporter->doImport($storage_comparer, $logger);
    return TRUE;
  }

  /**
   * Builds a table listing configuration changes.
   *
   * @param array $config_changes
   *   The config change lists, keyed by collection.
   * @param \Symfony\Component\Console\Output\OutputInterface $output
   *   The console output.
   *
   * @return \Symfony\Component\Console\Helper\Table
   *   The table.
   */
  protected function buildChangesTable(array $config_changes, OutputInterface $output): Table {
    $colours = [
      'delete' => '<fg=white;bg=red>',
      'update' => '<fg=black;bg=yellow>',
      'create' => '<fg=white;bg=green>',
    ];
    $rows = [];
    foreach ($config_changes as $collection => $changes) {
      foreach ($changes as $change => $configs) {
        $colour = $colours[$change] ?? '<fg=black;bg=cyan>';
        foreach ($configs as $config) {
          $rows[] = [$collection, $config, $colour . ucfirst($change) . '</>'];
        }
      }
    }
    $table = new Table($output);
    $table->setHeaders(['Collection', 'Config', 'Operation']);
    $table->addRows($rows);
    return $table;
  }

  /**
   * Validates that the delete list only contains config within scope.
   *
   * @param array $config_files
   *   The config data within scope, keyed by config name.
   * @param string[] $delete_list
   *   The list of config to be deleted.
   *
   * @return bool
   *   TRUE when every item in the delete list is within scope.
   */
  protected function validDeleteList(array $config_files, array $delete_list): bool {
    return empty(array_diff($delete_list, array_keys($config_files)));
  }

  /**
   * Checks that the provided packages are Acquia CMS modules.
   *
   * @param string[] $packages
   *   The module names.
   *
   * @return bool
   *   TRUE when all packages are valid.
   */
  protected function hasValidPackage(array $packages): bool {
    return empty(array_diff($packages, $this->getAcmsModules()));
  }

}
