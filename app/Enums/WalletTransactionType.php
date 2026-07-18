<?php

namespace App\Enums;

enum WalletTransactionType: string
{
    case TopUp = 'top_up';
    case EscrowHold = 'escrow_hold';
    case EscrowRelease = 'escrow_release';
    case BookingFee = 'booking_fee';
    case PaymentCapture = 'payment_capture';
    case Refund = 'refund';
    case Withdrawal = 'withdrawal';
    case Payout = 'payout';
    case EarningCredit = 'earning_credit';
    case PayoutReversal = 'payout_reversal';
    case PlatformCredit = 'platform_credit';
    case RecurringBilling = 'recurring_billing';
    case CancellationFee = 'cancellation_fee';
    case CashServiceFeeSettlement = 'cash_service_fee_settlement';
}
