<?php

declare(strict_types=1);

namespace Drupal\msiter_breadcrumbs;

use Drupal\node\NodeInterface;

/**
 * Interface for providing page hierarchy information.
 *
 * Implementations of this interface supply parent/ancestor data for
 * hierarchical content structures (Book module, custom collections, etc.).
 *
 * To switch from the Book module to a custom collections module,
 * create a new implementation of this interface and register it
 * as the 'msiter_breadcrumbs.hierarchy_provider' service.
 */
interface HierarchyProviderInterface {

  /**
   * Checks whether a node belongs to a hierarchical structure.
   *
   * @param \Drupal\node\NodeInterface $node
   *   The node to check.
   *
   * @return bool
   *   TRUE if the node is part of a hierarchy (e.g. a book or collection).
   */
  public function isInHierarchy(NodeInterface $node): bool;

  /**
   * Returns the parent node used for breadcrumb display.
   *
   * The exact meaning of "parent" depends on the implementation:
   * - Book module: the root book page (p1).
   * - Collections: could be the immediate parent or a collection root.
   *
   * @param \Drupal\node\NodeInterface $node
   *   The current node.
   *
   * @return \Drupal\node\NodeInterface|null
   *   The parent node, or NULL if there is no parent to display.
   */
  public function getParent(NodeInterface $node): ?NodeInterface;

}