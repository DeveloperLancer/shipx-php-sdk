<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Request;

use DevLancer\ShipX\Model\RequestDtoInterface;
use DevLancer\ShipX\Validation\RequestValidator;

/** JSON body for create/update dispatch-order comment. */
final class DispatchOrderCommentRequest implements RequestDtoInterface
{
    public function __construct(public readonly string $comment)
    {
        RequestValidator::nonEmptyString(trim($this->comment), 'DispatchOrderCommentRequest.comment');
    }

    /**
     * @return array{comment: string}
     */
    public function jsonSerialize(): array
    {
        return ['comment' => $this->comment];
    }
}
