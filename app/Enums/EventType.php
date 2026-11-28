<?php

namespace App\Enums;

/**
 * Plan §6: every piece of evidence maps to one published event type, and the
 * type decides whether it may count toward a collector's named purchases.
 */
enum EventType: string
{
    case SelfReportedPurchase = 'self_reported_purchase';
    case DealerReportedSale = 'dealer_reported_sale';
    case AnonymousReportedSale = 'anonymous_reported_sale';
    case DocumentedHolding = 'documented_holding';
    case Gift = 'gift';
    case Loan = 'loan';
    case Agency = 'agency';
    case Consignment = 'consignment';
    case DocumentedAppearance = 'documented_appearance';
    case AuctionResult = 'auction_result';
    case AskingPrice = 'asking_price';
    case RepresentationChange = 'representation_change';
    case InstitutionalAcquisition = 'institutional_acquisition';
    case InstitutionalSoloShow = 'institutional_solo_show';
    case Residency = 'residency';
    case BiennialAppearance = 'biennial_appearance';

    public function label(): string
    {
        return match ($this) {
            self::SelfReportedPurchase => 'Self-reported purchase',
            self::DealerReportedSale => 'Dealer-reported purchase',
            self::AnonymousReportedSale => 'Reported sale, anonymous buyer',
            self::DocumentedHolding => 'Documented holding',
            self::Gift => 'Gift',
            self::Loan => 'Loan',
            self::Agency => 'Bid or sale as agent',
            self::Consignment => 'Consignment',
            self::DocumentedAppearance => 'Documented appearance',
            self::AuctionResult => 'Auction result',
            self::AskingPrice => 'Asking price',
            self::RepresentationChange => 'Representation change',
            self::InstitutionalAcquisition => 'Institutional acquisition',
            self::InstitutionalSoloShow => 'Institutional solo show',
            self::Residency => 'Residency',
            self::BiennialAppearance => 'Biennial appearance',
        };
    }

    /** Types that can put a named buyer into "What are they collecting?" totals. */
    public function isNamedPurchaseType(): bool
    {
        return in_array($this, [self::SelfReportedPurchase, self::DealerReportedSale], true);
    }

    /** Types that never establish ownership on their own. */
    public function establishesOwnership(): bool
    {
        return match ($this) {
            self::SelfReportedPurchase, self::DealerReportedSale, self::DocumentedHolding,
            self::InstitutionalAcquisition => true,
            self::Gift => true, // for the recipient
            default => false,
        };
    }

    /** Types that are transactions, as opposed to offers or appearances. */
    public function isTransaction(): bool
    {
        return in_array($this, [
            self::SelfReportedPurchase, self::DealerReportedSale, self::AnonymousReportedSale,
            self::AuctionResult, self::InstitutionalAcquisition, self::Gift,
        ], true);
    }

    /** Types an editor must always review before publication during the pilot. */
    public function alwaysRequiresReview(): bool
    {
        return $this->isNamedPurchaseType() || $this === self::DocumentedAppearance;
    }

    /** Plan §4 entry points. */
    public function isInstitutionalRecognition(): bool
    {
        return in_array($this, [
            self::InstitutionalAcquisition, self::InstitutionalSoloShow,
            self::Residency, self::BiennialAppearance,
        ], true);
    }

    public function isMarketEvidence(): bool
    {
        return in_array($this, [
            self::SelfReportedPurchase, self::DealerReportedSale,
            self::AnonymousReportedSale, self::AuctionResult,
        ], true);
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        $out = [];
        foreach (self::cases() as $case) {
            $out[$case->value] = $case->label();
        }

        return $out;
    }
}
