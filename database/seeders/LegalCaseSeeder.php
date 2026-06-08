<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\LegalCase;
use Faker\Factory as Faker;

class LegalCaseSeeder extends Seeder
{
    public function run(): void
    {
        $faker = Faker::create('en_IN');

        $courts = [
            'Supreme Court of India',
            'Delhi High Court',
            'Bombay High Court',
            'Madras High Court',
            'Calcutta High Court',
            'Punjab & Haryana High Court',
            'Allahabad High Court',
        ];

        $categories = [
            'Property Dispute',
            'Criminal Appeal',
            'Constitutional Matter',
            'Service Matter',
            'Family Law',
            'Contract Dispute',
            'Tax Matter',
            'Intellectual Property',
            'Environmental Law',
            'Labour Law',
        ];

        $acts = [
            'Indian Penal Code 1860',
            'Code of Civil Procedure 1908',
            'Constitution of India 1950',
            'Transfer of Property Act 1882',
            'Indian Contract Act 1872',
            'Income Tax Act 1961',
            'Companies Act 2013',
            'Motor Vehicles Act 1988',
            'Negotiable Instruments Act 1881',
            'Consumer Protection Act 2019',
        ];

        $outcomes = ['Allowed', 'Dismissed', 'Partly Allowed', 'Remanded', 'Settled'];

        $this->command->info('Seeding 50,000 legal cases...');

        $total = 50000;
        $chunkSize = 500;
        $chunks = $total / $chunkSize;

        for ($i = 0; $i < $chunks; $i++) {
            $cases = [];

            for ($j = 0; $j < $chunkSize; $j++) {
                $year = $faker->numberBetween(1990, 2024);
                $cases[] = [
                    'case_number' => 'WP/' . $faker->numberBetween(1000, 99999) . '/' . $year,
                    'title'       => $faker->sentence(6) . ' vs ' . $faker->sentence(4),
                    'court'       => $faker->randomElement($courts),
                    'year'        => $year,
                    'date'        => $faker->dateTimeBetween("$year-01-01", "$year-12-31")->format('Y-m-d'),
                    'petitioner'  => $faker->name(),
                    'respondent'  => $faker->company() . ' & Ors.',
                    'judges'      => [$faker->name() . ' J.', $faker->name() . ' J.'],
                    'acts_cited'  => $faker->randomElements($acts, $faker->numberBetween(1, 4)),
                    'category'    => $faker->randomElement($categories),
                    'summary'     => $faker->paragraphs(3, true),
                    'outcome'     => $faker->randomElement($outcomes),
                    'created_at'  => now(),
                    'updated_at'  => now(),
                ];
            }

            LegalCase::insert($cases);

            $progress = ($i + 1) * $chunkSize;
            $this->command->info("Inserted $progress / $total");
        }

        $this->command->info('Done! Creating indexes...');

        // Create MongoDB indexes
        LegalCase::raw(function ($collection) {
            $collection->createIndex(['title' => 'text', 'summary' => 'text']);
            $collection->createIndex(['court' => 1]);
            $collection->createIndex(['year' => 1]);
            $collection->createIndex(['category' => 1]);
            $collection->createIndex(['outcome' => 1]);
        });

        $this->command->info('Indexes created!');
    }
}