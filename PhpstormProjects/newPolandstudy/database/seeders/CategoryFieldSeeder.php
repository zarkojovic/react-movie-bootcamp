<?php

namespace Database\Seeders;

use App\Models\FieldCategory;
use Illuminate\Database\Seeder;

class CategoryFieldSeeder extends Seeder {

    /**
     * Run the database seeds.
     */
    public function run(): void {
        $category_names = [
            'Personal Information',
            'Address',
            'Documents',
            'Deals',
            'Hidden',
            'Application Details',
            'Company Information',
        ];

        foreach ($category_names as $category_name) {
            if ($category_name == 'Hidden' || $category_name == 'Deals') {
                $category = new FieldCategory();
                $category->category_name = $category_name;
                $category->is_visible = FALSE;
                $category->save();
            }
            else {
                if ($category_name == 'Application Details') {
                    $category = new FieldCategory();
                    $category->category_name = $category_name;
                    $category->is_visible = TRUE;
                    $category->is_deal_category = TRUE;
                    $category->read_only = TRUE;
                    $category->save();
                }
                else {
                    if ($category_name == 'Company Information') {
                        $category = new FieldCategory();
                        $category->category_name = $category_name;
                        $category->is_visible = TRUE;
                        $category->is_deal_category = FALSE;
                        $category->is_company_category = TRUE;
                        $category->read_only = FALSE;
                        $category->save();
                    }
                    else {
                        $category = new FieldCategory();
                        $category->category_name = $category_name;
                        $category->is_visible = TRUE;
                        $category->save();
                    }
                }
            }
        }
    }

}
