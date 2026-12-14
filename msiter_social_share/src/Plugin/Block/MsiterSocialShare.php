<?php

declare(strict_types=1);

namespace Drupal\msiter_social_share\Plugin\Block;

use Drupal\Component\Utility\Html;
use Drupal\Core\Block\Attribute\Block;
use Drupal\Core\Block\BlockBase;
use Drupal\Core\Controller\TitleResolverInterface;
use Drupal\Core\Extension\ModuleHandlerInterface;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Url;
use Drupal\msiter_social_share\SocialLinkManager;
use Drupal\node\NodeInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\HttpFoundation\Request;

/**
 * Provides a block with social share icons.
 */
#[Block(
  id: 'social_share',
  admin_label: new TranslatableMarkup('Social share icons'),
  category: new TranslatableMarkup('List')
)]
class MsiterSocialShare extends BlockBase implements ContainerFactoryPluginInterface {

  /**
   * Constructs a new MsiterSocialShare instance.
   */
  public function __construct(
    array $configuration,
    $plugin_id,
    $plugin_definition,
    protected readonly Request $request,
    protected readonly ?TitleResolverInterface $titleResolver,
    protected readonly RouteMatchInterface $routeMatch,
    protected readonly ModuleHandlerInterface $moduleHandler,
    protected readonly SocialLinkManager $socialLinkManager,
  ) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition): static {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('request_stack')->getCurrentRequest(),
      $container->has('title_resolver') ? $container->get('title_resolver') : NULL,
      $container->get('current_route_match'),
      $container->get('module_handler'),
      $container->get('msiter_social_share.social_link_manager'),
    );
  }

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration(): array {
    $available_links = $this->socialLinkManager->getAvailableLinks();
    $links = [];
    $weight = 0;
    foreach ($available_links as $id => $link) {
      $links[$id] = [
        'enabled' => TRUE,
        'weight' => $weight++,
      ];
    }

    return [
      'links' => $links,
      'use_module_styles' => TRUE,
    ];
  }

  /**
   * {@inheritdoc}
   */
  public function blockForm($form, FormStateInterface $form_state): array {
    $config = $this->configuration;
    $available_links = $this->socialLinkManager->getAvailableLinks();
    $module_path = $this->moduleHandler->getModule('msiter_social_share')->getPath();

    // ===== Таблица ссылок с перетаскиванием =====
    $form['links_table'] = [
      '#type' => 'table',
      '#header' => [
        $this->t('Enabled'),
        $this->t('Social network'),
        $this->t('Icon'),
        $this->t('Weight'),
      ],
      '#tabledrag' => [
        [
          'action' => 'order',
          'relationship' => 'sibling',
          'group' => 'link-weight',
        ],
      ],
      '#attributes' => [
        'id' => 'social-links-table',
      ],
    ];

    foreach ($available_links as $id => $link) {
      $icon_url = '/' . $module_path . '/img/' . $link['icon'] . '.svg';

      $form['links_table'][$id]['#attributes']['class'][] = 'draggable';

      $form['links_table'][$id]['enabled'] = [
        '#type' => 'checkbox',
        '#default_value' => $config['links'][$id]['enabled'] ?? TRUE,
      ];

      $form['links_table'][$id]['label'] = [
        '#markup' => '<strong>' . $link['label'] . '</strong>',
      ];

      // Показываем саму иконку, а не имя файла
      $form['links_table'][$id]['icon'] = [
        '#markup' => '<img src="' . $icon_url . '" width="32" height="32" alt="' . $link['label'] . '" style="vertical-align: middle; background: white; padding: 2px; border-radius: 4px;">',
      ];

      $form['links_table'][$id]['weight'] = [
        '#type' => 'weight',
        '#title' => $this->t('Weight for @title', ['@title' => $link['label']]),
        '#title_display' => 'invisible',
        '#default_value' => $config['links'][$id]['weight'] ?? 0,
        '#attributes' => ['class' => ['link-weight']],
      ];
    }

    // ===== Настройки стилей =====
    $form['use_module_styles'] = [
      '#type' => 'checkbox',
      '#title' => $this->t('Use module styles'),
      '#description' => $this->t('If unchecked, module CSS library will not be attached. You can add your own styles via theme.'),
      '#default_value' => $config['use_module_styles'] ?? TRUE,
    ];

    return $form;
  }

  /**
   * {@inheritdoc}
   */
  public function blockSubmit($form, FormStateInterface $form_state): void {
    $available_links = $this->socialLinkManager->getAvailableLinks();

    $links = [];
    foreach ($available_links as $id => $link) {
      $links[$id] = [
        'enabled' => (bool) $form_state->getValue(['links_table', $id, 'enabled']),
        'weight' => (int) $form_state->getValue(['links_table', $id, 'weight']),
      ];
    }

    $this->configuration['links'] = $links;
    $this->configuration['use_module_styles'] = (bool) $form_state->getValue('use_module_styles');
  }

  /**
   * {@inheritdoc}
   */
  public function build(): array {
    $links_config = $this->configuration['links'] ?? [];
    $use_module_styles = $this->configuration['use_module_styles'] ?? TRUE;
    $module_path = $this->moduleHandler->getModule('msiter_social_share')->getPath();
    $available_links = $this->socialLinkManager->getAvailableLinks();

    // Применяем настройки: фильтруем включённые и сортируем по весу
    $enabled_links = [];
    foreach ($available_links as $id => $link) {
      $link_config = $links_config[$id] ?? ['enabled' => TRUE, 'weight' => 0];
      if (!empty($link_config['enabled'])) {
        $enabled_links[$id] = array_merge($link, ['weight' => $link_config['weight']]);
      }
    }
    uasort($enabled_links, fn($a, $b) => $a['weight'] <=> $b['weight']);

    $label = $this->resolveTitle();
    $safe_label = Html::escape($label);

    $current_uri = $this->request->getRequestUri();
    $full_url = Url::fromUserInput($current_uri, ['absolute' => TRUE])->toString();

    // Обработка ссылок
    $processed_links = [];
    foreach ($enabled_links as $id => $link) {
      $share_url = str_replace(
        ['%url%', '%title%'],
        [$full_url, rawurlencode($label)],
        $link['share_url_template']
      );

      $icon_url = '/' . $module_path . '/img/' . $link['icon'] . '.svg';

      $processed_links[$id] = [
        'label' => $link['label'],
        'share_url' => $share_url,
        'icon_url' => $icon_url,
      ];
    }

    $build = [
      '#theme' => 'msiter_social_share',
      '#url' => $full_url,
      '#label' => $safe_label,
      '#social_links' => $processed_links,
      '#use_module_styles' => $use_module_styles,
      '#cache' => [
        'contexts' => ['url', 'route'],
      ],
    ];

    $node = $this->routeMatch->getParameter('node');
    if ($node instanceof NodeInterface) {
      $build['#cache']['tags'][] = 'node:' . $node->id();
    }

    return $build;
  }

  /**
   * Resolves the page title using multiple fallbacks.
   */
  protected function resolveTitle(): string {
    if (function_exists('metatag_get_tags_from_route')) {
      $attachments = metatag_get_tags_from_route();
      if (isset($attachments['#attached']['html_head']) && is_array($attachments['#attached']['html_head'])) {
        foreach ($attachments['#attached']['html_head'] as $attachment) {
          if (!empty($attachment[1]) && $attachment[1] === 'title' && isset($attachment[0]['#attributes']['content'])) {
            return (string) $attachment[0]['#attributes']['content'];
          }
        }
      }
    }

    if ($this->titleResolver instanceof TitleResolverInterface) {
      $route_object = $this->routeMatch->getRouteObject();
      if ($route_object) {
        $title = $this->titleResolver->getTitle($this->request, $route_object);
        if ($title) {
          return (string) $title;
        }
      }
    }

    $node = $this->routeMatch->getParameter('node');
    if ($node instanceof NodeInterface) {
      return $node->getTitle();
    }

    return (string) $this->t('Share this page');
  }

}