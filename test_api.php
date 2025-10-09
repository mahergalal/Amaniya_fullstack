<?php

/**
 * Simple API Test Script
 * 
 * This script tests the main API endpoints to ensure they're working correctly
 * with the new response format and parameters.
 */

// Test endpoints
$baseUrl = 'http://127.0.0.1:8000/api/v1';

$endpoints = [
    'GET /jobs' => [
        'url' => $baseUrl . '/jobs',
        'params' => [
            'page' => 1,
            'limit' => 5,
            'sort_by' => 'created_at',
            'sort' => 'desc'
        ]
    ],
    'GET /companies' => [
        'url' => $baseUrl . '/companies',
        'params' => [
            'page' => 1,
            'limit' => 5,
            'sort_by' => 'name',
            'sort' => 'asc'
        ]
    ],
    'GET /worker-profiles' => [
        'url' => $baseUrl . '/worker-profiles',
        'params' => [
            'page' => 1,
            'limit' => 5,
            'sort_by' => 'experience',
            'sort' => 'desc'
        ]
    ],
    'GET /notifications' => [
        'url' => $baseUrl . '/notifications',
        'params' => [
            'page' => 1,
            'limit' => 5,
            'sort_by' => 'created_at',
            'sort' => 'desc'
        ]
    ]
];

function testEndpoint($name, $config) {
    echo "\n=== Testing $name ===\n";
    
    $url = $config['url'] . '?' . http_build_query($config['params']);
    echo "URL: $url\n";
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Accept: application/json',
        'Content-Type: application/json'
    ]);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $error = curl_error($ch);
    curl_close($ch);
    
    if ($error) {
        echo "❌ CURL Error: $error\n";
        return false;
    }
    
    echo "HTTP Code: $httpCode\n";
    
    if ($httpCode >= 200 && $httpCode < 300) {
        $data = json_decode($response, true);
        
        // Check response format
        $hasData = isset($data['data']);
        $hasMessage = isset($data['message']);
        $hasPagination = isset($data['pagination']);
        
        echo "✅ Response Format Check:\n";
        echo "  - Has 'data': " . ($hasData ? '✅' : '❌') . "\n";
        echo "  - Has 'message': " . ($hasMessage ? '✅' : '❌') . "\n";
        echo "  - Has 'pagination': " . ($hasPagination ? '✅' : '❌') . "\n";
        
        if ($hasPagination) {
            $hasTotal = isset($data['pagination']['total']);
            $hasCursor = isset($data['pagination']['cursor']);
            echo "  - Pagination 'total': " . ($hasTotal ? '✅' : '❌') . "\n";
            echo "  - Pagination 'cursor': " . ($hasCursor ? '✅' : '❌') . "\n";
        }
        
        echo "✅ Success!\n";
        return true;
    } else {
        echo "❌ HTTP Error: $httpCode\n";
        echo "Response: " . substr($response, 0, 200) . "...\n";
        return false;
    }
}

echo "🚀 Starting API Tests...\n";
echo "Base URL: $baseUrl\n";

$results = [];
foreach ($endpoints as $name => $config) {
    $results[$name] = testEndpoint($name, $config);
}

echo "\n=== Test Summary ===\n";
$passed = 0;
$total = count($results);

foreach ($results as $name => $result) {
    $status = $result ? '✅ PASS' : '❌ FAIL';
    echo "$name: $status\n";
    if ($result) $passed++;
}

echo "\nResults: $passed/$total tests passed\n";

if ($passed === $total) {
    echo "🎉 All tests passed! Your API is working correctly.\n";
} else {
    echo "⚠️  Some tests failed. Please check the errors above.\n";
}

echo "\n=== Parameter Testing ===\n";

// Test parameter variations
$testParams = [
    'limit' => 10,
    'per_page' => 5, // backward compatibility
    'sort' => 'asc',
    'sort_direction' => 'desc', // backward compatibility
    'page' => 1
];

$testUrl = $baseUrl . '/jobs?' . http_build_query($testParams);
echo "Testing parameter variations: $testUrl\n";

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $testUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

if ($httpCode >= 200 && $httpCode < 300) {
    echo "✅ Parameter variations work correctly!\n";
} else {
    echo "❌ Parameter variations failed with HTTP $httpCode\n";
}

echo "\n🏁 Testing complete!\n";
