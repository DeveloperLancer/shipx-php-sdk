<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Request;

use DevLancer\ShipX\Exception\InvalidRequestException;
use DevLancer\ShipX\Model\Common\PeerInput;
use DevLancer\ShipX\Model\RequestDtoInterface;
use DevLancer\ShipX\Model\Service;
use DevLancer\ShipX\Validation\RequestValidator;
use DevLancer\ShipX\ValueObject\Money;

/**
 * Partial PUT body for shipment edit / offer refresh.
 *
 * An empty or minimal body may regenerate offers (offer mode). This SDK does not poll.
 */
final class UpdateShipmentRequest implements RequestDtoInterface
{
    /**
     * @param array<int, ParcelInput>|null $parcels
     * @param array<int, string>|null      $additionalServices
     */
    public function __construct(
        public readonly ?Service $service = null,
        public readonly ?array $parcels = null,
        public readonly ?PeerInput $receiver = null,
        public readonly ?PeerInput $sender = null,
        public readonly ?CustomAttributesInput $customAttributes = null,
        public readonly ?Money $cod = null,
        public readonly ?Money $insurance = null,
        public readonly ?string $reference = null,
        public readonly ?string $comments = null,
        public readonly ?array $additionalServices = null,
        public readonly ?bool $isReturn = null,
        public readonly ?bool $onlyChoiceOfOffer = null,
        /** MPK dictionary name ({@see \DevLancer\ShipX\Model\Mpk\Mpk::$name}), not {@see \DevLancer\ShipX\ValueObject\MpkId}. */
        public readonly ?string $mpk = null,
        public readonly ?bool $endOfWeekCollection = null,
        public readonly ?string $externalCustomerId = null,
    ) {
        if ($this->parcels !== null) {
            RequestValidator::nonEmptyList($this->parcels, 'UpdateShipmentRequest.parcels');
        }
        if ($this->reference !== null) {
            RequestValidator::stringLength($this->reference, 3, 100, 'UpdateShipmentRequest.reference');
        }
        if ($this->comments !== null) {
            RequestValidator::stringLength($this->comments, 3, 100, 'UpdateShipmentRequest.comments');
        }
        if ($this->additionalServices !== null && !array_is_list($this->additionalServices)) {
            throw new InvalidRequestException('UpdateShipmentRequest.additionalServices', 'must be a list');
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        $payload = [
            'service' => $this->service,
            'parcels' => $this->parcels,
            'receiver' => $this->receiver,
            'sender' => $this->sender,
            'custom_attributes' => $this->customAttributes,
            'cod' => $this->cod,
            'insurance' => $this->insurance,
            'reference' => $this->reference,
            'comments' => $this->comments,
            'additional_services' => $this->additionalServices === [] ? null : $this->additionalServices,
            'is_return' => $this->isReturn,
            'only_choice_of_offer' => $this->onlyChoiceOfOffer,
            'mpk' => $this->mpk,
            'end_of_week_collection' => $this->endOfWeekCollection,
            'external_customer_id' => $this->externalCustomerId,
        ];

        return array_filter(
            $payload,
            static fn (mixed $value): bool => $value !== null,
        );
    }
}
