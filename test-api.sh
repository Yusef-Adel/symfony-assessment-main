#!/bin/bash

echo "Testing API Endpoints..."
echo "========================"

echo ""
echo "1. Testing GET /api/v1/countries (should work without auth):"
curl -s -o /dev/null -w "HTTP Status: %{http_code}\n" http://lvs_assessment_nginx/api/v1/countries

echo ""
echo "2. Testing POST /api/v1/countries without auth (should return 401):"
curl -s -o /dev/null -w "HTTP Status: %{http_code}\n" -X POST http://lvs_assessment_nginx/api/v1/countries \
  -H "Content-Type: application/json" \
  -d '{"test": "data"}'

echo ""
echo "3. Testing POST /api/v1/countries with auth (should work):"
curl -s -o /dev/null -w "HTTP Status: %{http_code}\n" -X POST http://lvs_assessment_nginx/api/v1/countries \
  -H "Content-Type: application/json" \
  -u "admin:secret123" \
  -d '{
    "uuid": "123e4567-e89b-12d3-a456-426614174000",
    "name": "Test Country",
    "region": "Test Region",
    "population": 1000000,
    "independent": true
  }'

echo ""
echo "4. Testing PATCH /api/v1/countries without auth (should return 401):"
curl -s -o /dev/null -w "HTTP Status: %{http_code}\n" -X PATCH http://lvs_assessment_nginx/api/v1/countries/123e4567-e89b-12d3-a456-426614174000 \
  -H "Content-Type: application/json" \
  -d '{"name": "Updated Country"}'

echo ""
echo "5. Testing PATCH /api/v1/countries with auth (should work):"
curl -s -o /dev/null -w "HTTP Status: %{http_code}\n" -X PATCH http://lvs_assessment_nginx/api/v1/countries/123e4567-e89b-12d3-a456-426614174000 \
  -H "Content-Type: application/json" \
  -u "admin:secret123" \
  -d '{"name": "Updated Test Country"}'

echo ""
echo "6. Testing DELETE /api/v1/countries without auth (should return 401):"
curl -s -o /dev/null -w "HTTP Status: %{http_code}\n" -X DELETE http://lvs_assessment_nginx/api/v1/countries/123e4567-e89b-12d3-a456-426614174000

echo ""
echo "7. Testing DELETE /api/v1/countries with auth (should work):"
curl -s -o /dev/null -w "HTTP Status: %{http_code}\n" -X DELETE http://lvs_assessment_nginx/api/v1/countries/123e4567-e89b-12d3-a456-426614174000 \
  -u "admin:secret123"

echo ""
echo "Testing complete!"
