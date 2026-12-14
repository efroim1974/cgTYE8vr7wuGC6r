<?php

declare(strict_types=1);

namespace Drupal\msiter_prev_next\Plugin\Block;

use Drupal\Core\Access\AccessResultInterface;
use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Cache\Cache;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\msiter_prev_next\AdjacentNodeHelper;
use Drupal\node\NodeInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Provides a 'Previous and Next' block.
 */
#[Block(
  id: 'msiter_previous_next_block',
  admin_label: new TranslatableMarkup('Previous & Next buttons'),
  category: new TranslatableMarkup('Msiter Utilities'),
)]
final class PreviousNextBlock extends BlockBase implements ContainerFactoryPluginInterface {

  /**
   * Constructs the block plugin.
   */
  public function __construct(
    array $configuration,
    $plugin_id,
    $plugin_definition,
    private readonly AdjacentNodeHelper $adjacentNodeHelper,
    private readonly RouteMatchInterface $routeMatch,
    private readonly EntityTypeManagerInterface $entityTypeManager,
  ) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition): static {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('msiter_prev_next.adjacent_node_helper'),
      $container->get('current_route_match'),
      $container->get('entity_type.manager'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration(): array {
    return [
      'allowed_bundles' => [],
    ] + parent::defaultConfiguration();
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state): array {
    $options = [];
    $node_types = $this->entityTypeManager->getStorage('node_type')->loadMultiple();
    foreach ($node_types as $type) {
      $options[$type->id()] = $type->label();
    }

    $form['allowed_bundles'] = [
      '#type' => 'checkboxes',
      '#title' => $this->t('Show block on content types'),
      '#default_value' => $this->configuration['allowed_bundles'],
      '#options' => $options,
      '#description' => $this->t('Leave empty to show on all content types.'),
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state): void {
    $this->configuration['allowed_bundles'] = array_values(array_filter(
      $form_state->getValue('allowed_bundles')
    ));
  }

  /**
   * {@inheritdoc}
   */
  public function access($account, $return_as_object = FALSE): bool|AccessResultInterface {
    $node = $this->getCurrentNode();
    if ($node === NULL) {
      return $return_as_object ? \Drupal\Core\Access\AccessResult::forbidden()->addCacheContexts(['route']) : FALSE;
    }

    $allowed = $this->configuration['allowed_bundles'];
    if (!empty($allowed) && !in_array($node->bundle(), $allowed, TRUE)) {
      return $return_as_object ? \Drupal\Core\Access\AccessResult::forbidden()->addCacheContexts(['route'])->addCacheTags($node->getCacheTags()) : FALSE;
    }

    return parent::access($account, $return_as_object);
  }

  /**
   * {@inheritdoc}
   */
  public function build(): array {
    $node = $this->getCurrentNode();
    if ($node === NULL) {
      return [];
    }

    $adjacent_data = $this->adjacentNodeHelper->getAdjacentNodes($node);

    $build = [
      '#theme' => 'msiter_previous_next',
      '#older' => $adjacent_data['older'],
      '#newer' => $adjacent_data['newer'],
      '#attached' => [
        'library' => ['msiter_prev_next/prev-next-buttons'],
      ],
      '#cache' => [
        'tags' => Cache::mergeTags($node->getCacheTags(), $adjacent_data['#cache']['tags'] ?? []),
        'contexts' => Cache::mergeContexts(['route'], $adjacent_data['#cache']['contexts'] ?? []),
      ],
    ];

    return $build;
  }

  /**
   * {@inheritdoc}
   */
  public function getCacheTags(): array {
    $node = $this->getCurrentNode();
    return Cache::mergeTags(parent::getCacheTags(), $node ? $node->getCacheTags() : []);
  }

  /**
   * {@inheritdoc}
   */
  public function getCacheContexts(): array {
    return Cache::mergeContexts(parent::getCacheContexts(), ['route', 'user.permissions']);
  }

  /**
   * Extracts the current node from the route, if any.
   */
  private function getCurrentNode(): ?NodeInterface {
    $node = $this->routeMatch->getParameter('node');
    return $node instanceof NodeInterface ? $node : NULL;
  }

}