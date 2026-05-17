# CRJ Caching System — Development Session Notes

**Date:** May 15, 2026  
**Branch:** `feature/crj-cache`  
**Repo:** `Eternal-Gardens-MIS/finance-api`

---

## Objective

Implement a CRJ (Cash Receipts Journal) caching system with:

- Auto-warm at 7AM daily
- 12-hour cooldown between warms
- File-cached PDFs and query results

---

## Stack

- **Framework:** Laravel 10 / PHP 8.1
- **Database:** SQL Server (`tfinance`, `pis`, `IARS_{brcode}`)
- **Cache Driver:** File-based (`CACHE_DRIVER=file`)
- **PDF Library:** `barryvdh/laravel-dompdf ^2.2`, landscape folio

### Branch Routing Rules

| Branch                      | Controller   |
| --------------------------- | ------------ |
| `002`, `004`, `011` (Crypt) | `crjprint11` |
| `018`                       | `IARS` DB    |

---

## Files Created / Modified

### Created

| File                                                   | Description                                                                           |
| ------------------------------------------------------ | ------------------------------------------------------------------------------------- |
| `app/Services/Finance/CRJCacheService.php`             | Cache service — Layer 1 (lookups), Layer 2 (view data), Layer 3 (PDF), cooldown logic |
| `app/Console/Commands/CRJCacheCommand.php`             | Artisan command `crj:cache {--brcode=} {--period=} {--force}`                         |
| `app/Http/Controllers/Finance/.../CRJ/CachingCtrl.php` | HTTP endpoints: status / warm / clear                                                 |
| `test_extract.php`                                     | Local test script (created/modified during debugging)                                 |

### Modified

| File                                                                       | Change                                                          |
| -------------------------------------------------------------------------- | --------------------------------------------------------------- |
| `app/Http/Controllers/Finance/.../CRJ/Printing/CRJPrintingExpandCtrl.php`  | Stripped UTF-8 BOM (caused "Namespace declaration" fatal error) |
| `app/Http/Controllers/Finance/.../CRJ/Printing/CRJPrinting11_09182018.php` | Stripped UTF-8 BOM                                              |
| `routes/kerby_routes.php`                                                  | Cache routes confirmed present                                  |

---

## Cache Routes

```
GET    api/accounts-receivable/crj/cache/status
POST   api/accounts-receivable/crj/cache/warm
DELETE api/accounts-receivable/crj/cache/clear
```

---

## Issues Encountered & Resolutions

### 1. UTF-8 BOM on PHP Controllers

**Symptom:** `Fatal error: Namespace declaration`  
**Cause:** BOM bytes at file start  
**Fix:** Stripped via PowerShell byte manipulation

### 2. `curl` in PowerShell

**Symptom:** `curl` aliased to `Invoke-WebRequest`, breaking JSON requests  
**Fix:** Use `curl.exe` explicitly; escape JSON: `-d "{\"key\":\"val\"}"`

### 3. Validation Error on Warm Endpoint

**Symptom:** 422 Unprocessable Entity  
**Cause:** Sent params as query string on a POST route  
**Fix:** Send `company_code`, `brcode`, `start_period`, `end_period`, `user_id` in JSON body

### 4. Cache Files Missing for `brcode=002, period=2026-03`

**Symptom:** `Get-ChildItem storage\app\crj-cache\002\2026-03\` → exit code 1  
**Possible Cause:** `storeViewData()` path mismatch or extraction returned empty  
**Status:** Under investigation

### 5. Hang on `brcode=002, period=2024-08`

**Symptom:** Command prints `[002] Warming...` then terminal exits without completing  
**Possible Cause:** DB query timeout or very large dataset for that period  
**Status:** **Active bug — unresolved**

---

## Test Results

| Branch | Period    | Result                                                         |
| ------ | --------- | -------------------------------------------------------------- |
| `002`  | `2026-05` | ✅ SUCCESS (minor: "Unknown extraction error" note, non-fatal) |
| `004`  | `2026-05` | ✅ SUCCESS (exit 0)                                            |
| `002`  | `2026-03` | ⚠️ Ran but no cache files found                                |
| `002`  | `2024-08` | ❌ HANGING                                                     |

---

## Continuation Plan

1. **Fix hang on 2024-08**
    - Check `CRJHead` / related tables for heavy data on that period
    - Consider adding query timeout or governor limit
    - Try a known-small period first to isolate

2. **Debug missing cache for 2026-03**
    - Trace `storeViewData()` — verify path is being created
    - Check if extraction returns empty result set

3. **Restart serve**

    ```bash
    php artisan serve --port=8000
    ```

4. **Test print endpoint via HTTP**

    ```bash
    curl -X POST http://127.0.0.1:8000/api/accounts-receivable/crj/print/crjprint11 \
      -H "Content-Type: application/json" \
      -H "Accept: application/json" \
      -d '{"company_code":"001","brcode":"002","start_period":"2026-05-01","end_period":"2026-05-31","user_id":"1462"}' \
      --output test.pdf
    ```

5. **Verify cache hit** on print after warm succeeds

6. **Check integration status** of `CRJPrinting11Ctrl.php` and `CRJPrinting2Ctrl.php`

---

## Storage Path Convention

```
storage/app/crj-cache/{brcode}/{period}/
```

Uses `storage_path('app/' . $relativePath)` — BOM/Intelephense-safe pattern.
