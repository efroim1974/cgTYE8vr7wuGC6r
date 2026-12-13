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
use Drupal\taxonomy\Entity\Term;

/**
 * Class to define the msiter.ru breadcrumb builder.
 * Определяет "хлебные крошки" для материалов типа HTML Атрибут (html_attribute) кроме тех, что с тегом global или events
 * Должна иметь вид Главная > Справочники > HTML теги > Тег <имя_тега>
 */
class MsiterHtmlAttributeBreadcrumb extends PathBasedBreadcrumbBuilder {
  // Необходимо чтобы использовать $this->t().
  use StringTranslationTrait;

  /**
   * {@inheritdoc}
   */
  public function applies(RouteMatchInterface $route_match, ?CacheableMetadata $cacheable_metadata = NULL) {
    $node = $route_match->getParameter('node');
    // Показывать только если на странице сущности node типа html_attribute.
    if ($node instanceof NodeInterface && $node->getType() == 'html_attribute') {
      $category = Term::load($node->field_type->target_id);
      return $category->getName() != 'global' && $category->getName() != 'events';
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

    // Создаем крошки - "Справочники", "HTML теги" и "Тег <имя_тега>"
    $crumbs['/references'] = $this->t("Справочники");
    $crumbs['/references/html-reference'] = $this->t("HTML теги");
    $node = $route_match->getParameter('node');
    $tag_name = Term::load($node->field_type->target_id)->getName();
    $crumbs['/references/html-reference/' . $tag_name] = $this->t("Тег &lt;" . $tag_name . "&gt;");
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
