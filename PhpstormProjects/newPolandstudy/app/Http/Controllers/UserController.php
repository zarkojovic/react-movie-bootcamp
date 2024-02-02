<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdateImageRequest;
use App\Jobs\HandleCompanies;
use App\Jobs\HandleContacts;
use App\Jobs\UpdateUserBitrixDeals;
use App\Models\Field;
use App\Models\FieldCategory;
use App\Models\Log;
use App\Models\User;
use App\Models\UserInfo;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Kafka0238\Crest\Src;

class UserController extends RootController {

    /**
     * Display the specified resource.
     */
    public function show() {
        // Get the authenticated user
        $user = Auth::user();

        if ($user->role->role_name === 'admin') {
            return redirect()->route('adminDashboard');
        }
        if ($user->role->role_name === 'company') {
            return redirect()->route('companyDashboard');
        }
        $userInfo = User::getProfileCardInfo($user->user_id);
        $categoriesWithFields = FieldCategory::getAllCategoriesWithFields('/profile');
        return Inertia::render("Student/Profile", [
            'categoriesWithFields' => $categoriesWithFields,
            "userInfo" => $userInfo,
        ]);
    }

    public function showSettings($id = NULL) {
        try {
            if ($id !== NULL) {
                $user = User::findOrFail($id);

                // Check if the authenticated user is allowed to access the page
                if ($user->agent_id === NULL) {
                    throw new Exception("You are not allowed to access this page.");
                }
                if ($user->agent_id !== NULL && $user->agent_id !== Auth::id()) {
                    throw new Exception("Unauthorized access to user settings.");
                }
            }
            else {
                $user = Auth::user();
            }

            return Inertia::render("Student/Settings", [
                "img" => asset("storage/profile/thumbnail/".$user->profile_image),
                "first_name" => $user->first_name,
                "last_name" => $user->last_name,
                "email" => $user->email,
                "phone" => $user->phone,
                "user_id" => $user->user_id,
            ]);
        }
        catch (Exception $e) {
            // Handle the exception, log or rethrow if needed
            // For now, we'll log the exception message
            Log::errorLog($e->getMessage());

            // You can customize the exception handling behavior based on your needs
            // For example, you might want to redirect the user to an error page or display a specific message
            return redirect()->route('home');
        }
    }

    public function updateSettings(Request $request): RedirectResponse {
        $validatedData = $request->validate([
            'user_id' => 'required|exists:users,user_id',
            'first_name' => 'required|string|min:2|max:20',
            'last_name' => 'nullable|string|min:2|max:20',
            'phone' => 'required|string|max:20|unique:users,phone,'.$request->user_id.',user_id',
        ]);
        // If 'last_name' is null, set it to an empty string
        $validatedData['last_name'] = $validatedData['last_name'] ?? '';

        try {
            $user = User::findOrFail($validatedData['user_id']);
            $user->fill($validatedData);
            if ($user->save()) {
                if ($user->role->role_name === 'company') {
                    HandleCompanies::dispatch($user, 'update');
                }
                else {
                    HandleContacts::dispatch($user, 'update');
                }
            }
            else {
                throw new Exception("Error occurred while updating information.");
            }

            Log::informationLog("User made change in settings.",
                Auth::user()->user_id);

            // Settings changed successfully toast message
            return redirect()->back()->with([
                'toast' => [
                    'message' => 'Settings changed successfully!',
                    'type' => 'success',
                ],
            ]);
        }
        catch (Exception $e) {
            return redirect()
                ->back()
                ->with([
                    'toast' => [
                        'message' => 'Error occured while updating informations.',
                        'type' => 'danger',
                    ],
                ]);
        }
    }

    public function showChangePassword() {
        $user = Auth::user();

        return Inertia::render("Student/ChangePassword", [
            "email" => $user->email,
            "user_id" => $user->user_id,
        ]);
    }

    public function changePassword(Request $request): RedirectResponse {
        $request->validate([
            'current_password' => 'required',
            'new_password' => [
                'required',
                'string',
                'confirmed',
                'regex:/^(?=[A-Za-z0-9@#$%^&+!=]+$)^(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9])(?=.*[@#$%^&+!=])(?=.{8,}).*$/',
            ],
            'new_password_confirmation' => [
                'required',
                'string',
                'regex:/^(?=[A-Za-z0-9@#$%^&+!=]+$)^(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9])(?=.*[@#$%^&+!=])(?=.{8,}).*$/',
            ],
        ]);

        $user = Auth::user();
        try {
            if (Hash::check($request->input('current_password'),
                $user->password)) {
                $user->password = Hash::make($request->input('new_password'));
                $user->save();

                Log::informationLog("User changed password.",
                    Auth::user()->user_id);

                // Display a confirmation message
                return to_route('settings')->with([
                    'toast' => [
                        'message' => 'Password changed!',
                        'type' => 'success',
                    ],
                ]);
            }
            else {
                return to_route('changePassword')->with([
                    'toast' => [
                        'message' => 'Current password doesen\'t match!',
                        'type' => 'danger',
                    ],
                ]);
            }
        }
        catch (Exception $e) {
            return to_route('settings')->with([
                'toast' => [
                    'message' => 'Password failed to changed!',
                    'type' => 'danger',
                ],
            ]);
        }
    }

    // this is old function for removing user file
    public function removeUserFile(Request $request) {
        $user = Auth::user();

        $field_id = $request->field_id;

        $info = UserInfo::where('field_id', $field_id)
            ->where('user_id', $user->user_id)
            ->first();

        if ($info) {
            if ($info->delete()) {
                return response()->json(['message' => 'You removed this file!']);
            }
            else {
                http_response_code(500);
                return response()->json(['message' => 'Error occurred! File is not deleted!']);
            }
        }
        else {
            http_response_code(401);
            return response()->json(['message' => 'File not found!']);
        }
    }

    public function updateUserInfo(Request $request) {
        try {
            $userId = $request['user_id'];


            //GET AUTH-ED USER FOR UPDATING HIS DATA
            if ($userId != NULL) {
                $user = User::findOrFail($userId);
            }
            else {
                $user = Auth::user();
            }

            if (User::userDealsPastFirstStage($user->user_id)) {
                throw new Exception("You cannot update your information currently as it's being used in the application process.");
            }
            //GET ALL OF THE DATA FROM REQUEST
            $items = $request['formItems'];


            if ($user->role->role_name === 'student') {
                $categoryId = $request->field_category_id;
                if (FieldCategory::isUserAllowedToEditCategory($user,
                        $categoryId) === FALSE) {
                    throw new Exception("You are not allowed to edit your profile.");
                }
            }

            // GETTING FIELD NAME VALUES
            $field_names = array_column($items, 'field_name');

            // GETTING ALL THE FIELDS WITH THAT FIELD NAME
            $field_id_array = DB::table('fields')
                ->select('field_name', 'title', 'field_id')
                ->whereIn('field_name',
                    $field_names)
                ->orderBy('field_id')
                ->get();

            // GETTING JUST THE IDS OF THEM
            $field_ids = array_column($field_id_array->toArray(), 'field_id');

            // GETTING THE USER INFO FROM THE FIELD IDS1
            $user_info_array = DB::table('user_infos')
                ->join('fields', 'fields.field_id', 'user_infos.field_id')
                ->where("user_infos.user_id", (int) $user->user_id)
                ->whereIn("user_infos.field_id", $field_ids)
                ->select('user_infos.*', 'fields.field_name')
                ->orderBy('fields.field_name')
                ->get();

            usort($items, function($a, $b) {
                return strcmp($a["field_name"], $b["field_name"]);
            });

            DB::beginTransaction();
            //LOOPING THROUGH EACH ELEMENT IN REQUEST
            foreach ($items as $key => $value) {
                // Use array_filter to filter the array
                $field_id = array_filter($field_id_array->toArray(),
                    function($object) use ($value) {
                        return $object->field_name === $value['field_name'];
                    });
                // Convert the filtered result back to an indexed array
                $field_id = array_values($field_id);

                $field_id = $field_id[0];
                // Get the user info from the user_info_array
                $user_info = $user_info_array[$key] ?? NULL;

                //CHECKING IF THE REQUEST IS FILE
                if ($value['value'] instanceof UploadedFile) {
                    //GETTING THE INFO FROM FILE
                    $storeFile = $value['value'];
                    // GETTING THE EXTENSION OF FILE
                    $extension = $storeFile->extension();

                    // Check if the file extension is 'pdf'
                    if ($extension !== 'pdf') {
                        if ($field_id->title !== NULL) {
                            $fieldName = $field_id->title;
                        }
                        else {
                            $fieldName = $field_id->field_name;
                        }
                        throw ValidationException::withMessages([
                            'error' => "'$fieldName' File must be pdf!",
                        ]);
                    }

                    // Create me a variable for size of mb
                    $sizeInMb = 5;
                    if ($storeFile->getSize() > $sizeInMb * 1024 * 1024) {
                        throw ValidationException::withMessages([
                            'error' => "File too big (".$sizeInMb."mb limit)!",
                        ]);
                    }

                    $fileName = $storeFile->getClientOriginalName();
                    // Store the uploaded file
                    $storedPath = $storeFile->store('profile/documents',
                        'public');
                    //                GETTING THE NEW NAME OF FILE
                    $fileNewName = basename($storedPath);
                }

                //GETTING THE FIELD
                $fieldCheck = Field::findOrFail($field_id->field_id);

                // Check if the user_info is null (if the user has not entered any data for that field)
                if (!$user_info) {
                    // Check if the value is not empty and not null and not 0 (for the dropdowns)
                    if (isset($value['is_file']) && $value['is_file']) {
                        UserInfo::create([
                            'user_id' => (int) $user->user_id,
                            'field_id' => (int) $field_id->field_id,
                            'file_name' => $fileName,
                            'file_path' => $fileNewName,
                        ]);

                        Log::informationLog("User updated ".$fieldCheck->title.' to '.$fileName.'.',
                            Auth::user()->user_id);
                    }
                    else {
                        // Check if the value is not empty and not null and not 0 (for the dropdowns)
                        if (!empty($value) && $value !== 'null' && $value != 0) {
                            // If the value is an array, it means that the user has selected a dropdown option
                            if (isset($value['label'])) {
                                // Create a new record in the UserInfo table
                                UserInfo::create([
                                    'user_id' => (int) $user->user_id,
                                    'field_id' => (int) $field_id->field_id,
                                    'value' => $value['value'],
                                    'display_value' => $value['label'],
                                ]);
                                // Log the action
                                Log::informationLog("User updated ".$fieldCheck->title.' to '.$value['label'].'.',
                                    Auth::user()->user_id);
                            }
                            else {
                                // If the value is not an array, it means that the user has entered a text value
                                if (is_string($value['value'])) {
                                    // Capitalize the first letter of the value
                                    $value = ucfirst($value['value']);
                                }
                                // Create a new record in the UserInfo table
                                UserInfo::create([
                                    'user_id' => (int) $user->user_id,
                                    'field_id' => (int) $field_id->field_id,
                                    'value' => $value,
                                ]);

                                Log::informationLog("User updated ".$fieldCheck->title ?? $field_id->field_id.' to '.$value.'.',
                                    Auth::user()->user_id);
                            }
                        }
                    }
                }
                // If the user_info is not null (if the user has entered some data for that field)
                else {
                    // If the user has uploaded a new file

                    if ($value['value'] instanceof UploadedFile) {
                        // Get the old file name
                        $oldProfileImage = $user_info->file_path;
                        // Delete the old file from the storage
                        Storage::delete([
                            "public/profile/documents/$oldProfileImage",
                        ]);

                        // Update the record in the UserInfo table with the new file name
                        $updateInfo = UserInfo::findOrFail($user_info->user_info_id);

                        $updateInfo->file_name = $fileName;
                        $updateInfo->file_path = $fileNewName;
                        $updateInfo->save();
                        Log::informationLog("User changed ".$fieldCheck->title." from ".$user_info->file_name.' to '.$fileName.'.',
                            Auth::user()->user_id);
                    }
                    else {
                        if (isset($value['is_file']) && $value['is_file']) {
                            if ($value['file_path'] === NULL && $value['file_name'] === NULL) {
                                //                            dd($value);
                                // Update the record in the UserInfo table with the new file name
                                $updateInfo = UserInfo::findOrFail($user_info->user_info_id);
                                $updateInfo->file_name = NULL;
                                $updateInfo->file_path = NULL;

                                $updateInfo->save();

                                // Get the old file name
                                $oldProfileImage = $user_info->file_path;
                                // Delete the old file from the storage
                                Storage::delete([
                                    "public/profile/documents/$oldProfileImage",
                                ]);
                            }
                        }

                        else {
                            if (!empty($value)) {
                                // If the value is not empty that means the data is updated
                                $updateData = [
                                    'value' => $value['value'] ?? NULL,
                                    'display_value' => $value['label'] ?? NULL,
                                ];

                                if (is_string($value['value'])) {
                                    $updateData['value'] = ucfirst($value['value']);
                                }

                                DB::table('user_infos')
                                    ->where('user_info_id',
                                        $user_info->user_info_id)
                                    ->update($updateData);
                                Log::informationLog('User changed '.$fieldCheck->title.' from '.$user_info->display_value.' to '.isset($value['label']) ?? 'empty'.'.');
                            }
                            // If the value is empty that means the data is deleted or set to null
                            else {
                                DB::table('user_infos')
                                    ->where('user_info_id',
                                        $user_info->user_info_id)
                                    ->update([
                                        'value' => NULL,
                                        'display_value' => NULL,
                                    ]);

                                Log::informationLog('User changed '.$fieldCheck->title.' from '.$user_info->display_value.' to '.isset($value['label']) ?? 'empty'.'.');
                            }
                        }
                    }
                }
                DB::commit();
                return redirect()->back()->with([
                    'toast' => [
                        'message' => $request['categoryName'].' category is updated!',
                        'type' => 'success',
                    ],
                ]);
            }
        }
        catch (Exception $ex) {
            // Rollback the transaction
            DB::rollback();
            // Log the error
            Log::errorLog($ex->getMessage(), Auth::user()->user_id);
            // Redirect back with an error message
            return redirect()
                ->back()
                ->with([
                    'toast' => [
                        'message' => $ex->getMessage(),
                        'type' => 'danger',
                    ],
                ]);
        }

        $deals = DB::table('deals')
            ->where('user_id', $user->user_id)
            ->where('active', 1)
            ->pluck('user_id', 'bitrix_deal_id')
            ->toArray();

        if (count($deals)) {
            // Set the unsaved_changes flag to 1 so that the user can sync the data
            $user->unsaved_changes = 1;

            $user->save();
            //            return redirect()
            //                ->back()
            //                ->with([
            //                    'toast' => [
            //                        'message' => "You already have deal! You have to synchronize the data!",
            //                        'type' => 'warning',
            //                        'duration' => '10000',
            //                    ],
            //                ]);
        }
    }

    /**
     * Synchronize User Fields
     *
     * This function is responsible for synchronizing user fields with Bitrix
     * CRM. It updates unsaved changes count, dispatches a job to update Bitrix
     * deals, and then redirects back with a success message or an error
     * message if the sync fails.
     *
     * @return \Illuminate\Http\RedirectResponse
     */
    public function syncFields(Request $request) {
        try {
            if ($request->userId) {
                // Get the user
                $user = User::findOrFail($request->userId);
            }
            else {
                // Get the authenticated user
                $user = Auth::user();
            }

            // Reset unsaved changes count
            $user->unsaved_changes = 0;

            // Dispatch a job to update Bitrix deals for the user
            UpdateUserBitrixDeals::dispatch($user);

            // Save the user and check if the operation was successful
            if ($user->save()) {
                // Redirect back with a success message
                return redirect()->back();
            }
            else {
                // Throw an exception if the save operation fails
                throw new Exception('Save failed');
            }
        }
        catch (Exception $e) {
            Log::errorLog($e->getMessage(), Auth::user()->user_id);
            // Handle exceptions by redirecting back with an error message
            return redirect()->back();
        }
    }

    public function updateImage(UpdateImageRequest $request) {
        if ($request->userId !== NULL) {
            User::updateImage($request->file('profileImage'), $request->userId);
            return redirect()->back()->with([
                'toast' => [
                    'message' => 'Profile image updated!',
                    'type' => 'success',
                ],
            ]);
        }
        else {
            User::updateImage($request->file('profileImage'),
                Auth::user()->user_id);
            return redirect()->back()->with([
                'toast' => [
                    'message' => 'Profile image updated!',
                    'type' => 'success',
                ],
            ]);
        }
    }

}

