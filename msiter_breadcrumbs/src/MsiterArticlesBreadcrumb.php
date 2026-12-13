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
 * Определяет "хлебные крошки" для материалов типа Статья (article).
 * Должна иметь вид Главная > Статьи > имя рубрики
 */
class MsiterArticlesBreadcrumb implements BreadcrumbBuilderInterface {
  // Необходимо чтобы использовать $this->t().
  use StringTranslationTrait;

  /**
   * {@inheritdoc}
   */
  public function applies(RouteMatchInterface $route_match, ?CacheableMetadata $cacheable_metadata = NULL) {
    $node = $route_match->getParameter('node');
    // Показывать только если на странице сущности node типа article.
    return $node instanceof NodeInterface && $node->getType() == 'article';
  }

  /**
   * {@inheritdoc}
   */
  public function build(RouteMatchInterface $route_match) {
    $breadcrumb = new Breadcrumb();
    // Добавляем первую крошку на главную страницу.
    $links = [Link::createFromRoute($this->t('Home'), '<front>')];
    // Вторая крошка - раздел "Статьи" путь /articles
    $links[] = Link::createFromRoute($this->t('Статьи'), 'view.term_nodelist.page_1');

    // Третью крошку добавляем если категория задана в поле field_type.
    $node = $route_match->getParameter('node');
    if (!$node->field_type->isEmpty()) {
      $tid = $node->field_type->target_id;
      $category_term = Term::load($tid);
      // Добавляем хлебную крошку на страницу термина.
      $links[] = Link::createFromRoute($category_term->getName(), 'entity.taxonomy_term.canonical', ['taxonomy_term' => $tid]);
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
