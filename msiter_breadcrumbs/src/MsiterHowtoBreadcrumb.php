<?php

namespace Drupal\msiter_breadcrumbs;

use Drupal\Core\Breadcrumb\Breadcrumb;
use Drupal\Core\Breadcrumb\BreadcrumbBuilderInterface;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Link;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\node\NodeInterface;
use Drupal\taxonomy\Entity\Term;

/**
 * Class to define the msiter.ru breadcrumb builder.
 * Определяет "хлебные крошки" для материалов типа Как сделать (howto).
 * Должна иметь вид Главная > Как сделать
 */
class MsiterHowtoBreadcrumb implements BreadcrumbBuilderInterface {
  // Необходимо чтобы использовать $this->t().
  use StringTranslationTrait;

  /**
   * {@inheritdoc}
   */
  public function applies(RouteMatchInterface $route_match, ?CacheableMetadata $cacheable_metadata = NULL) {
    $node = $route_match->getParameter('node');
    // Показывать только если на странице сущности node типа howto.
    return $node instanceof NodeInterface && $node->getType() == 'howto';
  }

  /**
   * {@inheritdoc}
   */
  public function build(RouteMatchInterface $route_match) {
    $breadcrumb = new Breadcrumb();
    // Добавляем первую крошку на главную страницу.
    $links = [Link::createFromRoute($this->t('Home'), '<front>')];
    // Вторая крошка - раздел "Как сделать" путь /kaksdelat
    $links[] = Link::createFromRoute($this->t('Как сделать'), 'view.term_nodelist.page_3');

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
