<?php

namespace App\Services;

use App\Models\Deal;
use App\Models\Field;
use App\Models\FieldItem;
use App\Models\Intake;
use App\Models\Notification;
use App\Models\Package;
use App\Models\Stage;
use App\Models\User;
use App\Models\UserInfo;
use CRest;
use DateTime;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use App\Models\Log;
use Illuminate\Support\Str;

class OutboundService
{
    // 1. check if deal/contact exists in our database
    // 2. use rest api method to retrieve fresh values from bitrix for all fields for that deal/contact
    // 3. check if there are any differences between our data and received from bitrix
    // 4. if there are differences, update the appropriate fields in our database
    // 5. if there are no differences, insert new values
    public static function handleUpdate($type, $bitrixId)
    {
        $record = null;
        $userId = null;
        $dealId = null;
        $companyId = null;

        if ($type === "deal") {
            // Check if deal exists in our database and get column values
            $record = Deal::join('stages','deals.stage_id','=','stages.stage_id')
                ->join('users', 'deals.user_id', '=', 'users.user_id')
                ->where('deals.bitrix_deal_id', $bitrixId)
                ->select('deals.deal_id', 'deals.user_id', 'stages.bitrix_stage_id as STAGE_ID', 'users.agent_id')
                ->first();

            if (!$record) {
//            Log::informationLog("Outbound webhook error: Couldn't find a matching record in the database.");
                return null;
            }

            // retrieve user_id and deal_id
            $userId = $record["user_id"];
            $dealId = $record["deal_id"];
            $companyId = $record["agent_id"];

            if (!$userId) {
                Log::errorLog("Outbound webhook error: Couldn't find user_id in Deals table.");
                return null;
            }
            if (!$dealId) {
                Log::errorLog("Outbound webhook error: Couldn't find deal_id in Deals table.");
                return null;
            }
        }
        elseif ($type === "contact") {
            // If it's a contact, fetch data from the user model
            $record = User::where('contact_id', $bitrixId)
                ->select('user_id', 'agent_id')
                ->first();

            if (!$record) {
//            Log::informationLog("Outbound webhook error: Couldn't find a matching record in the database.");
                return null;
            }

            // retrieve user_id
            $userId = $record["user_id"];
            $companyId = $record["agent_id"];

            if (!$userId) {
                Log::errorLog("Outbound webhook error: Couldn't find user_id in Deals table.");
                return null;
            }
        }
//        else {
//            Log::errorLog("Unsupported type of event passed as argument.");
//            return null;
//        }
//        var_dump($companyId); die;


        // here the minimum number of records should be the required fields (for deals)! Otherwise, no deal should exist
        $userInfoFromDatabase = UserInfo::join('fields', 'user_infos.field_id', '=', 'fields.field_id')
                                        ->where('user_infos.user_id', $userId)
                                        ->whereNotNull('user_infos.value') // Only include rows which are not files
                                        ->pluck('user_infos.value', 'fields.field_name')
                                        ->toArray();
//        var_dump($userInfoFromDatabase); die;

        // get all file fields with values
        // this might not work for contact fields because deal_id = null or whatever
        $userInfoFileFields = UserInfo::leftJoin('fields', function ($join) use ($userId, $dealId) {
                                            $join->on('user_infos.field_id', '=', 'fields.field_id')
                                                ->where(function ($query) use ($userId, $dealId) {
                                                    $query->where('user_infos.user_id', '=', $userId);

                                                        if ($dealId) {
                                                            // Add additional condition for non-null dealId
                                                            $query->orWhere('user_infos.deal_id', '=', $dealId);
                                                        }
                                                });
                                        })
                                        ->where('fields.field_name', '!=', 'UF_CRM_1667336320092') // no profile image
                                        ->whereNull('user_infos.value') // Only include rows which ARE files
                                        ->pluck('user_infos.file_id','fields.field_name')
                                        ->toArray();
//        var_dump($userInfoFileFields); die;

        // retrieve current package bitrix id
        // might not be needed if I retrieve it in the first query earlier on
        $currentPackageFieldNameAndBitrixId["UF_CRM_1667333858787"] = User::join("packages", "users.package_id", '=', "packages.package_id")
                                                                ->where("users.user_id", $userId)
                                                                ->value("packages.package_bitrix_id");

        // add stage_id to fields from database
        // not needed for contact fields
        if ($type === "deal") {
            $userInfoFromDatabase["STAGE_ID"] = $record['STAGE_ID'];

            if (!$userInfoFromDatabase) {
                Log::errorLog("Outbound webhook error: Couldn't find records in User_infos table for deal_id '$bitrixId' (missing required fields).");
                return null;
            }
        }

        if (!$currentPackageFieldNameAndBitrixId) {
            Log::errorLog("Outbound webhook error: Couldn't find current package for user_id '$userId'.");
            return null;
        }


        $dataFromDatabase = array_merge($userInfoFromDatabase, $currentPackageFieldNameAndBitrixId);

        // retrieve fresh data from bitrix
        $dataFromBitrix = [];
        try {
            $dataFromBitrix = self::fetchDataFromBitrix($type, $bitrixId);
        }
        catch (\Exception $e){
            Log::errorLog("Outbound webhook error: ".$e->getMessage());
        }

        // Convert date of birth field to formatted string without time and timezone information
        if (isset($dataFromBitrix["result"]["UF_CRM_1680032383794"]) && $dataFromBitrix["result"]["UF_CRM_1680032383794"]){
            $format = 'Y-m-d';

            $bitrixTimestamp = date($format, strtotime($dataFromBitrix["result"]["UF_CRM_1680032383794"]));
            $dataFromBitrix["result"]["UF_CRM_1680032383794"] = $bitrixTimestamp;
        }


        // COMPARE DATABASE AND BITRIX DATA (NON-FILE FIELDS) AND CHECK FOR DIFFERENCES
        // maybe check first if there's $dataFromDatabase and $userInfoFileFields(for contact fields, if these aren't set
        // then we proceed to insert a row into user_infos table. This check can go for deals as well, but it isn't needed)
        if (isset($userInfoFromDatabase) || isset($userInfoFileFields)) {
            $differences = [];

            foreach ($dataFromDatabase as $key => $value) {
                if (isset($dataFromBitrix["result"][$key]) && $value !== $dataFromBitrix["result"][$key]) {
                    $differences[$key] = $dataFromBitrix["result"][$key];
                }
            }
            // COMPARE DATABASE AND BITRIX DATA FOR FILE FIELDS
            foreach ($userInfoFileFields as $fieldName => $fileId) {
                if (isset($dataFromBitrix["result"][$fieldName]) && $fileId != $dataFromBitrix["result"][$fieldName]["id"]) {
                    $differences[$fieldName] = $dataFromBitrix["result"][$fieldName];
                }
            }

//        var_dump($differences); die;
            if ($differences){
                if (isset($differences["STAGE_ID"])) {
                    $bitrixStageIdValue = $differences["STAGE_ID"];

                    // update deal stage_id
                    try {
                        $newStageId = Stage::where("bitrix_stage_id", $bitrixStageIdValue)
                            ->value("stage_id");

                        if (!$newStageId) {
                            throw new \Exception("Could not find stage_id for bitrix_stage_id: " . $bitrixStageIdValue);
                        }

                        $deal = Deal::where('bitrix_deal_id', $bitrixId)
                            ->firstOrFail();
                        $deal->stage_id = $newStageId;

                        if (!$deal->save()) {
                            throw new \Exception("Could not save stage_id for deal.");
                        }

                        // unset "STAGE_ID" from $differences to prevent inserting in user_infos table
                        unset($differences["STAGE_ID"]);

                        Notification::createNotification($companyId ?? $userId,
                            "Your university application has made some progress! Click here to check its updated status.",
                            "/applications/view/$dealId");
//                    Log::informationLog("Outbound webhook message: Successfully updated deal stage!");
                    } catch (\Exception $e) {
                        Log::errorLog("Outbound webhook error: " . $e->getMessage());
                    }
                }

                // proceed to update field values
                self::updateOrInsertFieldValues($dealId, $userId, $differences);
            }
        }



        // HERE CHECK IF THE VALUE OF A FIELD THAT THE USER HASN'T FILLED IN OUR APP HAS CHANGED
        // 1. if the field already exists in our database, insert the new value into USER_INFOS table
        // 2. if the field doesn't exist in our database, refresh fields and then insert the new value --||--

        // get all categorized fields which are not filled in (optional fields, as well as unfillable fields
        // which come from bitrix like payment confirmation field)

        // again, this might not work for contact fields because dealId = null or undefined
        $categorizedUnusedFieldNames = Field::leftJoin('user_infos', function ($join) use ($userId, $dealId) {
                                                $join->on('fields.field_id', '=', 'user_infos.field_id')
                                                    ->where(function ($query) use ($userId, $dealId) {
                                                        $query->where('user_infos.user_id', '=', $userId);

                                                            if ($dealId) {
                                                                // Add additional condition for non-null dealId
                                                                $query->orWhere('user_infos.deal_id', '=', $dealId);
                                                            }
                                                    });
                                            })
                                            ->whereNull('user_infos.field_id')
                                            ->whereNotIn('fields.field_category_id', [4, 5])
                                            ->pluck('fields.field_name')
                                            ->toArray();
//var_dump($categorizedUnusedFieldNames); die;
        // format the array for inserting into USER_INFOS table
        $filledFieldNamesAndValues = [];
        foreach ($categorizedUnusedFieldNames as $fieldName) {
            if (isset($dataFromBitrix["result"][$fieldName]) && $dataFromBitrix["result"][$fieldName]) {
                $filledFieldNamesAndValues[$fieldName] = $dataFromBitrix["result"][$fieldName];
            }
        }

        // insert field values
        if ($filledFieldNamesAndValues) {
//            var_dump($filledFieldNamesAndValues); die;
            self::updateOrInsertFieldValues($dealId, $userId, $filledFieldNamesAndValues);
        }
    }

    private static function updateOrInsertFieldValues($dealId, $userId, $fieldNamesAndValues)
    {
        $fieldData = self::fetchFieldData($fieldNamesAndValues);

        $fileFieldIds = $fieldData->filter(function ($field) {
            return $field->type === 'file';
        })->pluck('field_id')->toArray();

        // update or insert files
        if ($fileFieldIds){
            self::updateOrInsertFileFields($fileFieldIds, $fieldData, $fieldNamesAndValues, $dealId, $userId);
        }

        // update or insert other non-file fields in USER_INFO table
        $nonFileFieldIds = $fieldData->filter(function ($field) {
            return $field->type !== 'file';
        })->pluck('field_id')->toArray();

        // maybe check here if there are any non file fields before proceeding
        if (!empty($nonFileFieldIds)) {
            $fieldIdValueMapping = self::formatFieldsToIdsAndValues($fieldData, $nonFileFieldIds, $fieldNamesAndValues);

            $hasEnumerationFields = $fieldData->contains('type', 'enumeration');

            // Retrieve dropdown fields and their values if they exist
            if ($hasEnumerationFields) {
                $dropdownFieldIdsAndValues = FieldItem::whereIn('field_id', $nonFileFieldIds)
                    ->whereIn("item_id", $fieldIdValueMapping)
                    ->pluck("item_value", "field_id")
                    ->toArray();
            }

            // construct array for database
            $packageFieldId = 46;
            $packageFieldValue = "";
            $valuesForSetting = [];
            foreach ($fieldIdValueMapping as $fieldId=>$value) {
                // check if there's a package field id
                if ($fieldId === $packageFieldId){
                    $packageFieldValue = $value; // get bitrix package id
                    continue ;
                }

                $displayValue = $dropdownFieldIdsAndValues[$fieldId] ?? null;

                // determine if it's a deal unique field, or contact field
                $isDealCategory = $fieldData->where("field_id", $fieldId)->value('is_deal_category');

                // construct array for database
                $valuesForSetting[] = [
                    'user_id' => $isDealCategory ? null : $userId,
                    'deal_id' => $isDealCategory ? $dealId : null,
                    'field_id' => $fieldId,
                    'value' => $value,
                    'display_value' => $displayValue
                ];
            }

            $databasePackageId = 0;
            $activeIntakeId = 0;
            if ($packageFieldValue) {
                // retrieve package_id from database
                $databasePackageId = Package::where("package_bitrix_id", $packageFieldValue)
                    ->value("package_id");

                // retrieve active intake id
                $activeIntakeId = Intake::where("active", 1)
                    ->value("intake_id");
            }

            // proceed to update/insert values
            self::setNewValues($valuesForSetting, $databasePackageId, $activeIntakeId, $userId, $dealId);
        }
    }

    private static function updateOrInsertFileFields($fileFieldIds, $fieldData, $differences, $dealId, $userId){
        $domain = "https://polandstudy.bitrix24.pl";
        $pathDocuments = "public/profile/documents";
        $valuesForSetting = [];

        foreach ($fileFieldIds as $fileFieldId) {
            $fieldName = $fieldData->where("field_id", $fileFieldId)->value('field_name');
            $downloadUrl = $differences[$fieldName]["downloadUrl"];
            $bitrixFileId = $differences[$fieldName]['id'];

            // determine if it's a deal unique file field, or contact file field
            $isDealCategory = $fieldData->where("field_id", $fileFieldId)->value('is_deal_category');

            // download file
            $response = Http::get($domain.$downloadUrl); //returns Laravel Response object
            $originalFileName = '';
            $newFileName = Str::random(45);

            if ($response->hasHeader('Content-Disposition')) {
                // Extract the filename from the Content-Disposition header
                $contentDisposition = $response->header('Content-Disposition');

                if (preg_match('/filename="(.+)"/', $contentDisposition, $matches)) {
                    $originalFileName = $matches[1];
                    $fileExtension = pathinfo($originalFileName, PATHINFO_EXTENSION);
                    $newFileName = $newFileName . '.' . $fileExtension;

                    try {
                        file_put_contents(storage_path("app/" . $pathDocuments . '/' . $newFileName), $response->body());
//                        Log::informationLog("Outbound webhook message: Successfully moved file to documents folder!");

                        self::deletePreviousFile($pathDocuments, $fileFieldId, $isDealCategory, $userId, $dealId);
                    } catch (\Exception $e) {
                        Log::errorLog("Outbound webhook error: " . $e->getMessage());
                    }
                }
                else {
                    Log::errorLog("Outbound webhook error: Filename doesn't match regular expression.");
                }
            }
            else {
                // default file name
                try {
                    $newFileName = Str::random(45);
                    $fileExtension = ".pdf";
                    file_put_contents(storage_path("app/" . $pathDocuments . '/' . $newFileName . $fileExtension), $response->body());
//                    Log::informationLog("Outbound webhook message: Successfully moved file to documents folder!");

                    self::deletePreviousFile($pathDocuments, $fileFieldId, $isDealCategory, $userId, $dealId);
                } catch (\Exception $e) {
                    Log::errorLog("Outbound webhook error: " . $e->getMessage());
                }
            }

            // insert or update in database
            $valuesForSetting[] = [
                'user_id' => $isDealCategory ? null : $userId,
                'deal_id' => $isDealCategory ? $dealId : null,
                'field_id' => $fileFieldId,
                'file_name' => $originalFileName,
                'file_path' => $newFileName,
                'file_id' => $bitrixFileId
            ];
        }

//            var_dump($valuesForSetting); die;
        try {
            UserInfo::upsert($valuesForSetting,
                ['user_id', 'deal_id', 'field_id'],
                ['file_name', 'file_path', 'file_id']);

            Notification::createNotification($companyId ?? $userId,
                "Your profile has been updated. Check the Documents page or Application Details to view changes.");
//            Log::informationLog("Outbound webhook message: Successfully updated USER_INFOS field values in our database!");
        } catch (\Exception $e) {
            Log::errorLog("Outbound webhook error: " . $e->getMessage());
        }
    }

    private static function fetchDataFromBitrix($type, $bitrixId)
    {
        if ($type === "deal" || $type === "contact") {
            $method = 'crm.' . $type . '.get';
            return CRest::call($method, [
                'ID' => $bitrixId,
            ]);
        }
        else {
//            throw new \Exception("Unsupported type of record provided for outbound webhook data retrieval from Bitrix.");
            Log::errorLog("Unsupported type of record provided for outbound webhook data retrieval from Bitrix.");
        }
    }

    private static function deletePreviousFile($path, $fileFieldId, $isDealCategory, $userId, $dealId) {
        // Find the previous file_path in the database
        $previousFilePath = UserInfo::where('field_id', $fileFieldId)
            ->when($isDealCategory, function ($query) use ($dealId) {
                return $query->where('deal_id', $dealId);
            }, function ($query) use ($userId) {
                return $query->where('user_id', $userId);
            })
            ->value('file_path');

        // Check if a previous file exists and delete it
        if ($previousFilePath) {
            $previousFilePath = storage_path("app/" . $path . '/' . $previousFilePath);
            if (file_exists($previousFilePath)) {
                unlink($previousFilePath);
            }
        }
    }

    private static function fetchFieldData($fieldNamesAndValues)
    {
        $fieldData = Field::whereIn('field_name', array_keys($fieldNamesAndValues))
            ->select(
                'fields.field_id',
                'fields.field_name',
                'fields.type',
                'fields.field_category_id',
                'field_categories.is_deal_category'
            )
            ->join('field_categories', 'fields.field_category_id', '=', 'field_categories.field_category_id')
            ->get()
            ->keyBy('field_id');

        // Check if package field exists in differences (it doesn't belong to a category, that's why a second query is needed)
        if (array_key_exists('UF_CRM_1667333858787', $fieldNamesAndValues)) {
            $packageFieldInfo = Field::where('field_name', 'UF_CRM_1667333858787')
                ->select('field_id', 'field_name', 'type')
                ->first();

            // Merge the package field info into $fieldData
            if ($packageFieldInfo) {
                $packageFieldInfo->is_deal_category = false;
                $fieldData->put($packageFieldInfo->field_id, $packageFieldInfo);
            }
        }

        return $fieldData;
    }

    private static function formatFieldsToIdsAndValues($fieldData, $nonFileFieldIds, $fieldNamesAndValues)
    {
        // get the right format for mapping
        $fieldIdsAndNames = $fieldData->pluck('field_name', 'field_id')->toArray();

        // Populate the field_id => value mapping
        $fieldIdValueMapping = [];
        foreach ($nonFileFieldIds as $fieldId) {
            $field_name = $fieldIdsAndNames[$fieldId];
            $fieldType = $fieldData->where("field_id", $fieldId)->value('type');
            $value = $fieldNamesAndValues[$field_name];

            if ($fieldType === 'date' || $fieldType === 'datetime') {
                // Try to create a DateTime object from the string with the expected formats
                $dateTimeFormats = ['Y-m-d\TH:i:sP', 'Y-m-d'];
                $dateTime = null;

                foreach ($dateTimeFormats as $format) {
                    $dateTime = DateTime::createFromFormat($format, $value);

                    if ($dateTime) {
                        break;
                    }
                }

                if ($dateTime) {
                    // Format the date in the desired format based on the original type
                    $format = ($fieldType === 'datetime') ? 'Y-m-d\TH:i:sP' : 'Y-m-d';
                    $value = $dateTime->format($format);
                } else {
                    // Handle the case where the format is not as expected
                    Log::errorLog("Outbound webhook error: Invalid date format: $value");
                    continue;
                }
            }

            $fieldIdValueMapping[$fieldId] = $value;
        }

        return $fieldIdValueMapping;
    }

    private static function setNewValues($valuesForSetting, $databasePackageId, $activeIntakeId, $userId = null, $dealId = null)
    {
        //            var_dump($valuesForSetting); die;
        if ($databasePackageId && $activeIntakeId) {
            try {
                DB::beginTransaction();

                // update user model
                $affectedRows = User::where('user_id', $userId)
                    ->update(['package_id' => $databasePackageId]);

                if (!$affectedRows) {
                    // Throw a custom exception if the update didn't affect any rows
                    throw new \Exception("Could not update package for user with ID '$userId'");
                }
                else {
                    // update user_intake_packages table
                    DB::table('user_intake_packages')
                        ->where('intake_id', $activeIntakeId)
                        ->where('user_id', $userId)
                        ->update(["package_id" => $databasePackageId]);
                }

                DB::commit();
                Notification::createNotification($companyId ?? $userId,
                    "Your package has been successfully updated!",
                        "/applications");
//                Log::informationLog("Outbound webhook message: Successfully updated package in database!");
            } catch (\Exception $e) {
                DB::rollBack();
                Log::errorLog("Outbound webhook error: " . $e->getMessage());
            }
        }

        if ($valuesForSetting) {
            try {
                UserInfo::upsert($valuesForSetting,
                        ['deal_id', 'user_id', 'field_id'],
                        ['value', 'display_value']);

                Notification::createNotification($companyId ?? $userId,
                    "Your profile has been updated.");
//                Log::informationLog("Outbound webhook message: Successfully updated field values in database!");
            } catch (\Exception $e){
                Log::errorLog("Outbound webhook error: " . $e->getMessage());
            }
        }
    }
}
