<?php

declare(strict_types=1);

namespace Drupal\msiter_social_share;

/**
 * Manages available social share links.
 *
 * To add a new social link, add an entry to the getAvailableLinks() method.
 * Each link must have a corresponding icon file in the module's img/ folder.
 */
class SocialLinkManager {

  /**
   * Get available social links.
   *
   * @return array
   *   Array of available social links keyed by machine name.
   *   Each link contains:
   *   - label: Human-readable name.
   *   - share_url_template: URL template with %url% and %title% placeholders.
   *   - icon: Icon filename without extension.
   */
  public function getAvailableLinks(): array {
    return [
      'vk' => [
        'label' => 'ВКонтакте',
        'share_url_template' => 'https://vk.com/share.php?url=%url%&title=%title%',
        'icon' => 'square-vk',
      ],
      'odnoklassniki' => [
        'label' => 'Одноклассники',
        'share_url_template' => 'https://connect.ok.ru/offer?url=%url%&title=%title%',
        'icon' => 'square-odnoklassniki',
      ],
      'telegram' => [
        'label' => 'Telegram',
        'share_url_template' => 'https://telegram.me/share/url?url=%url%&text=%title%',
        'icon' => 'square-telegram',
      ],
      'rss' => [
        'label' => 'RSS',
        'share_url_template' => '//msiter.ru/rss',
        'icon' => 'square-rss',
      ],
    ];
  }

}