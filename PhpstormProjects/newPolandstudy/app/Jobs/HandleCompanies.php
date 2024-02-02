<?php

namespace App\Jobs;

use App\Models\Log;
use CRest;
use Exception;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;

class HandleCompanies implements ShouldQueue {

    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $user;

    public $action;

    /**
     * Create a new job instance.
     */
    public function __construct($user, $action) {
        $this->user = $user;
        $this->action = $action;
    }

    public function handle(): void {
        try {
            // Define the path for the original profile image
            $pathOriginalImage = "public/profile/original";

            // Read the content of the profile image from storage
            $fileContent = Storage::get("{$pathOriginalImage}/{$this->user->profile_image}");

            // Prepare the fields for CRM company addition
            $fields = [
                'TITLE' => $this->user->first_name,
                'PHONE' => [
                    [
                        'VALUE' => $this->user->phone,
                        'VALUE_TYPE' => 'WORK PHONE',
                    ],
                ],
                'EMAIL' => [
                    [
                        'VALUE' => $this->user->email,
                        'VALUE_TYPE' => 'WORK',
                    ],
                ],
                'LOGO' => [
                    'fileData' => [
                        $this->user->profile_image,
                        base64_encode($fileContent),
                    ],
                ],
            ];

            if ($this->action == 'update') {
                // Make a CRM company update request
                $callToBitrix = CRest::call('crm.company.update', [
                    'id' => $this->user->contact_id,
                    'fields' => $fields,
                ]);
            }
            else {
                if ($this->action == 'create') {
                    // Make a CRM company addition request
                    $callToBitrix = CRest::call('crm.company.add', [
                        'fields' => $fields,
                    ]);

                    if ($callToBitrix['result']) {
                        $this->user->contact_id = $callToBitrix['result'];
                        $this->user->save();
                    }
                }
                else {
                    throw new Exception('Action is not defined!');
                }
            }

            // Log success or error message
            if ($callToBitrix['result']) {
                Log::apiLog('Company successfully updated!');
            }
            else {
                Log::errorLog('Failed to update company!');
            }
        }
        catch (Exception $e) {
            // Log any exceptions that occur during the process
            Log::errorLog('Error in Bitrix24 update/create: '.$e->getMessage());
        }
    }

}
