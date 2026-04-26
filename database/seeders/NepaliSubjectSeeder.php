<?php

namespace Database\Seeders;

use App\Models\Subject;
use App\Models\Tenant;
use Illuminate\Database\Seeder;

class NepaliSubjectSeeder extends Seeder
{
    public function run(): void
    {
        $subjects = [
            ['English', 'ENG', 0, 4, 0, true],
            ['Nepali', 'NEP', 0, 4, 0, true],
            ['Mathematics', 'MATH', 0, 5, 0, true],
            ['Science', 'SCI', 0, 4, 1, true],
            ['Social Studies', 'SOC', 0, 4, 0, true],
            ['Health, Population and Environment', 'HPE', 0, 3, 0, true],
            ['Computer Science', 'COMP', 1, 2, 2, true],
            ['Optional Mathematics', 'OMATH', 0, 5, 0, true],
            ['Accountancy', 'ACC', 0, 4, 1, true],
            ['Economics', 'ECO', 0, 4, 0, true],
            ['Business Studies', 'BUS', 0, 4, 0, true],
            ['Business Mathematics', 'BMATH', 0, 4, 0, true],
            ['Marketing', 'MKT', 0, 3, 0, true],
            ['Finance', 'FIN', 0, 3, 0, true],
            ['Physics', 'PHY', 0, 4, 1, true],
            ['Chemistry', 'CHEM', 0, 4, 1, true],
            ['Biology', 'BIO', 0, 4, 1, true],
            ['Zoology', 'ZOO', 0, 3, 1, true],
            ['Botany', 'BOT', 0, 3, 1, true],
            ['Environmental Science', 'EVS', 0, 3, 1, true],
            ['Mass Communication', 'MCOM', 0, 3, 0, true],
            ['Sociology', 'SOCIO', 0, 3, 0, true],
            ['Psychology', 'PSY', 0, 3, 0, true],
            ['Rural Development', 'RD', 0, 3, 0, true],
            ['Population Studies', 'POP', 0, 3, 0, true],
            ['Political Science', 'POLS', 0, 3, 0, true],
            ['History', 'HIST', 0, 3, 0, true],
            ['Geography', 'GEO', 0, 3, 0, true],
            ['Culture', 'CUL', 0, 3, 0, true],
            ['Moral Education', 'MORAL', 0, 2, 0, true],
            ['Sanskrit', 'SAN', 0, 3, 0, true],
            ['Newari / Nepal Bhasa', 'NBH', 0, 3, 0, true],
            ['Maithili', 'MAI', 0, 3, 0, true],
            ['Hindi', 'HIN', 0, 3, 0, true],
            ['Chinese Language', 'CHI', 0, 3, 0, true],
            ['Japanese Language', 'JPN', 0, 3, 0, true],
            ['French Language', 'FRN', 0, 3, 0, true],
            ['Arts and Craft', 'ART', 1, 1, 2, false],
            ['Music', 'MUS', 1, 1, 2, false],
            ['Dance', 'DAN', 1, 1, 2, false],
            ['Physical Education', 'PE', 1, 1, 2, false],
            ['Life Skills', 'LS', 1, 2, 0, false],
            ['Local Curriculum', 'LOCAL', 0, 3, 0, true],
            ['Agriculture', 'AGR', 1, 2, 2, true],
            ['Hotel Management', 'HM', 1, 3, 2, true],
            ['Travel and Tourism', 'TTM', 0, 3, 1, true],
            ['Computer Programming', 'CPROG', 1, 2, 3, true],
            ['Web Technology', 'WEB', 1, 2, 2, true],
            ['Database Management', 'DBMS', 1, 3, 1, true],
            ['Basic Electronics', 'ELEC', 1, 3, 2, true],
        ];

        Tenant::all()->each(function (Tenant $tenant) use ($subjects) {
            tenancy()->initialize($tenant);

            foreach ($subjects as [$name, $code, $type, $theory, $practical, $calculate]) {
                $subject = Subject::where('code', $code)
                    ->orWhere('name', $name)
                    ->first();

                $subject ??= new Subject();
                $subject->fill([
                    'name' => $subject->name ?: $name,
                    'code' => $subject->code ?: $code,
                    'type' => $type,
                    'theory_credit_hour' => $theory,
                    'practical_credit_hour' => $practical,
                    'calculate_marks' => $calculate,
                    'status' => 0,
                    'is_delete' => 0,
                ]);
                $subject->save();
            }

            tenancy()->end();
        });
    }
}
