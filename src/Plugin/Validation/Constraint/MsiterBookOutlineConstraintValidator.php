<?php

namespace Drupal\msiter_book\Plugin\Validation\Constraint;

use Drupal\msiter_book\MsiterBookManagerInterface;
use Drupal\Core\DependencyInjection\ContainerInjectionInterface;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;

/**
 * Constraint validator for changing the book outline in pending revisions.
 */
class MsiterMsiterBookOutlineConstraintValidator extends ConstraintValidator implements ContainerInjectionInterface {

  /**
   * The book manager.
   *
   * @var \Drupal\msiter_book\MsiterBookManagerInterface
   */
  protected $bookManager;

  /**
   * Creates a new MsiterMsiterBookOutlineConstraintValidator instance.
   *
   * @param \Drupal\msiter_book\MsiterBookManagerInterface $msiter_book_manager
   *   The book manager.
   */
  public function __construct(MsiterBookManagerInterface $msiter_book_manager) {
    $this->bookManager = $msiter_book_manager;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container) {
    return new static(
      $container->get('msiter_book.manager')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function validate($entity, Constraint $constraint) {
    if (isset($entity) && !$entity->isNew() && !$entity->isDefaultRevision()) {
      /** @var \Drupal\Core\Entity\ContentEntityInterface $original */
      $original = $this->bookManager->loadBookLink($entity->id(), FALSE) ?: [
        'bid' => 0,
        'weight' => 0,
      ];
      if (empty($original['pid'])) {
        $original['pid'] = -1;
      }

      if ($entity->book['bid'] != $original['bid']) {
        $this->context->buildViolation($constraint->message)
          ->atPath('book.bid')
          ->setInvalidValue($entity)
          ->addViolation();
      }
      if ($entity->book['pid'] != $original['pid']) {
        $this->context->buildViolation($constraint->message)
          ->atPath('book.pid')
          ->setInvalidValue($entity)
          ->addViolation();
      }
      if ($entity->book['weight'] != $original['weight']) {
        $this->context->buildViolation($constraint->message)
          ->atPath('book.weight')
          ->setInvalidValue($entity)
          ->addViolation();
      }
    }
  }

}
