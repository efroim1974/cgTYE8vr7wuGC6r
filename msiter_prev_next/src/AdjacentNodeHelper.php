<?php

declare(strict_types=1);

namespace Drupal\msiter_prev_next;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Render\BubbleableMetadata;
use Drupal\node\NodeInterface;

/**
 * Service for retrieving adjacent nodes (older and newer).
 */
class AdjacentNodeHelper {

  /**
   * Constructs the service.
   *
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entityTypeManager
   *   The entity type manager.
   */
  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager
  ) {}

  /**
   * Retrieves render data for the older and newer nodes.
   *
   * @param \Drupal\node\NodeInterface $node
   *   The current node.
   *
   * @return array
   *   An array with 'older', 'newer' keys and '#cache' metadata.
   */
  public function getAdjacentNodes(NodeInterface $node): array {
    $build = [
      'older' => NULL,
      'newer' => NULL,
      '#cache' => [
        'tags' => [],
        'contexts' => [],
      ],
    ];

    $bundle = $node->bundle();
    $created_time = $node->getCreatedTime();
    $node_storage = $this->entityTypeManager->getStorage('node');

    // Query for the older node (created before current).
    $older_query = $node_storage->getQuery()
      ->accessCheck(TRUE)
      ->condition('type', $bundle)
      ->condition('created', $created_time, '<')
      ->sort('created', 'DESC')
      ->sort('nid', 'DESC')
      ->range(0, 1);

    $older_nids = $older_query->execute();
    if (!empty($older_nids)) {
      $older_nid = (int) reset($older_nids);
      $older_node = $node_storage->load($older_nid);

      if ($older_node instanceof NodeInterface) {
        $url = $older_node->toUrl();
        $build['older'] = [
          'label' => $older_node->label(),
          'route_name' => $url->getRouteName(),
          'route_parameters' => $url->getRouteParameters(),
          'options' => $url->getOptions(),
        ];
        $build['#cache']['tags'] = array_merge($build['#cache']['tags'], $older_node->getCacheTags());
        BubbleableMetadata::createFromObject($url)->applyTo($build);
      }
    }

    // Query for the newer node (created after current).
    $newer_query = $node_storage->getQuery()
      ->accessCheck(TRUE)
      ->condition('type', $bundle)
      ->condition('created', $created_time, '>')
      ->sort('created', 'ASC')
      ->sort('nid', 'ASC')
      ->range(0, 1);

    $newer_nids = $newer_query->execute();
    if (!empty($newer_nids)) {
      $newer_nid = (int) reset($newer_nids);
      $newer_node = $node_storage->load($newer_nid);

      if ($newer_node instanceof NodeInterface) {
        $url = $newer_node->toUrl();
        $build['newer'] = [
          'label' => $newer_node->label(),
          'route_name' => $url->getRouteName(),
          'route_parameters' => $url->getRouteParameters(),
          'options' => $url->getOptions(),
        ];
        $build['#cache']['tags'] = array_merge($build['#cache']['tags'], $newer_node->getCacheTags());
        BubbleableMetadata::createFromObject($url)->applyTo($build);
      }
    }

    return $build;
  }

}