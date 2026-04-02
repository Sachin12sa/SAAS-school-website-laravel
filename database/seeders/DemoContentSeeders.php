<?php
use Illuminate\Support\Facades\Hash;
use App\Models\User;

// Inside the tenant loop, after existing seeds:
User::firstOrCreate(
    ['email' => 'admin@' . $tenant->subdomain . '.test'],
    [
        'tenant_id' => $tenant->id,
        'name'      => 'School Admin',
        'password'  => Hash::make('password'),
        'role'      => 'admin',
    ]
);