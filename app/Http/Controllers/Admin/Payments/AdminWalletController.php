<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin\Payments;

use App\Http\Controllers\Controller;
use App\Services\Admin\AdminWalletDirectoryService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class AdminWalletController extends Controller
{
    public function __construct(
        private AdminWalletDirectoryService $wallets,
    ) {}

    public function index(Request $request): Response
    {
        $filters = $request->only(['search', 'user_type', 'has_balance', 'has_banks']);
        $paginator = $this->wallets->wallets($filters, 25);
        $overview = $this->wallets->overview($filters);

        $drawer = null;
        $drawerTransactions = null;
        $walletId = (int) $request->query('wallet_id', 0);

        if ($walletId > 0) {
            $wallet = $this->wallets->findWallet($walletId);
            if ($wallet !== null) {
                $drawer = $this->wallets->formatWalletRow($wallet);
                $drawerTransactions = $this->wallets
                    ->transactionsForWallet($walletId, 20)
                    ->through(fn ($tx) => $this->wallets->formatTransactionRow($tx));
            }
        }

        return Inertia::render('Admin/Payments/Wallets', [
            'wallets' => $paginator->through(fn ($wallet) => $this->wallets->formatWalletRow($wallet)),
            'filters' => $filters,
            'overview' => $overview,
            'drawer' => $drawer,
            'drawer_transactions' => $drawerTransactions,
            'selected_wallet_id' => $walletId > 0 && $drawer !== null ? $walletId : null,
        ]);
    }
}
