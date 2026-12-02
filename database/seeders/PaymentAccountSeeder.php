<?php

namespace Database\Seeders;

use App\Models\PaymentAccount;
use Illuminate\Database\Seeder;

/** Two clearly fake accounts so the page layout can be checked. Runs ONLY while there are no accounts at all. */
class PaymentAccountSeeder extends Seeder
{
    public function run(): void
    {
        if (PaymentAccount::query()->exists()) {
            return;
        }

        PaymentAccount::create(['type' => 'bank', 'bank_name' => 'Sample Bank', 'account_title' => 'DUMMY - replace with real details', 'account_number' => '0000-0000000', 'iban' => 'PK00DUMY0000000000000000', 'sort_order' => 1]);
        PaymentAccount::create(['type' => 'jazzcash', 'bank_name' => 'JazzCash', 'account_title' => 'DUMMY - replace with real details', 'account_number' => '0000-0000000', 'sort_order' => 2]);
    }
}
