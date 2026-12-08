<?php

declare(strict_types=1);

namespace Drupal\acquia_cms_common\Traits;

use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

/**
 * Provides a process that applies pending database updates.
 *
 * Drupal core's CLI has no database update command, so the project's Drush
 * executable is used to run updatedb.
 */
trait UpdateDbProcessTrait {

  /**
   * Creates a process that runs "drush updatedb" for the current site.
   *
   * @return \Symfony\Component\Process\Process
   *   The process, not yet started.
   *
   * @throws \RuntimeException
   *   When the Drush executable cannot be found.
   */
  protected function createUpdateDbProcess(): Process {
    $command = [
      $this->findDrushExecutable(),
      'updatedb',
      '--yes',
      '--root=' . DRUPAL_ROOT,
    ];
    return new Process($command, DRUPAL_ROOT, NULL, NULL, NULL);
  }

  /**
   * Finds the project's Drush executable, falling back to the PATH.
   *
   * @return string
   *   The path to the Drush executable.
   *
   * @throws \RuntimeException
   *   When the Drush executable cannot be found.
   */
  private function findDrushExecutable(): string {
    $bin_dirs = array_filter([
      $GLOBALS['_composer_bin_dir'] ?? NULL,
      dirname(DRUPAL_ROOT) . '/vendor/bin',
      DRUPAL_ROOT . '/vendor/bin',
    ]);
    foreach ($bin_dirs as $bin_dir) {
      if (is_executable($bin_dir . '/drush')) {
        return $bin_dir . '/drush';
      }
    }
    $drush = (new ExecutableFinder())->find('drush');
    if ($drush === NULL) {
      throw new \RuntimeException('Drush is required to apply database updates, but its executable could not be found.');
    }
    return $drush;
  }

}
