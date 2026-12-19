### 4. Receive Stripe webhooks locally

Stripe needs to reach your machine to deliver webhooks. Use **one** of the two options below.

#### Option A: Stripe CLI

```bash
stripe login
stripe listen --forward-to localhost:8000/api/stripe/webhook
```

Copy the printed `whsec_...` value into `STRIPE_WEBHOOK_SECRET` in `.env`.

#### Option B: ngrok

1. Expose the local app:

   ```bash
   ngrok http 8000
   ```

2. In the Stripe Dashboard (test mode), go to **Developers → Webhooks → Add endpoint** and set the URL to:

   ```
   https://<your-subdomain>.ngrok-free.app/api/stripe/webhook
   ```

3. Subscribe the endpoint to the events the app handles:

   - `checkout.session.completed`
   - `checkout.session.expired`
   - `payment_intent.succeeded`
   - `payment_intent.payment_failed`
   - `charge.refunded`

4. Open the created endpoint, reveal its **signing secret** (`whsec_...`) and put it into `STRIPE_WEBHOOK_SECRET` in `.env`.

> The signing secret of a Dashboard endpoint differs from the one printed by `stripe listen`. Use the secret that matches the option you chose.
>
> On the free ngrok plan the URL changes every time you restart the tunnel, so update the endpoint URL in the Dashboard (or use a static ngrok domain). Keep browsing the app at `http://localhost:8000`; only Stripe needs the public URL.

#### Apply the new config

After setting `STRIPE_WEBHOOK_SECRET`, restart the containers so they pick it up:

```bash
docker compose restart app queue scheduler
```

Without a webhook secret the endpoint returns `500` by design: signature verification never fails open.

### 5. Local Verification Screenshots

Below are screenshots from running the full flow on my machine (test mode, PostgreSQL, ngrok tunnel, queue worker, and scheduler):

1. **Stripe Checkout completion screen (`/stripe`)** — confirmed receipt returned from Stripe (`€25.00 EUR`, `2500` minor units, `pi_3UoSr3J6xWqEJpJk0o4VL7Sh`, status `succeeded`).

   ![Stripe Checkout completion receipt](docs/screenshots/1.png)

2. **Stripe Dashboard (Test mode → Transactions)** — test payments visible in Stripe (`€25.00 EUR` `Succeeded` and `€2,500.00 EUR` `Refunded`).

   ![Stripe Dashboard Transactions](docs/screenshots/2.png)

3. **Admin Dashboard (`/admin`)** — synced **Stripe Payments** table (`pending`, `succeeded` with **Refund** button, `refunded`) and **Stripe Webhook Events** log (`charge.failed`, `payment_intent.payment_failed` marked `processed`).

   ![Admin Dashboard payments and webhooks](docs/screenshots/3.png)

4. **ngrok tunnel console** — incoming `POST /api/stripe/webhook` deliveries forwarded to `http://localhost:8000`, all responding `200 OK`.

   ![ngrok webhook delivery logs](docs/screenshots/4.png)