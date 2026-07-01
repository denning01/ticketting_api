<?php

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
*/

uses(Tests\TestCase::class)->in('Feature');
uses(Tests\TestCase::class)->in('Unit');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
*/

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
*/

use App\Models\User;

/**
 * Create a user with the given role and return an authenticated HTTP test
 * helper with Sanctum token headers set.
 */
function actingAsRole(string $role): \Illuminate\Testing\TestResponse
{
    return test()->actingAs(userWithRole($role));
}

function userWithRole(string $role): User
{
    $user = User::factory()->create();
    $user->assignRole($role);
    return $user;
}

function adminUser(): User
{
    return userWithRole('admin');
}

function viewerUser(): User
{
    return userWithRole('viewer');
}
