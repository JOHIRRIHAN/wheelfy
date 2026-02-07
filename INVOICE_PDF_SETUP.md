# Invoice PDF Download

Invoice download (Partner Dashboard & Admin Payment History) outputs **PDF** when Dompdf is available.

## Enable PDF (required)

1. Open **Laragon** → **Terminal** (or any terminal where PHP/Composer are in PATH).
2. Run:

```bash
cd C:\laragon\www\softvence\wp-content\themes\wheelfy
composer install
```

This creates `vendor/` and installs `dompdf/dompdf`. Invoice links will then download **.pdf** files.

## Fallback

If `vendor/` is missing (Composer not run), invoices are downloaded as **.html** instead of PDF.
