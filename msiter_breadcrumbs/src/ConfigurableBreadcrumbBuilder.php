<?php

declare(strict_types=1);

namespace Drupal\msiter_breadcrumbs;

use Drupal\Core\Breadcrumb\Breadcrumb;
use Drupal\Core\Breadcrumb\BreadcrumbBuilderInterface;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Link;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;

/**
 * Universal configurable breadcrumb builder.
 *
 * Builds breadcrumbs for nodes based on module configuration.
 * For taxonomy term pages rendered via Views, use
 * hook_system_breadcrumb_alter() in the .module file.
 */
class ConfigurableBreadcrumbBuilder implements BreadcrumbBuilderInterface {
  use StringTranslationTrait;

  /**
   * The breadcrumb config manager.
   */
  protected BreadcrumbConfigManager $configManager;

  /**
   * The entity type manager.
   */
  protected EntityTypeManagerInterface $entityTypeManager;

  /**
   * Constructs a ConfigurableBreadcrumbBuilder object.
   */
  public function __construct(
    BreadcrumbConfigManager $config_manager,
    EntityTypeManagerInterface $entity_type_manager,
  ) {
    $this->configManager = $config_manager;
    $this->entityTypeManager = $entity_type_manager;
  }

  /**
   * {@inheritdoc}
   */
  public function applies(RouteMatchInterface $route_match, ?CacheableMetadata $cacheable_metadata = NULL): bool {
    $rule = $this->configManager->getMatchingRuleForRoute($route_match);
    return $rule !== NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function build(RouteMatchInterface $route_match): Breadcrumb {
    $breadcrumb = new Breadcrumb();
    $entity = $this->configManager->getEntityFromRoute($route_match);

    if ($entity === NULL) {
      return $breadcrumb;
    }

    $rule = $this->configManager->getMatchingRuleForRoute($route_match);

    if ($rule === NULL) {
      return $breadcrumb;
    }

    // Первая крошка — главная.
    $links = [
      Link::createFromRoute($this->t('Home'), '<front>'),
    ];

    // Строим остальные крошки из конфигурации.
    $configured_links = $this->configManager->buildLinks($rule, $entity);

    foreach ($configured_links as $link_config) {
      $links[] = new Link($link_config['title'], $link_config['url']);

      if (!empty($link_config['cacheable'])) {
        $breadcrumb->addCacheableDependency($link_config['cacheable']);
      }
    }

    // Добавляем текущую сущность как зависимость кэша.
    $breadcrumb->addCacheableDependency($entity);

    return $breadcrumb->setLinks($links);
  }

}