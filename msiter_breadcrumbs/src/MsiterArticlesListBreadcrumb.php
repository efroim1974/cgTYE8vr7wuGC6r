<?php

namespace Drupal\msiter_breadcrumbs;

use Drupal\Core\Breadcrumb\Breadcrumb;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Link;
use Drupal\Core\Routing\RouteMatch;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\Url;
use Drupal\system\PathBasedBreadcrumbBuilder;
use Drupal\taxonomy\TermInterface;

/**
 * Class to define the msiter.ru breadcrumb builder.
 * Определяет "хлебные крошки" для страниц со списком статей
 * Первая страница должна иметь вид Главная
 * Страницы из разделов должны иметь вид Главная > Статьи
 */
class MsiterArticlesListBreadcrumb extends PathBasedBreadcrumbBuilder {
  // Необходимо чтобы использовать $this->t().
  use StringTranslationTrait;

  /**
   * {@inheritdoc}
   */
  public function applies(RouteMatchInterface $route_match, ?CacheableMetadata $cacheable_metadata = NULL) {
    $term = $route_match->getParameter('taxonomy_term');
    if ($term instanceof TermInterface) {
      // Показывать только если на нужной странице термина таксономии (Словарь "Статьи")
      return $route_match->getRouteName() == 'entity.taxonomy_term.canonical' && $term->bundle() == 'vocabulary_4';
    }
    return FALSE;
  }

  /**
   * {@inheritdoc}
   */
  public function build(RouteMatchInterface $route_match) {
    $breadcrumb = new Breadcrumb();
    // Добавляем первую крошку на главную страницу.
    $links = [Link::createFromRoute($this->t('Home'), '<front>')];

    $term = $route_match->getParameter('taxonomy_term');
    // Breadcrumb needs to have terms cacheable metadata as a cacheable dependency
    // even though it is not shown in the breadcrumb because e.g. its parent might have changed.
    $breadcrumb->addCacheableDependency($term);
    // Вторая крошка - раздел "Статьи"
    // Адаптированный код из метода build класса PathBasedBreadcrumbBuilder
    $route_request = $this->getRequestForPath('/articles', []);
    if ($route_request) {
      $route_match = RouteMatch::createFromRequest($route_request);
      $links[] = new Link($this->t('Статьи'), Url::fromRouteMatch($route_match));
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
