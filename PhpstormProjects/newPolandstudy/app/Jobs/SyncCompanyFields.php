<?php

namespace App\Jobs;

use App\Models\Deal;
use App\Models\Field;
use App\Models\Log;
use CRest;
use Exception;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class SyncCompanyFields implements ShouldQueue {

    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $user;

    /**
     * Create a new job instance.
     */
    public function __construct($user) {
        $this->user = $user;
    }

    /**
     * Execute the job.
     */
    public function handle(): void {
        try {
            // Generate a deal object
            $dealsObject = Deal::generateDealObject(
                $this->user->user_id,
                [], // Provide any additional parameters needed
                $this->user->contact_id,
                'test'
            );

            // Retrieve fields from category with ID '7'
            $fields = Field::where('field_category_id', '7')
                ->pluck('field_name')
                ->toArray();

            // Flip the keys of $fields to use them as values for array_intersect_key
            $flippedFields = array_flip($fields);

            // Use array_intersect_key to filter $dealsObject based on keys present in $fields
            $result = array_intersect_key($dealsObject[0], $flippedFields);

            // Call to Bitrix API to update the company
            $callToBitrix = CRest::call('crm.company.update', [
                'id' => auth()->user()->contact_id,
                'fields' => $result,
            ]);

            if ($callToBitrix['result']) {
                // Log success message
                Log::apiLog('Company successfully updated!');
            }
            else {
                // Log error message
                Log::errorLog('Failed to update company!');
            }
        }
        catch (Exception $e) {
            // Handle exceptions
            Log::errorLog('Exception occurred: '.$e->getMessage());
            // You can choose to rethrow the exception if further handling is needed
            // throw $e;
        }
    }

}
