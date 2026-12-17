<?php

namespace Database\Seeders;

use App\Models\Customer;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database with a local admin and sample customers.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => env('SEED_ADMIN_EMAIL', 'admin@example.test')],
            ['name' => 'Admin', 'password' => env('SEED_ADMIN_PASSWORD') ?: str()->random(16)],
        );

        $samples = [
            ['Γιάννης Παπαδόπουλος', '99000001', 'Ερμού 12, Αθήνα', 'Osmosis RO-5', today()->subMonths(8)->addDays(5)],
            ['Μαρία Κωνσταντίνου', '99000002', 'Τσιμισκή 40, Θεσσαλονίκη', 'Carbon Block 10"', today()->subMonths(8)->addDays(20)],
            ['Νίκος Γεωργίου', '99000003', 'Αγ. Νικολάου 3, Πάτρα', 'Osmosis RO-5', today()->subMonths(9)],
            ['Ελένη Δημητρίου', '99000004', 'Κηφισίας 100, Μαρούσι', 'Sediment 5μ', today()->subMonths(2)],
        ];

        foreach ($samples as [$name, $phone, $address, $filter, $changed]) {
            Customer::firstOrCreate(['phone' => $phone], [
                'name' => $name,
                'address' => $address,
                'filter_model' => $filter,
                'last_filter_change_at' => $changed,
            ]);
        }
    }
}
