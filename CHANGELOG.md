# Changelog

## [26.12.24] - 2026-12-24
### Improved
- Updated About page to use the centralized Royal Hub Showcase client with 24h caching, offline fallback, live stats (`26+` plugins, `13+` Laravel suites), promo banner support, and updated brand hero layout.

All notable changes to **Royal Personal Finance** are documented in this file.

## [26.12.01] - 2026-12-01
### Added
- **Unified Personal & Islamic Finance ERP:** Merged all modules from `royal-my-finance` into `royal-personal-finance` (`Accounts`, `Transactions`, `Qard Hasanah`, `Assets`, `Investments`, `Commitments`, `Smart Zakat Calculator`, and `Reports`).
- **Enhanced Qard Hasanah & Party Ledgers:** Added optional account auto-sync on Qard creation and installment payments, automatic overdue status detection, loan forgiveness (`forgiven` status), payment history modal, and Dompdf PDF receipts/statements (`includes/pdf.php`).
- **Smart Zakat Calculator (`includes/crud-zakat.php`):** Added live wealth auto-pull (`Pull Live Wealth`), Gold (87.48g) / Silver (612.36g) Nisab calculator helper, and direct Zakat payment recording.
- **Complete Financial Reports (`includes/crud-reports.php`):** Implemented all 8 reports (`Income vs Expense`, `Personal Net Worth`, `Account Balances`, `Qard Summary & Aging`, `Contact Party Ledger`, `Asset Valuation`, `Investment ROI`, and `Zakat History`) with Print, CSV, and PDF exports.
- **Modular Toggles & Legacy Importer (`includes/settings.php`):** Added per-module activation toggles and a one-click importer for legacy `royalmyfinance_*` database tables.
- **GitHub Auto-Updates & Branding:** Added `includes/updater.php`, `royal-personal-finance.json`, `.github/workflows/release.yml`, bundled icon/banner assets (`assets/images/`), `docs/index.html`, and Bengali (`bn_BD`) gettext translations (`languages/`).

### Fixed & Hardened
- Removed legacy `royal-client-management` (`rcm_`) leftover templates and scripts.
- Enforced `check_ajax_referer()`, `current_user_can()`, strict `ORDER BY` whitelists, prepared SQL queries, and spreadsheet CSV escaping across all endpoints.
