<?php

use App\Services\Ledger\ChartOfAccounts;

it('daftar akun konsisten: kode unik, sisi normal sesuai tipe, tata letak merujuk akun yang ada', function () {
    $codes = array_column(ChartOfAccounts::ACCOUNTS, 0);
    expect($codes)->toHaveCount(count(array_unique($codes)));

    foreach (ChartOfAccounts::ACCOUNTS as $key => [$code, $name, $type, $normal]) {
        expect(in_array($type, ['asset', 'liability', 'equity', 'revenue', 'expense'], true))->toBeTrue("tipe {$key}");
        expect(in_array($normal, ['debit', 'credit'], true))->toBeTrue("sisi {$key}");
        if (in_array($type, ['liability', 'equity', 'revenue'], true)) {
            expect($normal)->toBe('credit', "{$key} seharusnya bersaldo kredit");
        }
        if ($type === 'expense') {
            expect($normal)->toBe('debit', "{$key} seharusnya bersaldo debit");
        }
    }

    $used = [];
    foreach (ChartOfAccounts::neracaLayout() as $sections) {
        foreach ($sections as $sec) {
            foreach ($sec['lines'] as $line) {
                array_push($used, ...$line[1]);
            }
        }
    }
    foreach (ChartOfAccounts::phuLayout() as $lines) {
        foreach ($lines as $line) {
            $used[] = $line[1];
        }
    }
    foreach ($used as $key) {
        expect(array_key_exists($key, ChartOfAccounts::ACCOUNTS))->toBeTrue("layout merujuk akun tak dikenal: {$key}");
    }

    // tidak ada akun neraca yang muncul dua kali (agar neraca tidak menghitung ganda)
    $bs = array_filter($used, fn ($k) => in_array(ChartOfAccounts::ACCOUNTS[$k][2], ['asset', 'liability', 'equity'], true));
    expect($bs)->toHaveCount(count(array_unique($bs)));
});
