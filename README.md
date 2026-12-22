# KeyHub digital marketplace

An English-language Eneba-inspired demo marketplace built for the Eneba internship assignment. React + TypeScript frontend, PHP REST API and SQLite database. All payments and digital keys are simulated. No real money is charged and generated keys are demo values.

## Run locally

Requirements: Node.js 18+ and PHP 8.1+ with PDO SQLite enabled.

1. In `backend`, run `php -S 127.0.0.1:8000`.
2. In a second terminal, run `cd frontend`, `npm install`, then `npm run dev`.
3. Open the local URL printed by Vite, usually `http://localhost:5173`.

The API seeds sample products into `backend/marketplace.sqlite` on first request. The Vite proxy forwards `/api` requests to the PHP server.

## Included

- Product marketplace with search, category/platform filters and sorting
- Homepage deals and category sections loaded from the PHP product API (with local demo fallback)
- Product details with several seller offers
- Cart and simulated checkout with demo key
- Basic registration/sign-in endpoint and order history
- Responsive Eneba-inspired styling

## Before submission

Push the project to a GitHub repository and deploy both services to a public free-tier host. Set the deployed API URL in the frontend or configure a same-origin reverse proxy. Keep all payment/key flows marked as demo. Save the complete AI conversation history in `ai-chat-history.md` before emailing the registration contact.
