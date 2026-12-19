<?php

namespace Drupal\msiter_book\EventSubscriber;

use Drupal\Core\Config\ConfigCrudEvent;
use Drupal\Core\Config\ConfigEvents;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;

/**
 * Event subscriber that responds to saves of the msiter_book.settings config.
 */
class MsiterBookSettingsSaveEventSubscriber implements EventSubscriberInterface {

  /**
   * {@inheritdoc}
   */
  public static function getSubscribedEvents() {
    return [
      ConfigEvents::SAVE => 'onSave',
    ];
  }

  /**
   * Reacts to the saving of configuration.
   *
   * @param \Drupal\Core\Config\ConfigCrudEvent $event
   *   The configuration event.
   */
  public function onSave(ConfigCrudEvent $event) {
    $config = $event->getConfig();
    if ($config->getName() === 'msiter_book.settings') {
      // Clear the book cache when settings change.
      \Drupal::cache('data')->deleteAll();
    }
  }

}