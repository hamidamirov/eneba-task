# KeyHub marketplace demo

An Eneba-inspired digital marketplace demo built for the Eneba internship assignment. It uses React and TypeScript, a PHP REST API, and SQLite. English and Lithuanian are available from the language control. Checkout is simulated, no real money is charged, and all delivered keys are demo values.

## Run locally

Requirements: Node.js 18+, PHP 8.1+ with PDO SQLite enabled.

1. Open a terminal in this project folder and run `php -S 127.0.0.1:8000 -t backend backend/index.php`.
2. In a second terminal run `cd frontend`, then `npm ci`, then `npm run dev`.
3. Open the Vite URL, usually `http://127.0.0.1:5173`.

The Vite development server proxies `/api` requests to PHP. The first API request creates sample catalogue and seller-offer data in `backend/marketplace.sqlite`.

## View the database

The local database file is `backend/marketplace.sqlite`.

1. Install/open DB Browser for SQLite.
2. Choose **Open Database** and select that file.
3. Choose **Browse Data**, then choose a table such as `products`, `offers`, `users`, `orders`, or `order_items`.

Passwords in `users` are securely hashed. Their original text cannot be viewed. The database is git-ignored and is created locally when the API starts.

## App behavior

- Product search supports partial names and a one-character typo match for longer terms.
- Product details list multiple sellers. The selected offer and quantity determine the server-calculated demo order total.
- Registration and sign-in use a PHP session cookie. Order history, checkout, and cancellation are checked by the backend against the signed-in user.
- Demo checkout creates one demo license key per cart line. It does not collect card data or charge money.
- Game artwork uses public storefront image URLs. An internet connection is needed to load those images.

## Deployment

The repository includes a Dockerfile and Render Blueprint configuration. Docker image builds can be checked with `docker build -t keyhub-demo .` when Docker Desktop is running. The app uses SQLite inside the service container. The configured free Render service does not provide durable storage for that file, so account and order data may reset after a restart or redeploy. A persistent external database is recommended before using it as a long-lived service.

## Checks

- `php -l backend/index.php`
- `cd frontend && npx tsc --noEmit`
- A local API integration check covers registration, session, offer-priced checkout, order keys, anonymous order rejection, cancellation, and sign-out.

## Submission checklist

- Push the current source to the GitHub repository.
- Deploy the app and record its public URL.
- Preserve the real AI conversation in a Markdown file or accessible link. Do not invent missing messages. Keep the conversation file local unless you explicitly choose to share it.
- Reply to the original registration email before the assignment deadline.
