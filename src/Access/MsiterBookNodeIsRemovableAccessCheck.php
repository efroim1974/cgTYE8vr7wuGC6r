<?php

namespace Drupal\msiter_book\Access;

use Drupal\msiter_book\MsiterBookManagerInterface;
use Drupal\Core\Access\AccessResult;
use Drupal\Core\Routing\Access\AccessInterface;
use Drupal\node\NodeInterface;

/**
 * Determines whether the requested node can be removed from its book.
 */
class MsiterBookNodeIsRemovableAccessCheck implements AccessInterface {

  /**
   * Book Manager Service.
   *
   * @var \Drupal\msiter_book\MsiterBookManagerInterface
   */
  protected $bookManager;

  /**
   * Constructs a MsiterBookNodeIsRemovableAccessCheck object.
   *
   * @param \Drupal\msiter_book\MsiterBookManagerInterface $msiter_book_manager
   *   Book Manager Service.
   */
  public function __construct(MsiterBookManagerInterface $msiter_book_manager) {
    $this->bookManager = $msiter_book_manager;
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
  public function access(NodeInterface $node) {
    return AccessResult::allowedIf($this->bookManager->checkNodeIsRemovable($node))->addCacheableDependency($node);
  }

}
