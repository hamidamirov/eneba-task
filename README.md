# KeyHub marketplace demo

KeyHub is an Eneba-inspired digital marketplace demo for the Eneba internship assignment. It uses React and TypeScript, a PHP REST API, and SQLite. The interface supports English and Lithuanian. Checkout is simulated, no real money is charged, and all delivered keys are demo values.

## Run locally

Requirements are Node.js 18 or later, PHP 8.1 or later with PDO SQLite enabled, and npm.

1. Open a terminal in the project root and start the API with `php -S 127.0.0.1:8000 -t backend backend/index.php`.
2. In a second terminal, run `cd frontend`, `npm ci`, then `npm run dev`.
3. Open the Vite URL shown in the terminal, usually `http://127.0.0.1:5173`.

Vite proxies `/api` requests to the local PHP server. On first startup, the API seeds the sample products and seller offers in `backend/marketplace.sqlite`.

## Local database

The database file is `backend/marketplace.sqlite`. To inspect it, open DB Browser for SQLite, choose **Open Database**, select the file, then choose **Browse Data** and a table such as `products`, `offers`, `users`, `orders`, or `order_items`.

User passwords are stored as hashes and cannot be viewed in their original form. The database file is git-ignored and is created when the API starts. Orders and users are local demo data.

## Demo behavior and security

- Product search supports partial names and ranked matches with up to two edits for longer words, including adjacent letter swaps.
- Product details list seller offers. Checkout totals are recalculated by the backend from the selected database offer.
- A signed-in user is required for checkout, and the backend scopes order history and cancellation to that user.
- Each purchased product unit receives a distinct demo key. Keys persist in order history and can be copied. Cancelling an order hides its keys.
- Registration and sign-in use password hashing and PHP session cookies. POST requests require a CSRF token, and authentication attempts are rate limited.
- The demo does not collect card details or deliver real product licences.
- Product artwork uses public image URLs, so the browser needs internet access to load it.

## Checks

From the project root:

```powershell
php -l backend/index.php
npm --prefix frontend run build
docker build -t keyhub-demo .
```

Manual local checks were run with disposable test data for the English and Lithuanian homepage responses, registration and sign-in, session logout, checkout pricing, per-unit key creation and persistence, cancellation, unauthorized checkout, CSRF rejection, login rate limiting, typo search, key copy feedback, and the Docker runtime. There is no automated test suite in the project yet.

## Architecture and Docker

React handles rendering, catalogue filters and search for the small demo catalogue. PHP serves the REST API and recalculates prices from the selected SQLite offers. Each homepage block gets its data from PHP configuration or a separate catalogue query, and one response delivers the assembled homepage. SQLite keeps local setup simple and stores catalogue, accounts, seller offers and demo orders in one file.

For a local Docker run with SQLite persistence, use:

```powershell
docker build -t keyhub-demo .
docker run --rm -p 127.0.0.1:10000:10000 -v keyhub-data:/var/lib/keyhub keyhub-demo
```

Open [the local Docker site](http://127.0.0.1:10000). The built frontend calls same-origin `/api` routes through Apache. Set `DB_PATH` to an absolute, writable SQLite path if you need to use another file. Mount the directory that holds the file to preserve it between containers.

## Deployment note

The repository includes a Dockerfile and `render.yaml`. The container uses SQLite at `/var/lib/keyhub/marketplace.sqlite`. The configured free Render service does not provide durable storage for a SQLite file, so account and order data may be lost after a restart or redeploy. Do not use this demo for real payments or real product delivery. Public deployment and GitHub publishing are outside this local verification task and require a separate decision.

For a short-lived review link, the existing Render Blueprint can deploy the app with disposable demo data. For persistence, use a VM with a durable disk and mount it at `/var/lib/keyhub`. The [Oracle Cloud Free Tier](https://www.oracle.com/cloud/free/) lists eligible VM and block storage resources, subject to availability and limits. A VM requires HTTPS setup, OS maintenance and backups. Consult [Render's free service limits](https://render.com/docs/free) before choosing the preview option.
