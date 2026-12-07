# Unit of Measurement Testing Guide

## Automated Tests to Run

### 1. Existing Test Coverage
Run the test that already validates array field restrictions:

```bash
php artisan test tests/Feature/Admin/StockTransactionControllerTest.php::test_stock_transaction_rejects_unexpected_line_fields_without_writing
```

This test verifies that:
- Unexpected fields are rejected
- Validation error appears correctly
- Database remains unchanged on validation failure

### 2. Run All Stock Transaction Tests
```bash
php artisan test tests/Feature/Admin/StockTransactionControllerTest.php
```

This ensures backward compatibility and that all existing functionality still works.

### 3. Run All Inventory Item Tests
```bash
php artisan test tests/Feature/Admin/InventoryItemControllerTest.php
```

This validates inventory item creation with the new dropdown selector.

## Manual Testing Checklist

### Inventory Item Creation
- [ ] Create new inventory item
- [ ] Verify unit_of_measurement dropdown appears with all 12 values
- [ ] Select each unit value - should all work
- [ ] Try to submit with blank unit - should show validation error
- [ ] Edit existing item with transactions - verify unit field is disabled
- [ ] Edit existing item without transactions - verify unit field is editable

### Stock In Transaction
- [ ] Create stock in transaction
- [ ] Add inventory item line
- [ ] Verify unit_of_measurement is populated from inventory item
- [ ] Verify quantity and unit are saved correctly
- [ ] Check that transaction shows correct units in display/export

### Stock Out Transaction
- [ ] Create stock out transaction
- [ ] Add inventory item line
- [ ] Verify unit_of_measurement is populated from inventory item
- [ ] Verify quantity and unit are saved correctly
- [ ] Check that transaction shows correct units in display/export

### Database Validation
- [ ] Check database has correct values in all tables:
  ```sql
  SELECT DISTINCT unit_of_measurement FROM inventory_items;
  SELECT DISTINCT unit_of_measurement FROM stock_transaction_lines;
  SELECT DISTINCT unit_of_measurement FROM delivery_receipt_lines;
  ```
- [ ] All should return only values from: PCS, PC, EACH, UNIT, BOX, METER, CM, MILIMETER, INCH, ROLL, ROLLS, CASE

### Edge Cases
- [ ] Try to bypass validation with JavaScript console (attempt to change hidden input)
- [ ] Verify database constraint prevents invalid insert
- [ ] Check API requests with invalid unit values are rejected
- [ ] Verify audit logs record unit of measurement changes correctly

## Test Data Examples

### Valid Test Cases
```php
[
    ['unit' => 'PCS', 'quantity' => 10],       // Default
    ['unit' => 'BOX', 'quantity' => 5],        // Box
    ['unit' => 'METER', 'quantity' => 100],    // Length
    ['unit' => 'ROLL', 'quantity' => 2],       // Rolls
    ['unit' => 'CASE', 'quantity' => 1],       // Cases
]
```

### Invalid Test Cases (Should Fail)
```php
[
    ['unit' => 'pcs', 'quantity' => 10],              // Lowercase
    ['unit' => 'Piece', 'quantity' => 10],            // Wrong spelling
    ['unit' => 'Pcs', 'quantity' => 10],              // Mixed case
    ['unit' => 'carton', 'quantity' => 10],           // Undefined
    ['unit' => '', 'quantity' => 10],                 // Empty
    ['unit' => null, 'quantity' => 10],               // Null
    ['unit' => 'PCS ', 'quantity' => 10],             // Extra space
]
```

## Performance Considerations

- Enum values are cached in memory - no database lookups needed
- Validation using `Rule::in()` is very fast
- Database constraints are indexed - minimal performance impact
- UI dropdown reduces invalid submissions before they reach validation

## Troubleshooting

### "Invalid unit of measurement" Error
**Cause:** Value not in the 12 valid options  
**Solution:** Check spelling and case - must be exact match from enum list

### Unit field disabled unexpectedly
**Cause:** Stock transactions exist for the item  
**Solution:** This is intentional - cannot change unit after transactions. Create new item if different unit needed.

### Dropdown not showing values
**Cause:** View not receiving `$unitOfMeasurements` variable  
**Solution:** Check that controller passes the variable: `'unitOfMeasurements' => UnitOfMeasurement::values()`

### Database constraint violation
**Cause:** Attempting to insert invalid unit value directly  
**Solution:** Use validation rules before database operations - all application code should validate first

