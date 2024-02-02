<?php

namespace App\Services;

use App\Jobs\HandleCompanies;
use App\Models\Log;
use App\Models\User;
use Exception;
use Illuminate\Support\Facades\DB;

class BitrixCompany {

    public static function create($user_id) {
        try {
            // Begin a database transaction
            DB::beginTransaction();

            // Find the user by ID
            $user = User::findOrFail($user_id);

            // If the user is not found, throw an exception
            if (!$user) {
                throw new Exception("User with ID {$user_id} not found.");
            }

            HandleCompanies::dispatch($user, 'create');

            // Commit the database transaction
            DB::commit();
        }
        catch (Exception $e) {
            // An error occurred, rollback the database transaction
            DB::rollBack();

            // Log the error
            Log::errorLog("Error during CRM company addition: {$e->getMessage()}");

            // Optionally, re-throw the exception or handle it as needed
            throw $e;
        }
    }

    public static function update($user_id) {
        try {
            // Begin a database transaction
            DB::beginTransaction();

            // Find the user by ID
            $user = User::findOrFail($user_id);

            // If the user is not found, throw an exception
            if (!$user) {
                throw new Exception("User with ID {$user_id} not found.");
            }

            HandleCompanies::dispatch($user, 'update');
            // Commit the database transaction
            DB::commit();
        }
        catch (Exception $e) {
            // An error occurred, rollback the database transaction
            DB::rollBack();

            // Log the error
            Log::errorLog("Error during CRM company update: {$e->getMessage()}");

            // Optionally, re-throw the exception or handle it as needed
            throw $e;
        }
    }

}
