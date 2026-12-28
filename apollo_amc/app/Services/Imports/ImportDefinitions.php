<?php

namespace App\Services\Imports;

/**
 * Column definitions for Excel imports. key => [header label, required, example, note].
 * Header matching is case-insensitive and ignores spaces, "*" and punctuation.
 */
final class ImportDefinitions
{
    public const TYPES = ['customers', 'customer_locations', 'equipment', 'amc_contracts'];

    public const LABELS = [
        'customers' => 'Customers',
        'customer_locations' => 'Customer locations',
        'equipment' => 'Equipment',
        'amc_contracts' => 'AMC contracts',
    ];

    public static function columns(string $type): array
    {
        $customerRef = [
            'customer_code' => ['Customer code', false, 'CUST-00001', 'Customer code OR customer mobile is required'],
            'customer_mobile' => ['Customer mobile', false, '9876543210', 'Used when customer code is empty'],
        ];

        return match ($type) {
            'customers' => [
                'customer_name' => ['Customer name', true, 'ABC Industries', ''],
                'customer_type' => ['Customer type', false, 'business', 'business or individual (default business)'],
                'company_name' => ['Company name', false, 'ABC Industries Pvt Ltd', ''],
                'contact_person' => ['Contact person', false, 'Mahesh Patel', ''],
                'mobile' => ['Mobile', true, '9876543210', '10-digit Indian mobile; used to detect duplicates'],
                'alternate_mobile' => ['Alternate mobile', false, '', ''],
                'email' => ['Email', false, 'accounts@abc.in', ''],
                'gstin' => ['GSTIN', false, '24ABCDE1234F1Z5', '15 characters'],
                'address_line1' => ['Address line 1', false, 'Plot 12, GIDC', 'Also used for the first service location'],
                'address_line2' => ['Address line 2', false, 'Sanand', ''],
                'city' => ['City', false, 'Ahmedabad', ''],
                'state' => ['State', false, 'Gujarat', 'Full state name'],
                'pincode' => ['PIN code', false, '382110', '6 digits'],
                'branch_code' => ['Branch code', false, 'HO', 'Must match a branch code (optional)'],
                'notes' => ['Notes', false, '', ''],
            ],
            'customer_locations' => $customerRef + [
                'location_name' => ['Location name', true, 'Sanand Factory', 'Unique per customer; used to detect duplicates'],
                'address_line1' => ['Address line 1', true, 'Plot 12, GIDC Sanand', ''],
                'address_line2' => ['Address line 2', false, '', ''],
                'city' => ['City', true, 'Sanand', ''],
                'state' => ['State', false, 'Gujarat', ''],
                'pincode' => ['PIN code', false, '382110', ''],
                'contact_person' => ['Contact person', false, 'Site supervisor', ''],
                'contact_phone' => ['Contact phone', false, '9876500000', ''],
            ],
            'equipment' => $customerRef + [
                'location_name' => ['Location name', false, 'Sanand Factory', 'Must match an existing location of the customer'],
                'equipment_type' => ['Equipment type', true, 'Split AC', 'Must match an equipment type in Settings'],
                'equipment_name' => ['Equipment name', true, 'Office AC 1.5 TR', ''],
                'brand' => ['Brand', false, 'Daikin', ''],
                'model_no' => ['Model no.', false, 'FTKF50', ''],
                'serial_no' => ['Serial no.', false, 'DK2024-00981', 'Used to detect duplicates per customer'],
                'quantity' => ['Quantity', false, '1', 'Default 1'],
                'installation_date' => ['Installation date', false, '15/01/2025', 'DD/MM/YYYY'],
                'purchase_date' => ['Purchase date', false, '10/01/2025', 'DD/MM/YYYY'],
                'warranty_start' => ['Warranty start', false, '15/01/2025', 'DD/MM/YYYY'],
                'warranty_expiry' => ['Warranty expiry', false, '14/01/2026', 'DD/MM/YYYY'],
                'notes' => ['Notes', false, '', ''],
            ],
            'amc_contracts' => $customerRef + [
                'amc_type_code' => ['AMC type code', true, 'CAMC', 'Must match an AMC type code'],
                'start_date' => ['Start date', true, '01/04/2026', 'DD/MM/YYYY'],
                'end_date' => ['End date', true, '31/03/2027', 'DD/MM/YYYY'],
                'contract_value' => ['Contract value', true, '12000', 'Before GST unless GST treatment is inclusive'],
                'discount' => ['Discount', false, '0', ''],
                'gst_treatment' => ['GST treatment', false, 'exclusive', 'exclusive, inclusive or exempt (default exclusive)'],
                'tax_rate' => ['GST rate %', false, '18', 'Default 18'],
                'service_frequency' => ['Service frequency', false, 'quarterly', 'weekly, monthly, bi_monthly, quarterly, half_yearly, yearly, custom'],
                'preventive_visits' => ['Preventive visits', false, '4', 'Default 4'],
                'equipment_serials' => ['Equipment serial nos / asset codes', true, 'DK2024-00981, EQ-00002', 'Comma separated; must belong to the customer'],
                'status' => ['Status', false, 'active', 'draft or active (default draft)'],
                'payment_terms' => ['Payment terms', false, '100% advance', ''],
                'notes' => ['Notes', false, '', ''],
            ],
        };
    }

    public static function normalizeHeader(string $h): string
    {
        return trim(preg_replace('/[^a-z0-9]+/', '_', strtolower(str_replace('*', '', $h))), '_');
    }

    /** header text → key, accepting the key itself or the label. */
    public static function headerMap(string $type): array
    {
        $map = [];
        foreach (self::columns($type) as $key => [$label]) {
            $map[self::normalizeHeader($key)] = $key;
            $map[self::normalizeHeader($label)] = $key;
        }

        return $map;
    }

    /** GST state codes by state name (lower-case). */
    public const STATE_CODES = [
        'andaman and nicobar islands' => '35', 'andhra pradesh' => '37', 'arunachal pradesh' => '12', 'assam' => '18', 'bihar' => '10',
        'chandigarh' => '04', 'chhattisgarh' => '22', 'dadra and nagar haveli and daman and diu' => '26', 'delhi' => '07', 'goa' => '30',
        'gujarat' => '24', 'haryana' => '06', 'himachal pradesh' => '02', 'jammu and kashmir' => '01', 'jharkhand' => '20',
        'karnataka' => '29', 'kerala' => '32', 'ladakh' => '38', 'lakshadweep' => '31', 'madhya pradesh' => '23', 'maharashtra' => '27',
        'manipur' => '14', 'meghalaya' => '17', 'mizoram' => '15', 'nagaland' => '13', 'odisha' => '21', 'puducherry' => '34',
        'punjab' => '03', 'rajasthan' => '08', 'sikkim' => '11', 'tamil nadu' => '33', 'telangana' => '36', 'tripura' => '16',
        'uttar pradesh' => '09', 'uttarakhand' => '05', 'west bengal' => '19',
    ];
}
