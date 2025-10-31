#!/bin/bash

# Buku Besar Browser Testing Setup Script
# This script prepares your environment for browser testing

echo "🚀 Buku Besar - Browser Testing Setup"
echo "======================================"
echo ""

# Colors for output
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
RED='\033[0;31m'
NC='\033[0m' # No Color

# Check if server is running
echo -n "Checking if Laravel server is running on port 8004... "
if lsof -Pi :8004 -sTCP:LISTEN -t >/dev/null 2>&1 ; then
    echo -e "${GREEN}✓ Server is running${NC}"
else
    echo -e "${RED}✗ Server not running${NC}"
    echo -e "${YELLOW}Starting server...${NC}"
    php artisan serve --port=8004 &
    SERVER_PID=$!
    sleep 3
    echo -e "${GREEN}✓ Server started (PID: $SERVER_PID)${NC}"
fi

echo ""

# Clear views
echo -n "Clearing compiled views... "
php artisan view:clear >/dev/null 2>&1
echo -e "${GREEN}✓ Done${NC}"

# Check database
echo -n "Checking database connection... "
if php artisan db:show >/dev/null 2>&1; then
    echo -e "${GREEN}✓ Connected${NC}"
else
    echo -e "${RED}✗ Database connection failed${NC}"
    exit 1
fi

# Check if test data exists
echo -n "Checking for test data... "
COA_COUNT=$(php artisan tinker --execute="echo \App\Models\ChartOfAccount::count();" 2>/dev/null | tail -1)
JOURNAL_COUNT=$(php artisan tinker --execute="echo \App\Models\JournalEntry::count();" 2>/dev/null | tail -1)

if [ "$COA_COUNT" -gt 0 ] && [ "$JOURNAL_COUNT" -gt 0 ]; then
    echo -e "${GREEN}✓ Found $COA_COUNT COAs and $JOURNAL_COUNT journal entries${NC}"
else
    echo -e "${YELLOW}⚠ Insufficient test data${NC}"
    echo -n "Seeding test data... "
    php artisan db:seed --class=BukuBesarTestSeeder >/dev/null 2>&1
    echo -e "${GREEN}✓ Done${NC}"
fi

echo ""

# Run backend tests
echo "Running backend tests..."
echo "------------------------"
php artisan test --filter BukuBesarPageTest

echo ""

# Run frontend tests
echo "Running frontend integration tests..."
echo "--------------------------------------"
php artisan test --filter BukuBesarPageFrontendTest

echo ""
echo "======================================"
echo -e "${GREEN}✅ All automated tests completed!${NC}"
echo ""
echo "📋 Next Steps:"
echo "   1. Open browser: http://localhost:8004/buku-besar-page"
echo "   2. Follow the manual testing guide in BUKU_BESAR_TEST_SUMMARY.md"
echo "   3. Verify all functions work correctly"
echo ""
echo "📚 Documentation:"
echo "   - Test Summary: BUKU_BESAR_TEST_SUMMARY.md"
echo "   - User Guide: BUKU_BESAR_USER_GUIDE.md"
echo ""
echo "🐛 Debug Commands:"
echo "   - View logs: tail -f storage/logs/laravel.log"
echo "   - Check browser console: F12 → Console tab"
echo "   - Inspect network: F12 → Network tab"
echo ""
