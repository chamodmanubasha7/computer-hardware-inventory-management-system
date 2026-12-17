<?php

namespace App\Libraries;

/**
 * Starting DRAFTS for the store's legal documents. They describe only what this website actually
 * does (accounts, cart, checkout, cash on delivery, bank transfer with receipt upload, invoices,
 * emails, cookies, complaints). Business decisions the software cannot know - delivery areas and
 * times, return windows, warranty periods, refund timing - are left as [STORE TO CONFIRM: ...]
 * markers. A draft cannot be published while a marker remains (see LegalDocuments::publish), and
 * every draft should be reviewed by a qualified legal professional before publication.
 *
 * Markup: "## " starts a heading, "- " a list item, a blank line separates paragraphs.
 * {{store_name}}, {{legal_name}}, {{store_email}}, {{store_phone}}, {{store_address}} are filled
 * from Business Information when the page is shown.
 */
final class LegalTemplates
{
    /** slug => [title, sort order, accepted at checkout, draft text] */
    public static function all(): array
    {
        return [
            'terms' => ['Terms & Conditions', 10, true, self::terms()],
            'privacy-policy' => ['Privacy Policy', 20, false, self::privacy()],
            'shipping-delivery' => ['Shipping & Delivery Policy', 40, false, self::delivery()],
            'returns-refunds' => ['Return & Refund Policy', 50, true, self::returns()],
            'warranty' => ['Warranty & Guarantee Policy', 60, false, self::warranty()],
            'payment' => ['Payment Policy', 70, false, self::payment()],
            'cancellation' => ['Cancellation Policy', 80, true, self::cancellation()],
            'complaints-policy' => ['Consumer Complaints Policy', 90, false, self::complaints()],
        ];
    }

    private static function terms(): string
    {
        return <<<'TXT'
These Terms & Conditions apply when you use this website and when you buy computer hardware from {{store_name}} ("we", "us"). Please read them before placing an order. Nothing in these terms limits or excludes any right you have as a consumer under the laws of Sri Lanka, including the Consumer Affairs Authority Act, No. 9 of 2003.

## 1. Who we are
{{legal_name}}, trading as {{store_name}}. Address: {{store_address}}. Email: {{store_email}}. Telephone: {{store_phone}}. Full business details are on our Contact & Business Information page.

## 2. Using the website
- You must give accurate information when you create an account or place an order.
- Keep your password private. You are responsible for activity on your account; tell us at once if you believe someone else has used it.
- Do not misuse the website, for example by trying to access other people's accounts or orders, uploading harmful files, or interfering with its operation.

## 3. Product information
We describe each item with its name, brand, model, condition, specifications, images, stock and price. Images are of the product or its model; we aim to keep every description accurate. If you find an error, please contact us before ordering.

## 4. Prices
- Prices are shown in Sri Lankan Rupees (LKR).
- The price shown for an item is the price you pay for it. Any delivery charge is shown separately at checkout before you confirm your order. No other charges are added.
- [STORE TO CONFIRM: whether any taxes apply to sales and, if so, how they are shown]

## 5. Availability and your cart
Adding an item to your cart does not reserve it. Stock and prices are checked again when you place the order; if an item is no longer available we tell you before the order is placed.

## 6. Placing an order
Before you confirm, the checkout page shows the items, quantities, unit prices, delivery charge, total payable, payment method and delivery address, together with these terms and our Return & Refund and Cancellation policies. When you place the order you receive an order number and an invoice, which you can view, download and print from My Orders. An invoice is also emailed to your registered email address; delivery of that email depends on the email service.

## 7. Order acceptance
[STORE TO CONFIRM: when an order is accepted (for example when we confirm it or when payment is verified) and what happens if we cannot accept it]

## 8. Payment
Payment methods and how they work are explained in our Payment Policy. For bank transfers, an order is processed only after we verify the payment. We never mark an order as paid until payment has actually been received and verified.

## 9. Delivery
Delivery areas, charges and estimated times are explained in our Shipping & Delivery Policy.

## 10. Cancellation, returns and refunds
See our Cancellation Policy and Return & Refund Policy. These policies add to, and do not reduce, your statutory rights.

## 11. Warranty
See our Warranty & Guarantee Policy. Goods are sold subject to the warranties implied by law.

## 12. Intellectual property
The website's content, design and logo belong to us or our licensors. Product names and brands belong to their respective owners.

## 13. Liability
[STORE TO CONFIRM WITH LEGAL ADVICE: any limitation of liability. It must not exclude liability that cannot be excluded by law, including for goods that are unsafe or not as described.]

## 14. Complaints and disputes
Please contact us first; our Consumer Complaints Policy explains how we handle complaints. You may also contact the Consumer Affairs Authority of Sri Lanka.

## 15. Governing law
These terms are governed by the laws of the Democratic Socialist Republic of Sri Lanka. [STORE TO CONFIRM WITH LEGAL ADVICE: courts with jurisdiction]

## 16. Changes to these terms
We may update these terms for future orders. Each version is numbered and dated. The version you accepted when you placed an order continues to apply to that order, and you can see which version applied on your order page.
TXT;
    }

    private static function privacy(): string
    {
        return <<<'TXT'
This Privacy Policy explains what personal data {{store_name}} collects through this website, why, and how it is protected. It describes the practices actually used by the website.

## Who is responsible
{{legal_name}}, trading as {{store_name}}, {{store_address}}. Privacy questions: {{store_email}}, {{store_phone}}.

## What we collect
- Account: your name, email address, phone number and password. Passwords are stored only as a secure one-way hash; we cannot see them.
- Orders: the name, email, phone number and delivery address (address, city, postal code and notes) you give at checkout, the items ordered, prices, payment method and order history.
- Bank transfer receipts: if you pay by bank transfer, the receipt image or PDF you upload.
- Invoices: an invoice is created for each order from your order details.
- Complaints: the details, messages and any supporting files you send us through the complaints form.
- Cookie choices: the cookie categories you allowed and when, recorded with a random identifier (and your account, if you were signed in).
- Security records: our system logs actions on the website, such as sign-ins, orders and changes, with the date, the IP address and the browser type, to protect accounts and investigate problems.
We do not collect or store card details. Online card payment is not offered at present.

## Why we use it
- To create and manage your account.
- To process, deliver and support your orders, including issuing invoices.
- To verify bank transfer payments.
- To answer your questions and complaints.
- To keep the website and your account secure and to meet our legal obligations, for example keeping transaction records.

## Emails
We send emails only about your orders: order confirmations with your invoice, payment confirmations and replies about your orders. We do not send marketing emails. Emails are sent through our email service provider, [STORE TO CONFIRM: email provider, for example Google (Gmail)], which processes the message content and your email address to deliver them.

## Payment records and receipts
Uploaded receipts are stored privately on our server. Only you and authorised store staff who verify payments can open them; they are never publicly accessible.

## Invoices
Invoices are available to you in My Orders and to authorised store staff. A PDF copy is stored privately so that it can be attached to your invoice email.

## Sharing
We do not sell your personal data. We share it only where needed to run your order:
- Delivery: [STORE TO CONFIRM: delivery providers used and what is shared with them, for example name, phone and delivery address]
- Email delivery: our email service provider, as described above.
- Where required by law or by a competent authority.

## Cookies
See our Cookie Policy. Optional cookies are used only if you allow them, and you can change your choice at any time from Cookie Settings.

## Security
Access to personal data is limited by role: customers see only their own orders, invoices, receipts and complaints; store staff see the information needed for their work; only administrators manage store settings. Passwords are hashed, forms are protected against forgery, and private files are kept outside the public website.

## How long we keep data
[STORE TO CONFIRM: retention periods, for example for accounts, orders and invoices (transaction records), bank receipts, complaints, security logs and cookie choices]

## Your choices and rights
- You can view and update your name, email and phone number in Account Settings, and view your orders, invoices and complaints at any time.
- You can delete your account from Account Settings. [STORE TO CONFIRM: what is kept after deletion, for example order and invoice records needed for legal or accounting purposes]
- You can contact us to ask about the personal data we hold about you or to correct it.
Sri Lanka's Personal Data Protection Act, No. 9 of 2022 is being brought into operation in stages. [STORE TO CONFIRM WITH LEGAL ADVICE: how requests under that Act will be handled once the relevant provisions are in operation]

## Changes
We will publish any update to this policy on this page with a new version number and effective date.
TXT;
    }

    private static function delivery(): string
    {
        return <<<'TXT'
This policy explains how {{store_name}} delivers orders.

## Delivery areas
[STORE TO CONFIRM: the areas you deliver to]

## Delivery charges
Any delivery charge is shown at checkout, before you confirm your order, and on your invoice. [STORE TO CONFIRM: how delivery charges are set]

## Delivery times
[STORE TO CONFIRM: estimated delivery periods, and from when they are counted (for example from order confirmation, or from payment verification for bank transfers)]

## Delivery method
[STORE TO CONFIRM: how goods are delivered, for example your own staff or a named courier]

## Tracking your order
You can follow the status of your order on its page in My Orders. [STORE TO CONFIRM: whether courier tracking numbers are provided]

## If delivery fails
[STORE TO CONFIRM: what happens if nobody is available to receive the order or the address is wrong, and any redelivery arrangements]

## Checking your delivery
Please check the goods when they arrive and tell us as soon as possible if anything is missing, damaged or not what you ordered. You can do this through the complaints form or by contacting us at {{store_email}} or {{store_phone}}.
TXT;
    }

    private static function returns(): string
    {
        return <<<'TXT'
This policy explains returns and refunds at {{store_name}}. It does not affect your rights under the laws of Sri Lanka.

## Faulty, damaged or incorrect items
If an item is faulty, damaged on arrival, or not what you ordered, contact us and we will arrange a repair, replacement or refund as appropriate. [STORE TO CONFIRM: how soon customers should report such problems, and who pays return delivery costs (for faulty or incorrect items this should not be the customer)]

## Returning an item you no longer want
[STORE TO CONFIRM: whether change-of-mind returns are accepted, the period, and the condition items must be in]

## How to request a return
Submit a complaint with the category "Refund Request", "Product Defect" or "Delivery Problem", or contact us at {{store_email}} or {{store_phone}}. Include your order number and, where possible, photos. We will reply with the next steps.

## Refunds
- Refunds are made to the original payment method where possible. For bank transfers, the refund is paid by bank transfer to the account you tell us. [STORE TO CONFIRM: refund method for cash on delivery orders]
- [STORE TO CONFIRM: how long refunds take to process]
- Your order page shows when a payment has been refunded.

## Exceptions
[STORE TO CONFIRM WITH LEGAL ADVICE: any items that cannot be returned, and the reasons. Exceptions cannot remove your rights for faulty or misdescribed goods.]
TXT;
    }

    private static function warranty(): string
    {
        return <<<'TXT'
This policy explains warranties for hardware bought from {{store_name}}. All goods are sold subject to the warranties implied by law, including that they are of merchantable quality and fit for their purpose. This policy adds to those rights.

## Warranty period
The warranty that applies to an item, where there is one, is shown on its product page. [STORE TO CONFIRM: your standard store warranty, if any]

## Manufacturer warranties
Where an item is covered by the manufacturer's warranty, the product page says so. [STORE TO CONFIRM: how customers make manufacturer warranty claims, and whether you handle them]

## What is covered
[STORE TO CONFIRM: what the store warranty covers]

## What is not covered
[STORE TO CONFIRM WITH LEGAL ADVICE: exclusions, for example accidental damage or unauthorised repairs]

## Used and refurbished items
The condition of every item (new, used or refurbished) is stated on its product page. We never sell a used or refurbished item as new.

## Making a claim
Submit a complaint with the category "Warranty Issue", including your order number and a description of the fault, or contact us at {{store_email}} or {{store_phone}}. We will tell you how the item will be inspected and repaired or replaced.

## Product safety
Follow the safety instructions supplied with each product. If you believe an item is unsafe, stop using it and contact us at once; we will help you resolve the problem.
TXT;
    }

    private static function payment(): string
    {
        return <<<'TXT'
This policy explains how you can pay {{store_name}}.

## Payment methods
- Cash on delivery: you pay when the order is delivered. [STORE TO CONFIRM: accepted forms of payment on delivery]
- Bank transfer: you transfer the total shown at checkout to the store bank account displayed there, using your order number as the reference, and upload a photo or PDF of your receipt on your order page.
- Online card payment: not available at present.

## Bank transfers
- Your order is processed only after the store has verified that the money has been received.
- The order page shows the payment status: Awaiting Payment, Receipt Uploaded, Under Verification, Payment Verified, Payment Rejected or Refunded.
- If a receipt is rejected, the order page shows the reason and you can upload a new one.
- We never mark an order as paid until payment has been verified.

## Prices and charges
The total payable, including any delivery charge, is shown before you confirm your order and on your invoice. No other charges are added by us. [STORE TO CONFIRM: any bank charges the customer is expected to bear]

## Invoices and receipts
Every order has an invoice with a unique number, which you can view, download as a PDF and print from My Orders. Its payment status is updated when payment is verified or refunded.

## Security
We do not collect or store card details. Bank receipts are stored privately and can be seen only by you and authorised store staff.
TXT;
    }

    private static function cancellation(): string
    {
        return <<<'TXT'
This policy explains how orders placed with {{store_name}} can be cancelled.

## Cancelling online
You can cancel an order yourself from its page in My Orders while the order is still Pending (not yet confirmed by the store) and before you have uploaded a bank transfer receipt.

## After that point
If the order has been confirmed, or you have already sent a payment receipt, contact us at {{store_email}} or {{store_phone}}, or submit a complaint with the category "Refund Request". [STORE TO CONFIRM: whether and until when confirmed orders can still be cancelled, for example before dispatch]

## Refunds after cancellation
If you have already paid, the payment is refunded as described in our Return & Refund Policy, and your order page shows the refund.

## Cancellation by the store
[STORE TO CONFIRM: when the store may cancel an order, for example if an item turns out to be unavailable or a payment cannot be verified, and how the customer is told]
TXT;
    }

    private static function complaints(): string
    {
        return <<<'TXT'
We want to put things right if something goes wrong. This policy explains how {{store_name}} handles complaints.

## How to complain
- Signed in: use Complaints in your account to submit a complaint. Choose a category, link the order if it relates to one, describe the problem and attach photos or documents if helpful.
- Or contact us at {{store_email}} or {{store_phone}}.

## What happens next
- Each complaint receives a reference number. You can follow its status (Open, In Progress, Awaiting Customer, Resolved, Closed) and read our replies in your account.
- [STORE TO CONFIRM: target times to acknowledge and respond to complaints]
- When a complaint is resolved we record and show the outcome.

## If you are not satisfied
You can contact the Consumer Affairs Authority of Sri Lanka, which handles consumer complaints (hotline 1977, website www.caa.gov.lk). [STORE TO CONFIRM: please verify these contact details before publishing]

## Product safety
If you think a product is unsafe, stop using it and contact us at once.
TXT;
    }
}
