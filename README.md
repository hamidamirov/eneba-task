# KeyHub digital marketplace

An English-language Eneba-inspired demo marketplace built for the Eneba internship assignment. React + TypeScript frontend, PHP REST API and SQLite database. All payments and digital keys are simulated. No real money is charged and generated keys are demo values.

## Run locally

Requirements: Node.js 18+ and PHP 8.1+ with PDO SQLite enabled.

1. Open a terminal in the project root and run `php -S 127.0.0.1:8000 -t backend backend/index.php`.
2. In a second terminal run `cd frontend`, `npm install`, then `npm run dev`.
3. Open the local URL printed by Vite, usually `http://localhost:5173`.

The API seeds sample products into `backend/marketplace.sqlite` on first request. The Vite proxy forwards `/api` requests to the PHP server.

## Included

- Product marketplace with search, category/platform filters and sorting
- Homepage deals and category sections using products supplied by the PHP API
- Product details with several seller offers
- Cart and simulated checkout with a demo key
- Basic registration/sign-in endpoint and order history
- Responsive Eneba-inspired styling

## Before submission

Push the project to a GitHub repository and deploy both services to a public free-tier host. Configure a same-origin API proxy or set the deployed API URL in the frontend. Keep all payment/key flows marked as demo. Save the complete AI conversation history in `ai-chat-history.md` before emailing the registration contact.
