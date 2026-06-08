<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

class LegalCase extends Model
{
    protected $connection = 'mongodb';
    protected $collection = 'cases';

    protected $fillable = [
        'title',
        'court',
        'year',
        'date',
        'petitioner',
        'respondent',
        'judges',
        'acts_cited',
        'summary',
        'outcome',
        'case_number',
        'category',
    ];
}