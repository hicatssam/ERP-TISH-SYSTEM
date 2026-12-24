# Tish POS - handover

Status: development and local validation complete. Not deployed. Practical
testing on the Hostinger development environment comes before production.

Mandatory rules (unchanged):
- Keep cake and bakery modules disabled in Tish.
- Preserve financial integrity and payment idempotency.
- Do not weaken permissions, and do not delete failing tests to get past them.
- Do not deploy until validation is complete.

## Closed
- Hospitality: each mode (`append_item`, `convert_item`, `convert_order`) needs its own permission.
- Cancellation: `auto` needs the restore permission; every line is checked against the treatment the server chose.
- Confirmed quantities: lowering needs cancel + confirmed + restore + cancel-line permissions, and only while the line is queued.
- Unified edit: append, cancel and reduce are saved as one idempotent edit on the same order and invoice (`reduce_items`).
- Credit: editing an order can no longer open credit that creating it would refuse.
- Collection recovery: one request token = one payment; a lost answer is replayed.
- Kitchen: `addition_token` prints added items only and never falls back to the full ticket. Several unprinted edits share one ticket (comma separated tokens).
- Paid invoice stamp and invoice time (branch time zone, not UTC).
- OrderService merge reviewed; both parents' changes are present.

## Before production
- Run the migrations (`2026_12_12_180000`, `2026_12_23_231000`); both skip objects that already exist.
- `EnsureTishCashierWorkspace`, `TishPublicMenuErrors` and `TishPosCheckoutTrace` are not registered in `bootstrap/app.php`. Compare with the production file before replacing it.
- The default Cashier role has no `orders.update`, so unified edit is offered only after that permission is granted.

## Known gaps
- No view exists for `categories.show` and `orders.live-list` (HTTP 500; nothing links to them).
- The cashier role only reaches `restaurant.pos.*`, so attendance and the cash shift run from one POS button (`PosShiftService`, routes `restaurant.pos.shift*`). `PosInvoiceAccess` decides whose invoices a cashier sees: own, collected, and every unpaid one of the branch. Cash counts in the shift of whoever collected it.
- Stock work has three everyday pages: `inventory.entry` (write what is on the shelf; `StockEntryService` posts only the difference and settles pending POS sales of completed orders), `procurement.receive` (`QuickReceiptService` makes order, receipt, invoice and cash payment through their own services) and the waste dialog on `inventory.index`. All three post to the ledger (1200 against 3000, 6300, 5000 or 2000). The older `stock-counts` approval still posts no journal.
- Goods receipt and purchase return date inputs are still read as UTC.
- Some POS partials (live alerts, order preview, table picker) still use browser dialogs.
- The branch does not contain the newer commits of `main`.
