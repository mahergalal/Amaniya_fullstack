<?php

/**
 * Test script for the new company jobs endpoint
 * 
 * This script tests the new /api/v1/me/company/jobs endpoint
 */

// Configuration
$baseUrl = 'http://localhost:8000';
$endpoint = '/api/v1/me/company/jobs';

// You'll need to replace this with a valid JWT token for a company user
$token = 'YOUR_JWT_TOKEN_HERE';

// Test parameters
$testParams = [
    'page' => 1,
    'per_page' => 5,
    'search' => 'developer',
    'type' => 'full_time',
    'status' => 'active'
];

// Build query string
$queryString = http_build_query($testParams);
$fullUrl = $baseUrl . $endpoint . '?' . $queryString;

echo "Testing Company Jobs Endpoint\n";
echo "============================\n";
echo "URL: $fullUrl\n";
echo "Method: GET\n";
echo "Headers: Authorization: Bearer $token\n\n";

// Prepare cURL request
$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $fullUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    'Accept: application/json',
    'Authorization: Bearer ' . $token,
    'Content-Type: application/json'
]);

// Execute request
$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);
curl_close($ch);

// Display results
echo "HTTP Status Code: $httpCode\n";
echo "Response:\n";

if ($error) {
    echo "cURL Error: $error\n";
} else {
    // Pretty print JSON response
    $decoded = json_decode($response, true);
    if ($decoded) {
        echo json_encode($decoded, JSON_PRETTY_PRINT) . "\n";
    } else {
        echo $response . "\n";
    }
}

echo "\n";
echo "Expected Response Structure:\n";
echo "{\n";
echo "  \"success\": true,\n";
echo "  \"message\": \"Company jobs retrieved successfully\",\n";
echo "  \"data\": [\n";
echo "    {\n";
echo "      \"id\": 1,\n";
echo "      \"title\": \"Job Title\",\n";
echo "      \"description\": \"Job Description\",\n";
echo "      \"type\": \"full_time\",\n";
echo "      \"status\": \"active\",\n";
echo "      \"location\": \"City, Country\",\n";
echo "      \"salary_min\": 50000,\n";
echo "      \"salary_max\": 80000,\n";
echo "      \"company_id\": 1,\n";
echo "      \"created_at\": \"2024-01-01T00:00:00.000000Z\",\n";
echo "      \"updated_at\": \"2024-01-01T00:00:00.000000Z\",\n";
echo "      \"applications_count\": 5,\n";
echo "      \"views_count\": 25\n";
echo "    }\n";
echo "  ],\n";
echo "  \"pagination\": {\n";
echo "    \"current_page\": 1,\n";
echo "    \"per_page\": 5,\n";
echo "    \"total\": 10,\n";
echo "    \"last_page\": 2\n";
echo "  }\n";
echo "}\n";

echo "\n";
echo "To test this endpoint:\n";
echo "1. Make sure your Laravel server is running (php artisan serve)\n";
echo "2. Get a valid JWT token for a company user\n";
echo "3. Replace 'YOUR_JWT_TOKEN_HERE' with the actual token\n";
echo "4. Run this script: php test_company_jobs_endpoint.php\n";
echo "5. Or test with curl:\n";
echo "   curl -X GET '$fullUrl' \\\n";
echo "        -H 'Accept: application/json' \\\n";
echo "        -H 'Authorization: Bearer $token'\n";

?>
