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
 * Определяет "хлебные крошки" для материалов типа Гл.страница раздела (main_reference_page),
 * кроме страниц node/4764 (Учебники), node/4765 (Справочники), node/5068 (Результаты поиска)
 * Должна иметь вид Главная > Справочники
 */
class MsiterMainReferencePageBreadcrumb extends PathBasedBreadcrumbBuilder {
  // Необходимо чтобы использовать $this->t().
  use StringTranslationTrait;

  /**
   * {@inheritdoc}
   */
  public function applies(RouteMatchInterface $route_match, ?CacheableMetadata $cacheable_metadata = NULL) {
    $node = $route_match->getParameter('node');
    // Показывать только если на странице нужной сущности node
    if ($node instanceof NodeInterface && $node->getType() == 'main_reference_page') {
      $applied = !in_array($node->toUrl()->toString(), ['/tutorials', '/references', '/search']);
      return $applied;//$node->id() != 4764 && $node->id() != 4765 && $node->id() != 5068;
    }
    return FALSE;
  }

  /**
   * {@inheritdoc}
   */
  public function build(RouteMatchInterface $route_match) {
    $breadcrumb = new Breadcrumb();
    $links = [];
    // Добавляем первую крошку на главную страницу.
    $links[] = Link::createFromRoute($this->t('Home'), '<front>');

    // Создаем крошку "Справочники"
    // Адаптированный код из метода build класса PathBasedBreadcrumbBuilder
    $crumbs['/references'] = $this->t("Справочники");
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
