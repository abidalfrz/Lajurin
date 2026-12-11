<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

Artisan::command('lajurin:admin', function (): int {
    $input = [
        'name' => trim((string) $this->ask('Name')),
        'email' => Str::lower(trim((string) $this->ask('Email'))),
        'password' => $this->secret('Password (at least 12 characters)'),
    ];
    $validator = Validator::make($input, [
        'name' => ['required', 'string', 'max:120'],
        'email' => ['required', 'email', 'max:254', 'unique:users,email'],
        'password' => ['required', 'string', 'min:12', 'max:72'],
    ]);

    if ($validator->fails()) {
        foreach ($validator->errors()->all() as $error) {
            $this->error($error);
        }

        return 1;
    }

    User::create($validator->validated() + ['role' => 'admin', 'is_active' => true]);
    $this->info('Administrator created.');

    return 0;
})->purpose('Create an administrator without demo credentials');
