<?php

declare(strict_types=1);

namespace DevLancer\ShipX\Model\Shipment;

use DateTimeImmutable;
use DevLancer\ShipX\Model\Common\Peer;
use DevLancer\ShipX\Model\ResponseDtoInterface;
use DevLancer\ShipX\Model\Service;
use DevLancer\ShipX\ValueObject\Money;
use DevLancer\ShipX\ValueObject\ShipmentId;
use DevLancer\ShipX\ValueObject\TrackingNumber;

/** Shipment as returned by ShipX. */
final class Shipment implements ResponseDtoInterface
{
    /**
     * @param list<string>      $additionalServices
     * @param list<Offer>       $offers
     * @param list<Transaction> $transactions
     * @param list<Parcel>      $parcels
     */
    public function __construct(
        public readonly ShipmentId $id,
        public readonly ShipmentStatus $status,
        public readonly ?string $href = null,
        public readonly ?TrackingNumber $trackingNumber = null,
        public readonly ?TrackingNumber $returnTrackingNumber = null,
        public readonly ?Service $service = null,
        public readonly ?string $reference = null,
        public readonly bool $isReturn = false,
        public readonly ?int $applicationId = null,
        public readonly ?int $createdById = null,
        public readonly ?string $externalCustomerId = null,
        public readonly ?SendingMethod $sendingMethod = null,
        public readonly ?bool $endOfWeekCollection = null,
        public readonly ?string $comments = null,
        /** MPK dictionary name ({@see \DevLancer\ShipX\Model\Mpk\Mpk::$name}), not {@see \DevLancer\ShipX\ValueObject\MpkId}. */
        public readonly ?string $mpk = null,
        public readonly array $additionalServices = [],
        public readonly ?CustomAttributes $customAttributes = null,
        public readonly ?Money $cod = null,
        public readonly ?Money $insurance = null,
        public readonly ?Peer $sender = null,
        public readonly ?Peer $receiver = null,
        public readonly ?Offer $selectedOffer = null,
        public readonly array $offers = [],
        public readonly array $transactions = [],
        public readonly array $parcels = [],
        public readonly ?DateTimeImmutable $createdAt = null,
        public readonly ?DateTimeImmutable $updatedAt = null,
    ) {
    }
}
