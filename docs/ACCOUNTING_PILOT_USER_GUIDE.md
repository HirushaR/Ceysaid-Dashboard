# Ceysaid Accounting Pilot User Guide

Version 1.0 · 11 November 2026

This guide covers the accounting pilot implemented in the Ceysaid CRM. It is intended for Account users who prepare transactions, Admin users who approve them, and administrators who enable the feature on a local or staging environment.

The pilot follows a group-tour booking from enrollment through customer receipts, advance billing when contractually due, delivery, supplier cost accruals and period closing. Amounts are in LKR and exclude tax. Dates follow Sri Lanka business time, Asia/Colombo.

**Access and responsibilities**

| Task | Account user | Admin user |
|---|---|---|
| Enroll a booking | Yes | Yes |
| Record a customer receipt | Yes | Yes |
| Submit a journal | Yes | Yes |
| Approve or reject another user's journal | — | Yes |
| View pilot reports | Yes | Yes |
| Close a pilot period | — | Yes |

An approver must be different from the person who submitted the journal. For receipt approval, the approver must also be different from the person who originally recorded the receipt. The usual arrangement is one Account user preparing transactions and one Admin user reviewing them.

**1. Enable the feature**

The application administrator completes this step in the local or staging environment being tested.

1. Deploy the application version containing the accounting pilot.
2. Open the application's `.env` file and set the following values.

   ```dotenv
   ACCOUNTING_PILOT_ENABLED=true
   ACCOUNTING_PILOT_START_DATE=2026-10-01
   ```

3. Run the following commands from the application directory.

   ```bash
   php artisan migrate
   php artisan config:clear
   php artisan route:clear
   php artisan route:list --name=accounting
   ```

4. Confirm that the route list includes both `admin.accounting-pilot.index` and `admin.invoices.accounting`.
5. Sign in as an Account or Admin user. Look for **Accounting Pilot** under Finance and **Booking accounting** on an invoice's details page.

The example cut-off, 1 October 2026, allows eligible activity from October onward. Choose the cut-off before starting the pilot. It is saved when the pilot first uses its accounting state, which can include recording a receipt while the feature is enabled. Later changes to the configured date are blocked once that original date has been saved. Contact application support if the saved date needs review.

A date setting alone does not import historic payments or opening balances. Bookings must pass the enrollment checks below.

**2. Choose an eligible booking**

Before recording any receipts, check the booking and its linked tour.

- The invoice belongs to a group lead and is linked to a tour.
- The tour currency is LKR.
- Both departure and return dates are present and fall in the same calendar month.
- The return date is on or after departure, and the tour is active.
- The invoice date is on or after the pilot cut-off, on or before today, and on or before departure.
- The invoice date falls in an open pilot accounting period.
- The booking value is positive.
- The invoice has no recorded customer payments or carried payment amount.
- The lead has no other enrolled booking request.
- Finance has approved principal treatment, recognition at delivery and the tax-exclusive handling used for this pilot.

Finalize the amount, booking details and tour dates before enrollment. Enrollment locks invoice editing and saves the contract value and tour dates used by the pilot.

**3. Enroll the booking**

1. Open the invoice's details page.
2. Click **Booking accounting**.
3. In **Approved policy reference**, enter the reference to finance's approval and the basis for the selected accounting treatment.
4. Click **Enroll booking**.
5. Check the displayed booking value and travel dates.

An illustrative policy reference is “Finance approval FIN-POL-014, principal group tour, recognition at verified return, tax-exclusive staging case.” Replace it with the actual reference for the booking.

Enrollment creates the booking record in the pilot. Journals are created through the submission and approval steps that follow. The invoice PDF for an enrolled booking is labelled **Booking payment request** and shows its booking value, payments recorded and remaining booking amount.

**4. Record and submit a customer receipt**

1. Return to the invoice's details page using **Booking details**.
2. Click **Record receipt**.
3. Enter the actual payment amount and date.
4. Select **Cash** or **Bank transfer** and choose the active account that received the funds.
5. Add the payment reference or relevant notes, then click **Record receipt**.
6. Return to **Booking accounting**.
7. Under **Submit for approval**, select **Verified customer receipt**.
8. Select the payment under **Recorded receipt**.
9. Enter an **Evidence reference**, such as the bank statement transaction reference or verified cash record.
10. Click **Submit journal**.

The receipt appears in the operational invoice and payment records when it is recorded. Its pilot journal affects the accounting reports after approval. The journal uses the receipt's original payment date, amount and receiving account.

Where a billed receivable exists, the payment reduces that receivable. Otherwise it increases customer advances. A receipt before delivery can therefore increase cash while revenue remains zero.

Check receipt details carefully before saving. Pilot receipts are locked against editing, and the recorded amount must fit within the invoice's remaining balance. Use amounts such as `100000.00`, with up to two decimal places. The pilot supports cash and bank transfers to active accounts.

**5. Submit unconditional advance billing when applicable**

Use this event when the contract makes the remaining booking amount unconditionally due before delivery. Finance should verify the billing trigger and retain its evidence.

1. Open **Booking accounting**.
2. Select **Unconditional advance billing**.
3. Enter the date the remaining amount became unconditionally due.
4. Enter the contractual or billing evidence reference.
5. Click **Submit journal** and arrange Admin approval.

The pilot calculates the billing amount from the booking value less the contract liability already posted. If LKR 100,000 has been received and posted against a LKR 350,000 booking, advance billing creates a LKR 250,000 receivable and increases the contract liability by LKR 250,000. Revenue remains zero until delivery recognition.

One advance-billing journal is supported per booking. Its date must be on or before the enrolled return date. Fully prepaid bookings can proceed to delivery recognition once all receipt journals have been posted.

**6. Review and approve journals**

Only one journal can await review for a booking at a time. Review that journal before submitting the next event for the same booking.

1. Sign in as a separate Admin user.
2. Open **Finance → Accounting Pilot**.
3. Find the booking under **Awaiting approval** and click its reference.
4. Review the event, posting date, evidence, preparer, supplier where applicable, and debit and credit preview.
5. For receipts, use **Download source receipt** and compare the details with verified bank or cash evidence.
6. Click **Approve and post**, then confirm.

The journal status changes to **Posted** and its amounts become available in pilot reports. Repeating approval of the same journal or reprinting its receipt retains the original posting.

If a submitted journal needs correction, enter a **Rejection reason** and click **Reject**. The rejected journal remains visible with its reason. The preparer can submit a replacement using the correct details and evidence. Rejection does not edit the underlying receipt.

**7. Recognise the delivered tour**

Before submission, confirm that all promised services covered by the approved pilot policy have been delivered, the enrolled return date has arrived, and all receipts or advance billing needed to cover the full booking value have posted.

1. Open the linked tour from the Tours workspace and set its status to **Departed** after verifying delivery.
2. Open the booking's **Booking accounting** page.
3. Select **Recognise delivered tour**.
4. Set **Posting date** to the enrolled return date.
5. Enter the delivery evidence reference.
6. Click **Submit journal** and arrange Admin approval.

Recognition releases the full contract liability into group tour revenue. It is supported once per booking. The tour's current return date must match the return date saved at enrollment.

For a receipt dated after the return date, post delivery first. An outstanding billed receivable can then be settled by that later receipt. If the booking requires recognition before it has been fully received or advance-billed, ask finance and application support to review its suitability for this pilot.

**8. Accrue supplier costs**

Use an accrual for supported tour costs already incurred, with evidence of the service or a documented estimate.

1. Open **Booking accounting**.
2. Select **Accrue supplier cost**.
3. Enter the date the cost was incurred, on or after the enrolled departure date.
4. Select the supplier.
5. Enter **Cost incurred (LKR)**, for example `280000.00`.
6. Enter the service or estimate evidence under **Evidence reference**.
7. Click **Submit journal** and arrange Admin approval.

Posting increases direct tour costs and accrued tour cost liabilities. The pilot supports one consolidated accrual per supplier per booking. Confirm the complete amount and evidence before approval.

Supplier bill matching, clearing an accrual against a later bill, and supplier settlements require the next implementation stage. Coordinate these records with finance's existing accounts during the pilot.

**9. Read the reports**

Open **Finance → Accounting Pilot**, choose an **As of** date, and click **Run report**. Report balances include posted pilot journals through that date.

| Report area | How to use it |
|---|---|
| Trial balance | Review debit and credit movements and each account's net balance. Total debit and credit movements should agree. A negative net value represents a credit balance. |
| Customer balances by booking | Review each booking's receivable and advance or contract liability. Click a booking reference to inspect its journals. |
| Accrued tour costs by supplier | Review supplier accrual balances and their total. |
| Awaiting approval | Open journals requiring review. This list shows pending work across all dates. |
| Receipts and delivery to review | Resolve unposted receipts and recognition due through the selected report date. |

The pilot trial balance covers the enrolled bookings and supported events. Company-wide opening balances, expenses and other transactions need the broader accounting rollout before these reports can be used as complete company accounts. Source receipts can be downloaded from their booking journal cards.

**10. Close a pilot period**

An Admin user completes the close after reviewing receipt evidence, delivery, supplier costs and reconciliations.

1. Run the reports through the proposed month-end date.
2. Review and resolve **Awaiting approval** items dated through that date.
3. Resolve **Unposted receipt** and **Recognition due** items through that date.
4. Check supplier cost completeness and supporting evidence.
5. In **Close pilot through month end**, enter the **Month-end date**.
6. Enter the **Reconciliation and approval reference**.
7. Click **Close pilot period** and confirm.
8. Check the **Closed through** date at the top of the page.

The closing date must be a calendar month end earlier than today, on or after the cut-off, and later than the existing closed-through date. For example, on 11 November 2026, October activity can be reviewed for a close through 31 October 2026.

The system checks pending journals, unposted receipts, tours due for recognition, trial balance equality, receipt totals against pilot cash, and approved accrual totals against the accrual control account. It records the close reference and a trial balance snapshot in the audit log.

Closing blocks pilot postings and new pilot receipt dates on or before the closed-through date. The close screen's date is independent of the report's **As of** date, so verify both before confirming. Reopening and posted-journal reversals require further implementation. Report mistakes in posted entries or a closed period to finance and application support.

**11. Walk through an example on staging**

The following figures are illustrative. Use an eligible staging booking, an open October period and a cut-off of 1 October 2026 or earlier.

| Item | Example value |
|---|---|
| Invoice date | 2 October 2026 |
| Booking value | LKR 350,000 |
| Departure | 24 October 2026 |
| Return | 28 October 2026 |
| First receipt | LKR 100,000 on 5 October 2026 |
| Second receipt | LKR 250,000 on 20 October 2026 |
| Supplier cost incurred | LKR 280,000 on 28 October 2026 |

1. Enroll the unpaid booking before recording either receipt.
2. Record, submit and approve the first receipt. Run the report as of 10 October. Expect LKR 100,000 in the receiving account, LKR 100,000 in customer advances and zero tour revenue.
3. Record, submit and approve the second receipt. The advance balance becomes LKR 350,000.
4. Verify delivery, set the tour to **Departed**, and submit and approve recognition dated 28 October. The advance balance becomes zero and revenue becomes LKR 350,000.
5. Submit and approve the supplier accrual dated 28 October. Direct tour costs and accrued tour costs become LKR 280,000 each.
6. Review the report through 31 October. The revenue less direct costs is LKR 70,000, before other expenses and tax. Cash remains LKR 350,000 in this example because supplier settlement is outside this walkthrough.
7. Complete the reconciliations and close through 31 October.

As a separate billing example, a LKR 350,000 advance-billing journal followed by a LKR 100,000 receipt leaves LKR 250,000 in receivables and LKR 350,000 in contract liabilities before delivery. Use a separate eligible booking for that walkthrough.

**12. Resolve common problems**

| What you see | What to check or do |
|---|---|
| Accounting Pilot or Booking accounting is missing | Confirm the feature flag, configured cut-off, deployed application version, and Account or Admin role. Refresh configuration after changing `.env`. |
| Route `admin.accounting-pilot.index` is missing | Run `php artisan route:clear`, then `php artisan route:list --name=accounting` in the affected application's directory. If the route is still absent, deploy the version containing the pilot routes. |
| The configured start date differs from the original cut-off | Restore the saved cut-off setting and contact support about any requested change. |
| Enrollment is rejected | Check the group lead, linked LKR tour, dates, positive booking amount, payment history, open period and existing enrollment for the lead. |
| The submission form is hidden | Arrange approval or rejection of the booking's pending journal. |
| A recorded receipt is absent from the selector | Check its invoice. Receipts already submitted or posted are excluded from the available list. A rejected receipt journal releases its receipt for resubmission. |
| Approval is forbidden | Use an Admin who neither submitted the journal nor, for receipt approval, recorded the original payment. |
| A receipt uses an unsupported method or account | Use a verified cash or bank transfer receipt and an active receiving account. Ask support to review an incorrectly saved receipt. |
| An earlier receipt must be posted first | Have the pending journal rejected if necessary, post the earlier receipt, then resubmit the later event. Process customer events in posting-date order. |
| The pilot accounting period is closed | Review the source date with finance. Corrections to closed history need support review. |
| Recognition is blocked | Check delivery evidence, Departed status, the original return date, earlier receipts and full coverage of the contract value by posted receipts or billing. |
| A source already has a journal | Inspect the existing journal. Duplicate billing, recognition or consolidated supplier accrual entries are restricted. |
| Period closing is blocked | Resolve the listed pending journals, receipts, recognition and reconciliation differences through the closing date. |

When requesting support, provide the booking reference, journal or receipt number, posting date, exact message and the action attempted.

**Current coverage**

The pilot supports cash and bank transfer receipts, one advance-billing event and one delivery recognition per booking, consolidated supplier accruals, journal approval, reports and period locking for eligible LKR group tours. Tax handling, historic opening-balance migration, foreign currency, agency accounting, tours spanning calendar months, refunds, cancellations, posted corrections, supplier bill matching and settlement, period reopening and report exports require additional implementation.
