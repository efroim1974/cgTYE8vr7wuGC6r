<?php

namespace Drupal\msiter_bookchapters\Plugin\Block;

use Drupal\book\Plugin\Block\BookNavigationBlock;
use Drupal\node\NodeInterface;

/**
 * Provides a 'Book navigation' block.
 *
 * @Block(
 *   id = "msiter_book_navigation",
 *   admin_label = @Translation("Book navigation - Chapters"),
 *   category = @Translation("Menus")
 * )
 */
class MsiterBookChaptersBlock extends BookNavigationBlock {

  /**
   * {@inheritdoc}
   */
  public function build() {
    $current_bid = 0;

    //Get node object.
    /*
    $node = isset($this->routeMatch) ?
      // $this->routMatch exists in Drupal 9.2+
      $this->routeMatch->getParameter('node') :
      // $this->requestStack exists in Drupal before v9.2
      $this->requestStack->getCurrentRequest()->get('node');
    */
    $node = $this->routeMatch->getParameter('node');

    if ($node instanceof NodeInterface && !empty($node->book['bid'])) {
      $current_bid = $node->book['bid'];
    }

    if ($this->configuration['block_mode'] == 'all pages') {
      return parent::build();
    }
    elseif ($current_bid) {
      // Only display this block when the user is browsing a book and do
      // not show unpublished books.
      // Drupal 9 method
      /*
      $nid = $this->nodeStorage->getQuery()
        ->condition('nid', $current_bid, '=')
        ->condition('status', NodeInterface::PUBLISHED)
        ->execute();
      */
      // Drupal 10 method
      $nid = \Drupal::entityQuery('node')
        ->accessCheck(TRUE)
        ->condition('nid', $current_bid, '=')
        //->condition('status', NodeInterface::PUBLISHED)
        ->execute();

      // Only show the block if the user has view access for the top-level node.
      if ($nid) {
        // We want to show the whole tree, by just removing '$node->book'
        // $tree = $this->bookManager->bookTreeAllData($node->book['bid'], $node->book);
        $tree = $this->bookManager->bookTreeAllData($current_bid);
        // There should only be one element at the top level.
        $data = array_shift($tree);
        $below = $this->bookManager->bookTreeOutput($data['below']);
        if (!empty($below)) {
          $below['#theme'] = 'book_tree__chapters';
          return $below;
        }
      }
    }
    return [];
  }
}
