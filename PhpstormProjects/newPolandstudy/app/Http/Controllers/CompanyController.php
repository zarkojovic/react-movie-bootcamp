<?php

namespace App\Http\Controllers;

use App\Jobs\HandleContacts;
use App\Jobs\SyncCompanyFields;
use App\Models\Field;
use App\Models\FieldCategory;
use App\Models\Log;
use App\Models\User;
use App\Services\BitrixCompany;
use CRest;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;

class CompanyController extends Controller {

    public function CompanyDashboard() {
        $categories = FieldCategory::getAllCategoriesWithFields(NULL, NULL,
            NULL, TRUE);
        $company = User::getProfileCardInfo(auth()->user()->user_id);

        return Inertia::render('Company/Dashboard',
            [
                'userInfo' => $company,
                'categoriesWithFields' => $categories,
            ]);
    }

    public function CompanyStudents() {
        $agentStudents = User::getCompanyStudents();
        return Inertia::render('Company/Students',
            ['agentStudents' => $agentStudents]);
    }

    public function companyStudentProfile($id) {
        try {
            $student = User::getProfileCardInfo($id);

            if ($student->agent_id === NULL || $student->agent_id !== auth()->user()->user_id) {
                return redirect()->route('home')->with([
                    'toast' =>
                        [
                            'type' => 'danger',
                            'message' => 'You are not allowed to view this student!',
                        ],
                ]);
            }

            // Get all categories with fields
            $categories = FieldCategory::getAllCategoriesWithFields(NULL, NULL,
                (int) $id);

            // Render the Inertia view
            return Inertia::render('Company/StudentProfile', [
                'userInfo' => $student,
                'categoriesWithFields' => $categories,
            ]);
        }
        catch (Exception $e) {
            // Log the exception
            Log::errorLog("Error processing student profile: {$e->getMessage()}");

            // Optionally, handle the error gracefully (e.g., redirect with an error message)
            return redirect()
                ->route('home')
                ->with('error', $e->getMessage());
        }
    }

    public function addNewStudentToCompany(Request $request) {
        try {
            // Validate the request data
            $validator = Validator::make($request->all(), [
                'first_name' => 'required|string|max:255',
                'last_name' => 'required|string|max:255',
                'phone' => 'required|unique:users',
                'email' => 'required|string|email|max:255|unique:users',
            ]);

            // Check if validation fails
            if ($validator->fails()) {
                return redirect()
                    ->back()
                    ->withErrors($validator)->withInput();
            }

            // Get the authenticated agent
            $agent = auth()->user();

            // Check if all required fields are filled
            $check = Field::checkRequiredFields($agent);
            if (count($check) > 0) {
                return redirect()
                    ->back()
                    ->with('toast', [
                        'type' => 'danger',
                        'message' => 'Please fill all required fields',
                    ]);
            }

            // Create a new student
            $newStudent = new User();
            $newStudent->first_name = $request->first_name;
            $newStudent->last_name = $request->last_name;
            $newStudent->email = $request->email;
            $newStudent->phone = $request->phone;
            $newStudent->password = bcrypt('12345678');
            $newStudent->role_id = 1;
            $newStudent->package_id = 1;
            $newStudent->agent_id = $agent->user_id;
            $newStudent->save();

            // Dispatch a job to handle contacts asynchronously
            HandleContacts::dispatch($newStudent, 'create');

            return redirect()
                ->back()
                ->with('toast', [
                    'type' => 'success',
                    'message' => 'Student added to agent',
                ]);
        }
        catch (ValidationException $e) {
            // Log any exceptions that occur during the process
            Log::errorLog('Error in addStudent: '.$e->getMessage());

            // Handle the exception based on your application's requirements
            // For now, redirect with an error message
            return redirect()->back()->with([
                'toast' => [
                    'message' => "An error occurred while adding the student.",
                    'type' => 'danger',
                ],
            ])->withInput();
        }
    }

    public function companyStudentApplications($id) {
        return Inertia::render('Company/StudentApplications');
    }

    // CRUD OPERATIONS

    public function showCompanies() {
        $data = User::select(
            'profile_image',
            'user_id as id',
            'first_name as Company Name',
            'email as Email',
            'phone as Phone',
            'created_at as Created At',
        )
            ->where('role_id', 2)
            ->paginate(10);
        return Inertia::render('Admin/Company/Show', [
            'data' => $data,
        ]);
    }

    public function createNewCompany() {
        return Inertia::render('Admin/Company/Edit');
    }

    public function insertCompany(Request $request) {
        try {
            // Validate request data
            $validatedData = Validator::make($request->all(),
                [
                    'companyName' => 'required|string|max:255',
                    'password' => [
                        'required',
                        'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}$/',
                    ],
                    'confirm_password' => 'required|same:password',
                    'phone' => 'required|unique:'.User::class,
                    'email' => 'required|string|email|max:255|unique:'.User::class,
                    'profileImage' => 'required|image|mimes:jpeg,png,jpg,gif|max:5096',
                ]);

            if (!$validatedData) {
                throw new ValidationException($validatedData);
            }

            // Start a database transaction
            DB::beginTransaction();

            $validated = $validatedData->validated();
            // Create a new User instance
            $user = new User();

            $user->first_name = $validated['companyName'];
            $user->last_name = '';
            $user->email = $validated['email'];
            $user->phone = $validated['phone'];
            $user->password = bcrypt($validated['password']);
            $user->role_id = 2;

            // Save the user
            $user->save();

            // Update user's profile image
            User::updateImage($validated['profileImage'], $user->user_id);

            // Commit the database transaction
            DB::commit();
            // Optionally, you can redirect or return a response here

            BitrixCompany::create($user->user_id);

            return redirect()
                ->route('showCompanies')
                ->with('toast',
                    ['type' => 'success', 'message' => 'Company added']);
        }
        catch (Exception $e) {
            // An error occurred, rollback the database transaction
            DB::rollback();

            // Log the error
            Log::errorLog('Error during company insertion: '.$e->getMessage());
            // Optionally, you can redirect or return a response indicating the error
        }
    }

    public function editCompany($id) {
        $company = User::select('first_name as companyName', 'phone', 'email',
            'profile_image as profileImage', 'user_id as id')
            ->where('user_id', $id)
            ->first();

        $history = DB::table('logs')
            ->join('actions', 'actions.action_id', 'logs.action_id')
            ->select('logs.description', 'logs.created_at',
                'actions.action_name as action')
            ->where('logs.user_id', (int) $id)
            ->paginate(10);
        return Inertia::render('Admin/Company/Edit', [
            'agency' => $company,
            'history' => $history,
        ]);
    }

    public function updateCompany(Request $request) {
        try {
            // Begin a database transaction
            DB::beginTransaction();

            $user_id = $request->agency_id;

            // Validate request data
            $validatedData = $request->validate([
                'companyName' => 'required|string|max:255|unique:users,first_name,'.$user_id.',user_id',
                'password' => [
                    'sometimes',
                    'nullable',
                    'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*\d).{8,}$/',
                ],
                'confirm_password' => 'sometimes|nullable|same:password',
                'phone' => 'required|unique:users,phone,'.$user_id.',user_id',
                'email' => 'required|string|email|max:255|unique:users,email,'.$user_id.',user_id',
                'profileImage' => 'nullable|sometimes|image|mimes:jpeg,png,jpg,gif|max:5096',
            ]);

            // Update the user
            $user = User::find($user_id);
            $user->first_name = $validatedData['companyName'];
            $user->phone = $validatedData['phone'];
            $user->email = $validatedData['email'];

            // Check if the password is updated
            if (isset($validatedData['password'])) {
                $user->password = bcrypt($validatedData['password']);
            }

            // Check if the profile image is updated
            if (isset($validatedData['profileImage'])) {
                User::updateImage($validatedData['profileImage'], $user_id);
            }

            // Save changes to the database
            $user->save();

            // Commit the database transaction
            DB::commit();
            // Optionally, you can return a response or redirect here

            BitrixCompany::update($user_id);
            return redirect()
                ->route('showCompanies')
                ->with('toast',
                    ['type' => 'success', 'message' => 'Company updated']);
        }
        catch (Exception $e) {
            // An error occurred, rollback the database transaction
            DB::rollBack();

            // Log the error
            Log::errorLog('Error updating user: '.$e->getMessage());
            // Optionally, you can return a response indicating the error
            return redirect()
                ->back()
                ->with('toast',
                    ['type' => 'error', 'message' => 'Error updating company']);
        }
    }

    public function deleteCompany(Request $request) {
        try {
            // Begin a database transaction
            DB::beginTransaction();

            $id = $request->id;
            $user = User::find($id);

            $firstName = $user->first_name;
            $lastName = $user->last_name;
            $email = $user->email;

            $contact_id = $user->contact_id;

            if ($contact_id) {
                $deleteFromBitrix = CRest::call('crm.company.delete', [
                    'id' => $contact_id,
                ]);

                if (isset($deleteFromBitrix['error'])) {
                    throw new Exception($deleteFromBitrix['error_description']);
                }
            }

            // Delete the user
            User::destroy($id);

            // Commit the database transaction
            DB::commit();
            // Optionally, you can return a response or redirect here

            Log::informationLog('Company '.$firstName.' '.$lastName.' with email '.$email.' deleted!',
                auth()->user()->user_id);

            return redirect()
                ->route('showCompanies')
                ->with('toast',
                    ['type' => 'success', 'message' => 'Company deleted']);
        }
        catch (Exception $e) {
            // An error occurred, rollback the database transaction
            DB::rollBack();

            // Log the error
            Log::errorLog('Error deleting company: '.$e->getMessage());
            // Optionally, you can return a response indicating the error
            return redirect()
                ->back()
                ->with('toast',
                    ['type' => 'error', 'message' => 'Error deleting company']);
        }
    }

    public function syncFields() {
        SyncCompanyFields::dispatch(auth()->user());
        return redirect()->back();
    }

}
