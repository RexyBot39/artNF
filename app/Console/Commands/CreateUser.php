<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

/** Creates or updates a workspace account. The only way to add users on a deployed site. */
class CreateUser extends Command
{
    protected $signature = 'observatory:create-user {email} {--name= : Display name} {--role=reader : reader, editor or admin}';

    protected $description = 'Create or update a workspace account (prompts for the password)';

    public function handle(): int
    {
        $data = [
            'email' => $this->argument('email'),
            'name' => $this->option('name') ?: $this->argument('email'),
            'role' => $this->option('role'),
            'password' => $this->secret('Password (at least 12 characters)'),
        ];
        $v = Validator::make($data, [
            'email' => 'required|email',
            'name' => 'required|string|max:120',
            'role' => 'required|in:reader,editor,admin',
            'password' => 'required|string|min:12',
        ]);
        if ($v->fails()) {
            foreach ($v->errors()->all() as $e) {
                $this->error($e);
            }

            return self::FAILURE;
        }
        if ($this->secret('Repeat password') !== $data['password']) {
            $this->error('Passwords do not match.');

            return self::FAILURE;
        }

        $user = User::updateOrCreate(['email' => $data['email']], ['name' => $data['name'], 'role' => $data['role'], 'password' => $data['password']]);
        $this->info(($user->wasRecentlyCreated ? 'Created' : 'Updated')." {$user->role} account for {$user->email}.");

        return self::SUCCESS;
    }
}
