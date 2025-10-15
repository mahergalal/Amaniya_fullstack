#!/bin/bash

# Company Profile API Testing Script
# This script tests the enhanced company profile endpoints

# Colors for output
GREEN='\033[0;32m'
RED='\033[0;31m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

echo "🧪 Company Profile API Testing"
echo "================================"
echo ""

# Configuration
API_BASE_URL="http://localhost:8000/api/v1"
TOKEN="YOUR_JWT_TOKEN_HERE"

# Check if token is set
if [ "$TOKEN" == "YOUR_JWT_TOKEN_HERE" ]; then
    echo -e "${RED}❌ Error: Please set your JWT token in this script${NC}"
    echo "   Edit test_company_endpoints.sh and replace YOUR_JWT_TOKEN_HERE with your actual token"
    exit 1
fi

echo -e "${YELLOW}📋 Configuration:${NC}"
echo "   API Base URL: $API_BASE_URL"
echo "   Token: ${TOKEN:0:20}..."
echo ""

# Test 1: Get Current Company Profile
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo -e "${YELLOW}Test 1: GET /me/company${NC}"
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"

RESPONSE=$(curl -s -w "\n%{http_code}" \
    -H "Authorization: Bearer $TOKEN" \
    -H "Accept: application/json" \
    "$API_BASE_URL/me/company")

HTTP_CODE=$(echo "$RESPONSE" | tail -n1)
BODY=$(echo "$RESPONSE" | sed '$d')

if [ "$HTTP_CODE" == "200" ]; then
    echo -e "${GREEN}✅ Success (HTTP $HTTP_CODE)${NC}"
    echo "$BODY" | python3 -m json.tool 2>/dev/null || echo "$BODY"
else
    echo -e "${RED}❌ Failed (HTTP $HTTP_CODE)${NC}"
    echo "$BODY"
fi
echo ""

# Test 2: Update Company with New Fields
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo -e "${YELLOW}Test 2: PUT /me/company (Update with new fields)${NC}"
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"

UPDATE_DATA='{
  "name": "Tech Innovations Ltd",
  "company_type": "corporate",
  "industry": "Technology",
  "description": "A leading technology company specializing in innovative solutions for businesses worldwide.",
  "city": "Dubai",
  "country": "uae",
  "address": "Sheikh Zayed Road, Business Bay",
  "postal_code": "12345",
  "contact_person_name": "Ahmed Al-Rashid",
  "contact_person_designation": "HR Manager",
  "contact_phone": "+971501234567",
  "contact_email": "hr@techinnovations.com",
  "website_url": "https://www.techinnovations.com",
  "size": "medium"
}'

RESPONSE=$(curl -s -w "\n%{http_code}" \
    -X PUT \
    -H "Authorization: Bearer $TOKEN" \
    -H "Accept: application/json" \
    -H "Content-Type: application/json" \
    -d "$UPDATE_DATA" \
    "$API_BASE_URL/me/company")

HTTP_CODE=$(echo "$RESPONSE" | tail -n1)
BODY=$(echo "$RESPONSE" | sed '$d')

if [ "$HTTP_CODE" == "200" ]; then
    echo -e "${GREEN}✅ Success (HTTP $HTTP_CODE)${NC}"
    echo "$BODY" | python3 -m json.tool 2>/dev/null || echo "$BODY"
else
    echo -e "${RED}❌ Failed (HTTP $HTTP_CODE)${NC}"
    echo "$BODY"
fi
echo ""

# Test 3: Get Company Statistics
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo -e "${YELLOW}Test 3: GET /me/company/statistics${NC}"
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"

RESPONSE=$(curl -s -w "\n%{http_code}" \
    -H "Authorization: Bearer $TOKEN" \
    -H "Accept: application/json" \
    "$API_BASE_URL/me/company/statistics")

HTTP_CODE=$(echo "$RESPONSE" | tail -n1)
BODY=$(echo "$RESPONSE" | sed '$d')

if [ "$HTTP_CODE" == "200" ]; then
    echo -e "${GREEN}✅ Success (HTTP $HTTP_CODE)${NC}"
    echo "$BODY" | python3 -m json.tool 2>/dev/null || echo "$BODY"
else
    echo -e "${RED}❌ Failed (HTTP $HTTP_CODE)${NC}"
    echo "$BODY"
fi
echo ""

# Test 4: Verify New Fields
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo -e "${YELLOW}Test 4: Verify New Fields in Response${NC}"
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"

RESPONSE=$(curl -s \
    -H "Authorization: Bearer $TOKEN" \
    -H "Accept: application/json" \
    "$API_BASE_URL/me/company")

echo "Checking for new fields in response..."

if echo "$RESPONSE" | grep -q "city"; then
    echo -e "${GREEN}✅ city field present${NC}"
else
    echo -e "${RED}❌ city field missing${NC}"
fi

if echo "$RESPONSE" | grep -q "country"; then
    echo -e "${GREEN}✅ country field present${NC}"
else
    echo -e "${RED}❌ country field missing${NC}"
fi

if echo "$RESPONSE" | grep -q "contact_person_name"; then
    echo -e "${GREEN}✅ contact_person_name field present${NC}"
else
    echo -e "${RED}❌ contact_person_name field missing${NC}"
fi

if echo "$RESPONSE" | grep -q "contact_email"; then
    echo -e "${GREEN}✅ contact_email field present${NC}"
else
    echo -e "${RED}❌ contact_email field missing${NC}"
fi

if echo "$RESPONSE" | grep -q "website_url"; then
    echo -e "${GREEN}✅ website_url field present${NC}"
else
    echo -e "${RED}❌ website_url field missing${NC}"
fi

if echo "$RESPONSE" | grep -q "company_type"; then
    echo -e "${GREEN}✅ company_type field present${NC}"
else
    echo -e "${RED}❌ company_type field missing${NC}"
fi

echo ""
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo -e "${GREEN}🎉 Testing Complete!${NC}"
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo ""
echo "Next Steps:"
echo "1. Review the test results above"
echo "2. Test the frontend at: http://localhost:4200/company/profile"
echo "3. Verify data persistence in the database"
echo ""

