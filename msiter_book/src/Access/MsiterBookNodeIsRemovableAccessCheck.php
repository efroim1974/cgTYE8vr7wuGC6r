<?php

namespace Drupal\msiter_book\Access;

use Drupal\Core\Access\AccessResult;
use Drupal\Core\Access\AccessResultInterface;
use Drupal\Core\Routing\Access\AccessInterface;
use Drupal\msiter_book\MsiterBookManagerInterface;
use Drupal\node\NodeInterface;

/**
 * Determines whether the requested node can be removed from its book.
 */
class MsiterBookNodeIsRemovableAccessCheck implements AccessInterface {

  /**
   * Constructs a MsiterBookNodeIsRemovableAccessCheck object.
   *
   * @param \Drupal\msiter_book\MsiterBookManagerInterface $bookManager
   *   Book Manager Service.
   */
  public function __construct(protected MsiterBookManagerInterface $bookManager) {
  }

  /**
   * Checks access for removing the node from its book.
   *
   * @param \Drupal\node\NodeInterface $node
   *   The node requested to be removed from its book.
   *
   * @return \Drupal\Core\Access\AccessResultInterface
   *   The access result.
   */
  public function access(NodeInterface $node): AccessResultInterface {
    return AccessResult::allowedIf($this->bookManager->checkNodeIsRemovable($node))->addCacheableDependency($node);
  }

}
