<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\belongsToMany;
use Illuminate\Support\Facades\DB;

class FieldCategory extends Model {

  use HasFactory;

  protected $primaryKey = 'field_category_id';

  protected $fillable = [
    'category_name',
  ];

  protected $casts = [
    'created_at' => 'datetime:Y-m-d',
    'updated_at' => 'datetime:Y-m-d',
    'is_visible' => 'boolean',
  ];

  public static function getAllDealFields() {
    $fields = DB::table('fields')
      ->where('fields.field_category_id', '4')
      ->select(
        'fields.field_id',
        'fields.title',
        'fields.field_name',
        'fields.is_required',
        'fields.type',
        'fields.order',
        'fields.field_category_id'
      )
      ->get()->toArray();

    for ($i = 0; $i < count($fields); $i++) {
      if ($fields[$i]->type == 'enumeration') {
        $FieldItems = FieldItem::where('field_id',
          $fields[$i]->field_id)
          ->select('item_value as label', 'item_id as value')
          ->get()
          ->toArray();
        $fields[$i]->items = $FieldItems;
      }
    }
    return $fields;
  }

  public static function isUserAllowedToEditCategory($user, $categoryId) {
    $categoryPageIds = DB::table('field_category_page')
      ->join('pages', 'field_category_page.page_id', '=',
        'pages.page_id')
      ->where('field_category_page.field_category_id', $categoryId)
      ->pluck('pages.page_id')->toArray();

    $pagesPackages = DB::table('student_package_pages')
      ->where('student_package_pages.package_id', $user->package_id)
      ->whereIn('student_package_pages.page_id', $categoryPageIds)
      ->pluck('student_package_pages.package_id')->toArray();

    return in_array($user->package_id, $pagesPackages);
  }

  public static function getAllCategoriesWithFields(
    $pageName,
    $dealId = NULL,
    $userId = NULL,
    $isCompany = FALSE
  ): array {
    function filterObjectsByFieldCategoryId(
      $arrayOfObjects,
      $categoryId
    ): array {
      $filteredObjects = array_filter($arrayOfObjects,
        function($object) use ($categoryId) {
          return isset($object->field_category_id) && $object->field_category_id === $categoryId;
        });

      return array_values($filteredObjects);
    }

    if ($pageName !== NULL) {
      $categories = DB::table('field_categories')
        ->join('field_category_page',
          'field_categories.field_category_id', '=',
          'field_category_page.field_category_id')
        ->join('pages', 'field_category_page.page_id', '=',
          'pages.page_id')
        ->where('field_categories.is_visible', 1)
        ->where('pages.route', $pageName)
        ->select('pages.route', 'field_categories.category_name',
          'field_categories.field_category_id')
        ->distinct()
        ->get()
        ->toArray();
    }
    else {
      if ($dealId !== NULL) {
        $categories = DB::table('field_categories')
          ->where('field_categories.is_visible', 1)
          ->where('field_categories.is_deal_category', 1)
          ->select('field_categories.category_name',
            'field_categories.read_only',
            'field_categories.field_category_id')
          ->distinct()
          ->get()
          ->toArray();
      }
      else {
        if ($userId !== NULL) {
          $user = User::find($userId);
          $categories = DB::table('field_categories')
            ->join('field_category_page',
              'field_categories.field_category_id', '=',
              'field_category_page.field_category_id')
            ->join('student_package_pages',
              'field_category_page.page_id', '=',
              'student_package_pages.page_id') // Assuming users.user_id is the user ID
            ->where('field_categories.is_visible', 1)
            ->where('field_categories.is_deal_category', 0)
            ->where('field_categories.is_company_category',
              $isCompany)
            ->where('student_package_pages.package_id',
              $user->package_id) // Assuming $packageId is the package ID you're checking
            ->select('field_categories.category_name',
              'field_categories.read_only',
              'field_categories.field_category_id')
            ->distinct()
            ->get()
            ->toArray();
        }
        else {
          $categories = DB::table('field_categories')
            ->where('field_categories.is_visible', 1)
            ->where('field_categories.is_deal_category', 0)
            ->where('field_categories.is_company_category',
              $isCompany)
            ->select('field_categories.category_name',
              'field_categories.read_only',
              'field_categories.field_category_id')
            ->distinct()
            ->get()
            ->toArray();
        }
      }
    }

    $catId = array_column($categories, 'field_category_id');

    $user_id = $userId === NULL ? auth()->user()->user_id : $userId;

    //    dd(DB::table('fields')->where('field_category_id', $catId)->get());
    // Query for fields
    //    dd($dealId, $user_id, $isCompany, $catId);
    $fields = DB::table('fields')
      ->leftJoin('user_infos',
        function($join) use ($dealId, $user_id, $isCompany) {
          $join->on('fields.field_id', '=', 'user_infos.field_id')
            ->where($dealId ? 'user_infos.deal_id' : 'user_infos.user_id',
              $dealId ?: $user_id);
        })
      ->whereIn('fields.field_category_id', $catId)
      ->select(
        'fields.field_id',
        'fields.title',
        'fields.field_name',
        'fields.is_required',
        'fields.custom_title',
        'fields.is_read_only',
        'fields.type',
        'fields.order',
        'fields.field_category_id',
        DB::raw('COALESCE(user_infos.value, "") as value'),
        DB::raw('COALESCE(user_infos.display_value, "") as display_value'),
        DB::raw('COALESCE(user_infos.file_name, "") as file_name'),
        DB::raw('COALESCE(user_infos.file_path, "") as file_path')
      )
      ->orderBy('order', 'asc')->get()->toArray();

    //    dd($fields);
    $fieldsIds = array_filter($fields, function($field) {
      return $field->type === 'enumeration';
    });

    // Query for field items
    $fieldItems = FieldItem::whereIn('field_id',
      array_column($fieldsIds, 'field_id'))
      ->select('item_value as label', 'item_id as value', 'field_id')
      ->get()
      ->toArray();

    // Assign field items to fields
    foreach ($fieldsIds as $field) {
      $items = array_filter($fieldItems, function($el) use ($field) {
        return $el['field_id'] === $field->field_id;
      });
      $field->items = $items;
    }

    // Assign fields to categories
    foreach ($categories as $category) {
      $fieldsWithThisCategory = filterObjectsByFieldCategoryId($fields,
        $category->field_category_id);
      $category->fields = $fieldsWithThisCategory;
    }

    return $categories;
  }

  public function pages(): belongsToMany {
    return $this->belongsToMany(UserInfo::class, 'user_id');
  }

}
