# Unit of Measurement Usage Guide

## For Developers

### Using the Enum in Code

```php
use App\Enums\UnitOfMeasurement;

// Get all valid units as array
$units = UnitOfMeasurement::values(); // ['PCS', 'PC', 'EACH', 'UNIT', 'BOX', 'METER', 'CM', 'MILIMETER', 'INCH', 'ROLL', 'ROLLS', 'CASE']

// Use in validation
'unit_of_measurement' => ['required', Rule::in(UnitOfMeasurement::values())]

// Access enum cases
$pcs = UnitOfMeasurement::PCS->value; // 'PCS'
```

### In Views - Displaying Select Dropdown

```blade
<select name="unit_of_measurement">
    @foreach ($unitOfMeasurements as $uom)
        <option value="{{ $uom }}">{{ $uom }}</option>
    @endforeach
</select>
```

### In Controllers - Passing to Views

```php
use App\Enums\UnitOfMeasurement;

public function create()
{
    return view('form', [
        'unitOfMeasurements' => UnitOfMeasurement::values()
    ]);
}
```

## Valid Unit Values

| Unit | Code | Use Case |
|------|------|----------|
| PCS | PCS | Pieces (default) |
| PC | PC | Piece (alternative) |
| EACH | EACH | Individual items |
| UNIT | UNIT | Generic units |
| BOX | BOX | Box quantities |
| METER | METER | Linear measurements |
| CM | CM | Centimeters |
| MILIMETER | MILIMETER | Millimeters |
| INCH | INCH | Inches |
| ROLL | ROLL | Single roll |
| ROLLS | ROLLS | Multiple rolls |
| CASE | CASE | Case quantities |

## Database Information

### Affected Tables
- `inventory_items` - `unit_of_measurement` column
- `stock_transaction_lines` - `unit_of_measurement` column  
- `delivery_receipt_lines` - `unit_of_measurement` column

### Check Constraints
Database enforces that only valid units can be inserted. Violating this will raise an error at the database level.

## Workflow

1. **On Inventory Item Creation**: User selects from dropdown of 12 valid units
2. **On Stock Transaction**: Validates that submitted unit matches one of 12 valid values
3. **On Database Insert**: SQLite constraint prevents invalid values at DB level
4. **On Unit Change**: Prevented if stock transactions already exist for the item

## Migration Path for Existing Data

If you have existing data with non-standard unit values:

1. Create a data migration to map old values to new standard values
2. Run migration to update existing records
3. Run the unit of measurement enum constraint migration
4. Test that all records pass validation

Example mapping:
- "pcs" → "PCS"
- "piece" → "EACH"  
- "pieces" → "PCS"
- "psc" → "PCS"

