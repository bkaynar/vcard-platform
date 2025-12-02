<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Eski büyük harfli admin rolünü sil
        \Spatie\Permission\Models\Role::where('name', 'Admin')->delete();

        // Roller yoksa oluştur
        $adminRole = Role::firstOrCreate(['name' => 'admin']);
        $userRole  = Role::firstOrCreate(['name' => 'user']);

        // Admin kullanıcı
        $admin = User::firstOrCreate(
            ['email' => 'admin@dijivizital.com'],
            [
                'name' => 'Admin Kullanıcı',
                'username' => 'admin',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
            ]
        );
        // Tüm rollerini kaldırıp sadece admin rolünü ata
        $admin->syncRoles([$adminRole]);

        // Normal kullanıcı
        $user = User::firstOrCreate(
            ['email' => 'user@example.com'],
            [
                'name' => 'Ahmet Yılmaz',
                'username' => 'user',
                'password' => Hash::make('password'),
                'email_verified_at' => now(),
                'phone' => '+90 532 123 45 67',
                'address' => 'Atatürk Mahallesi, Cumhuriyet Caddesi No:123 Daire:5, Kadıköy/İstanbul',
                'bio' => 'Dijital pazarlama uzmanı ve içerik oluşturucu. Teknoloji ve girişimcilik alanlarında 8 yıllık deneyime sahibim. Yeni projelere ve iş birliklerine açığım.',
                'socials' => [
                    'twitter' => 'https://twitter.com/ahmetyilmaz',
                    'linkedin' => 'https://linkedin.com/in/ahmetyilmaz',
                    'instagram' => 'https://instagram.com/ahmetyilmaz',
                    'github' => 'https://github.com/ahmetyilmaz',
                    'website' => 'https://ahmetyilmaz.com',
                ],
                'company_info' => [
                    'company_name' => 'Dijital Çözümler Ltd. Şti.',
                    'company_title' => 'Kurucu Ortak & CEO',
                    'tax_office' => 'Kadıköy Vergi Dairesi',
                    'tax_number' => '1234567890',
                    'company_address' => 'Kozyatağı Mahallesi, Sarı Kanarya Sokak No:45/3, Kadıköy/İstanbul',
                ],
                'bank_info' => [
                    'bank_name' => 'Türkiye İş Bankası',
                    'account_holder' => 'Ahmet Yılmaz',
                    'iban' => 'TR33 0006 4000 0011 2345 6789 01',
                    'branch_name' => 'Kadıköy Şubesi',
                ],
            ]
        );
        $user->syncRoles([$userRole]);
    }
}
