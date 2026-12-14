<?php

declare(strict_types=1);

namespace Drupal\msiter_breadcrumbs\Form;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Configure msiter_breadcrumbs settings.
 */
class SettingsForm extends ConfigFormBase {

  /**
   * The entity type manager.
   */
  protected EntityTypeManagerInterface $entityTypeManager;

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container): static {
    $instance = parent::create($container);
    $instance->entityTypeManager = $container->get('entity_type.manager');
    return $instance;
  }

  /**
   * {@inheritdoc}
   */
  public function getFormId(): string {
    return 'msiter_breadcrumbs_settings_form';
  }

  /**
   * {@inheritdoc}
   */
  protected function getEditableConfigNames(): array {
    return ['msiter_breadcrumbs.settings'];
  }

  /**
   * {@inheritdoc}
   */
  public function buildForm(array $form, FormStateInterface $form_state): array {
    $config = $this->config('msiter_breadcrumbs.settings');
    $rules = $config->get('breadcrumb_rules') ?? [];

    $form['description'] = [
      '#type' => 'markup',
      '#markup' => '<p>' . $this->t('Configure breadcrumb rules for each content type or vocabulary. Rules are applied in order. Use @field_name for dynamic values, @book_parent for book parent page.') . '</p>',
    ];

    $form['rules'] = [
      '#type' => 'details',
      '#title' => $this->t('Breadcrumb Rules'),
      '#open' => TRUE,
      '#tree' => TRUE,
    ];

    foreach ($rules as $rule_id => $rule) {
      $entity_type = $rule['entity_type'] ?? 'node';
      $entity_label = $entity_type === 'taxonomy_term'
        ? $this->t('vocabulary: @bundle', ['@bundle' => $rule['bundle'] ?? '?'])
        : $this->t('content type: @bundle', ['@bundle' => $rule_id]);

      $form['rules'][$rule_id] = [
        '#type' => 'details',
        '#title' => $this->t('@rule (@entity)', ['@rule' => $rule_id, '@entity' => $entity_label]),
        '#open' => FALSE,
      ];

      // Скрытые поля для сохранения entity_type и bundle при отправке формы.
      $form['rules'][$rule_id]['entity_type'] = [
        '#type' => 'value',
        '#value' => $entity_type,
      ];
      $form['rules'][$rule_id]['bundle'] = [
        '#type' => 'value',
        '#value' => $rule['bundle'] ?? NULL,
      ];
      $form['rules'][$rule_id]['conditions'] = [
        '#type' => 'value',
        '#value' => $rule['conditions'] ?? [],
      ];
      $form['rules'][$rule_id]['exclude_paths'] = [
        '#type' => 'value',
        '#value' => $rule['exclude_paths'] ?? [],
      ];

      $form['rules'][$rule_id]['enabled'] = [
        '#type' => 'checkbox',
        '#title' => $this->t('Enabled'),
        '#default_value' => $rule['enabled'] ?? FALSE,
      ];

      $form['rules'][$rule_id]['crumbs'] = [
        '#type' => 'textarea',
        '#title' => $this->t('Breadcrumb Links'),
        '#description' => $this->t('Each line: title | path. Leave path empty for dynamic placeholders like @field_type or @book_parent.'),
        '#default_value' => $this->crumbsToText($rule['crumbs'] ?? []),
        '#rows' => 5,
      ];
    }

    return parent::buildForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $config = $this->config('msiter_breadcrumbs.settings');
    $rules = $config->get('breadcrumb_rules') ?? [];
    $submitted_rules = $form_state->getValue('rules');

    foreach ($submitted_rules as $rule_id => $rule_values) {
      if (isset($rules[$rule_id])) {
        // Сохраняем ВСЕ поля правила, не только enabled и crumbs.
        $rules[$rule_id]['enabled'] = (bool) $rule_values['enabled'];
        $rules[$rule_id]['crumbs'] = $this->textToCrumbs($rule_values['crumbs']);
        // Поля entity_type, bundle, conditions, exclude_paths
        // уже содержатся в $rules[$rule_id] из конфигурации и не перезаписываются.
      }
    }

    $config->set('breadcrumb_rules', $rules)->save();

    parent::submitForm($form, $form_state);
  }

  /**
   * Converts crumbs array to text format for editing.
   *
   * @param array $crumbs
   *   The crumbs array.
   *
   * @return string
   *   Text representation.
   */
  protected function crumbsToText(array $crumbs): string {
    $lines = [];
    foreach ($crumbs as $crumb) {
      $title = $crumb['title'] ?? '';
      $path = $crumb['path'] ?? '';
      $lines[] = "$title | $path";
    }
    return implode("\n", $lines);
  }

  /**
   * Converts text format to crumbs array.
   *
   * @param string $text
   *   The text input.
   *
   * @return array
   *   The crumbs array.
   */
  protected function textToCrumbs(string $text): array {
    $crumbs = [];
    $lines = array_filter(array_map('trim', explode("\n", $text)));

    foreach ($lines as $line) {
      $parts = array_map('trim', explode('|', $line, 2));
      if (count($parts) === 2) {
        $crumb = [
          'title' => $parts[0],
        ];
        if ($parts[1] !== '') {
          $crumb['path'] = $parts[1];
        }
        $crumbs[] = $crumb;
      }
      elseif (count($parts) === 1 && $parts[0] !== '') {
        $crumbs[] = [
          'title' => $parts[0],
        ];
      }
    }

    return $crumbs;
  }

}