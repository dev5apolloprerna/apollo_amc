# WhatsApp setup (Meta WhatsApp Cloud API)

Each AMC company sends from **its own WhatsApp Business number**. Apollo AMC never sees their chats; it only sends approved template messages and receives delivery status.

Plans: WhatsApp is included in **Business** and **Enterprise** (and available during the free trial).

## 1. In Meta (one time, ~30 minutes)
1. Go to <https://business.facebook.com> → create/choose the Business account → **Business settings → Accounts → WhatsApp accounts** → add a number (it must not be in use on the WhatsApp phone app). Verify the business when Meta asks.
2. <https://developers.facebook.com> → **My apps → Create app → Business** → add the **WhatsApp** product and link the WhatsApp Business account.
3. **WhatsApp → API setup**: copy the **Phone number ID** (and WhatsApp Business account ID).
4. **Business settings → Users → System users** → add a system user (Admin) → **Add assets**: the app + the WhatsApp account (full control) → **Generate token** with permissions `whatsapp_business_messaging` and `whatsapp_business_management`, expiry *Never*. Copy the token.
5. **App settings → Basic**: copy the **App secret**.

## 2. In Apollo AMC — Settings → WhatsApp
1. Tick *Send WhatsApp messages*, paste Phone number ID, token and app secret, **Save**. Apollo checks the details with Meta and shows the connected number.
2. Copy the **Callback URL** and **Verify token** shown on the page into Meta → app → **WhatsApp → Configuration → Webhook** → *Verify and save*, then **Subscribe** to the `messages` field. (The API must be on a public https address; this does not work on localhost.)
3. **Test**: enter your own mobile and press *Test* — Meta's `hello_world` template arrives. (With Meta's free test number, first add your mobile as a test recipient.)

## 3. Templates
Business-initiated messages must use templates approved by Meta (WhatsApp Manager → **Message templates** → Create, category *Utility*). Example bodies:

| Event | Template name (example) | Body | Values in Apollo |
|---|---|---|---|
| Complaint registered | `complaint_registered` | Dear {{1}}, your complaint {{2}} has been registered. Our team will contact you shortly. | customer_name, complaint_no |
| Visit tomorrow | `service_visit_reminder` | Dear {{1}}, our technician will visit on {{2}} for scheduled maintenance ({{3}}). | customer_name, scheduled_date, visit_no |
| Service completed | `service_completed` | Dear {{1}}, service visit {{2}} is complete. Report: {{3}}. | customer_name, visit_no, report_no |
| AMC expiring | `amc_expiring` | Dear {{1}}, your maintenance contract {{2}} expires on {{3}}. Reply to renew. | customer_name, contract_no, end_date |
| Quotation | `quotation_shared` | Dear {{1}}, quotation {{2}} for {{3}} is ready: {{4}} | customer_name, quotation_no, amount, quotation_url |
| Payment received | `payment_receipt` | Dear {{1}}, we received {{2}} on {{3}}. Receipt {{4}}. Thank you. | customer_name, amount, payment_date, receipt_no |
| Job assigned (technician) | `job_assigned` | New job {{1}}: {{2}} at {{3}} on {{4}}. | job_no, customer_name, location, scheduled_date |

After approval, open **Settings → WhatsApp → Messages per event**, enter the template name and pick the values in the same order as {{1}}, {{2}}…

## Notes
- Customer mobile numbers are sent as +91XXXXXXXXXX (10-digit Indian numbers are converted automatically).
- Turning an event off under **Settings → Notifications** also stops its WhatsApp message.
- Meta charges per conversation (billed by Meta to the company's WhatsApp account, not by Apollo). Usage this month is shown on the settings page.
- Delivery/read ticks come back through the webhook and appear in the WhatsApp log and Settings → Notifications → Delivery log.
