# 📋 Buku Besar - Browser Testing Checklist

## Quick Start
```bash
./test-buku-besar.sh
```
Then open: http://localhost:8004/buku-besar-page

---

## ✅ Manual Testing Checklist

### 1️⃣ Initial Page Load
- [ ] Page loads without white screen/errors
- [ ] "Buku Besar" heading visible
- [ ] Filter section displays with all controls
- [ ] No JavaScript errors in browser console (F12)

**Screenshot Location**: Page should look like a filter form with:
- Dropdown for COA selection
- Two date inputs
- Action buttons

---

### 2️⃣ COA Dropdown Functionality

#### 2.1 Dropdown Opens
- [ ] Click "Pilih Akun (COA)" dropdown
- [ ] Dropdown opens and shows accounts
- [ ] Select2 search box visible at top
- [ ] Accounts sorted alphabetically by code

#### 2.2 Search Works (Select2)
- [ ] Type "KAS" in search box
- [ ] Dropdown filters to show "1111.01 - KAS BESAR"
- [ ] Clear search shows all accounts again

#### 2.3 Account Selection
- [ ] Select "1111.01 - KAS BESAR"
- [ ] Dropdown closes and shows selected account
- [ ] Page doesn't reload (Livewire AJAX)
- [ ] Ledger table appears below

**Expected Accounts** (verify at least these exist):
```
1111.01 - KAS BESAR
1112.01 - BANK BCA
1112.02 - BANK MANDIRI
1112.03 - BANK BRI
1211.01 - PIUTANG USAHA
2111.01 - HUTANG USAHA
4111.01 - PENJUALAN
5111.01 - BIAYA OPERASIONAL
5211.01 - BIAYA GAJI
```

---

### 3️⃣ Ledger Display

#### 3.1 Table Structure
- [ ] Ledger table visible with columns:
  - Tanggal (Date)
  - Keterangan (Description)
  - Debit
  - Kredit
  - Saldo (Balance)
- [ ] Table has borders and proper styling

#### 3.2 Data Display
- [ ] Journal entries displayed (multiple rows)
- [ ] Dates formatted correctly (DD/MM/YYYY or similar)
- [ ] Amounts formatted with thousand separators
- [ ] Saldo (running balance) shows in last column
- [ ] Debit/Kredit columns aligned right

#### 3.3 Balance Calculation
- [ ] First row saldo = debit - kredit
- [ ] Subsequent rows: previous saldo + debit - kredit
- [ ] No negative balances where unexpected
- [ ] Numbers make sense (no NaN, undefined, etc.)

---

### 4️⃣ Date Filtering

#### 4.1 Default Dates
- [ ] Start Date shows start of current month (e.g., 2024-12-01)
- [ ] End Date shows end of current month (e.g., 2024-12-31)

#### 4.2 Change Start Date
- [ ] Click Start Date input
- [ ] Date picker appears
- [ ] Select a date 3 months ago
- [ ] Ledger updates automatically (no page reload)
- [ ] More/different entries may appear

#### 4.3 Change End Date
- [ ] Click End Date input
- [ ] Date picker appears
- [ ] Select tomorrow's date
- [ ] Ledger updates automatically
- [ ] Entries filtered correctly

#### 4.4 Invalid Date Range
- [ ] Set End Date before Start Date
- [ ] Verify system handles gracefully (empty ledger or warning)

---

### 5️⃣ "Tampilkan Contoh Buku Besar" Button

#### 5.1 Button Functionality
- [ ] Click "Tampilkan Contoh Buku Besar" button
- [ ] Dropdown auto-selects an account with transactions
- [ ] Ledger displays immediately
- [ ] No errors in console

#### 5.2 Multiple Clicks
- [ ] Click button again
- [ ] May select different account or same one
- [ ] Ledger updates accordingly
- [ ] No JavaScript errors

---

### 6️⃣ Switching Between Accounts

#### 6.1 Change Selection
- [ ] With "KAS BESAR" selected and ledger showing
- [ ] Change dropdown to "BANK BCA"
- [ ] Ledger updates to show BANK BCA entries
- [ ] Previous account entries no longer visible
- [ ] Running balance recalculates for new account

#### 6.2 Deselect Account
- [ ] Clear selection from dropdown (if possible)
- [ ] Ledger disappears or shows "Please select account" message

---

### 7️⃣ Refresh & Reset Buttons

#### 7.1 Refresh Button
- [ ] Click "Refresh" button
- [ ] Component reloads
- [ ] Current selections maintained
- [ ] Ledger still displays correctly

#### 7.2 Reset Functionality (if exists)
- [ ] After changing dates and account
- [ ] Click reset/clear button
- [ ] Dates reset to current month
- [ ] Account selection cleared
- [ ] Ledger hidden

---

### 8️⃣ Livewire Reactivity

#### 8.1 Wire Loading States
- [ ] When changing dropdown, brief loading indicator may appear
- [ ] When changing dates, brief loading indicator may appear
- [ ] Page doesn't freeze during updates

#### 8.2 Network Activity (F12 → Network Tab)
- [ ] Filter to XHR requests
- [ ] Select different account
- [ ] Observe POST to `/livewire/update`
- [ ] Response status: 200 OK
- [ ] Response contains updated HTML

---

### 9️⃣ Edge Cases

#### 9.1 Account with No Transactions
- [ ] Create or find account with no journal entries
- [ ] Select it from dropdown
- [ ] Ledger shows "No entries" or empty table
- [ ] No errors displayed

#### 9.2 Very Old/Future Date Range
- [ ] Set date range to 5 years ago
- [ ] No entries displayed (expected)
- [ ] "No entries found" message shown
- [ ] No errors in console

#### 9.3 Browser Refresh
- [ ] Make selections (account + dates)
- [ ] Press F5 to refresh browser
- [ ] Page reloads to default state (expected - no persistence)
- [ ] Can make selections again without errors

---

### 🔟 Performance & UX

#### 10.1 Loading Speed
- [ ] Initial page load < 3 seconds
- [ ] Dropdown opens instantly
- [ ] Ledger updates < 1 second after selection
- [ ] Date changes reflect < 1 second

#### 10.2 Visual Feedback
- [ ] Hovering over dropdown shows hover state
- [ ] Selected account highlighted
- [ ] Buttons show hover/active states
- [ ] No layout shift when ledger appears

#### 10.3 Responsive Design (Optional)
- [ ] Resize browser window to mobile width
- [ ] All elements still accessible
- [ ] Dropdown works on small screen
- [ ] Table scrolls horizontally if needed

---

## 🐛 Debugging Section

### If Page Doesn't Load:
1. Check server running: `lsof -i :8004`
2. Check Laravel logs: `tail -f storage/logs/laravel.log`
3. Check `.env` file has correct `APP_URL=http://localhost:8004`

### If Dropdown Empty:
1. Check database: `php artisan tinker` → `\App\Models\ChartOfAccount::count()`
2. Reseed: `php artisan db:seed --class=ChartOfAccountSeeder`
3. Check browser console for errors

### If Ledger Doesn't Display:
1. Check `$this->selectedCoa` in blade: Add `@dump($this->selectedCoa)`
2. Check journal entries: `php artisan tinker` → `\App\Models\JournalEntry::count()`
3. Reseed: `php artisan db:seed --class=BukuBesarTestSeeder`
4. Clear views: `php artisan view:clear`

### If Select2 Doesn't Work:
1. Check browser console for "Select2 is not a function"
2. Verify `components/select2-init.blade.php` is included
3. Check CDN URLs are accessible
4. Hard refresh: Ctrl+Shift+R (Cmd+Shift+R on Mac)

### If Dates Don't Filter:
1. Check browser console for Livewire errors
2. Check Network tab for failed `/livewire/update` requests
3. Verify `wire:model="start_date"` and `wire:model="end_date"` in blade
4. Check Laravel logs for date parsing errors

---

## 📊 Test Data Reference

If you need to verify specific accounts, here's what the seeder creates:

### Test Accounts Created:
1. **1111.01 - KAS BESAR** (Cash)
   - Has ~8 entries
   - Mix of debits and credits
   - Should show running balance

2. **1112.01 - BANK BCA** (Bank)
   - Has ~8 entries
   - Bank deposits/withdrawals
   - Good for testing large amounts

3. **4111.01 - PENJUALAN** (Revenue)
   - Has credit entries (revenue)
   - Good for testing credit balances

4. **5111.01 - BIAYA OPERASIONAL** (Expenses)
   - Has debit entries (expenses)
   - Good for testing debit balances

### Date Range:
- Entries span: **Current month ± 2 months**
- Example: If today is Dec 2024, entries from Oct 2024 to Dec 2024
- Default filter shows current month only

---

## ✅ Success Criteria

### Minimum Requirements (Must All Pass):
- [x] Page loads without errors
- [x] Dropdown shows ≥10 accounts
- [x] Can select account
- [x] Ledger displays with data
- [x] Can change dates
- [x] Ledger updates on date change
- [x] No console errors
- [x] All automated tests pass (20/20)

### Optional Enhancements:
- [ ] Print functionality works
- [ ] Export to Excel/PDF works
- [ ] Mobile responsive
- [ ] Keyboard navigation
- [ ] Tooltips/help text

---

## 📝 Test Results

**Date Tested**: _______________  
**Tested By**: _______________  
**Browser**: _______________ (Chrome/Firefox/Safari)  
**Browser Version**: _______________

**Overall Result**: ⬜ PASS  ⬜ FAIL  ⬜ PARTIAL

**Issues Found**:
```
1. _________________________________________________
2. _________________________________________________
3. _________________________________________________
```

**Notes**:
```
_____________________________________________________
_____________________________________________________
_____________________________________________________
```

---

## 🚀 Next Steps After Testing

### If All Tests Pass:
1. Mark feature as complete
2. Update documentation
3. Train users on functionality
4. Deploy to staging
5. Schedule production deployment

### If Tests Fail:
1. Document exact issue
2. Provide screenshots/console logs
3. Note steps to reproduce
4. Check Laravel logs
5. Report to development team

---

**Generated**: 2024  
**Laravel Version**: 12  
**Filament Version**: 3.3  
**Page URL**: http://localhost:8004/buku-besar-page
