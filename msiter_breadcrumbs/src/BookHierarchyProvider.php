<?php

declare(strict_types=1);

namespace Drupal\msiter_breadcrumbs;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\node\NodeInterface;

/**
 * Hierarchy provider based on the core Book module.
 *
 * This is the current implementation that reads the $node->book property.
 * It will be replaced by a collections-based provider once the custom
 * collections module is ready.
 *
 * @see \Drupal\msiter_breadcrumbs\HierarchyProviderInterface
 */
class BookHierarchyProvider implements HierarchyProviderInterface {

  /**
   * The entity type manager.
   */
  protected EntityTypeManagerInterface $entityTypeManager;

  /**
   * Constructs a BookHierarchyProvider object.
   *
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager service.
   */
  public function __construct(EntityTypeManagerInterface $entity_type_manager) {
    $this->entityTypeManager = $entity_type_manager;
  }

  /**
   * {@inheritdoc}
   */
  public function isInHierarchy(NodeInterface $node): bool {
    return !empty($node->book);
  }

  /**
   * {@inheritdoc}
   *
   * For the Book module this returns the root book page (p1),
   * matching the original breadcrumb behaviour.
   */
  public function getParent(NodeInterface $node): ?NodeInterface {
    $book = $node->book ?? [];

    // No parent if there is no p1 or the node is itself the root.
    if (empty($book['p1']) || $book['p1'] === $book['nid']) {
      return NULL;
    }

    $parent = $this->entityTypeManager->getStorage('node')->load($book['p1']);

    return $parent instanceof NodeInterface ? $parent : NULL;
  }

}