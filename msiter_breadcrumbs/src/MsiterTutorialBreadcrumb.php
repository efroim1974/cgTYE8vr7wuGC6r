<?php

namespace Drupal\msiter_breadcrumbs;

use Drupal\Core\Breadcrumb\Breadcrumb;
use Drupal\Core\Breadcrumb\BreadcrumbBuilderInterface;
use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Link;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\node\NodeInterface;

/**
 * Class to define the msiter.ru breadcrumb builder.
 * Определяет "хлебные крошки" для материалов типа Учебник (tutorial), собранные в книгу
 * Первая страница книги должна иметь вид Главная > Самоучитель
 * Вложенные страницы книги должны иметь вид Главная > Самоучитель > имя_книги
 */
class MsiterTutorialBreadcrumb implements BreadcrumbBuilderInterface {
  // Необходимо чтобы использовать $this->t().
  use StringTranslationTrait;

  /**
   * The node storage.
   *
   * @var \Drupal\Core\Entity\EntityStorageInterface
   */
  protected $nodeStorage;

  /**
   * Constructs the MsiterTutorialBreadcrumb.
   *
   * @param \Drupal\Core\Entity\EntityTypeManagerInterface $entity_type_manager
   *   The entity type manager service.
   *
   * @throws \Drupal\Component\Plugin\Exception\InvalidPluginDefinitionException
   * @throws \Drupal\Component\Plugin\Exception\PluginNotFoundException
   */
  public function __construct(EntityTypeManagerInterface $entity_type_manager) {
    $this->nodeStorage = $entity_type_manager->getStorage('node');
  }

  /**
   * {@inheritdoc}
   */
  public function applies(RouteMatchInterface $route_match, ?CacheableMetadata $cacheable_metadata = NULL) {
    $node = $route_match->getParameter('node');
    // Показывать только если на странице нужной сущности node.
    return $node instanceof NodeInterface && $node->getType() == 'tutorial' && !empty($node->book);
  }

  /**
   * {@inheritdoc}
   */
  public function build(RouteMatchInterface $route_match) {
    $breadcrumb = new Breadcrumb();
    // Добавляем первую крошку на главную страницу.
    $links = [Link::createFromRoute($this->t('Home'), '<front>')];
    // Вторая крошка - раздел "Самоучители" /tutorials
    $links[] = Link::createFromRoute($this->t('Самоучители'), 'entity.node.canonical', ['node' => 4764]);

    // Третью крошка - родительская книга
    $book = $route_match->getParameter('node')->book;
    // Если есть 1 родитель и это не текущая страница,
    // загружаем его из хранилища и подключаем ссылку
    if (!empty($book['p1']) && $book['p1'] != $book['nid']) {
      $parent_book = $this->nodeStorage->load($book['p1']);
      if ($parent_book instanceof NodeInterface) {
        $links[] = Link::createFromRoute($parent_book->label(), 'entity.node.canonical', ['node' => $parent_book->id()]);
      }
    }

    /*
    // Обрабатываем родителей всех уровней вложенности
    $book_nids = [];
    $depth = 1;
    // Пропускаем текущую ноду
    while (!empty($book['p' . ($depth + 1)])) {
      $book_nids[] = $book['p' . $depth];
      $depth++;
    }
    $parent_books = $this->nodeStorage->loadMultiple($book_nids);
    if (count($parent_books) > 0) {
      $depth = 1;
      while (!empty($book['p' . ($depth + 1)])) {
        if (!empty($parent_books[$book['p' . $depth]]) && ($parent_book = $parent_books[$book['p' . $depth]])) {
          $links[] = Link::createFromRoute($parent_book->label(), 'entity.node.canonical', ['node' => $parent_book->id()]);
        }
        $depth++;
      }
    }
    */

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
