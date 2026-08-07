<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Request;

use DevLancer\ShipX\Exception\InvalidRequestException;
use DevLancer\ShipX\Model\Common\PeerInput;
use DevLancer\ShipX\Model\RequestDtoInterface;
use DevLancer\ShipX\Model\Service;
use DevLancer\ShipX\Validation\RequestValidator;
use DevLancer\ShipX\ValueObject\Money;

/** Create shipment body — simplified (`service` set) or offer mode (`service` null). */
final class CreateShipmentRequest implements RequestDtoInterface
{
    /**
     * @param array<int, ParcelInput> $parcels
     * @param array<int, string>      $additionalServices
     */
    public function __construct(
        public readonly array $parcels,
        public readonly ?Service $service = null,
        public readonly ?PeerInput $receiver = null,
        public readonly ?PeerInput $sender = null,
        public readonly ?CustomAttributesInput $customAttributes = null,
        public readonly ?Money $cod = null,
        public readonly ?Money $insurance = null,
        public readonly ?string $reference = null,
        public readonly ?string $comments = null,
        public readonly array $additionalServices = [],
        public readonly bool $isReturn = false,
        public readonly ?bool $onlyChoiceOfOffer = null,
        /** MPK dictionary name ({@see \DevLancer\ShipX\Model\Mpk\Mpk::$name}), not {@see \DevLancer\ShipX\ValueObject\MpkId}. */
        public readonly ?string $mpk = null,
        public readonly ?bool $endOfWeekCollection = null,
        public readonly ?string $externalCustomerId = null,
    ) {
        RequestValidator::nonEmptyList($this->parcels, 'CreateShipmentRequest.parcels');
        if (!$this->isReturn) {
            RequestValidator::required(
                $this->receiver,
                'CreateShipmentRequest.receiver',
                'required unless is_return is true',
            );
        }
        if ($this->reference !== null) {
            RequestValidator::stringLength($this->reference, 3, 100, 'CreateShipmentRequest.reference');
        }
        if ($this->comments !== null) {
            RequestValidator::stringLength($this->comments, 3, 100, 'CreateShipmentRequest.comments');
        }
        if (!array_is_list($this->additionalServices)) {
            throw new InvalidRequestException('CreateShipmentRequest.additionalServices', 'must be a list');
        }
        foreach ($this->additionalServices as $index => $additionalService) {
            RequestValidator::nonEmptyString(
                $additionalService,
                sprintf('CreateShipmentRequest.additionalServices[%d]', $index),
            );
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
            'is_return' => $this->isReturn ? true : null,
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
