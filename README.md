
# Nemeton Catalog Importer for WooCommerce

A modular WordPress plugin for CSV-based WooCommerce product imports, data validation, duplicate detection, and import reporting.

**An independent portfolio implementation based on real-world commercial development experience.**

## Project Background

This project demonstrates business logic derived from practical commercial experience with WordPress, WooCommerce, e-commerce catalog management, and product data automation.

The original business requirements included importing external product catalogs, validating incoming data, preventing duplicate products, maintaining product attributes, and reporting import errors.

For this public portfolio project, the implementation has been redesigned as a standalone WordPress plugin with a modular architecture, simplified business requirements, and demonstration data.

The public implementation is intended to demonstrate technical approaches and engineering decisions without exposing confidential client information, proprietary datasets, credentials, or restricted commercial source code.

It is a demonstration implementation rather than a distribution of the original commercial system.

## Features

### Data Processing

- CSV parsing with automatic delimiter detection
- UTF-8 BOM support
- Generator-based record processing
- Product data validation and normalization
- Decimal price validation
- SKU-based duplicate detection
- Detection of multiple records targeting the same product

### WooCommerce Integration

- Two-phase import with preflight validation
- Dry-run mode without product persistence
- SKU-based product matching
- Product creation and updates through WooCommerce CRUD API
- Existing product category resolution
- Draft status for newly created products

### Administration Interface

- Dedicated WooCommerce administration page
- Responsive administrative layout
- CSV file upload
- Import mode selection
- Client-side file validation
- Dynamic import mode descriptions
- Confirmation before database changes
- Accidental duplicate submission prevention
- Import statistics and record-level reporting
- Accessible status messages
- Responsive result tables

### Security

- WordPress capability checks
- Nonce verification
- Uploaded file validation
- File size and record count restrictions
- Server-side input validation
- Input sanitization and output escaping
- HTML filtering for product descriptions

## Technical Stack

| Area | Technologies |
| --- | --- |
| Backend | PHP 8.2+, Object-Oriented PHP |
| CMS | WordPress 6.5+ |
| E-commerce | WooCommerce CRUD API |
| Frontend | HTML5, CSS3, Vanilla JavaScript |
| Data Processing | CSV, PHP Generators |
| Security | WordPress Capability API, Nonces, Sanitization |
| Testing | Standalone PHP Test Runner |
| Version Control | Git, GitHub |

## Architecture

The plugin separates data processing, validation, product persistence, reporting, and administrative presentation into dedicated components.

```mermaid
flowchart TD
    A[Plugin Bootstrap] --> B[Admin Page]
    B --> C[Import Manager]
    B --> I[Admin CSS and JavaScript]
    C --> D[CSV Parser]
    C --> E[Product Validator]
    C --> F[Product Importer]
    C --> G[Import Report]
    F --> H[WooCommerce CRUD API]
```

### Project Structure

```text
woocommerce-catalog-importer/
├── woocommerce-catalog-importer.php
├── admin/
│   └── class-admin-page.php
├── includes/
│   ├── class-csv-parser.php
│   ├── class-product-validator.php
│   ├── class-product-importer.php
│   ├── class-import-report.php
│   └── class-import-manager.php
├── assets/
│   ├── css/
│   │   └── admin.css
│   └── js/
│       └── admin.js
├── examples/
│   └── sample-products.csv
├── tests/
│   └── run.php
├── .gitignore
├── LICENSE
└── README.md
```

### Component Responsibilities

| Component | Responsibility |
| --- | --- |
| Plugin Bootstrap | Dependency loading and application initialization |
| Csv_Parser | CSV parsing, delimiter detection, header validation |
| Product_Validator | Field validation and data normalization |
| Product_Importer | Product lookup, creation, and updates |
| Import_Report | Result aggregation and error reporting |
| Import_Manager | Import orchestration and preflight validation |
| Admin_Page | Upload handling, access control, report presentation |
| admin.css | Responsive administrative interface |
| admin.js | Client-side validation and interface behavior |

## Engineering Approach

The implementation applies several software development principles:

- Single Responsibility Principle
- Dependency Injection
- Encapsulation
- Separation of concerns
- Composition over unnecessary inheritance
- DRY (Don't Repeat Yourself)
- Explicit exception handling
- Safe defaults
- Separation of validation and persistence
- Progressive enhancement

### Generator-Based CSV Processing

The CSV parser uses PHP generators to process individual records instead of loading the entire raw CSV file into memory at once.

```php
foreach ( $parser->parse( $file_path ) as $number => $row ) {
    $product = $validator->validate( $row );
}
```

The import manager retains validated records for the subsequent persistence phase, with explicit file size and record count limits.

### Dependency Injection

Application components are initialized in the plugin bootstrap and passed to the import manager through its constructor.

```php
$manager = new Import_Manager(
    new Csv_Parser(),
    new Product_Validator(),
    new Product_Importer()
);
```

This keeps object initialization separate from import orchestration and makes component responsibilities easier to understand and maintain.

### Two-Phase Import

```mermaid
flowchart TD
    A[CSV Upload] --> B[Parse and Validate]
    B --> C[Duplicate Detection]
    C --> D[Product Preview]
    D --> E{Validation Errors?}
    E -->|Yes| F[Abort Import]
    E -->|No| G{Dry Run?}
    G -->|Yes| H[Preview Report]
    G -->|No| I[Persist Products]
    I --> J[Import Report]
```

Product persistence begins only after the complete input file passes preflight validation.

If a persistence error occurs, the import stops and reports the failure. Previously saved changes are not automatically rolled back.

### SKU-Based Product Matching

Existing products are identified by their SKU.

- New SKUs create draft products.
- Existing SKUs update supported products.
- Duplicate records within the same CSV are rejected.
- Unsupported product types are rejected.

Product persistence uses WooCommerce CRUD methods instead of direct database writes.

## Frontend Implementation

The administrative interface is implemented using semantic HTML, custom CSS, and dependency-free JavaScript.

### CSS

- Scoped component styles
- CSS Custom Properties
- CSS Grid layouts
- Responsive breakpoints
- Responsive table containers
- Visual feedback for warnings and validation errors

### JavaScript

- Native browser File API
- File extension and size validation
- Native Constraint Validation API
- Dynamic interface state updates
- Import confirmation
- Accidental duplicate submission prevention
- Accessible status messages
- Browser navigation state recovery

### Asset Loading

CSS and JavaScript are registered through the WordPress Admin API and loaded only on the plugin's administration page.

The main server-side functionality does not depend on JavaScript.

Client-side validation improves usability but does not replace server-side security and validation.

## CSV Format

### Required Columns

| Column | Description |
| --- | --- |
| sku | Product identifier |
| name | Product name |
| price | Regular decimal price |

### Optional Columns

| Column | Description |
| --- | --- |
| description | Product description |
| category | Existing WooCommerce category name |

Example:

```csv
sku,name,price,description,category
NWP-001,Wireless Mouse,24.99,Ergonomic wireless mouse,Accessories
NWP-002,Mechanical Keyboard,89.90,Compact keyboard,Accessories
NWP-003,USB-C Hub,39.50,Multiport USB-C adapter,Electronics
```

Supported delimiters:

- Comma
- Semicolon
- Tab

A demonstration dataset is available in
[`examples/sample-products.csv`](examples/sample-products.csv).

Categories used in the demonstration dataset must exist before importing.

## Installation

### Target Environment

- PHP 8.2 or later
- WordPress 6.5 or later
- Active WooCommerce installation

### Installation Steps

1. Download or clone the repository.
2. Place the project directory inside `wp-content/plugins/`.
3. Activate the plugin in the WordPress administration panel.
4. Navigate to WooCommerce > Catalog Importer.
5. Upload a compatible CSV file.
6. Run Preview mode before attempting an import.

Use a staging environment for evaluation.

## Security Considerations

The implementation includes multiple layers of input validation and administrative access control.

- Capability verification before processing requests
- CSRF protection through WordPress nonces
- Temporary uploaded file verification
- Server-side file size restrictions
- Strict product field validation
- Safe HTML output escaping
- HTML filtering for product descriptions

Uploaded CSV files are processed directly from temporary storage rather than intentionally saved to the public WordPress media library.

New products are created as drafts to avoid unintended publication.

These measures are part of the implementation and are not a substitute for a complete security audit.

## Automated Tests

The repository includes a standalone PHP test runner.

Run from the project root:

```bash
php tests/run.php
```

### Test Coverage

The test suite includes 12 scenarios covering:

- CSV delimiter detection
- UTF-8 BOM handling
- Quoted CSV values
- Invalid record structures
- Duplicate CSV headers
- Product field validation
- Invalid prices
- Missing required fields
- Optional field semantics
- Import report counters
- Fatal error reporting
- Product ID requirements

The standalone tests do not require a WordPress installation.

Integration tests involving the WordPress database, WooCommerce persistence, and browser-based administrative workflows are not yet included.

## Current Status

**Version: 0.1.0**

This repository is an independent technical portfolio implementation.

The current version demonstrates the plugin architecture, business logic, administrative interface, data validation, and error handling.

Full integration testing in a live WordPress and WooCommerce environment has not yet been completed.

The project should not be considered production-ready.

## Current Limitations

- Simple products only
- Maximum file size: 2 MiB
- Maximum records: 500
- Synchronous processing
- Categories must already exist
- Category assignment replaces the existing category selection
- No automatic transaction rollback
- No concurrent import locking
- No background processing
- No server-side protection against repeated form submissions
- No full WordPress/WooCommerce integration test suite

The client-side submission guard prevents accidental duplicate interactions within the current page. It does not provide server-side concurrency control.

Use a staging environment and a database backup before performing actual imports.

## Roadmap

- WordPress and WooCommerce integration tests
- Browser-based interface testing
- GitHub Actions continuous integration
- Background processing
- Concurrent import locking
- Configurable column mapping
- Additional WooCommerce product types
- Downloadable import reports
- Import history
- Internationalization

## Author

**Eugeny Iakovlev**

WordPress & WooCommerce Developer

Nemeton Web Portals — Serbia

- [Portfolio](https://nemeton-webportals.co.rs/projects/)
- [GitHub](https://github.com/eugeny11)
- [LinkedIn](https://www.linkedin.com/in/eugeny-iakovlev-16959b25a/)

Available for remote development, CMS customization, website maintenance, and B2B cooperation.

## License

GPL-2.0-or-later
