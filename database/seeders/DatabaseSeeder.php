<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            $this->command?->warn('Seeder demo hanya tersedia di lingkungan local dan testing.');

            return;
        }

        $password = '123456';
        $created = DB::transaction(function () use ($password): array {
            $timestamp = now();
            DB::table('dorms')->insertOrIgnore(['name' => 'Asrama Demo']);
            $dormId = DB::table('dorms')->where('name', 'Asrama Demo')->value('id');

            foreach (['permission' => 'Meja Perizinan Demo', 'gate' => 'Pos Satpam Demo'] as $type => $name) {
                DB::table('stations')->insertOrIgnore([
                    'name' => $name,
                    'type' => $type,
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ]);
            }

            $accounts = [
                'superadmin' => ['name' => 'Super Admin Demo', 'role' => 'super_admin'],
                'perizinan' => ['name' => 'Admin Perizinan Demo', 'role' => 'permission_admin'],
                'satpam' => ['name' => 'Satpam Demo', 'role' => 'guard'],
            ];

            for ($number = 1; $number <= 5; $number++) {
                $code = 'DEMO-00'.$number;
                $name = 'Siswa Demo '.$number;
                DB::table('members')->insertOrIgnore([
                    'member_code' => $code,
                    'name' => $name,
                    'dorm_id' => $dormId,
                    'class_name' => 'Kelas Demo',
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ]);
                $memberId = DB::table('members')->where('member_code', $code)->value('id');

                DB::table('cards')->insertOrIgnore([
                    'uid' => '900000000'.$number,
                    'member_id' => $memberId,
                    'created_at' => $timestamp,
                    'updated_at' => $timestamp,
                ]);

                $accounts['siswa'.$number] = ['name' => $name, 'role' => 'member', 'member_id' => $memberId];
            }

            $created = [];
            foreach ($accounts as $alias => $data) {
                $email = $alias.'@appizin.test';
                $user = User::query()->firstOrCreate(
                    ['email' => $email],
                    [...$data, 'password' => $password, 'email_verified_at' => $timestamp],
                );

                if ($user->wasRecentlyCreated) {
                    $created[] = $email;
                } elseif (! Hash::check($password, $user->password)) {
                    $user->password = $password;
                    $user->save();
                }
            }

            return $created;
        });

        if ($created !== []) {
            $this->command?->info('Akun demo baru: '.implode(', ', $created));
        }

        $this->command?->info('Password akun demo: '.$password);
    }
}
