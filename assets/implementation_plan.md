# Fix Remaining Schema Issues in `jmc.sql`

Apply the remaining corrections to the new normalized schema after the user's partial updates.

## What Was Already Fixed ✅

| Item | Status |
|---|---|
| `company.name` / `description` types | ✅ Fixed |
| `department.name` / `description` types | ✅ Fixed |
| `jmc_data.tel` → `varchar(20)` | ✅ Fixed |
| `medi_rep.tel` → `varchar(20)`, typo `discription` | ✅ Fixed |
| `patient.loyalty_card_number` → `DEFAULT NULL` | ✅ Fixed |
| `patient.tel` → `varchar(20)` | ✅ Fixed |
| `pharmacy_print_status.updated_at` → `timestamp` | ✅ Fixed |
| `stock.expire_date` added | ✅ Fixed |
| `cashier.payment_method_id` UNIQUE → regular KEY | ✅ Fixed |
| Duplicate index `reg_user_id` on `medical_session` | ✅ Fixed |

---

## User Review Required

> [!CAUTION]
> Item #1 below is a **newly introduced bug** from the latest edit — it will silently corrupt data (overwriting creation timestamps on every record update). Must be fixed before using the schema.

> [!IMPORTANT]
> Items #3 and #4 (`allergies`, `medical_history`, `appointment_time`) are **clinical data fields**. Confirm whether you want to store these as simple text columns on existing tables, or as separate normalized tables. The plan below uses the simpler approach (columns) since you are already using a flat-text approach in the old system.

---

## Proposed Changes

### 1. `department` Table — Newly Introduced Bug in `created_at`

#### [MODIFY] [jmc.sql](file:///c:/xampp/htdocs/Jeewaka-Medical-Center-New/schema/jmc.sql)

You changed `department.created_at` to include `ON UPDATE current_timestamp()` — this is wrong. A `created_at` field must **never** auto-update after the row is created. Right now, every time a department name is edited, the original creation time would be silently overwritten.

```diff
- `created_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
+ `created_at` timestamp NOT NULL DEFAULT current_timestamp()
```

---

### 2. `company.tel` — Still `int(11)`

#### [MODIFY] [jmc.sql](file:///c:/xampp/htdocs/Jeewaka-Medical-Center-New/schema/jmc.sql)

`jmc_data.tel` and `patient.tel` and `medi_rep.tel` were all fixed, but `company.tel` was missed.

```diff
- `tel` int(11) DEFAULT NULL,
+ `tel` varchar(20) DEFAULT NULL,
```

---

### 3. `patient` Table — Missing Clinical Fields

#### [MODIFY] [jmc.sql](file:///c:/xampp/htdocs/Jeewaka-Medical-Center-New/schema/jmc.sql)

`allergies` and `medical_history` are core clinical data for a medical centre — every prescription and consultation depends on knowing them. Currently there is no place in the entire schema to store them.

```diff
  `gender` tinyint(4) NOT NULL,
+ `allergies` text DEFAULT NULL,
+ `medical_history` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
```

---

### 4. `medical_session` — Missing Appointment Time

#### [MODIFY] [jmc.sql](file:///c:/xampp/htdocs/Jeewaka-Medical-Center-New/schema/jmc.sql)

The old system tracked an appointment slot for each session. Without this, you cannot answer "what time is this patient's appointment?" or build a daily session schedule.

```diff
  `status` tinyint(4) NOT NULL DEFAULT 1
+ `appointment_time` datetime DEFAULT NULL,
```

---

### 5. `stock` — Missing Link to `grn_items`

#### [MODIFY] [jmc.sql](file:///c:/xampp/htdocs/Jeewaka-Medical-Center-New/schema/jmc.sql)

`stock` now has `expire_date` (good), but there is still no FK to `grn_items`. Without this link you cannot trace which GRN purchase a stock batch came from, and you cannot support FIFO/FEFO (First Expired First Out) dispensing correctly.

Add the column + FK constraint:
```diff
  `quantity` double NOT NULL,
  `expire_date` date NOT NULL,
+ `grn_item_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
```

And in the constraints section:
```diff
  ADD CONSTRAINT `rel_medicine_id` FOREIGN KEY (`medicine_id`) REFERENCES `medicine` (`id`) ON UPDATE CASCADE;
+ ALTER TABLE `stock`
+   ADD CONSTRAINT `fk_stock_grn_item` FOREIGN KEY (`grn_item_id`) REFERENCES `grn_items` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;
```

---

### 6. `rep_item` — Missing Foreign Key Constraints

#### [MODIFY] [jmc.sql](file:///c:/xampp/htdocs/Jeewaka-Medical-Center-New/schema/jmc.sql)

`rep_item` has `rep_id` and `medi_id` columns referencing other tables, but unlike every other relationship table in this schema, **no FK constraints are declared**. This means orphan records can be created freely.

Add indexes in the indexes section:
```diff
  ALTER TABLE `rep_item`
-   ADD PRIMARY KEY (`id`);
+   ADD PRIMARY KEY (`id`),
+   ADD KEY `rep_id` (`rep_id`),
+   ADD KEY `medi_id` (`medi_id`);
```

Add constraints in the constraints section (after `stock` constraint block):
```sql
-- Constraints for table `rep_item`
ALTER TABLE `rep_item`
  ADD CONSTRAINT `fk_rep_item_rep` FOREIGN KEY (`rep_id`) REFERENCES `medi_rep` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_rep_item_medi` FOREIGN KEY (`medi_id`) REFERENCES `medicine` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;
```

---

### 7. Remaining Typos

#### [MODIFY] [jmc.sql](file:///c:/xampp/htdocs/Jeewaka-Medical-Center-New/schema/jmc.sql)

Two table names still have typos. These won't break the DB but will be confusing forever:

| Current Name | Correct Name |
|---|---|
| `medi_rep_sponcer` | `medi_rep_sponsor` |
| `order_forcast` | `order_forecast` |

Rename everywhere the name appears (CREATE TABLE, ALTER TABLE indexes, ALTER TABLE AUTO_INCREMENT, ALTER TABLE constraints — 3 places each).

---

## Verification Plan

### Manual Verification
1. Import `jmc.sql` into a fresh MariaDB instance via phpMyAdmin or CLI: `mysql -u root jmc < jmc.sql`
2. Confirm no import errors
3. Check `SHOW CREATE TABLE department` — verify `created_at` has no `ON UPDATE`
4. Check `SHOW CREATE TABLE patient` — verify `allergies` and `medical_history` columns exist
5. Check `SHOW CREATE TABLE rep_item` — verify FK constraints exist
6. Check `SHOW CREATE TABLE stock` — verify `grn_item_id` column and FK exist
7. Try inserting a patient **without** a `loyalty_card_number` — should succeed
8. Insert two cashier records with the same `payment_method_id` — should succeed (no longer UNIQUE)
