<?php

namespace App\Enums;

enum RefundRule: string
{
    case FullRefund = 'full_refund';
    case LateCancel = 'late_cancel';
    case PostArrivalCancel = 'post_arrival_cancel';
    case ArtisanCancel = 'artisan_cancel';
    case ArtisanNoShow = 'artisan_no_show';
    case DispatchTimeout = 'dispatch_timeout';
    case RecurringProrate = 'recurring_prorate';
    case NoPayment = 'no_payment';
}
