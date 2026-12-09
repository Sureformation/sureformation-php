<?php

declare(strict_types=1);

namespace Sureformation\Exception;

/**
 * The payment failed (402): insufficient_balance, no_card, card_declined or card_authentication_required.
 */
class PaymentFailedException extends SureformationException {}
