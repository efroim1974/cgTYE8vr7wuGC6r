<?php

namespace Drupal\msiter_book\Access;

use Drupal\Core\Access\AccessCheckInterface;
use Drupal\Core\Access\AccessResult;
use Drupal\Core\Config\ConfigFactoryInterface;
use Drupal\Core\Routing\RouteMatchInterface;
use Drupal\Core\Session\AccountInterface;
use Symfony\Component\Routing\Route;

/**
 * Determines access to node book outline operations.
 */
class MsiterBookNodeOutlineAccessCheck implements AccessCheckInterface {

  /**
   * The current user.
   *
   * @var \Drupal\Core\Session\AccountInterface
   */
  protected $currentUser;

  /**
   * The config factory.
   *
   * @var \Drupal\Core\Config\ConfigFactoryInterface
   */
  protected $configFactory;

  /**
   * Constructs a new MsiterBookNodeOutlineAccessCheck.
   *
   * @param \Drupal\Core\Session\AccountInterface $current_user
   *   The current user.
   * @param \Drupal\Core\Config\ConfigFactoryInterface $config_factory
   *   The config factory.
   */
  public function __construct(AccountInterface $current_user, ConfigFactoryInterface $config_factory) {
    $this->currentUser = $current_user;
    $this->configFactory = $config_factory;
  }

  /**
   * {@inheritdoc}
   */
  public function applies(Route $route) {
    return $route->hasRequirement('_access_msiter_book_node_outline');
  }

  /**
   * Checks access to the node book outline operations.
   *
   * @param \Drupal\Core\Session\AccountInterface $account
   *   The running user.
   *
   * @return \Drupal\Core\Access\AccessResultInterface
   *   The access result.
   */
  public function access(AccountInterface $account) {
    $allowed_types = $this->configFactory->get('msiter_book.settings')->get('allowed_types');
    if ($account->hasPermission('administer book outlines')) {
      return AccessResult::allowed()->cachePerPermissions();
    }
    return AccessResult::allowedIf($account->hasPermission('add content to books') && in_array('msiter_book', $allowed_types))
      ->cachePerPermissions()
      ->addCacheableDependency($this->configFactory->get('msiter_book.settings'));
  }

}