# NBU UONIA Index Fetcher — PHP (5.6 – 8.4)

## English

A zero-dependency **PHP (5.6 through 8.4)** script and library that fetches the **Ukrainian Overnight Index Average (UONIA)** live from the **National Bank of Ukraine API** (`https://bank.gov.ua/NBU_uonia?id_api=UONIA_UnsecLoansDepo&json`) **without storing any data in a database or local file**.

### About UONIA
- **What it is:** UONIA (*Ukrainian Overnight Index Average*) is the official UAH risk-free overnight benchmark interest rate published by the NBU, calculated from actual unsecured interbank overnight loan/deposit transactions (analogous to **ESTR** in EUR, **SOFR** in USD, or **SONIA** in GBP).
- **Where it is used:** Floating-rate corporate/interbank loan contracts, treasury transfer pricing, money-market analytics, and OIS/interest-rate derivative reference benchmarks.
- **API fields returned:**
  - `dt` — Calculation date (`DD.MM.YYYY`)
  - `id_api` — `UONIA_UnsecLoansDepo`
  - `value` — Benchmark rate (`%` per annum)
  - `special` — `'N'` for standard calculation (or contingency indicator)

### Requirements
- **PHP `5.6 – 8.4`**
- **Extensions:** `json` (built-in) and `curl` (recommended) or `allow_url_fopen` + `openssl`.
- **Ubuntu / Kubuntu install:**
  ```bash
  sudo apt update && sudo apt install -y php-cli php-curl
  ```

### Quickstart (CLI & Web)
```bash
# Latest UONIA rate
php uonia.php

# Historical date range and JSON output
php uonia.php --start=20261201 --end=20261210
php uonia.php --json

# Web mode
php -S localhost:8000 uonia.php
```

### Use as a PHP library
```php
<?php
require_once 'uonia.php';

$latest = uonia_fetch_rates('', '', 15);
echo $latest[0]['dt'] . ': ' . $latest[0]['value'] . "%\n";
```

---

## Українською

Скрипт та бібліотека на **PHP (від 5.6 до 8.4)** без зовнішніх залежностей для отримання **Українського індексу міжбанківських ставок овернайт (UONIA)** напряму з API **Національного банку України** (`https://bank.gov.ua/NBU_uonia?id_api=UONIA_UnsecLoansDepo&json`) **без збереження даних у базу даних чи локальний файл**.

### Про продукт UONIA
- **Що це:** UONIA (*Ukrainian Overnight Index Average*) — офіційний безризиковий індикатор вартості гривневих ресурсів овернайт, який НБУ розраховує за фактичними угодами міжбанківського незабезпеченого кредитування/депозитів (аналог **ESTR** для євро чи **SOFR** для долара США).
- **Де використовується:** Кредитні договори з плаваючою ставкою, казначейське ціноутворення, аналітика грошового ринку та деривативи (OIS).

### Швидкий старт
```bash
php uonia.php
php uonia.php --start=20261201 --end=20261210 --json
```

---

## License & Legal Notice / Ліцензія та правова інформація

- **Code License:** Released under the [Apache-2.0 License](./LICENSE) (see [NOTICE](./NOTICE) for required attribution to Ivan Dmytrenko and this repository).
- **Data Source:** UONIA benchmark values are retrieved live from the [National Bank of Ukraine Open Data API](https://bank.gov.ua/en/about/open-data) (`bank.gov.ua`). No NBU data is stored or redistributed in this repository.

## Related Projects

- [nbu-fx-rates-php](https://github.com/dmitrenkoivan/nbu-fx-rates-php) — PHP (5.0–8.4) official NBU exchange rates importer
- [nbu-currencies-parser-php](https://github.com/dmitrenkoivan/nbu-currencies-parser-php) — PHP (5.0–8.4) parser for active & historical NBU currency codes
- [ua-bank-lookup](https://github.com/dmitrenkoivan/ua-bank-lookup) — Live Ukrainian bank lookup via NBU (`bank.gov.ua`)
