# Royal Personal Finance

<p align="center">
  <img src="assets/images/royal-personal-finance-772x250.jpg" alt="Royal Personal Finance Banner" width="772">
</p>

<p align="center">
  <a href="https://github.com/Royal-Technologies/royal-personal-finance/releases"><img src="https://img.shields.io/badge/version-26.12.01-10b981.svg" alt="Version"></a>
  <img src="https://img.shields.io/badge/Price-100%25%20Free%20%26%20Open%20Source-brightgreen.svg" alt="100% Free">
  <img src="https://img.shields.io/badge/license-GPL--2.0%2B-green.svg" alt="License">
  <img src="https://img.shields.io/badge/WordPress-6.0%2B-blue.svg" alt="WordPress">
  <img src="https://img.shields.io/badge/PHP-7.4%2B-purple.svg" alt="PHP">
  <img src="https://img.shields.io/badge/Auto--Updates-Supported-success.svg" alt="Auto-Updates">
</p>

---

## Overview

**Royal Personal Finance** is a 100% free, open-source Personal & Islamic Finance Manager for WordPress developed by [Royal Technologies](https://www.royaltechbd.com). Manage Qard Hasanah (interest-free loans), Cash/Bank/Mobile Banking accounts, Income & Expenses, Contact Party Ledgers, Assets, Investments, Commitments, and 2.5% Zakat from one unified WordPress Admin dashboard.

---

## Key Features

- **Live Financial Dashboard & WP Widget:** Real-time Liquid Balance, Period Income/Expense, Qard Receivable & Payable, Overdue Alerts, Assets, Investments, Net Worth, Estimated Zakat, and Chart.js trend visualizations.
- **Qard Hasanah (Given & Taken):** Partial and full installment payments, automatic remaining balance & overdue detection, optional account balance sync, loan forgiveness (`Sadaqah`), and PDF receipts.
- **Accounts & Transfers:** Track Cash, Bank Accounts, Mobile Banking (bKash/Nagad), Digital Wallets, and Credit Cards with atomic Account-to-Account transfers.
- **Unified Transaction Engine:** Record Income, Expenses, Transfers, and Qard/Zakat payments with automatic voucher generation and balance updates.
- **Contacts & Party Ledger:** Unified contacts with live Receivable, Payable, Net Balance, chronological ledger drawer, and PDF statements.
- **Assets & Investments:** Track physical/digital assets and investments (Mudarabah, stocks, mutual funds, Sukuk) with ROI (%) and Zakat eligibility flags.
- **Commitments:** Upcoming bills, installments, and pledges with due alerts.
- **Smart Zakat Calculator:** Auto-pull live wealth & deductible liabilities, compute Gold/Silver Nisab thresholds, calculate 2.5% Zakat, and log Zakat payments.
- **Reports, Print, CSV & PDF:** 8 comprehensive financial reports with Print, CSV backup exports, and Dompdf PDF downloads.
- **Modular Configuration & i18n:** Enable/disable modules individually, customize menu name/labels/colors, and switch seamlessly between English and Bengali (`bn_BD`).
- **Native GitHub Auto-Updates:** Automatically checks `Royal-Technologies/royal-personal-finance` for new releases and supports 1-click WordPress updates.

---

## Installation

### From GitHub Releases (Recommended)
1. Download `royal-personal-finance.zip` from [GitHub Releases](https://github.com/Royal-Technologies/royal-personal-finance/releases).
2. In your WordPress Admin panel, go to **Plugins &rarr; Add New &rarr; Upload Plugin**.
3. Choose `royal-personal-finance.zip`, click **Install Now**, and then **Activate Plugin**.

### Via Git Clone
```bash
cd wp-content/plugins/
git clone https://github.com/Royal-Technologies/royal-personal-finance.git
cd royal-personal-finance
composer install --no-dev --optimize-autoloader
```

---

## Automatic Updates

Royal Personal Finance connects directly to this public GitHub repository (`https://github.com/Royal-Technologies/royal-personal-finance`):
- WordPress automatically checks `royal-personal-finance.json` for new versions.
- When a new release is published, an update notice appears under **Plugins &rarr; Installed Plugins** with full changelog details in **View Details**.
- You can enable WordPress **Automatic Updates** to keep the plugin updated seamlessly.

---

## License & Credits

- **License:** GPLv2 or later
- **Author:** [Royal Technologies](https://www.royaltechbd.com)
- **Repository:** [https://github.com/Royal-Technologies/royal-personal-finance](https://github.com/Royal-Technologies/royal-personal-finance)
