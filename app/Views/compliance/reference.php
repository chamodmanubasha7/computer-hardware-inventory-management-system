<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?php
$review = '<span class="order-badge order-badge--pending">Legal review needed</span>';
$link = static fn (string $url, string $label) => '<a href="' . esc($url, 'attr') . '" target="_blank" rel="noopener">' . esc($label) . '</a>';
?>
<div class="page-heading">
    <div>
        <a class="back-link mb-3" href="<?= site_url('admin/legal') ?>"><i class="bi bi-arrow-left" aria-hidden="true"></i><span>COMPLIANCE &amp; LEGAL</span></a>
        <div class="page-kicker mt-2">INTERNAL · ADMIN ONLY</div>
        <h1>LEGAL REFERENCE.</h1>
        <p>The laws and directions this store's features were built against, with official sources, what the website does for each, and what still needs a decision or professional advice. Researched 15 December 2026. This is not legal advice; laws change, so re-check the sources before relying on them.</p>
    </div>
</div>

<div class="app-card mb-4 legal-ref">
    <h2 class="h5">1. Consumer Affairs Authority Act, No. 9 of 2003</h2>
    <p class="small text-muted">Source: <?= $link('https://documents.gov.lk/view/acts/2003/3/09-2003_E.pdf', 'Act text, Department of Government Printing') ?>. Status: in force.</p>
    <p>The general consumer protection law. The CAA issues directions under section 10, including Direction No. 91 below.</p>
    <p><strong>Website:</strong> accurate product and price information, invoices for every order, complaints system, business information page. <?= $review ?> Review the Act's provisions on warranties, misleading representations and price display against your actual practices.</p>
</div>

<div class="app-card mb-4 legal-ref">
    <h2 class="h5">2. CAA Special Direction No. 91 — e-commerce</h2>
    <p class="small text-muted">Source: <?= $link('https://caa.gov.lk/web/images/Direction/English/sec10/91_E.pdf', 'Gazette Extraordinary No. 2332/15 of 17 May 2023 (CAA website)') ?>. Issued under section 10(1)(b)(ii) of the CAA Act. Applies to any "e-commerce entity" — including an "Online Seller" selling through its own website.</p>
    <div class="table-responsive">
        <table class="table table-sm align-middle">
            <thead><tr><th scope="col">Direction (summary of the gazette text)</th><th scope="col">How this website addresses it</th></tr></thead>
            <tbody>
                <tr><td>Pre-purchase (1): no deceptive or misleading advertising; clear offer conditions; the actual purchasing price is the posted price; no disclaimers to counter false pricing claims.</td><td>Product price shown is the price charged; checkout re-checks prices; no discounts, offers or "was" prices exist in the system.</td></tr>
                <tr><td>Pre-purchase (2): easy procedures to opt in/out of unsolicited commercial email/SMS.</td><td>The store sends only order-related emails, no marketing. If marketing is added later, an opt-in/opt-out is needed first.</td></tr>
                <tr><td>Pre-purchase (3): fair and transparent rating and review mechanism; no false or paid reviews; disclose incentives; treat negative reviews equally.</td><td>The website has no reviews or ratings. None are displayed.</td></tr>
                <tr><td>Pre-purchase (4): non-misleading business information; accessible communication mechanism.</td><td>Contact &amp; Business Information page; complaints system; footer links.</td></tr>
                <tr><td>Pre-purchase (5): send a privacy statement when obtaining personal data; let consumers access, review and edit their profile data.</td><td>Privacy notice on the registration and checkout pages (when the Privacy Policy is published); Account Settings to view and edit details.</td></tr>
                <tr><td>Purchase (1): opportunity to review an order summary before confirmation.</td><td>Checkout shows items, quantities, unit prices, subtotal, delivery, tax line, total, payment method and delivery address before "Place order".</td></tr>
                <tr><td>Purchase (2): transparent terms; durable record of the transaction; receipt with price and charges, payment method, delivery terms, withdrawal/cancellation/return/refund/warranty conditions, privacy policy, dispute resolution information.</td><td>Checkout acceptance of the published Terms, Return &amp; Refund and Cancellation policies (version recorded per order); invoice per order, downloadable as PDF and emailed; order page lists the accepted versions and links to policies.</td></tr>
                <tr><td>Purchase (3): easy payment mechanisms with security commensurate with the risks.</td><td>Cash on delivery and bank transfer; no card data handled; receipts stored privately with access control.</td></tr>
                <tr><td>Purchase (4): delivery and pricing summary before confirmation; reliable logistics; deliver without unreasonable delay.</td><td>Delivery charge shown at checkout; Shipping &amp; Delivery Policy. <?= $review ?> Delivery areas, times and providers are business decisions to complete.</td></tr>
                <tr><td>Purchase (5): "where appropriate and practicable" offer an opportunity to withdraw from a confirmed transaction (cooling-off). No number of days is stated in the Direction.</td><td>Online cancellation while Pending; Cancellation Policy. <?= $review ?> Decide whether and how confirmed orders can be withdrawn.</td></tr>
                <tr><td>Purchase (6): lawful, transparent, fair data practices; reasonable security; clear, prominently displayed privacy policy.</td><td>Privacy Policy (footer, registration, checkout); role-based access control; private file storage; cookie consent.</td></tr>
                <tr><td>Post-purchase (1): goods sold subject to implied warranties of merchantability and fitness for purpose; "as is" sales still liable for dangerous items causing injury.</td><td>Warranty &amp; Guarantee Policy states implied warranties; product page shows sale condition (New / Used / Refurbished) and warranty.</td></tr>
                <tr><td>Post-purchase (2): awareness and disclosure of product safety requirements; help resolve safety issues; consumer feedback mechanism.</td><td>Optional safety information per product; complaints system (incl. product defects); safety note in Warranty and Complaints policies.</td></tr>
            </tbody>
        </table>
    </div>
</div>

<div class="app-card mb-4 legal-ref">
    <h2 class="h5">3. Personal Data Protection Act, No. 9 of 2022 (as amended by Act No. 22 of 2025)</h2>
    <p class="small text-muted">Sources: <?= $link('https://www.dpa.gov.lk/', 'Data Protection Authority of Sri Lanka') ?>; <?= $link('https://www.dpa.gov.lk/Gazet/2498-16_E.pdf', 'Gazette Extraordinary No. 2498/16 of 22 July 2026') ?>; <?= $link('https://www.parliament.lk/uploads/acts/gbills/english/6384.pdf', 'Amendment Act No. 22 of 2025 (Parliament)') ?>.</p>
    <ul>
        <li><strong>Gazette No. 2498/16</strong> (Order of 13 July 2026, verified from the gazette text): appoints <strong>1 January 2027</strong> for sections 2 and 3, Part I (processing of personal data) and Part III (controllers and processors). <strong>These are not yet in force</strong> on 15 December 2026.</li>
        <li>Parts establishing the Data Protection Authority are already in operation (2023, per the DPA website; secondary sources cite Gazettes 2341/59 and 2366/08 — not verified from the gazette text).</li>
        <li>Part II (rights of data subjects) and the penalties part: no commencement date found in the sources checked. <?= $review ?> Confirm the current status with the DPA.</li>
        <li>The amendment's detailed obligations (lawful basis, notices, rights response periods, breach notification, Data Protection Officer, cross-border transfers) were read only from secondary commentary. <?= $review ?></li>
    </ul>
    <p><strong>Preparing for 1 January 2027 (implemented or documented here):</strong> privacy notice describing actual processing; role-based access control; private storage of receipts, invoices and complaint files; customers can view and edit their profile and see their orders, invoices and complaints; cookie consent with records; audit log of actions. <strong>Still to decide:</strong> retention periods, a process for data-subject requests, Data Protection Officer appointment, and the breach response below.</p>
</div>

<div class="app-card mb-4 legal-ref">
    <h2 class="h5">4. Electronic Transactions Act, No. 19 of 2006 (amended by Act No. 25 of 2017)</h2>
    <p class="small text-muted">Sources: <?= $link('https://www.documents.gov.lk/view/acts/2017/11/25-2017_E.pdf', 'Amendment Act No. 25 of 2017 (Department of Government Printing)') ?>; <?= $link('https://www.icta.lk/resources/legal', 'ICTA legal resources') ?>. Status: in force.</p>
    <p>Gives legal recognition to electronic records, communications and contracts. <strong>Website:</strong> electronic order confirmation and invoice (web, PDF, email), order event history, invoice email delivery log, and acceptance records (document version, time, customer, order). <?= $review ?> Confirm record-keeping periods and any formal requirements for your transactions.</p>
</div>

<div class="app-card mb-4 legal-ref">
    <h2 class="h5">5. International rules (e.g. EU GDPR)</h2>
    <p>The store prices in LKR and its delivery is configured for Sri Lanka. Rules such as the GDPR apply by territorial scope (for example offering goods to people in the EU). They have <strong>not</strong> been applied automatically. <?= $review ?> If the store starts targeting customers outside Sri Lanka, review the rules of those countries first.</p>
</div>

<div class="app-card mb-4 legal-ref">
    <h2 class="h5">Data breach response procedure (internal draft)</h2>
    <p class="small text-muted"><?= $review ?> Notification duties and time limits under the PDPA must be confirmed before 1 January 2027.</p>
    <ol>
        <li>Contain: disable affected accounts, rotate passwords and keys (including the email App Password in <code>.env</code>), take affected services offline if needed.</li>
        <li>Assess: what data, whose, how many people, how it happened. Use the audit log (Audit Reports) and server logs. Keep a written record of findings and decisions.</li>
        <li>Notify: decide with legal advice whether and when to notify the Data Protection Authority and affected customers, and what to tell them.</li>
        <li>Recover and prevent: fix the cause, restore from backups if needed, and review access rights.</li>
    </ol>
</div>

<div class="app-card legal-ref">
    <h2 class="h5">Data held by the system (for retention planning)</h2>
    <div class="table-responsive">
        <table class="table table-sm mb-0">
            <thead><tr><th scope="col">Data</th><th scope="col">Where</th><th scope="col">Currently kept</th></tr></thead>
            <tbody>
                <tr><td>Accounts (name, email, phone, password hash)</td><td>users</td><td>Until deleted (accounts are soft-deleted)</td></tr>
                <tr><td>Orders, delivery addresses, order history</td><td>orders, order_items, order_events</td><td>Indefinitely</td></tr>
                <tr><td>Invoices and invoice PDFs</td><td>invoices, invoice_items, writable/invoices</td><td>Indefinitely</td></tr>
                <tr><td>Bank transfer receipts</td><td>payment_receipts, writable/uploads/receipts</td><td>Indefinitely</td></tr>
                <tr><td>Invoice email log</td><td>invoice_emails</td><td>Indefinitely</td></tr>
                <tr><td>Complaints and attachments</td><td>complaints, complaint_messages, writable/complaints</td><td>Indefinitely</td></tr>
                <tr><td>Cookie consent records</td><td>cookie_consents</td><td>Indefinitely (each choice expires per Cookie Settings)</td></tr>
                <tr><td>Terms acceptance records</td><td>legal_acceptances</td><td>Indefinitely</td></tr>
                <tr><td>Audit log (incl. IP address and browser)</td><td>audit_logs</td><td>Indefinitely</td></tr>
            </tbody>
        </table>
    </div>
    <p class="small text-muted mt-3 mb-0">Set retention periods in the Privacy Policy once decided; automatic deletion is not implemented.</p>
</div>
<?= $this->endSection() ?>
