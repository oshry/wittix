<?php

use App\Enums\AccountBalanceType;
use App\Models\Account;
use App\Models\AccountBalance;
use Illuminate\Database\Seeder;

class InternalTransferDemoSeeder extends Seeder
{
    public function run()
    {
        $accounts = [
            [
                'number' => 'WTX100001',
                'account_name' => 'ACME Operations',
                'type' => 'business',
            ],
            [
                'number' => 'WTX100002',
                'account_name' => 'Globex Treasury',
                'type' => 'business',
            ],
            [
                'number' => 'WTX100003',
                'account_name' => 'John Candidate',
                'type' => 'personal',
            ],
        ];

        foreach ($accounts as $accountData) {
            $account = Account::firstOrCreate(['number' => $accountData['number']], $accountData);

            foreach (['EUR', 'USD'] as $currencyCode) {
                AccountBalance::firstOrCreate(
                    [
                        'account_id' => $account->id,
                        'currency_code' => $currencyCode,
                        'type' => AccountBalanceType::OPERATIONAL,
                    ],
                    [
                        'available_balance' => $currencyCode === 'EUR' ? 5000000 : 3000000,
                        'locked_fund_balance' => 0,
                        'locked_fee_balance' => 0,
                    ]
                );
            }
        }
    }
}
