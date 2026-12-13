<?php

namespace Drupal\msiter_breadcrumbs;

use Drupal\Core\Breadcrumb\Breadcrumb;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Link;
use Drupal\Core\Routing\RouteMatch;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\Url;
use Drupal\node\NodeInterface;
use Drupal\system\PathBasedBreadcrumbBuilder;

/**
 * Class to define the msiter.ru breadcrumb builder.
 * Определяет "хлебные крошки" для материалов типов
 * Справка по Javascript свойству (javascript_prop) и Справка по Javascript методу (javascript_method).
 * Должна иметь вид Главная > Справочники > Справка по элементу canvas
 */
class MsiterJSPropsMethodsBreadcrumb extends PathBasedBreadcrumbBuilder {
  // Необходимо чтобы использовать $this->t().
  use StringTranslationTrait;

  /**
   * {@inheritdoc}
   */
  public function applies(RouteMatchInterface $route_match, ?CacheableMetadata $cacheable_metadata = NULL) {
    $node = $route_match->getParameter('node');
    // Показывать только если на странице сущности node типа javascript_prop или javascript_method.
    return $node instanceof NodeInterface && ($node->getType() == 'javascript_prop' || $node->getType() == 'javascript_method');
  }

  /**
   * {@inheritdoc}
   */
  public function build(RouteMatchInterface $route_match) {
    $breadcrumb = new Breadcrumb();
    $links = [];
    // Добавляем первую крошку на главную страницу.
    $links[] = Link::createFromRoute($this->t('Home'), '<front>');

    // Создаем две крошки - "Справочники" и "Справка по элементу canvas"
    // Адаптированный код из метода build класса PathBasedBreadcrumbBuilder
    $crumbs['/references'] = $this->t("Справочники");
    $crumbs['/references/canvas-reference'] = $this->t("Справка по элементу canvas");
    foreach ($crumbs as $path => $title) {
      // Copy the path elements for up-casting.
      $route_request = $this->getRequestForPath($path, []);
      if ($route_request) {
        $route_match = RouteMatch::createFromRequest($route_request);
        $url = Url::fromRouteMatch($route_match);
        $links[] = new Link($title, $url);
      }
    }
    // Указываем контекст для кэширования данной хлебной крошки.
    $breadcrumb->addCacheContexts([
      'url.path',
      'languages:language_url', 
      'languages:language_interface', 
      'theme', 
      'user.permissions',
      'url.path.parent',
      'url.path.is_front',
      'route'
      ]);
    return $breadcrumb->setLinks($links);
  }
}
