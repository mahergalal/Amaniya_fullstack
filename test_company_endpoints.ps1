# Company Profile API Testing Script (PowerShell)
# This script tests the enhanced company profile endpoints

Write-Host "🧪 Company Profile API Testing" -ForegroundColor Cyan
Write-Host "================================" -ForegroundColor Cyan
Write-Host ""

# Configuration
$API_BASE_URL = "http://localhost:8000/api/v1"
$TOKEN = "YOUR_JWT_TOKEN_HERE"

# Check if token is set
if ($TOKEN -eq "YOUR_JWT_TOKEN_HERE") {
    Write-Host "❌ Error: Please set your JWT token in this script" -ForegroundColor Red
    Write-Host "   Edit test_company_endpoints.ps1 and replace YOUR_JWT_TOKEN_HERE with your actual token"
    exit 1
}

Write-Host "📋 Configuration:" -ForegroundColor Yellow
Write-Host "   API Base URL: $API_BASE_URL"
Write-Host "   Token: $($TOKEN.Substring(0, [Math]::Min(20, $TOKEN.Length)))..."
Write-Host ""

# Setup headers
$headers = @{
    "Authorization" = "Bearer $TOKEN"
    "Accept" = "application/json"
    "Content-Type" = "application/json"
}

# Test 1: Get Current Company Profile
Write-Host "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━" -ForegroundColor Gray
Write-Host "Test 1: GET /me/company" -ForegroundColor Yellow
Write-Host "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━" -ForegroundColor Gray

try {
    $response = Invoke-RestMethod -Uri "$API_BASE_URL/me/company" -Headers $headers -Method Get
    Write-Host "✅ Success" -ForegroundColor Green
    $response | ConvertTo-Json -Depth 10
} catch {
    Write-Host "❌ Failed: $($_.Exception.Message)" -ForegroundColor Red
    Write-Host $_.Exception.Response
}
Write-Host ""

# Test 2: Update Company with New Fields
Write-Host "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━" -ForegroundColor Gray
Write-Host "Test 2: PUT /me/company (Update with new fields)" -ForegroundColor Yellow
Write-Host "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━" -ForegroundColor Gray

$updateData = @{
    name = "Tech Innovations Ltd"
    company_type = "corporate"
    industry = "Technology"
    description = "A leading technology company specializing in innovative solutions for businesses worldwide."
    city = "Dubai"
    country = "uae"
    address = "Sheikh Zayed Road, Business Bay"
    postal_code = "12345"
    contact_person_name = "Ahmed Al-Rashid"
    contact_person_designation = "HR Manager"
    contact_phone = "+971501234567"
    contact_email = "hr@techinnovations.com"
    website_url = "https://www.techinnovations.com"
    size = "medium"
} | ConvertTo-Json

try {
    $response = Invoke-RestMethod -Uri "$API_BASE_URL/me/company" -Headers $headers -Method Put -Body $updateData
    Write-Host "✅ Success" -ForegroundColor Green
    $response | ConvertTo-Json -Depth 10
} catch {
    Write-Host "❌ Failed: $($_.Exception.Message)" -ForegroundColor Red
    if ($_.ErrorDetails) {
        Write-Host $_.ErrorDetails.Message
    }
}
Write-Host ""

# Test 3: Get Company Statistics
Write-Host "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━" -ForegroundColor Gray
Write-Host "Test 3: GET /me/company/statistics" -ForegroundColor Yellow
Write-Host "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━" -ForegroundColor Gray

try {
    $response = Invoke-RestMethod -Uri "$API_BASE_URL/me/company/statistics" -Headers $headers -Method Get
    Write-Host "✅ Success" -ForegroundColor Green
    $response | ConvertTo-Json -Depth 10
} catch {
    Write-Host "❌ Failed: $($_.Exception.Message)" -ForegroundColor Red
    Write-Host $_.Exception.Response
}
Write-Host ""

# Test 4: Verify New Fields
Write-Host "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━" -ForegroundColor Gray
Write-Host "Test 4: Verify New Fields in Response" -ForegroundColor Yellow
Write-Host "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━" -ForegroundColor Gray

Write-Host "Checking for new fields in response..."

try {
    $response = Invoke-RestMethod -Uri "$API_BASE_URL/me/company" -Headers $headers -Method Get
    $data = $response.data
    
    $fields = @(
        "city",
        "country",
        "address",
        "postal_code",
        "contact_person_name",
        "contact_person_designation",
        "contact_phone",
        "contact_email",
        "website_url",
        "company_type"
    )
    
    foreach ($field in $fields) {
        if ($null -ne $data.$field) {
            Write-Host "✅ $field field present" -ForegroundColor Green
        } else {
            Write-Host "⚠️  $field field not set (but structure exists)" -ForegroundColor Yellow
        }
    }
} catch {
    Write-Host "❌ Failed to verify fields: $($_.Exception.Message)" -ForegroundColor Red
}

Write-Host ""
Write-Host "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━" -ForegroundColor Gray
Write-Host "🎉 Testing Complete!" -ForegroundColor Green
Write-Host "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━" -ForegroundColor Gray
Write-Host ""
Write-Host "Next Steps:"
Write-Host "1. Review the test results above"
Write-Host "2. Test the frontend at: http://localhost:4200/company/profile"
Write-Host "3. Verify data persistence in the database"
Write-Host ""

