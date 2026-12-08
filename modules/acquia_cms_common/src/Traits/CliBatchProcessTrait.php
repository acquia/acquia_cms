<?php

declare(strict_types=1);

namespace Drupal\acquia_cms_common\Traits;

use Drupal\Core\Utility\CallableResolver;

/**
 * Processes the current batch from the command line.
 *
 * Drupal core's batch_process() requires a routed request, even for
 * non-progressive batches, so it cannot be used from Drupal core's CLI.
 */
trait CliBatchProcessTrait {

  /**
   * Processes the current batch with the best available command-line runner.
   *
   * Drush processes the batch in subprocesses. Otherwise, every batch set is
   * processed in a single pass, following the semantics of _batch_process().
   */
  protected function processBatchInCli(): void {
    if (function_exists('drush_backend_batch_process')) {
      drush_backend_batch_process();
      return;
    }

    $batch = &batch_get();
    if (empty($batch['sets'])) {
      return;
    }
    $callable_resolver = \Drupal::service(CallableResolver::class);
    $root = \Drupal::root();
    try {
      // Operations may add batch sets, so the count is re-evaluated.
      for ($i = 0; $i < count($batch['sets']); $i++) {
        $set = &$batch['sets'][$i];
        if (isset($set['file']) && is_file($root . '/' . $set['file'])) {
          include_once $root . '/' . $set['file'];
        }
        $start = microtime(TRUE);
        foreach ($set['operations'] as $operation) {
          $callable = $callable_resolver->getCallableFromDefinition($operation[0]);
          $set['sandbox'] = [];
          do {
            $finished = 1;
            $message = '';
            $context = [
              'sandbox' => &$set['sandbox'],
              'results' => &$set['results'],
              'finished' => &$finished,
              'message' => &$message,
            ];
            $callable(...array_merge($operation[1] ?? [], [&$context]));
          } while ($finished < 1);
        }
        if (!empty($set['finished'])) {
          $finished_callable = $callable_resolver->getCallableFromDefinition($set['finished']);
          $elapsed = \Drupal::service('date.formatter')->formatInterval((int) round(microtime(TRUE) - $start));
          $finished_callable(TRUE, $set['results'], [], $elapsed);
        }
        unset($set);
      }
    }
    finally {
      $batch = NULL;
    }
  }

}
