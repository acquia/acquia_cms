<?php

declare(strict_types=1);

namespace Drupal\acquia_cms_headless\Traits;

use Drupal\Core\File\FileSystemInterface;
use Drupal\next\Entity\NextSite;
use Symfony\Component\Console\Output\ConsoleOutputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * Shared helpers for the Acquia CMS Headless console commands.
 *
 * Classes using this trait must provide the $starterKit and $fileSystem
 * properties.
 */
trait HeadlessCommandTrait {

  /**
   * Gets the site machine name out of a site name.
   *
   * @param string $site_name
   *   The site name.
   *
   * @return string
   *   The site machine name.
   */
  protected function getSiteMachineName(string $site_name): string {
    $site_machine_name = preg_replace('/[^a-z0-9_]+/', '_', strtolower($site_name));
    return preg_replace('/_+/', '_', $site_machine_name);
  }

  /**
   * Outputs or writes the environment variables of a Next.js site.
   *
   * @param \Drupal\next\Entity\NextSite $site
   *   The Next.js site.
   * @param \Symfony\Component\Console\Style\SymfonyStyle $io
   *   The console style.
   * @param \Symfony\Component\Console\Output\OutputInterface $output
   *   The console output.
   * @param string|null $file_path
   *   The environment file path, if any.
   *
   * @throws \Drupal\Component\Plugin\Exception\InvalidPluginDefinitionException
   * @throws \Drupal\Component\Plugin\Exception\PluginNotFoundException
   */
  protected function outputEnvironmentVariables(NextSite $site, SymfonyStyle $io, OutputInterface $output, ?string $file_path = NULL): void {
    $env = $this->starterKit->getEnvironmentVariablesAsString($site);
    if ($file_path) {
      file_put_contents($file_path, $env);
      $io->getErrorStyle()->success("Environment variables were written to $file_path");
      return;
    }
    // Messages go to stderr so that stdout can be redirected to a file.
    $error_output = $output instanceof ConsoleOutputInterface ? $output->getErrorOutput() : $output;
    $error_output->writeln('Use these environment variables for your Next.js application. Place them in your .env file:');
    $output->writeln($env);
  }

  /**
   * Normalizes the environment file path and prepares its directory.
   *
   * @param string $env_file
   *   The environment file name.
   *
   * @return string
   *   The normalized environment file path.
   */
  protected function prepareEnvironmentFileDirectory(string $env_file): string {
    // Create file outside document root if path not given.
    $env_file = $this->getDefaultFileName($env_file);
    if (!file_exists($env_file) && !is_dir($env_file)) {
      $dir = $this->fileSystem->dirname($env_file);
      $this->fileSystem->prepareDirectory($dir, FileSystemInterface::CREATE_DIRECTORY);
    }
    return $env_file;
  }

  /**
   * Generates the default file name with path.
   *
   * @param string $env_file
   *   The environment file name.
   *
   * @return string
   *   The environment file name with path.
   */
  protected function getDefaultFileName(string $env_file): string {
    $path_info = pathinfo($env_file);
    // Generate default file name if not given.
    if (!isset($path_info['extension']) || $path_info['extension'] == '') {
      $file_name = '.env.local';
      // Update path one level up if its current directory.
      if ($path_info['dirname'] === '.') {
        return '../' . $file_name;
      }
      return $path_info['dirname'] . '/' . $path_info['basename'] . '/' . $file_name;
    }
    if ($this->fileSystem->dirname($env_file) === '.') {
      return '../' . $path_info['filename'] . '.' . $path_info['extension'];
    }
    return $env_file;
  }

}
