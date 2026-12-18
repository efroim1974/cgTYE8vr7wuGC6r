<?php

namespace Drupal\msiter_book\Plugin\Validation\Constraint;

use Drupal\Core\StringTranslation\TranslatableMarkup;
use Drupal\Core\Validation\Attribute\Constraint;
use Symfony\Component\Validator\Constraint as SymfonyConstraint;

/**
 * Validation constraint for changing the book outline in pending revisions.
 */
#[Constraint(
  id: 'MsiterBookOutline',
  label: new TranslatableMarkup('Msiter Book outline.', [], ['context' => 'Validation'])
)]
class MsiterBookOutlineConstraint extends SymfonyConstraint {

  public $message = 'You can only change the book outline for the <em>published</em> version of this content.';

}
