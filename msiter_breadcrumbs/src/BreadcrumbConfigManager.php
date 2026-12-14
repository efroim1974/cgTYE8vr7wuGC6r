<?php

declare(strict_types=1);

namespace Drupal\msiter_breadcrumbs;

use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\Url;
use Drupal\node\NodeInterface;
use Drupal\taxonomy\TermInterface;

/**
 * Manages breadcrumb configuration and rule matching.
 */
class BreadcrumbConfigManager {

  /**
   * The config factory.
   */
  protected ConfigFactoryInterface $configFactory;

  /**
   * The entity type manager.
   */
  protected EntityTypeManagerInterface $entityTypeManager;

  /**
   * The hierarchy provider.
   */
  protected HierarchyProviderInterface $hierarchyProvider;

  /**
   * Constructs a BreadcrumbConfigManager object.
   */
  public function __construct(
    ConfigFactoryInterface $config_factory,
    EntityTypeManagerInterface $entity_type_manager,
    HierarchyProviderInterface $hierarchy_provider,
  ) {
    $this->configFactory = $config_factory;
    $this->entityTypeManager = $entity_type_manager;
    $this->hierarchyProvider = $hierarchy_provider;
  }

  /**
   * Gets the matching rule for the current route.
   *
   * Determines the entity from the route (node or taxonomy term)
   * and finds the appropriate breadcrumb rule.
   *
   * @param \Drupal\Core\Routing\RouteMatchInterface $route_match
   *   The current route match.
   *
   * @return array|null
   *   The matching rule, or NULL if none found.
   */
  public function getMatchingRuleForRoute(RouteMatchInterface $route_match): ?array {
    $node = $route_match->getParameter('node');
    if ($node instanceof NodeInterface) {
      return $this->getMatchingRuleForNode($node);
    }

    $term = $route_match->getParameter('taxonomy_term');
    if ($term instanceof TermInterface) {
      return $this->getMatchingRuleForTerm($term);
    }

    return NULL;
  }

  /**
   * Gets the entity from the current route.
   *
   * @param \Drupal\Core\Routing\RouteMatchInterface $route_match
   *   The current route match.
   *
   * @return \Drupal\Core\Entity\EntityInterface|null
   *   The entity (node or term), or NULL.
   */
  public function getEntityFromRoute(RouteMatchInterface $route_match): ?EntityInterface {
    $node = $route_match->getParameter('node');
    if ($node instanceof NodeInterface) {
      return $node;
    }

    $term = $route_match->getParameter('taxonomy_term');
    if ($term instanceof TermInterface) {
      return $term;
    }

    return NULL;
  }

  /**
   * Gets the matching rule for a node.
   *
   * @param \Drupal\node\NodeInterface $node
   *   The node entity.
   *
   * @return array|null
   *   The matching rule, or NULL.
   */
  protected function getMatchingRuleForNode(NodeInterface $node): ?array {
    $rules = $this->getRules();
    $node_type = $node->getType();

    foreach ($rules as $rule_id => $rule) {
      if (empty($rule['enabled'])) {
        continue;
      }

      $entity_type = $rule['entity_type'] ?? 'node';
      if ($entity_type !== 'node') {
        continue;
      }

      if (!$this->matchesNodeType($rule_id, $node_type)) {
        continue;
      }

      if ($this->matchesNodeConditions($rule, $node)) {
        return $rule;
      }
    }

    return NULL;
  }

  /**
   * Gets the matching rule for a taxonomy term.
   *
   * @param \Drupal\taxonomy\TermInterface $term
   *   The taxonomy term entity.
   *
   * @return array|null
   *   The matching rule, or NULL.
   */
  protected function getMatchingRuleForTerm(TermInterface $term): ?array {
    $rules = $this->getRules();
    $vocabulary = $term->bundle();

    foreach ($rules as $rule) {
      if (empty($rule['enabled'])) {
        continue;
      }

      $entity_type = $rule['entity_type'] ?? 'node';
      if ($entity_type !== 'taxonomy_term') {
        continue;
      }

      // Если словарь указан, проверяем соответствие.
      if (!empty($rule['bundle']) && $rule['bundle'] !== $vocabulary) {
        continue;
      }

      return $rule;
    }

    return NULL;
  }

  /**
   * Gets all breadcrumb rules from configuration.
   *
   * @return array
   *   The breadcrumb rules.
   */
  protected function getRules(): array {
    $config = $this->configFactory->get('msiter_breadcrumbs.settings');
    return $config->get('breadcrumb_rules') ?? [];
  }

  /**
   * Checks if the rule matches the node type.
   *
   * Supports exact matches and variant rules.
   * Example: rule 'html_attribute_global' matches node type 'html_attribute'.
   *
   * @param string $rule_id
   *   The rule identifier.
   * @param string $node_type
   *   The node type.
   *
   * @return bool
   *   TRUE if matches.
   */
  protected function matchesNodeType(string $rule_id, string $node_type): bool {
    if ($rule_id === $node_type) {
      return TRUE;
    }

    return str_starts_with($rule_id, $node_type . '_');
  }

  /**
   * Checks if the node matches the rule conditions.
   *
   * @param array $rule
   *   The rule configuration.
   * @param \Drupal\node\NodeInterface $node
   *   The node entity.
   *
   * @return bool
   *   TRUE if conditions are met.
   */
  protected function matchesNodeConditions(array $rule, NodeInterface $node): bool {
    if (!empty($rule['exclude_paths'])) {
      $node_path = $node->toUrl()->toString();
      if (in_array($node_path, $rule['exclude_paths'], TRUE)) {
        return FALSE;
      }
    }

    if (!empty($rule['conditions'])) {
      $conditions = $rule['conditions'];
      $field_name = $conditions['field'] ?? NULL;

      if ($field_name && $node->hasField($field_name) && !$node->get($field_name)->isEmpty()) {
        $tid = (int) $node->get($field_name)->target_id;
        $term = $this->entityTypeManager->getStorage('taxonomy_term')->load($tid);

        if ($term instanceof TermInterface) {
          $term_name = $term->label();

          if (!empty($conditions['include_terms'])) {
            return in_array($term_name, $conditions['include_terms'], TRUE);
          }

          if (!empty($conditions['exclude_terms'])) {
            return !in_array($term_name, $conditions['exclude_terms'], TRUE);
          }
        }
      }
      else {
        return FALSE;
      }
    }

    return TRUE;
  }

  /**
   * Gets the breadcrumb links for a rule.
   *
   * @param array $rule
   *   The rule configuration.
   * @param \Drupal\Core\Entity\EntityInterface $entity
   *   The entity (node or taxonomy term).
   *
   * @return array
   *   Array of breadcrumb link definitions.
   */
  public function buildLinks(array $rule, EntityInterface $entity): array {
    $links = [];

    foreach ($rule['crumbs'] ?? [] as $crumb) {
      $title = $crumb['title'] ?? '';
      $path = $crumb['path'] ?? NULL;
      $type = $crumb['type'] ?? NULL;
      $field = $crumb['field'] ?? NULL;

      // Сначала проверяем специальные плейсхолдеры, потом общие.

      // 1. Плейсхолдер родительской страницы иерархии (только для нод).
      if ($type === NULL && $this->isHierarchyParentPlaceholder($title)) {
        $type = 'hierarchy_parent';
      }

      // 2. Плейсхолдер таксономического термина (только для нод).
      if ($type === NULL && $this->isTaxonomyPlaceholder($title)) {
        $type = 'taxonomy_term';
        $field = $this->extractFieldName($title);
      }

      // Обработка ссылки на родительскую страницу иерархии.
      if ($type === 'hierarchy_parent' && $entity instanceof NodeInterface) {
        $hierarchy_link = $this->buildHierarchyParentLink($entity);
        if ($hierarchy_link !== NULL) {
          $links[] = $hierarchy_link;
        }
        continue;
      }

      // Обработка ссылки на таксономический термин.
      if ($type === 'taxonomy_term' && $field && $entity instanceof NodeInterface) {
        $term_link = $this->buildTaxonomyTermLink($field, $entity);
        if ($term_link !== NULL) {
          $links[] = $term_link;
        }
        continue;
      }

      // Обычная ссылка с заменой плейсхолдеров.
      $title = $this->replacePlaceholders($title, $entity);

      if ($path !== NULL && $path !== '') {
        $path = $this->replacePlaceholders($path, $entity);
        $links[] = [
          'title' => $title,
          'url' => Url::fromUserInput($path),
        ];
      }
    }

    return $links;
  }

  /**
   * Checks if a title contains a hierarchy parent placeholder.
   *
   * @param string $title
   *   The title string.
   *
   * @return bool
   *   TRUE if it's a hierarchy parent placeholder.
   */
  protected function isHierarchyParentPlaceholder(string $title): bool {
    return $title === '@book_parent';
  }

  /**
   * Checks if a title contains a taxonomy field placeholder.
   *
   * @param string $title
   *   The title string.
   *
   * @return bool
   *   TRUE if it's a taxonomy placeholder.
   */
  protected function isTaxonomyPlaceholder(string $title): bool {
    if ($this->isHierarchyParentPlaceholder($title)) {
      return FALSE;
    }
    return (bool) preg_match('/^@(\w+)$/', $title);
  }

  /**
   * Extracts field name from a placeholder.
   *
   * @param string $title
   *   The title string with placeholder.
   *
   * @return string|null
   *   The field name or NULL.
   */
  protected function extractFieldName(string $title): ?string {
    if (preg_match('/^@(\w+)$/', $title, $matches)) {
      return $matches[1];
    }
    return NULL;
  }

  /**
   * Builds a link to the hierarchy parent page.
   *
   * @param \Drupal\node\NodeInterface $node
   *   The current node.
   *
   * @return array|null
   *   The link definition or NULL.
   */
  protected function buildHierarchyParentLink(NodeInterface $node): ?array {
    $parent = $this->hierarchyProvider->getParent($node);

    if ($parent === NULL) {
      return NULL;
    }

    return [
      'title' => $parent->label(),
      'url' => $parent->toUrl(),
      'cacheable' => $parent,
    ];
  }

  /**
   * Builds a taxonomy term link from a field.
   *
   * @param string|null $field_name
   *   The field name.
   * @param \Drupal\node\NodeInterface $node
   *   The node entity.
   *
   * @return array|null
   *   The link definition or NULL.
   */
  protected function buildTaxonomyTermLink(?string $field_name, NodeInterface $node): ?array {
    if ($field_name === NULL) {
      return NULL;
    }

    if (!$node->hasField($field_name) || $node->get($field_name)->isEmpty()) {
      return NULL;
    }

    $tid = (int) $node->get($field_name)->target_id;
    $term = $this->entityTypeManager->getStorage('taxonomy_term')->load($tid);

    if (!$term instanceof TermInterface) {
      return NULL;
    }

    return [
      'title' => $term->label(),
      'url' => $term->toUrl(),
      'cacheable' => $term,
    ];
  }

  /**
   * Replaces placeholders in strings with entity field values.
   *
   * @param string $string
   *   The string with placeholders.
   * @param \Drupal\Core\Entity\EntityInterface $entity
   *   The entity (node or term).
   *
   * @return string
   *   The string with replaced placeholders.
   */
  protected function replacePlaceholders(string $string, EntityInterface $entity): string {
    if (preg_match_all('/@(\w+)/', $string, $matches)) {
      foreach ($matches[1] as $field_name) {
        if ($field_name === 'book_parent') {
          continue;
        }

        if ($entity->hasField($field_name) && !$entity->get($field_name)->isEmpty()) {
          $field = $entity->get($field_name);
          $field_type = $field->getFieldDefinition()->getType();

          if ($field_type === 'entity_reference') {
            $tid = (int) $field->target_id;
            $term = $this->entityTypeManager->getStorage('taxonomy_term')->load($tid);
            $value = $term instanceof TermInterface ? $term->label() : (string) $tid;
          }
          else {
            $value = (string) $field->value;
          }

          $string = str_replace('@' . $field_name, $value, $string);
        }
      }
    }

    return $string;
  }

}