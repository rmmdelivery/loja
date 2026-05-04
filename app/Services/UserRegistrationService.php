<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UserRegistrationService
{
    /**
     * @param array{name:string,email:string,password:string,organization_id:int,unit_id:int} $data
     */
    public function registerCustomer(array $data): User
    {
        return User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => Hash::make($data['password']),
            'role' => User::ROLE_CLIENTE,
            'is_owner' => false,
            'organization_id' => (int) $data['organization_id'],
            'unit_id' => (int) $data['unit_id'],
        ]);
    }
}
