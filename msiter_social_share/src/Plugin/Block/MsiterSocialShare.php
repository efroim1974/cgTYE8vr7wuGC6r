<?php

namespace Drupal\msiter_social_share\Plugin\Block;

use Drupal\Component\Utility\Html;
use Drupal\Core\Block\Annotation\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Controller\TitleResolverInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\node\NodeInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\Core\Url;
use Symfony\Component\HttpFoundation\Request;

/**
 * Provides a block with social share icons.
 *
 * @Block(
 *   id = "social_share",
 *   admin_label = @Translation("Social share icons"),
 *   category = @Translation("List")
 * )
 */
class MsiterSocialShare extends BlockBase implements ContainerFactoryPluginInterface {

  protected $request;
  protected $titleResolver;
  protected $routeMatch;

  public function __construct(
    array $configuration,
    string $plugin_id,
    array $plugin_definition,
    Request $request,
    ?TitleResolverInterface $title_resolver,
    ?RouteMatchInterface $route_match
  ) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
    $this->request = $request;
    $this->titleResolver = $title_resolver;
    $this->routeMatch = $route_match;
  }

  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('request_stack')->getCurrentRequest(),
      $container->has('title_resolver') ? $container->get('title_resolver') : NULL,
      $container->get('current_route_match')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function build() {
    $label = NULL;

    // 1. Попробуем получить заголовок из метатега модуля Metatag.
    if (function_exists('metatag_get_tags_from_route')) {
      $attachments = metatag_get_tags_from_route();

      if (isset($attachments['#attached']['html_head']) && is_array(($attachments['#attached']['html_head']))) {
        foreach ($attachments['#attached']['html_head'] as $key => $attachment) {
          if (!empty($attachment[1]) && $attachment[1] === 'title' && isset($attachment[0]['#attributes']['content'])) {
            // Here get the title value.
            $label = $attachments['#attached']['html_head'][$key][0]['#attributes']['content'];
            break;
          }
        }
      }

    }

    // 2. Если не найдено, попробуем получить заголовок через TitleResolver.
    if (!$label && $this->titleResolver instanceof TitleResolverInterface) {
      $route_object = $this->routeMatch->getRouteObject();
      if ($route_object) {
        $label = $this->titleResolver->getTitle($this->request, $route_object);
      }
    }

    // 3. Если и это не сработало, попробуем получить заголовок из ноды.
    if (!$label) {
      $node = $this->routeMatch->getParameter('node');
      if ($node instanceof NodeInterface) {
        $label = $node->getTitle();
      }
    }

    // 4. Если всё равно нет — используем дефолтный текст.
    if (!$label) {
      $label = $this->t('Share this page');
    }

    // Экранируем заголовок перед выводом.
    $label = Html::escape($label);

    // Получаем текущий URL.
    $current_url = $this->request->getRequestUri();
    $full_url = Url::fromUserInput($current_url, ['absolute' => true])->toString();

    $build = [
      '#theme' => 'msiter_social_share',
      '#url' => $full_url,
      '#label' => $label,
      '#cache' => [
        'max-age' => 0,
        'contexts' => ['url', 'route', 'user.roles'],
      ],
    ];

    // Add cache tags if this is a node page.
    $node = \Drupal::routeMatch()->getParameter('node');
    if ($node instanceof NodeInterface) {
      $build['#cache']['tags'][] = 'node:' . $node->id();
    }

    return $build;
  }

}
