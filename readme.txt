=== Royal Personal Finance ===
Contributors: royaltechbd
Donate link: https://www.royaltechbd.com/
Tags: personal finance, islamic finance, qard hasanah, zakat calculator, expense tracker
Requires at least: 6.0
Tested up to: 6.7
Requires PHP: 7.4
Stable tag: 26.12.24
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

100% Free Personal & Islamic Finance Manager for WordPress — Qard Hasanah, Accounts, Cash Flow, Party Ledgers, Assets, Investments, Commitments & Zakat.

== Description ==

**Royal Personal Finance** brings together fast Qard Hasanah (interest-free loan) tracking and complete personal wealth management inside your WordPress Admin dashboard — completely free and open source.

### Key Features
* **Live Dashboard & WP Widget:** View Liquid Balance, Period Income/Expense, Qard Receivable/Payable, Overdue Alerts, Assets, Investments, Net Worth, and Estimated Zakat with Chart.js graphs.
* **Qard Hasanah (Given & Taken):** Track lending and borrowing with partial/full payments, automatic remaining balance calculation, overdue auto-detection, loan forgiveness/Sadaqah, account auto-sync, and PDF receipts.
* **Accounts & Transfers:** Manage Cash, Bank Accounts, Mobile Banking (bKash/Nagad), Digital Wallets, and Credit Cards with atomic Account-to-Account transfers.
* **Unified Transaction Engine:** Record Income, Expenses, Transfers, and Qard/Zakat payments with unique voucher numbers and automatic balance synchronization.
* **Contacts & Party Ledger:** Unified contact directory with live Receivable, Payable, Net Balance, chronological ledger drawer, and downloadable PDF statements.
* **Assets & Investments:** Track physical/digital assets and investments (Mudarabah, stocks, mutual funds, Sukuk) with automatic ROI % and Zakat eligibility flags.
* **Commitments:** Manage upcoming bills, installments, and promises with priority tags and due alerts.
* **Smart Zakat Calculator:** Auto-pull live wealth & deductible liabilities, compute Gold/Silver Nisab thresholds, calculate 2.5% Zakat, and record payments.
* **Full Reports, CSV & PDF Exports:** 8 ready-to-use financial reports with Print, spreadsheet-safe CSV export, and Dompdf PDF generation.
* **Modular & Customizable:** Enable/disable modules individually, switch Qard operating mode (`Both`, `Given`, `Taken`), customize software/menu name, labels, and theme colors.
* **Multilingual Ready:** Includes English defaults and Bengali (`bn_BD`) translations.
* **GitHub Auto-Updates:** Native 1-click updates directly from `Royal-Technologies/royal-personal-finance`.

== Installation ==

1. Download `royal-personal-finance.zip` from GitHub Releases.
2. Go to **Plugins -> Add New -> Upload Plugin** in WordPress Admin, upload the zip, and click **Install Now**.
3. Activate **Royal Personal Finance**.
4. Configure your currency, modules, and preferences under **Personal Finance -> Settings**.

== Frequently Asked Questions ==

= Is Royal Personal Finance completely free? =
Yes! Every module—including Qard Hasanah, Accounts, Assets, Investments, Commitments, Zakat, and PDF/CSV Reports—is 100% free and GPLv2+ open source.

= Can I use it only for Qard Hasanah without other modules? =
Yes. Under **Personal Finance -> Settings -> General & Modules**, uncheck any modules you do not need and set your Qard Operating Mode (`Both`, `Only Given`, or `Only Taken`).

= Can I migrate data from Royal My Finance? =
Yes. If legacy `royalmyfinance_*` tables exist on your database, an **Import Records from Royal My Finance** button appears automatically under **Settings -> Data & Updates**.

== Changelog ==

= 26.12.24 =
* Improvement: Updated About page to use the centralized Royal Hub Showcase client with 24h caching, offline fallback, live stats (26+ plugins, 13+ Laravel suites), promo banner support, and updated brand hero layout.

= 26.12.01 =
* Feature: Merged Royal My Finance and Royal Personal Finance into a single unified free Personal & Islamic Finance ERP plugin (`royal-personal-finance`).
* Feature: Added Accounts, Income/Expense/Transfer Transactions, Assets Register, Investments & ROI, Commitments, and Live-Wealth Smart Zakat Calculator alongside enhanced Qard Hasanah partial payments, account auto-sync, overdue detection, and loan forgiveness.
* Feature: Added complete 8-report suite with Print, formula-safe CSV export, and Dompdf PDF statements/receipts (`includes/pdf.php`).
* Feature: Added native GitHub auto-updater (`includes/updater.php`, `royal-personal-finance.json`), automated GitHub Actions release pipeline (`.github/workflows/release.yml`), bundled 128x128/256x256 icons and 772x250/1544x500 banners, and interactive `docs/index.html`.
* Improvement: Added modular feature toggles, legacy Royal My Finance data importer, Bengali (`bn_BD`) `.po`/`.mo` translations, and full nonce/capability/prepared-SQL hardening.
