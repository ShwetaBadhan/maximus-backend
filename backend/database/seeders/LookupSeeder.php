<?php

namespace Database\Seeders;

use App\Models\EmploymentType;
use App\Models\ExperienceLevel;
use App\Models\Industry;
use App\Models\JobCategory;
use App\Models\Skill;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class LookupSeeder extends Seeder
{
    public function run(): void
    {
        $industries = [
            'Technology' => ['Software Engineering', 'Data & Analytics', 'Product & Design', 'IT Support', 'Cybersecurity'],
            'Finance' => ['Accounting', 'Banking', 'Financial Analysis', 'Audit'],
            'Healthcare' => ['Nursing', 'Medical Administration', 'Pharmacy'],
            'Marketing' => ['Digital Marketing', 'Content & Copywriting', 'Brand & Communications'],
            'Logistics' => ['Supply Chain', 'Warehouse Operations', 'Procurement'],
            'Retail' => ['Store Management', 'Sales', 'Customer Service'],
        ];

        $industrySort = 0;

        foreach ($industries as $industryName => $categories) {
            $industry = Industry::updateOrCreate(
                ['slug' => Str::slug($industryName)],
                [
                    'name' => $industryName,
                    'is_active' => true,
                    'sort_order' => $industrySort++,
                ]
            );

            $categorySort = 0;

            foreach ($categories as $categoryName) {
                JobCategory::updateOrCreate(
                    ['slug' => Str::slug($categoryName)],
                    [
                        'industry_id' => $industry->id,
                        'name' => $categoryName,
                        'is_active' => true,
                        'sort_order' => $categorySort++,
                    ]
                );
            }
        }

        $employmentTypes = ['Full-time', 'Part-time', 'Contract', 'Temporary', 'Internship', 'Freelance'];

        foreach ($employmentTypes as $index => $name) {
            EmploymentType::updateOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'is_active' => true, 'sort_order' => $index]
            );
        }

        $levels = [
            ['Entry', '0', '1'],
            ['Junior', '1', '3'],
            ['Mid', '3', '5'],
            ['Senior', '5', '8'],
            ['Lead', '8', null],
        ];

        foreach ($levels as $index => [$name, $min, $max]) {
            ExperienceLevel::updateOrCreate(
                ['slug' => Str::slug($name)],
                [
                    'name' => $name,
                    'min_years' => (int) $min,
                    'max_years' => $max === null ? null : (int) $max,
                    'sort_order' => $index,
                ]
            );
        }

        $skills = [
            'PHP', 'Laravel', 'JavaScript', 'React', 'Vue.js', 'TypeScript', 'MySQL', 'PostgreSQL',
            'REST APIs', 'Docker', 'Git', 'AWS', 'CI/CD', 'Node.js', 'Python', 'Data Analysis',
            'Digital Marketing', 'SEO', 'Content Writing', 'Project Management', 'Excel',
            'Customer Service', 'Salesforce', 'Accounting', 'Recruitment',
        ];

        foreach ($skills as $name) {
            Skill::updateOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name, 'is_active' => true]
            );
        }
    }
}
