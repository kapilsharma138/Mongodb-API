<?php

namespace App\Http\Controllers;

use App\Models\LegalCase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class CaseController extends Controller
{
    // List with filters + pagination
    public function index(Request $request)
    {
        $start = microtime(true);

        $query = LegalCase::query();

        if ($request->court)    $query->where('court', $request->court);
        if ($request->year)     $query->where('year', (int) $request->year);
        if ($request->category) $query->where('category', $request->category);
        if ($request->outcome)  $query->where('outcome', $request->outcome);

        $cases = $query->paginate($request->get('limit', 20));

        return response()->json($cases)
            ->header('X-Query-Time-Ms', round((microtime(true) - $start) * 1000, 2));
    }

    // Single case
    public function show($id)
    {
        $case = LegalCase::findOrFail($id);
        return response()->json($case);
    }

    // MongoDB $text search
    public function search(Request $request)
    {
        $q = $request->get('q', '');
        $type = $request->get('type', 'keyword'); // keyword | cached

        $start = microtime(true);

        if ($type === 'cached') {
            $cacheKey = 'search_' . md5($q);
            $results = Cache::remember($cacheKey, 300, function () use ($q) {
                return $this->mongoSearch($q);
            });
            $source = 'redis_cache';
        } else {
            $results = $this->mongoSearch($q);
            $source  = 'mongodb_text_index';
        }

        $ms = round((microtime(true) - $start) * 1000, 2);

        return response()->json([
            'query'   => $q,
            'source'  => $source,
            'time_ms' => $ms,
            'count'   => count($results),
            'results' => $results,
        ]);
    }

    private function mongoSearch(string $q): array
    {
        return LegalCase::raw(function ($collection) use ($q) {
            return $collection->find(
                ['$text' => ['$search' => $q]],
                ['projection' => ['score' => ['$meta' => 'textScore']], 'sort' => ['score' => ['$meta' => 'textScore']], 'limit' => 20]
            );
        })->toArray();
    }

    // Benchmark endpoint — runs all strategies and compares
    public function benchmark(Request $request)
    {
        $q = $request->get('q', 'property dispute');
        $results = [];

        // 1. No index (force collection scan)
        $start = microtime(true);
        LegalCase::where('summary', 'like', "%$q%")->limit(20)->get();
        $results['no_index_ms'] = round((microtime(true) - $start) * 1000, 2);

        // 2. MongoDB $text index
        $start = microtime(true);
        $this->mongoSearch($q);
        $results['mongo_text_index_ms'] = round((microtime(true) - $start) * 1000, 2);

        // 3. Redis cache hit
        Cache::forget('bench_' . md5($q));
        Cache::remember('bench_' . md5($q), 300, fn() => $this->mongoSearch($q));
        $start = microtime(true);
        Cache::remember('bench_' . md5($q), 300, fn() => $this->mongoSearch($q));
        $results['redis_cache_ms'] = round((microtime(true) - $start) * 1000, 2);

        // Summary
        $results['improvement_text_vs_raw'] = round(
            (($results['no_index_ms'] - $results['mongo_text_index_ms']) / $results['no_index_ms']) * 100, 1
        ) . '%';
        $results['improvement_cache_vs_raw'] = round(
            (($results['no_index_ms'] - $results['redis_cache_ms']) / $results['no_index_ms']) * 100, 1
        ) . '%';

        return response()->json([
            'query'   => $q,
            'results' => $results,
            'note'    => 'Phase 3 will add Elasticsearch comparison here',
        ]);
    }
}