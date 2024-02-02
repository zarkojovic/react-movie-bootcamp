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

class HandleContacts implements ShouldQueue {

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

    /**
     * Execute the job.
     */
    public function handle(): void {
        $fields = [
            'NAME' => $this->user->first_name,
            'LAST_NAME' => $this->user->last_name,
            'PHONE' => [
                [
                    'VALUE' => $this->user->phone,
                    'VALUE_TYPE' => 'OTHER',
                ],
            ],
            'EMAIL' => [
                [
                    'VALUE' => $this->user->email,
                    'VALUE_TYPE' => 'OTHER',
                ],
            ],
        ];

        if ($this->action == 'update') {
            //UPDATE CONTACT
            $result = CRest::call("crm.contact.update", [
                'ID' => $this->user->contact_id,
                'FIELDS' => $fields,
            ]);

            if ($result) {
                Log::informationLog('User contact has been updated!');
            }
            else {
                throw new Exception('Error has occurred while updating a contact!');
            }
        }
        else {
            if ($this->action == 'create') {
                $result = CRest::call("crm.contact.add", [
                    'FIELDS' => $fields,
                ]);

                //UPDATE IN DATABASE AFTER WE RECEIVE CONTACT ID
                if ($result) {
                    $this->user->update(['contact_id' => $result["result"]]);
                    Log::informationLog('User contact has been created!');
                }
                else {
                    throw new Exception('Error has occurred while creating a deal!');
                }
            }
            else {
                throw new Exception('Error has occurred while creating a contact!');
            }
        }
    }

    public function failed($exception) {
        // This method is called when the job fails

        // Log the exception or error message
        Log::errorLog('HandleContacts Job failed: '.$exception->getMessage());
        // Perform any necessary cleanup or notifications
    }

}
